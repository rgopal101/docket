<?php
/* ---------- 0.  Use the SAME params that lib.php will use ---------- */
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', 86400);
    session_set_cookie_params([
        'lifetime' => 86400,
        'path'     => '/',
        'domain'   => 'docket.ttlholidays.com',   // <-- match lib.php
        'secure'   => true,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* ---------- 1.  Auth check (same as check_user) ---------- */
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'logout']);
    exit;
}

$_SESSION['last_activity'] = time();

/* ---------- 2.  WhatsApp polling ---------- */
require_once $_SERVER['DOCUMENT_ROOT'] . '/inc/lib.php';
$ttl = new TTL_Library();
$conn = $ttl->conn();

$open_thread_id = isset($_REQUEST['open_thread_id']) ? (int)$_REQUEST['open_thread_id'] : 0;
$last_chat_id   = isset($_REQUEST['last_chat_id'])   ? (int)$_REQUEST['last_chat_id']   : 0;

/* threads with unread counts */
$threads = [];
$res = mysqli_query($conn, "
    SELECT  t.thread_id,
            t.contact_name,
            t.contact_number,
            t.status,
            t.assigned_to,
            t.last_message,
            t.last_updated,
            ( SELECT COUNT(1)
              FROM whatsapp_chats c
              WHERE c.thread_id = t.thread_id
                AND c.sender = 'contact'
                AND c.is_read = 0 ) AS unread_count
    FROM   whatsapp_threads t
    ORDER BY t.last_updated DESC
");
while ($row = mysqli_fetch_assoc($res)) {
    $threads[] = [
        'thread_id'      => (int)$row['thread_id'],
        'contact_name'   => $row['contact_name'],
        'contact_number' => $row['contact_number'],
        'status'         => $row['status'],
        'assigned_to'    => $row['assigned_to'] ?: 'Unassigned',
        'last_message'   => $row['last_message'],
        'last_updated'   => $row['last_updated'],
        'unread_count'   => (int)$row['unread_count']
    ];
}

/* new messages for open thread */
$new_messages = [];
if ($open_thread_id > 0) {
    $sql = ($last_chat_id > 0)
        ? "SELECT chat_id, thread_id, sender, message, sent_at, is_read
             FROM whatsapp_chats
             WHERE thread_id = ? AND chat_id > ?
             ORDER BY chat_id ASC"
        : "SELECT chat_id, thread_id, sender, message, sent_at, is_read
             FROM whatsapp_chats
             WHERE thread_id = ?
             ORDER BY chat_id ASC";

    $stmt = mysqli_prepare($conn, $sql);
    ($last_chat_id > 0)
        ? mysqli_stmt_bind_param($stmt, 'ii', $open_thread_id, $last_chat_id)
        : mysqli_stmt_bind_param($stmt, 'i',  $open_thread_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($m = mysqli_fetch_assoc($res)) {
        $dt = new DateTime($m['sent_at'], new DateTimeZone('UTC'));
        $dt->setTimezone(new DateTimeZone('Asia/Kolkata'));
        $new_messages[] = [
            'chat_id'   => (int)$m['chat_id'],
            'thread_id' => (int)$m['thread_id'],
            'sender'    => $m['sender'],
            'message'   => $m['message'],
            'sent_at'   => $dt->format('Y-m-d H:i:s'),
            'is_read'   => (int)$m['is_read']
        ];
    }
    mysqli_stmt_close($stmt);
}

/* ---------- 3.  Reply ---------- */
header('Content-Type: application/json');
echo json_encode([
    'status'        => 'ok',
    'threads'       => $threads,
    'new_messages'  => $new_messages
]);
exit;