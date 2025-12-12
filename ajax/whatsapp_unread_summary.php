<?php
// ajax/whatsapp_unread_summary.php
session_start();
header('Content-Type: application/json');

require_once $_SERVER['DOCUMENT_ROOT'] . '/inc/lib.php';
$ttl  = new TTL_Library();

if (!$ttl->check_user()) {
    echo json_encode([
        'status'     => 'error',
        'has_unread' => false,
        'count'      => 0,
        'msg'        => 'Not logged in',
    ]);
    exit;
}

$conn     = $ttl->conn();
$is_admin = $ttl->check_admin();

// Get agent name (same as assigned_to)
$user_id   = (int)($_SESSION['user_id'] ?? 0);
$userData  = $ttl->get_user($user_id);
$agentName = $userData['name'] ?? '';

if ($is_admin) {
    // Admin: count ALL unread customer messages
    $sql = "
        SELECT COUNT(*) AS cnt
        FROM whatsapp_chats
        WHERE sender = 'contact'
          AND is_read = 0
    ";
    $stmt = $conn->prepare($sql);
} else {
    // Agent: unread messages only in threads assigned to this agent
    $sql = "
        SELECT COUNT(*) AS cnt
        FROM whatsapp_chats c
        JOIN whatsapp_threads t ON t.thread_id = c.thread_id
        WHERE c.sender = 'contact'
          AND c.is_read = 0
          AND t.assigned_to = ?
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $agentName);
}

if (!$stmt->execute()) {
    echo json_encode([
        'status' => 'error',
        'msg'    => $stmt->error
    ]);
    exit;
}

$result = $stmt->get_result();
$row    = $result->fetch_assoc();
$count  = (int)($row['cnt'] ?? 0);

echo json_encode([
    'status'     => 'ok',
    'has_unread' => $count > 0,
    'count'      => $count,
]);
exit;
