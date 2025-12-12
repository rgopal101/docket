<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

require_once $_SERVER['DOCUMENT_ROOT'] . '/inc/lib.php';
$ttl = new TTL_Library();
if ($ttl->check_user() == false) { echo json_encode(["status"=>"error","message"=>"Unauthorized"]); exit; }

$conn = $ttl->conn();
$requestData = $_POST;

// Basic validation
if (empty($_FILES['file']) || empty($requestData['thread_id'])) {
    echo json_encode(["status"=>"error","message"=>"Missing file or thread_id"]);
    exit;
}

$thread_id = intval($requestData['thread_id']);

// Get recipient number from whatsapp_threads
$q = mysqli_query($conn, "SELECT contact_number FROM whatsapp_threads WHERE thread_id='$thread_id' LIMIT 1");
$row = mysqli_fetch_assoc($q);
$to_number = $row['contact_number'] ?? '';
if (empty($to_number)) {
    echo json_encode(["status"=>"error","message"=>"Recipient number not found for this thread."]);
    exit;
}

// Config: replace with your token and phone_number_id or read from config file.
$token = "EAAQEVTqf2rkBP6KYTY89KLdf6eARU3kKh3JAbDWfZCsAD3fezHlgeWa0xSCa45If40I8vkLEZAITrv4orGZB8Os9Yf1mcP9F0sSMycPWW9sHgf66doSuxbbHSN0ZC9hHEQxMxqeoFF7dYzGKdxfxG1aqgSENlyJ3YmYGcpPyspjTdQjwyRaIMjZAp0bGmf6S1bQZDZD"; // replace
$phone_number_id = "780460705159560"; // replace

// File metadata
$file = $_FILES['file'];
$origName = basename($file['name']);
$tmpPath = $file['tmp_name'];
$mime = $file['type'];
$size = $file['size'];

// Accept size / mime limits
$maxFileSize = 20 * 1024 * 1024; // 20 MB
$allowedMimes = [
    'image/jpeg','image/jpg','image/png','image/gif',
    'application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'video/mp4','audio/mpeg','audio/ogg'
];

if ($size > $maxFileSize) {
    echo json_encode(["status"=>"error","message"=>"File too large"]);
    exit;
}
if (!in_array($mime, $allowedMimes)) {
    echo json_encode(["status"=>"error","message"=>"Disallowed file type: $mime"]);
    exit;
}

/* ---------------------------
   Step 0: Save file locally
   --------------------------- */
$uploadDir = $_SERVER['DOCUMENT_ROOT'] . "/uploads/whatsapp/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}
$newFileName = time() . "_" . preg_replace("/[^a-zA-Z0-9_\.-]/", "_", $origName);
$localPath = $uploadDir . $newFileName;
$localUrl  = "/uploads/whatsapp/" . $newFileName;

if (!move_uploaded_file($tmpPath, $localPath)) {
    echo json_encode(["status"=>"error","message"=>"Failed to save file locally"]);
    exit;
}

/* ---------------------------
   Step 1: Upload to WhatsApp
   --------------------------- */
$uploadUrl = "https://graph.facebook.com/v20.0/{$phone_number_id}/media";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $uploadUrl);
curl_setopt($ch, CURLOPT_POST, 1);

$cfile = new CURLFile($localPath, $mime, $origName);
$postFields = [
    'file' => $cfile,
    'messaging_product' => 'whatsapp'
];
curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer $token"
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$uploadResp = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

file_put_contents(__DIR__ . "/wa_media_upload.log", date("Y-m-d H:i:s") . " uploadResp:$uploadResp\n", FILE_APPEND);

$uploadData = json_decode($uploadResp, true);
$media_id = $uploadData['id'] ?? null;

if (!$media_id) {
    echo json_encode(["status"=>"error","message"=>"Media upload failed", "response"=>$uploadData]);
    exit;
}

/* ---------------------------
   Step 2: Send message using media_id
   --------------------------- */
$w_type = 'document';
if (strpos($mime, 'image/') === 0) $w_type = 'image';
elseif (strpos($mime, 'video/') === 0) $w_type = 'video';
elseif (strpos($mime, 'audio/') === 0) $w_type = 'audio';

$sendUrl = "https://graph.facebook.com/v20.0/{$phone_number_id}/messages";

$payload = [
    "messaging_product" => "whatsapp",
    "to" => $to_number,
    "type" => $w_type,
];

switch ($w_type) {
    case 'image':
        $payload['image'] = ["id" => $media_id, "caption" => $origName];
        break;
    case 'video':
        $payload['video'] = ["id" => $media_id, "caption" => $origName];
        break;
    case 'audio':
        $payload['audio'] = ["id" => $media_id];
        break;
    default:
        $payload['document'] = ["id" => $media_id, "filename" => $origName];
        break;
}

$ch = curl_init($sendUrl);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer $token",
    "Content-Type: application/json"
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$sendResp = curl_exec($ch);
$sendHttp = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

file_put_contents(__DIR__ . "/wa_media_send.log", date("Y-m-d H:i:s") . " sendResp:$sendResp\n", FILE_APPEND);

if ($sendHttp != 200 && $sendHttp != 201) {
    echo json_encode(["status"=>"error","message"=>"Send failed", "response"=>$sendResp]);
    exit;
}

/* ---------------------------
   Step 3: Save to DB
   --------------------------- */
$created_at = date("Y-m-d H:i:s");
$escapedName = mysqli_real_escape_string($conn, $origName);
$escapedMediaId = mysqli_real_escape_string($conn, $media_id);
$escapedUrl = mysqli_real_escape_string($conn, $localUrl);

mysqli_query($conn, "INSERT INTO whatsapp_chats (thread_id, message, sender, sent_at, is_read, `type`, media_id, media_url) 
    VALUES ('$thread_id', '$escapedName', 'agent', '$created_at', '1', '".mysqli_real_escape_string($conn,$w_type)."', '$escapedMediaId', '$escapedUrl')");

echo json_encode([
    "status"=>"success", 
    "message"=>"Media sent", 
    "media_id"=>$media_id, 
    "local_url"=>$localUrl, 
    "send_response"=>json_decode($sendResp, true)
]);
exit;
