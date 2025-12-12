<?php
include('../inc/lib.php');
$ttl = new TTL_Library();
$requestData = $_REQUEST;

// Ensure that the email ID is passed in the request
if (!isset($requestData['email_id'])) {
    die(json_encode(['status' => 'error', 'message' => 'Email ID not provided.']));
}

$email_id = $requestData['email_id'];

// Email account details
$email_account = "contact@khaitanunited.in"; // Replace with dynamic email if needed

// Check database connection
$conn = $ttl->conn();
if (!$conn) {
    die(json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . mysqli_connect_error()]));
}

// Fetch email account details
$sql = "SELECT * FROM `email_accounts` WHERE `email` = '$email_account'";
$result = mysqli_query($conn, $sql);

if (!$result) {
    die(json_encode(['status' => 'error', 'message' => 'Query failed: ' . mysqli_error($conn)]));
}

$email_account = mysqli_fetch_assoc($result);
if (!$email_account) {
    die(json_encode(['status' => 'error', 'message' => 'Email account not found.']));
}

// IMAP server connection details
$imap_server = $email_account['imap_server'];
$imap_port = $email_account['imap_port'];
$user = $email_account['email'];
$password = $email_account['password'];

// Connect to the IMAP server
$mailbox = "{" . $imap_server . ":" . $imap_port . "/imap/ssl}INBOX";
$inbox = imap_open($mailbox, $user, $password);

if (!$inbox) {
    die(json_encode(['status' => 'error', 'message' => 'Failed to connect to email server: ' . imap_last_error()]));
}

// Fetch the full email details
$overview = imap_fetch_overview($inbox, $email_id, 0);
$structure = imap_fetchstructure($inbox, $email_id);
$body = imap_fetchbody($inbox, $email_id, 1);

// Check if email has multiple parts (attachments, html, etc.)
if (isset($structure->parts) && count($structure->parts)) {
    $body = ''; // Clear the existing body
    foreach ($structure->parts as $part_num => $part) {
        if ($part->subtype == 'PLAIN' || $part->subtype == 'HTML') {
            $body = imap_fetchbody($inbox, $email_id, $part_num + 1);
            break;
        }
    }
}

// Prepare the email data to return
$email_thread = [
    'subject' => $overview[0]->subject,
    'from' => $overview[0]->from,
    'date' => $overview[0]->date,
    'body' => $body,
];

// Return the email thread data
echo json_encode(['status' => 'success', 'email_thread' => $email_thread]);

imap_close($inbox);
?>
