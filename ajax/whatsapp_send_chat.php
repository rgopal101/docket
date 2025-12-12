<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

require_once $_SERVER['DOCUMENT_ROOT'] . '/inc/lib.php';
$ttl = new TTL_Library();
if ($ttl->check_user() == false) {
    echo json_encode(["status" => "error", "message" => "Not authenticated"]);
    exit;
}

$conn = $ttl->conn();
$requestData = $_POST;

// Common WA credentials (replace with your real values)
$token           = "EAAQEVTqf2rkBP6KYTY89KLdf6eARU3kKh3JAbDWfZCsAD3fezHlgeWa0xSCa45If40I8vkLEZAITrv4orGZB8Os9Yf1mcP9F0sSMycPWW9sHgf66doSuxbbHSN0ZC9hHEQxMxqeoFF7dYzGKdxfxG1aqgSENlyJ3YmYGcpPyspjTdQjwyRaIMjZAp0bGmf6S1bQZDZD"; // TODO: replace
$phone_number_id = "780460705159560"; // TODO: replace
$wa_url          = "https://graph.facebook.com/v20.0/$phone_number_id/messages";

/**
 * Helper: get contact number & name from thread
 */
function getThreadContact($conn, $thread_id) {
    $thread_id = (int)$thread_id;
    $q = mysqli_query(
        $conn,
        "SELECT 
            contact_number,
            CASE 
                WHEN contact_name IS NOT NULL AND contact_name <> '' 
                    THEN contact_name 
                ELSE contact_number 
            END AS contact_name
         FROM whatsapp_threads 
         WHERE thread_id = '$thread_id'
         LIMIT 1"
    );
    if ($q && $row = mysqli_fetch_assoc($q)) {
        return [
            'number' => $row['contact_number'] ?? '',
            'name'   => $row['contact_name']   ?? ''
        ];
    }
    return ['number' => '', 'name' => ''];
}

/**
 * Helper: send a POST request to WA API
 */
function sendWhatsAppRequest($url, $token, $payload) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $token",
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [$httpcode, $response];
}

/* ============================================================
 * 1) Normal TEXT message (inside 24h window)
 * ============================================================ */
if (!empty($requestData['thread_id']) && !empty($requestData['message'])) {
    $thread_id  = (int)$requestData['thread_id'];
    $msg_raw    = $requestData['message'];
    $msg        = mysqli_real_escape_string($conn, $msg_raw);
    $created_at = date("Y-m-d H:i:s");

    // Get recipient
    $contact = getThreadContact($conn, $thread_id);
    $to_number = $contact['number'];

    if (empty($to_number)) {
        echo json_encode([
            "status"  => "error",
            "message" => "Recipient number not found for this thread."
        ]);
        exit;
    }

    // Save in DB
    mysqli_query(
        $conn,
        "INSERT INTO whatsapp_chats (thread_id, message, sender, sent_at, is_read, type)
         VALUES ('$thread_id', '$msg', 'agent', '$created_at', '1', 'text')"
    );

    // Update thread last message
    mysqli_query(
        $conn,
        "UPDATE whatsapp_threads 
         SET last_message = '$msg', last_updated = '$created_at'
         WHERE thread_id = '$thread_id'"
    );

    // Send via WhatsApp Cloud API
    $payload = [
        "messaging_product" => "whatsapp",
        "to"                => $to_number,
        "type"              => "text",
        "text"              => ["body" => $msg_raw]
    ];

    list($httpcode, $response) = sendWhatsAppRequest($wa_url, $token, $payload);

    // Log response
    file_put_contents(
        "wa_log.txt",
        date("Y-m-d H:i:s") . " | TEXT | To: $to_number | Thread: $thread_id | Msg: $msg_raw | Resp: $response\n",
        FILE_APPEND
    );

    if ($httpcode >= 200 && $httpcode < 300) {
        echo json_encode(["status" => "success", "message" => "Message sent successfully."]);
    } else {
        // Try to decode WA error for better message
        $msg_out = "Failed to send message.";
        $decoded = json_decode($response, true);
        if (isset($decoded['error']['message'])) {
            $msg_out .= " " . $decoded['error']['message'];
        }
        echo json_encode([
            "status"   => "error",
            "message"  => $msg_out,
            "response" => $response
        ]);
    }
    exit;
}

/* ============================================================
 * 2) TEMPLATE message (used when 24h window expired)
 * ============================================================ */
if (!empty($requestData['thread_id']) && !empty($requestData['template_name'])) {
    $thread_id     = (int)$requestData['thread_id'];
    $template_name = preg_replace('/[^a-zA-Z0-9_\-]/', '', $requestData['template_name']); // basic sanitize
    $created_at    = date("Y-m-d H:i:s");

    // Get recipient details
    $contact   = getThreadContact($conn, $thread_id);
    $to_number = $contact['number'];
    $cust_name = $contact['name'] ?: "there";

    if (empty($to_number)) {
        echo json_encode([
            "status"  => "error",
            "message" => "Recipient number not found for this thread."
        ]);
        exit;
    }

    // Build template payload for "travel_reengage"
    // Body: "Hi {{1}}, we noticed that you enquired about travel plans earlier.
    //        Please reply to continue and we will be happy to assist you."
    $payload = [
        "messaging_product" => "whatsapp",
        "to"                => $to_number,
        "type"              => "template",
        "template"          => [
            "name"    => $template_name,   // "travel_reengage"
            "language"=> [ "code" => "en" ],
            "components" => [
                [
                    "type"       => "body",
                    "parameters" => [
                        [
                            "type" => "text",
                            "text" => $cust_name
                        ]
                    ]
                ]
            ]
        ]
    ];

    list($httpcode, $response) = sendWhatsAppRequest($wa_url, $token, $payload);

    // Log API response
    file_put_contents(
        "wa_log.txt",
        date("Y-m-d H:i:s") . " | TEMPLATE($template_name) | To: $to_number | Thread: $thread_id | Name: $cust_name | Resp: $response\n",
        FILE_APPEND
    );

    if ($httpcode >= 200 && $httpcode < 300) {
        // For UI, store a human-readable version as an agent message
        $displayText = "Hi, we noticed that you enquired about travel plans earlier.\n"
                     . "Please reply to continue and we will be happy to assist you.";

        $msg_esc = mysqli_real_escape_string($conn, $displayText);

        mysqli_query(
            $conn,
            "INSERT INTO whatsapp_chats (thread_id, message, sender, sent_at, is_read, type)
             VALUES ('$thread_id', '$msg_esc', 'agent', '$created_at', '1', 'template')"
        );

        mysqli_query(
            $conn,
            "UPDATE whatsapp_threads 
             SET last_message = '$msg_esc', last_updated = '$created_at'
             WHERE thread_id = '$thread_id'"
        );

        echo json_encode([
            "status"  => "success",
            "message" => "Template sent successfully."
        ]);
    } else {
        $msg_out = "Failed to send template.";
        $decoded = json_decode($response, true);
        if (isset($decoded['error']['message'])) {
            $msg_out .= " " . $decoded['error']['message'];
        }

        echo json_encode([
            "status"   => "error",
            "message"  => $msg_out,
            "response" => $response
        ]);
    }

    exit;
}

/* ============================================================
 * 3) Update CRM fields (status / assignment)
 *    IMPORTANT: do NOT change last_updated here.
 *    Because column likely has ON UPDATE CURRENT_TIMESTAMP,
 *    we explicitly freeze last_updated by setting it to itself.
 * ============================================================ */
if (!empty($requestData['thread_id'])) {
    $thread_id = (int)$requestData['thread_id'];
    $updated   = false;

    if (isset($requestData['crmStatus'])) {
        $status = mysqli_real_escape_string($conn, $requestData['crmStatus']);
        mysqli_query(
            $conn,
            "UPDATE whatsapp_threads 
             SET status = '$status',
                 last_updated = last_updated
             WHERE thread_id = '$thread_id'"
        );
        $updated = true;
    }

    if (isset($requestData['assignAgent'])) {
        $agent = mysqli_real_escape_string($conn, $requestData['assignAgent']);
        mysqli_query(
            $conn,
            "UPDATE whatsapp_threads 
             SET assigned_to = '$agent',
                 last_updated = last_updated
             WHERE thread_id = '$thread_id'"
        );
        $updated = true;
    }

    if ($updated) {
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error", "message" => "No fields updated."]);
    }
    exit;
}


// Fallback: nothing matched
echo json_encode(["status" => "error", "message" => "Invalid request"]);
exit;
