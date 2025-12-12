<?php
// ajax/mark_read.php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

require_once $_SERVER['DOCUMENT_ROOT'] . '/inc/lib.php';
$ttl = new TTL_Library();

if ($ttl->check_user() == false) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Not logged in'
    ]);
    exit;
}

$conn     = $ttl->conn();
$is_admin = $ttl->check_admin();

$user_id   = $_SESSION['user_id'] ?? 0;
$thread_id = isset($_POST['thread_id']) ? intval($_POST['thread_id']) : 0;

if ($thread_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid thread_id']);
    exit;
}

/**
 * IMPORTANT:
 * - Admins can open/view chats but SHOULD NOT mark them as read.
 * - Only non-admin (agents) actually clear unread (is_read = 1).
 */
if ($is_admin) {
    echo json_encode([
        'status'  => 'ok',
        'message' => 'Admin view only, read status unchanged',
        'thread_id' => $thread_id
    ]);
    exit;
}

// Non-admin: Update all unread contact messages in this thread
$sql = "UPDATE whatsapp_chats 
        SET is_read = 1 
        WHERE thread_id = ? 
          AND sender = 'contact' 
          AND is_read = 0";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Prepare failed: ' . mysqli_error($conn)
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $thread_id);
$ok = mysqli_stmt_execute($stmt);
$affected = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

if ($ok) {
    echo json_encode([
        'status'       => 'ok',
        'thread_id'    => $thread_id,
        'affected_rows'=> $affected
    ]);
} else {
    echo json_encode([
        'status'  => 'error',
        'message' => mysqli_error($conn)
    ]);
}
