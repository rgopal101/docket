<?php
// whatsapp_webhook.php - improved robust webhook receiver
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once $_SERVER['DOCUMENT_ROOT'] . '/inc/lib.php';
$ttl = new TTL_Library();
$conn = $ttl->conn();

// === CONFIG - update as needed ===
define('VERIFY_TOKEN', 'TTL@102030'); // verification token used in Meta console
$META_BEARER_TOKEN = 'EAAQEVTqf2rkBP3DGpuMLQt3ITe9A0WcIpo2HSDlSeGu6Dt4yFYr2sUFXAE0bsT2JSPgGysG39wIjpdXB7b6ifWn7Wo2bcLIJEKrPSKkFJ0Lxf0jLVn9crZByD0P6rqAn0wMdjJpEZBs4sSFf2pdVqq6FhQKIuMfzcOCo4xoaQBesZAQ6C7fdZCFzLGhbgB4GDwZDZD'; 

$logDir = __DIR__;
$rawLog = $logDir . '/whatsapp_incoming.log';
$rawFullLog = $logDir . '/whatsapp_incoming_full.log';
$dbErrLog = $logDir . '/wa_db_errors.log';
$mediaErrLog = $logDir . '/wa_incoming_media_error.log';
$headersLog = $logDir . '/whatsapp_headers.log';

// Helper: append debug
function dbg($file, $msg) {
    file_put_contents($file, date("Y-m-d H:i:s") . " " . $msg . PHP_EOL, FILE_APPEND);
}

// Normalize phone
function normalize_phone($p) {
    return preg_replace('/[^0-9]/','', (string)$p);
}

// Run query safely
function run_query($conn, $sql, $context = '') {
    $res = mysqli_query($conn, $sql);
    if (!$res) {
        dbg(__DIR__ . '/wa_db_errors.log', "SQL ERROR [$context]: " . mysqli_error($conn) . " -- SQL: " . $sql);
    }
    return $res;
}

// Insert thread
function insert_whatsapp_thread($conn, $contact_name, $contact_number, $last_message, $timestamp) {
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO whatsapp_threads 
            (contact_name, contact_number, status, assigned_to, last_message, last_updated)
         VALUES 
            (?, ?, 'open', 'Unassigned', ?, ?)"
    );
    if (!$stmt) {
        dbg(__DIR__ . '/wa_db_errors.log', "Prepare thread insert failed: " . mysqli_error($conn));
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'ssss',
        $contact_name,
        $contact_number,
        $last_message,
        $timestamp
    );

    $ok = mysqli_stmt_execute($stmt);
    if (!$ok) {
        dbg(__DIR__ . '/wa_db_errors.log', "Execute thread insert failed: " . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return false;
    }
    $id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $id;
}


// Insert chat
function insert_whatsapp_chat($conn, $thread_id, $message, $sender, $sent_at, $is_read, $type, $media_url, $media_id) {
    $stmt = mysqli_prepare($conn,
        "INSERT INTO whatsapp_chats (thread_id, message, sender, sent_at, is_read, `type`, media_url, media_id)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if (!$stmt) { dbg(__DIR__ . '/wa_db_errors.log', "Prepare chat insert failed: " . mysqli_error($conn)); return false; }

    mysqli_stmt_bind_param($stmt, 'isssisss',
        $thread_id, $message, $sender, $sent_at, $is_read, $type, $media_url, $media_id
    );

    $ok = mysqli_stmt_execute($stmt);
    if (!$ok) {
        dbg(__DIR__ . '/wa_db_errors.log', "Execute chat insert failed: " . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return false;
    }
    $inserted = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $inserted;
}

// GET → Verification
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $mode = $_GET['hub_mode'] ?? '';
    $token = $_GET['hub_verify_token'] ?? '';
    $challenge = $_GET['hub_challenge'] ?? '';

    if ($mode === 'subscribe' && $token === VERIFY_TOKEN) {
        echo $challenge;
    } else {
        http_response_code(403);
        echo 'Forbidden';
    }
    exit;
}

// POST → Webhook
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Log headers & raw body
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    dbg($headersLog, json_encode($headers));

    $data = file_get_contents("php://input");
    dbg($rawFullLog, $data);
    dbg($rawLog, substr($data, 0, 400));

    $json = json_decode($data, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        dbg($dbErrLog, "JSON decode error: " . json_last_error_msg());
        http_response_code(400);
        echo json_encode(['status'=>'invalid_json']);
        exit;
    }

    if (empty($json['entry']) || !is_array($json['entry'])) {
        dbg($dbErrLog, "No entry array in payload");
        http_response_code(200);
        echo json_encode(['status'=>'no_entry']);
        exit;
    }

    foreach ($json['entry'] as $entry) {
        $changes = $entry['changes'] ?? [];
        foreach ($changes as $change) {

            $value = $change['value'] ?? null;
            if (!$value) continue;

            $messages = $value['messages'] ?? [];
            if (empty($messages)) {
                dbg($rawLog, "Change without messages: " . json_encode(array_keys($value)));
                continue;
            }

            $contacts = $value['contacts'] ?? [];

            foreach ($messages as $message) {

                // Determine sender
                $from = $message['from'] ?? ($contacts[0]['wa_id'] ?? null);
                if (!$from) {
                    dbg($dbErrLog, "Could not determine sender: " . json_encode($message));
                    continue;
                }
                $from = normalize_phone($from);

                // Contact name
                $contact_name = $contacts[0]['profile']['name'] ?? 'Unknown';

                // Timestamp
                $ts = isset($message['timestamp']) ? (int)$message['timestamp'] : time();
                $dt = new DateTime("@$ts");
                $dt->setTimezone(new DateTimeZone('Asia/Kolkata'));
                $timestamp = $dt->format("Y-m-d H:i:s");

                // REFERRAL extraction — NEW  
                $referral = $message['referral'] ?? null;
                $ref_image_url = $referral['image_url'] ?? null;
                // END REFERRAL

                // Thread lookup
                $from_for_query = mysqli_real_escape_string($conn, $from);
                $selectSql = "SELECT thread_id FROM whatsapp_threads 
                              WHERE REPLACE(contact_number, '+', '') LIKE '%$from_for_query' 
                              LIMIT 1";
                $q = mysqli_query($conn, $selectSql);

                $existing_thread_found = ($q && mysqli_num_rows($q) > 0);

                if ($existing_thread_found) {
                    $row = mysqli_fetch_assoc($q);
                    $thread_id = (int)$row['thread_id'];
                } else {
                    // NEW THREAD CREATION (unchanged)
                    $initialText = ($message['type'] ?? '') === 'text'
                        ? ($message['text']['body'] ?? '')
                        : '';
					$thread_id = insert_whatsapp_thread($conn, $contact_name, $from, $initialText, $timestamp);
                    if (!$thread_id) continue;
                }

                // NEW — Insert referral image ONLY if new thread AND image exists
                if (!$existing_thread_found && !empty($ref_image_url)) {

                    $systemNote = ""
                                . $ref_image_url;

                    insert_whatsapp_chat(
                        $conn,
                        $thread_id,
                        $systemNote,
                        'contact',
                        $timestamp,
                        1,
                        'referral',
                        null,
                        null
                    );

                    // Set last message to this note
                    run_query(
                        $conn,
                        "UPDATE whatsapp_threads 
                         SET last_message='" . mysqli_real_escape_string($conn, $systemNote) . "', 
                             last_updated='" . mysqli_real_escape_string($conn, $timestamp) . "'
                         WHERE thread_id='$thread_id'",
                        'update thread adnote'
                    );
                }
                // END REFERRAL INSERTION

                // -------------------------
                // NORMAL MESSAGE PROCESSING
                // -------------------------

                $insert_message_text = '';
                $insert_type = 'text';
                $insert_media_url = null;
                $insert_media_id = null;

                $msgType = $message['type'] ?? 'text';

                if ($msgType === 'text') {
                    $insert_message_text = $message['text']['body'] ?? '';
                    $insert_type = 'text';

                    run_query($conn,
                        "UPDATE whatsapp_threads 
                         SET last_message='" . mysqli_real_escape_string($conn, $insert_message_text) . "',
                             last_updated='" . mysqli_real_escape_string($conn, $timestamp) . "'
                         WHERE thread_id='$thread_id'",
                        'update thread text'
                    );
                }
                elseif (in_array($msgType, ['image','document','audio','video'])) {
                    $insert_type = $msgType;
                    $media = $message[$msgType] ?? [];
                    $media_id = $media['id'] ?? null;
                    $insert_media_id = $media_id;

                    if ($media_id) {
                        // Fetch metadata
                        $metaUrl = "https://graph.facebook.com/v20.0/{$media_id}";
                        $ch = curl_init($metaUrl);
                        curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer $META_BEARER_TOKEN"]);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        $metaResp = curl_exec($ch);
                        $metaData = json_decode($metaResp, true);
                        curl_close($ch);

                        $downloadUrl = $metaData['url'] ?? null;

                        if ($downloadUrl) {
                            $ch = curl_init($downloadUrl);
                            curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer $META_BEARER_TOKEN"]);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                            $fileData = curl_exec($ch);
                            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                            curl_close($ch);

                            if ($fileData && $httpCode >= 200) {
                                // Save file
                                $mime = $media['mime_type'] ?? null;
                                $ext = null;
                                if ($mime) {
                                    $parts = explode('/', $mime);
                                    $ext = preg_replace('/[^a-z0-9]/i','', end($parts));
                                }
                                $fileName = 'wa_' . uniqid() . ($ext ? ".$ext" : '');
                                $uploadDir = __DIR__ . "/uploads/whatsapp/";
                                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                                file_put_contents($uploadDir . $fileName, $fileData);
                                $insert_media_url = "ajax/uploads/whatsapp/" . $fileName;
                            }
                        }
                    }

                    $insert_message_text = $media['caption'] ?? ($media['filename'] ?? "$msgType received");

                    run_query($conn,
                        "UPDATE whatsapp_threads 
                         SET last_message='" . mysqli_real_escape_string($conn, $insert_message_text) . "',
                             last_updated='" . mysqli_real_escape_string($conn, $timestamp) . "'
                         WHERE thread_id='$thread_id'",
                        'update thread media'
                    );
                }
                elseif ($msgType === 'interactive') {
                    $interactive = $message['interactive'] ?? [];
                    $replyText = $interactive['button_reply']['title'] 
                                 ?? $interactive['list_reply']['title'] 
                                 ?? json_encode($interactive);

                    $insert_type = 'interactive';
                    $insert_message_text = $replyText;

                    run_query($conn,
                        "UPDATE whatsapp_threads 
                         SET last_message='" . mysqli_real_escape_string($conn, $insert_message_text) . "',
                             last_updated='" . mysqli_real_escape_string($conn, $timestamp) . "'
                         WHERE thread_id='$thread_id'",
                        'update thread interactive'
                    );
                }
                elseif ($msgType === 'sticker') {
                    $insert_type = 'sticker';
                    $insert_message_text = 'Sticker received';
                    $insert_media_id = $message['sticker']['id'] ?? null;

                    run_query($conn,
                        "UPDATE whatsapp_threads SET last_message='[sticker]', last_updated='" . mysqli_real_escape_string($conn, $timestamp) . "'

                         WHERE thread_id='$thread_id'",
                        'update thread sticker'
                    );
                }
                elseif ($msgType === 'location') {
                    $loc = $message['location'] ?? [];
                    $insert_type = 'location';
                    $insert_message_text = 'Location: ' . ($loc['latitude'] ?? '') . ',' . ($loc['longitude'] ?? '');

                    run_query($conn,
                        "UPDATE whatsapp_threads SET last_message='[location]', last_updated='" . mysqli_real_escape_string($conn, $timestamp) . "'
                         WHERE thread_id='$thread_id'",
                        'update thread location'
                    );
                }
                else {
                    $insert_message_text = json_encode($message);
                    $insert_type = $msgType;
                    run_query($conn,
                        "UPDATE whatsapp_threads SET last_message='[non-text message]', last_updated='" . mysqli_real_escape_string($conn, $timestamp) . "'
                         WHERE thread_id='$thread_id'",
                        'update thread fallback'
                    );
                }

                // INSERT ACTUAL MESSAGE
                insert_whatsapp_chat(
                    $conn,
                    $thread_id,
                    $insert_message_text,
                    'contact',
                    $timestamp,
                    0,
                    $insert_type,
                    $insert_media_url,
                    $insert_media_id
                );

            } // messages loop
        } // change loop
    } // entry loop

    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode(["status" => "received"]);
    exit;
}

http_response_code(405);
echo 'Method Not Allowed';
exit;

?>
