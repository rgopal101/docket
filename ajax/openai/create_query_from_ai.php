<?php
// ajax/create_query_from_ai.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
session_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/inc/lib.php';
$ttl = new TTL_Library();
if ($ttl->check_user() == false) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit;
}
$conn = $ttl->conn();

// -----------------------------
// Admin / current user detection (same pattern as update_threads.php)
// -----------------------------
$is_admin = $ttl->check_admin();

// Resolve current logged-in user's full name (same logic as leads_all.php / update_threads.php)
$currentUserName = '';

// If we have user_id in session and user is not admin, get full name from tbl_user
if (!$is_admin && isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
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

// -----------------------------
// Accept direct POSTed JSON payload (preferred), or fall back to session
// -----------------------------
$payload = null;
if (!empty($_POST['data'])) {
    $payload = json_decode($_POST['data'], true);
} elseif (!empty($_REQUEST['data'])) {
    // allow GET? (but prefer POST)
    $payload = json_decode($_REQUEST['data'], true);
} elseif (!empty($_SESSION['extracted_query']) && is_array($_SESSION['extracted_query'])) {
    $payload = $_SESSION['extracted_query'];
}

// If still no payload, error
if (!$payload || !is_array($payload)) {
    echo json_encode(['status' => 'error', 'message' => 'No extracted query data found. Run extract_query_ai first.']);
    exit;
}

// Optional thread_id from POST/SESSION (used to link)
$thread_id = 0;
if (!empty($_POST['thread_id'])) $thread_id = intval($_POST['thread_id']);
if (!$thread_id && !empty($_SESSION['extracted_query_thread'])) 
    $thread_id = intval($_SESSION['extracted_query_thread']);

// sanitize fields
$destination     = $payload['destination']     ?? '';
$departure_date  = $payload['departure_date']  ?? '';
$return_date     = $payload['return_date']     ?? '';
$travelers       = $payload['travelers']       ?? '';
$budget          = $payload['budget']          ?? '';
$requirements    = $payload['requirements']    ?? '';
$notes           = $payload['notes']           ?? '';

// contact info
$contact_name    = $payload['contact_name']    ?? '';
$contact_number  = $payload['contact_number']  ?? '';

// created_by information from session/ttl
$created_by = $_SESSION['user_name'] ?? ($_SESSION['login_id'] ?? 'system');

// 🟢 assigned_agent logic: if not admin → assign to current user; if admin → keep empty
$assigned_agent = (!$is_admin && $currentUserName !== '') ? $currentUserName : '';

// -----------------------------
// Insert into crm_queries table
// Columns assumed:
// id (auto), destination, departure_date, return_date, travelers, budget,
// requirements, notes, contact_name, contact_number, created_by, assigned_agent, created_at
// -----------------------------
$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO crm_queries 
     (destination, departure_date, return_date, travelers, budget, requirements, notes, 
      contact_name, contact_number, created_by, assigned_agent, created_at) 
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
);

if (!$stmt) {
    echo json_encode(['status' => 'error', 'message' => 'DB prepare failed', 'db_error' => mysqli_error($conn)]);
    exit;
}

mysqli_stmt_bind_param(
    $stmt,
    "sssssssssss",
    $destination,
    $departure_date,
    $return_date,
    $travelers,
    $budget,
    $requirements,
    $notes,
    $contact_name,
    $contact_number,
    $created_by,
    $assigned_agent
);

$ok = mysqli_stmt_execute($stmt);
if (!$ok) {
    echo json_encode(['status' => 'error', 'message' => 'DB insert failed', 'db_error' => mysqli_stmt_error($stmt)]);
    mysqli_stmt_close($stmt);
    exit;
}

$new_id = mysqli_insert_id($conn);
mysqli_stmt_close($stmt);

// Optionally link to thread: update whatsapp_threads.last_message and last_updated
if ($thread_id > 0) {
    $note = "Converted to Query #{$new_id}";
    $u = mysqli_prepare($conn, "UPDATE whatsapp_threads SET last_message = ?, last_updated = NOW() WHERE thread_id = ?");
    if ($u) {
        mysqli_stmt_bind_param($u, "si", $note, $thread_id);
        mysqli_stmt_execute($u);
        mysqli_stmt_close($u);
    }
}

// Clear session extracted payload (optional)
unset($_SESSION['extracted_query']);
unset($_SESSION['extracted_query_thread']);

// Return success (include redirect path if you have an edit page)
echo json_encode([
    'status'  => 'ok',
    'query_id'=> $new_id,
    'redirect'=> '/leads_all.php'
]);
exit;
