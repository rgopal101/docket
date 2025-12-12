<?php
// ajax/update_threads.php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/inc/lib.php';
$ttl  = new TTL_Library();
$conn = $ttl->conn();

// Check admin
$is_admin = $ttl->check_admin();

// Resolve current logged-in user's full name (same logic as leads_all.php)
$currentUserName = '';

if (!$is_admin && isset($_SESSION['user_id'])) {
    $uid   = (int)$_SESSION['user_id'];
    $resCU = $conn->query("
        SELECT CONCAT(firstname,' ',lastname) AS name 
        FROM tbl_user 
        WHERE id = {$uid} AND del='0' 
        LIMIT 1
    ");
    if ($resCU && $rowCU = $resCU->fetch_assoc()) {
        $currentUserName = $rowCU['name'];
    }
}

// Fallback: if still empty and we have session username, use that
if (!$is_admin && $currentUserName === '' && !empty($_SESSION['user_name'])) {
    $currentUserName = $_SESSION['user_name'];
}

$threads = [];

// Collect filters
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$agentFilter = $_GET['agent'] ?? '';
$agentFilter = trim($agentFilter);

$where = [];

/* ---------- status filter ---------- */
if ($status) {
    $where[] = "t.status = '" . mysqli_real_escape_string($conn, $status) . "'";
}

/* ---------- agent filter (only for ADMIN) ---------- */
if ($is_admin) {
    if ($agentFilter === '!unassigned') {
        // Treat these values as "unassigned"
        $where[] = "(
            t.assigned_to IS NULL 
            OR t.assigned_to = '' 
            OR t.assigned_to = '0'
            OR t.assigned_to = 'Unassigned'
        )";
    } elseif ($agentFilter !== '') {
        $where[] = "t.assigned_to = '" . mysqli_real_escape_string($conn, $agentFilter) . "'";
    }
}

/* ---------- search filter ---------- */
if ($search) {
    $s = mysqli_real_escape_string($conn, $search);
    $where[] = "(t.contact_name LIKE '%$s%' OR t.contact_number LIKE '%$s%')";
}

/* ---------- non-admin restriction: only their own chats ---------- */
if (!$is_admin) {
    if ($currentUserName !== '') {
        $where[] = "t.assigned_to = '" . mysqli_real_escape_string($conn, $currentUserName) . "'";
    } else {
        // Safety: non-admin without resolved name → return no rows
        $where[] = "1 = 0";
    }
}

// Build SQL
$sql = "
    SELECT 
        t.thread_id,
        t.contact_name,
        t.contact_number,
        t.status,
        t.assigned_to,
        t.last_message,
        t.last_updated,
        (SELECT COUNT(1) 
         FROM whatsapp_chats c 
         WHERE c.thread_id = t.thread_id 
           AND c.sender = 'contact' 
           AND c.is_read = 0) AS unread_count
    FROM whatsapp_threads t
";

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY t.last_updated DESC";

$res = mysqli_query($conn, $sql);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $threads[] = [
            'thread_id'      => (int)$row['thread_id'],
            'contact_name'   => $row['contact_name'],
            'contact_number' => $row['contact_number'],
            'status'         => $row['status'],
            'assigned_to'    => $row['assigned_to'],
            'last_message'   => $row['last_message'],
            'last_updated'   => $row['last_updated'],
            'unread_count'   => (int)$row['unread_count']
        ];
    }
}

echo json_encode([
    'status'  => 'ok',
    'threads' => $threads
]);
exit;
