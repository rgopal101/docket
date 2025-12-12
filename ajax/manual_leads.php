<?php
// ajax/ajax_leads.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
require_once('../inc/lib.php');
$ttl = new TTL_Library();
$conn = $ttl->conn();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// helper: send JSON and exit
function jsend($data){
    echo json_encode($data);
    exit;
}

// sanitize helper
function param($k, $default = null){
    return isset($_REQUEST[$k]) ? $_REQUEST[$k] : $default;
}

// ====== ACTIONS ======
if ($action === 'create_lead') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $travel_type = trim($_POST['travel_type'] ?? '');
    $destination = trim($_POST['destination'] ?? '');
    $travel_date = trim($_POST['travel_date'] ?? '');
    $pax = intval($_POST['pax'] ?? 0);
    $days = intval($_POST['days'] ?? 0);
    $remarks = trim($_POST['remarks'] ?? '');
    $assigned_agent = trim($_POST['assigned_agent'] ?? '');
    $lead_stage = 'New';
    $created_by = $_SESSION['username'] ?? 'System';

    if ($name === '' || $phone === '') {
        echo json_encode(['status' => 'error', 'message' => 'Name and phone are required.']);
        exit;
    }

    $stmt = $conn->prepare("
        INSERT INTO lead_manual 
        (name, email, phone, travel_type, destination, travel_date, pax, days, remarks, assigned_agent, lead_stage, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
    ");

    // ✅ 11 placeholders → 11 variables → 11 types
    // 's' = string, 'i' = integer
    $stmt->bind_param(
        "ssssssiiiss",
        $name,           // s
        $email,          // s
        $phone,          // s
        $travel_type,    // s
        $destination,    // s
        $travel_date,    // s
        $pax,            // i
        $days,           // i
        $remarks,        // s
        $assigned_agent, // s
        $lead_stage      // s
    );

    if ($stmt->execute()) {
        $lead_id = $stmt->insert_id;

        // Add timeline entry
        $activity = "Lead Created";
        $details = "Lead $name created manually by $created_by";
        $stmt2 = $conn->prepare("INSERT INTO lead_timeline (lead_id, activity, details, created_by, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt2->bind_param("isss", $lead_id, $activity, $details, $created_by);
        $stmt2->execute();

        echo json_encode(['status' => 'success', 'message' => 'Lead created successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . $stmt->error]);
    }
    exit;
}

// add_followup
if ($action === 'add_followup') {
    // NEW: we also accept source + source_id (for whatsapp / website / campaign)
    $source    = $_POST['source']    ?? 'manual';
    $source_id = $_POST['source_id'] ?? '';

    $lead_id = intval($_POST['lead_id'] ?? 0);
    $type = trim($_POST['type'] ?? '');
    $next_action   = trim($_POST['next_action'] ?? '');
    $followup_date = trim($_POST['followup_date'] ?? '');
	// Optional label from chips: Today / Tomorrow / In 2 days / Custom
    $when_label = trim($_POST['when_label'] ?? '');

    // If followup_date not provided but we have a label,
    // convert it into a real datetime – default 23:00 (11 PM)
    if ($followup_date === '' || $followup_date === null) {
        if ($when_label === 'Today') {
            $followup_date = date('Y-m-d 23:00:00');
        } elseif ($when_label === 'Tomorrow') {
            $followup_date = date('Y-m-d 23:00:00', strtotime('+1 day'));
        } elseif ($when_label === 'In 2 days') {
            $followup_date = date('Y-m-d 23:00:00', strtotime('+2 day'));
        } else {
            // Custom with empty followup_date or no label → leave as NULL
            $followup_date = null;
        }
    }
    if ($followup_date === '') $followup_date = null;
    $notes = trim($_POST['notes'] ?? '');

    // created_by: from POST or session
    $created_by = trim($_POST['created_by'] ?? '');
    if ($created_by === '' && isset($_SESSION['user_name'])) {
        $created_by = $_SESSION['user_name'];
    }

    // For manual leads we still require a valid lead_id (existing behaviour)
    if ($source === 'manual' && !$lead_id) {
        jsend(['success'=>false,'message'=>'Missing lead id']);
    }

    // For non-manual sources, we'll allow lead_id = 0 (or just ignore it in your UI)
    if ($source !== 'manual' && $lead_id <= 0) {
        $lead_id = 0;
    }

    // 👉 Recommended: add source + source_id columns to lead_followups:
    //   ALTER TABLE lead_followups 
    //     ADD COLUMN source VARCHAR(20) NULL AFTER lead_id,
    //     ADD COLUMN source_id VARCHAR(50) NULL AFTER source;
    //
    // After adding those columns, use this query:
    $ins = $conn->prepare("
        INSERT INTO lead_followups 
            (lead_id, source, source_id, type, next_action, followup_date, notes, created_by, created_at) 
        VALUES 
            (?,?,?,?,?,?,?,?,NOW())
    ");
    $ins->bind_param('isssssss',
        $lead_id,
        $source,
        $source_id,
        $type,
        $next_action,
        $followup_date,
        $notes,
        $created_by
    );
    $ok = $ins->execute();

    if ($ok) {
        // Timeline: only if we have a real manual lead_id
        if ($lead_id > 0) {
            $activity = 'Follow-up: ' . ($type ?: 'Followup');
            $details  = ($next_action ? "Next: $next_action. " : '') . $notes;
            $t = $conn->prepare("
                INSERT INTO lead_timeline 
                    (lead_id, activity, details, created_by, created_at) 
                VALUES (?,?,?,?,NOW())
            ");
            $t->bind_param('isss', $lead_id, $activity, $details, $created_by);
            $t->execute();
        }

        jsend(['success'=>true,'message'=>'Followup saved']);
    } else {
        jsend(['success'=>false,'message'=>'DB error: '.$ins->error]);
    }
}


// get_counts
if ($action === 'get_counts') {
    // compute a few basic counts
    $counts = ['total'=>0,'open'=>0,'won'=>0,'lost'=>0,'followups'=>0];
    $r = $conn->query("SELECT COUNT(*) AS c FROM lead_manual");
    $counts['total'] = intval($r->fetch_assoc()['c'] ?? 0);
    $r = $conn->query("SELECT COUNT(*) AS c FROM lead_manual WHERE lead_stage IN ('New','In Progress','Quotation Sent')");
    $counts['open'] = intval($r->fetch_assoc()['c'] ?? 0);
    $r = $conn->query("SELECT COUNT(*) AS c FROM lead_manual WHERE lead_stage LIKE '%Won%'");
    $counts['won'] = intval($r->fetch_assoc()['c'] ?? 0);
    $r = $conn->query("SELECT COUNT(*) AS c FROM lead_manual WHERE lead_stage LIKE '%Lost%'");
    $counts['lost'] = intval($r->fetch_assoc()['c'] ?? 0);
    $r = $conn->query("SELECT COUNT(*) AS c FROM lead_followups WHERE created_at >= (NOW() - INTERVAL 30 DAY)");
    $counts['followups'] = intval($r->fetch_assoc()['c'] ?? 0);

    jsend(['success'=>true,'counts'=>$counts]);
}

// fetch - DataTables server-side
if ($action === 'fetch') {
    // DataTables params
    $draw = intval($_GET['draw'] ?? 1);
    $start = intval($_GET['start'] ?? 0);
    $length = intval($_GET['length'] ?? 10);
    $search = trim($_GET['search']['value'] ?? '');
    $orderColIndex = intval($_GET['order'][0]['column'] ?? 0);
    $orderDir = $_GET['order'][0]['dir'] ?? 'desc';

    // column map (must match DataTable columns on front-end)
    $columns = ['id','name','phone','email','travel_type','destination','assigned_agent','created_at'];

    $orderCol = $columns[$orderColIndex] ?? 'created_at';
    if (!in_array(strtolower($orderDir), ['asc','desc'])) $orderDir = 'DESC';

    // base
    $baseWhere = "WHERE 1=1";
    $params = [];
    $types = '';

    // filters (travel_type, destination, from, to, agent)
    if (!empty($_GET['travel_type'])) {
        $baseWhere .= " AND travel_type = ?";
        $params[] = $_GET['travel_type'];
        $types .= 's';
    }
    if (!empty($_GET['destination'])) {
        $baseWhere .= " AND destination LIKE ?";
        $params[] = '%' . $_GET['destination'] . '%';
        $types .= 's';
    }
    if (!empty($_GET['from']) && !empty($_GET['to'])) {
        $baseWhere .= " AND DATE(created_at) BETWEEN ? AND ?";
        $params[] = $_GET['from'];
        $params[] = $_GET['to'];
        $types .= 'ss';
    }
    if (!empty($_GET['agent'])) {
        $baseWhere .= " AND assigned_agent = ?";
        $params[] = $_GET['agent'];
        $types .= 's';
    }

    // global search across some columns
    if ($search !== '') {
        $baseWhere .= " AND (name LIKE ? OR phone LIKE ? OR email LIKE ? OR destination LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $types .= 'ssss';
    }

    // get total records
    $rt = $conn->query("SELECT COUNT(*) AS cnt FROM lead_manual");
    $recordsTotal = intval($rt->fetch_assoc()['cnt'] ?? 0);

    // get filtered count
    $countSql = "SELECT COUNT(*) AS cnt FROM lead_manual $baseWhere";
    if ($stmt = $conn->prepare($countSql)) {
        if ($params) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        $recordsFiltered = intval($res->fetch_assoc()['cnt'] ?? 0);
    } else {
        $recordsFiltered = $recordsTotal;
    }

    // fetch data with order & limit
	$dataSql = "
		SELECT 
			id,
			name,
			phone,
			email,
			travel_type,
			destination,
			travel_date,
			pax,
			days,
			remarks,
			assigned_agent,
			created_at,
			updated_at,
			lead_stage
		FROM lead_manual 
		$baseWhere 
		ORDER BY $orderCol $orderDir 
		LIMIT ?, ?
	";

    // add limit params
    $params2 = $params;
    $types2 = $types . 'ii';
    $params2[] = $start;
    $params2[] = $length;

    $stmt = $conn->prepare($dataSql);
    if ($stmt === false) {
        jsend(['draw'=>$draw,'recordsTotal'=>$recordsTotal,'recordsFiltered'=>$recordsFiltered,'data'=>[], 'error' => $conn->error]);
    }

    if ($params2) {
        // bind dynamically
        $stmt->bind_param($types2, ...$params2);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }

    jsend([
        'draw' => $draw,
        'recordsTotal' => $recordsTotal,
        'recordsFiltered' => $recordsFiltered,
        'data' => $rows
    ]);
}

// get_timeline
if ($action === 'get_timeline') {
    // From merged view we send: source, source_id, and id (for manual)
    $source    = param('source', 'manual'); // manual, whatsapp, website, campaign
    $source_id = param('source_id', '');    // e.g. crm_queries.id, tbl_formlead.id, etc.
    $lead_id   = intval(param('id', 0));    // lead_manual.id for manual

    // ========= MANUAL LEADS (old behaviour) =========
    if ($source === 'manual') {
        // Backward compatible: if someone calls without source, old code still works
        if (!$lead_id) {
            jsend(['success'=>false,'message'=>'Missing id']);
        }

        $q = $conn->prepare("
            SELECT id, activity, details, created_by, created_at 
            FROM lead_timeline 
            WHERE lead_id = ? 
            ORDER BY created_at DESC
        ");
        $q->bind_param('i', $lead_id);
        $q->execute();
        $res = $q->get_result();
        $data = [];
        while ($r = $res->fetch_assoc()) {
            $data[] = $r;
        }
        jsend(['success'=>true,'data'=>$data]);
    }

    // ========= OTHER SOURCES (whatsapp / website / campaign) =========
    if ($source_id === '') {
        // no source_id → nothing to show
        jsend(['success'=>true,'data'=>[]]);
    }

    // We now use lead_followups, which stores source + source_id
    // Make sure lead_followups has these columns:
    //   ALTER TABLE lead_followups 
    //     ADD COLUMN source VARCHAR(20) NULL AFTER lead_id,
    //     ADD COLUMN source_id VARCHAR(50) NULL AFTER source;
    $q = $conn->prepare("
        SELECT id, type, next_action, followup_date, notes, created_by, created_at
        FROM lead_followups
        WHERE source = ? AND source_id = ?
        ORDER BY created_at DESC
    ");
    $q->bind_param('ss', $source, $source_id);
    $q->execute();
    $res = $q->get_result();

    $data = [];
    while ($r = $res->fetch_assoc()) {
        // Shape it like lead_timeline rows so frontend doesn't care
        $activity = 'Follow-up: ' . ($r['type'] ?: 'Followup');

        $parts = [];
        if (!empty($r['next_action']))   $parts[] = 'Next: '.$r['next_action'];
        if (!empty($r['followup_date'])) $parts[] = 'When: '.$r['followup_date'];
        if (!empty($r['notes']))         $parts[] = $r['notes'];
        $details = implode('. ', $parts);

        $data[] = [
            'id'         => $r['id'],
            'activity'   => $activity,
            'details'    => $details,
            'created_by' => $r['created_by'],
            'created_at' => $r['created_at'],
        ];
    }

    jsend(['success'=>true,'data'=>$data]);
}
// get_followup_counts - aggregated counts per (source, source_id / lead_id)
if ($action === 'get_followup_counts') {
    // We will return: source, sid, total, is_lost
    // sid = source_id for non-manual, lead_id for manual

    $sql = "
        SELECT
            COALESCE(NULLIF(source, ''), 'manual') AS source,
            CASE 
                WHEN (source IS NULL OR source = '') THEN CAST(lead_id AS CHAR)
                ELSE source_id
            END AS sid,
            COUNT(*) AS total,
            MAX(
                CASE 
                    WHEN type = 'Lost' OR next_action = 'Lost' THEN 1 
                    ELSE 0 
                END
            ) AS is_lost
        FROM lead_followups
        GROUP BY
            COALESCE(NULLIF(source, ''), 'manual'),
            CASE 
                WHEN (source IS NULL OR source = '') THEN CAST(lead_id AS CHAR)
                ELSE source_id
            END
    ";

    $res = $conn->query($sql);
    $rows = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
    }

    jsend([
        'success' => true,
        'data'    => $rows
    ]);
}
// get_due_followups - followups due in next 30 minutes
if ($action === 'get_due_followups') {
    // Return followups whose followup_date is in [NOW, NOW + 30 minutes]
    // (You can tweak this window later if needed)
    $sql = "
        SELECT
            id,
            source,
            source_id,
            lead_id,
            type,
            next_action,
            followup_date,
            notes,
            created_by,
            created_at
        FROM lead_followups
        WHERE followup_date IS NOT NULL
          AND followup_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 30 MINUTE)
        ORDER BY followup_date ASC
    ";

    $res = $conn->query($sql);
    $rows = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            // Normalize source + sid for frontend convenience
            $r['source_normalized'] = ($r['source'] && $r['source'] !== '')
                ? $r['source']
                : 'manual';

            $r['sid'] = ($r['source'] && $r['source'] !== '')
                ? $r['source_id']
                : (string)$r['lead_id'];

            $rows[] = $r;
        }
    }

    jsend([
        'success' => true,
        'data'    => $rows
    ]);
}

if (isset($_GET['action']) && $_GET['action'] == 'get_upcoming_followups_dashboard') {
    header('Content-Type: application/json; charset=utf-8');

    $period = isset($_GET['period']) ? $_GET['period'] : 'today'; // 'today' or 'week'

    $today = date('Y-m-d');
    if ($period === 'today') {
        $start = $today . ' 00:00:00';
        $end   = $today . ' 23:59:59';
    } else {
        // this week
        $monday = date('Y-m-d', strtotime('monday this week'));
        $sunday = date('Y-m-d', strtotime('sunday this week'));
        $start  = $monday . ' 00:00:00';
        $end    = $sunday . ' 23:59:59';
    }

    // ⚠️ CHANGE THIS TABLE NAME to your actual manual-leads table
    // e.g. tbl_leads, tbl_manual_leads, tbl_leads_manual etc.
    $MANUAL_LEADS_TABLE = 'lead_manual';

    $startEsc = mysqli_real_escape_string($conn, $start);
    $endEsc   = mysqli_real_escape_string($conn, $end);

    $sql = "
        SELECT
            f.id,
            f.lead_id,
            f.next_action,
            f.followup_date,
            f.notes,

            m.name,
            m.email,
            m.phone,
            m.destination,
            m.travel_date,
            m.travel_type,
            m.created_at,
            m.assigned_agent
        FROM lead_followups AS f
        LEFT JOIN {$MANUAL_LEADS_TABLE} AS m
            ON m.id = f.lead_id
        WHERE
            f.followup_date BETWEEN '{$startEsc}' AND '{$endEsc}'
        ORDER BY f.followup_date ASC
    ";

    $res = mysqli_query($conn, $sql);

    if (!$res) {
        echo json_encode([
            'success' => false,
            'message' => 'SQL error: ' . mysqli_error($conn)
        ]);
        exit;
    }

    $data = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $data[] = [
            'id'             => (int)$row['id'],
            'lead_id'        => (int)$row['lead_id'],
            'name'           => $row['name'],
            'email'          => $row['email'],
            'phone'          => $row['phone'],
            'destination'    => $row['destination'],
            'travel_date'    => $row['travel_date'],
            'travel_type'    => $row['travel_type'],
            'created_at'     => $row['created_at'],
            'assigned_agent' => $row['assigned_agent'],
            'next_action'    => $row['next_action'],
            'followup_date'  => $row['followup_date'],
            'notes'          => $row['notes'],
        ];
    }

    echo json_encode([
        'success' => true,
        'data'    => $data
    ]);
    exit;
}


// default
jsend(['success'=>false,'message'=>'Invalid action']);
