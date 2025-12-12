<?php
// ajax/whatsapp_get_chat.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/inc/lib.php';
$ttl = new TTL_Library();
$conn = $ttl->conn();

$is_admin = $ttl->check_admin();

// Resolve current logged-in agent full name (same logic as other pages)
$currentAgentName = '';
if (!$is_admin && isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    $resCU = $conn->query("
        SELECT CONCAT(firstname,' ',lastname) AS name 
        FROM tbl_user 
        WHERE id = {$uid} AND del='0' 
        LIMIT 1
    ");
    if ($resCU && $rowCU = $resCU->fetch_assoc()) {
        $currentAgentName = $rowCU['name'];
    }
}

// Fallback: if still empty and we have session username, use that
if (!$is_admin && $currentAgentName === '' && !empty($_SESSION['user_name'])) {
    $currentAgentName = $_SESSION['user_name'];
}

$thread_id = isset($_GET['thread_id']) ? (int)$_GET['thread_id'] : 0;
if (!$thread_id) {
    echo json_encode(['status' => 'error', 'msg' => 'Invalid thread']);
    exit;
}

// Verify thread access (non-admin only sees assigned threads)
if (!$is_admin && $currentAgentName !== '') {
    $chk = $conn->prepare("
        SELECT 1 
        FROM whatsapp_threads 
        WHERE thread_id = ? 
          AND assigned_to = ?
        LIMIT 1
    ");
    $chk->bind_param("is", $thread_id, $currentAgentName);
    $chk->execute();
    $chk->store_result();
    if ($chk->num_rows == 0) {
        echo json_encode(['status' => 'error', 'msg' => 'Access denied']);
        exit;
    }
}

// Fetch messages including type and media_url
$sql = "SELECT chat_id, sender, message, sent_at, is_read, type, media_url
        FROM whatsapp_chats
        WHERE thread_id = ?
        ORDER BY chat_id ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $thread_id);
$stmt->execute();
$res = $stmt->get_result();

$messages = [];
while ($row = $res->fetch_assoc()) {
    $messages[] = [
        'chat_id'   => (int)$row['chat_id'],
        'sender'    => $row['sender'],
        'message'   => $row['message'],
        'sent_at'   => $row['sent_at'],
        'is_read'   => (int)$row['is_read'],
        'type'      => $row['type'] ?? 'text',
        'media_url' => $row['media_url'] ?? ''
    ];
}
$stmt->close();

/**
 * Compute 24h reply window based on last inbound (contact) message
 */
$can_reply = true;
$last_contact_at = null;

$sql2 = "SELECT MAX(sent_at) AS last_contact_at
         FROM whatsapp_chats
         WHERE thread_id = ?
           AND sender = 'contact'";
$stmt2 = $conn->prepare($sql2);
$stmt2->bind_param("i", $thread_id);
$stmt2->execute();
$stmt2->bind_result($last_contact_at);
$stmt2->fetch();
$stmt2->close();

if ($last_contact_at) {
    $last_ts = strtotime($last_contact_at);
    $now_ts  = time();
    $diff    = $now_ts - $last_ts; // seconds

    // 24 hours = 86400 seconds
    if ($diff > 86400) {
        $can_reply = false;
    }
}

// Return status + messages + can_reply flag
echo json_encode([
    'status'        => 'ok',
    'can_reply'     => $can_reply,
    'last_contact_at' => $last_contact_at,
    'messages'      => $messages
]);
exit;
