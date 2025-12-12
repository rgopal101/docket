<?php
include('../inc/lib.php');
$ttl = new TTL_Library();
$requestData = $_REQUEST;

// Email account details
$email_id = "contact@khaitanunited.in"; // Replace with dynamic email if needed

// Check database connection
$conn = $ttl->conn();
if (!$conn) {
    die(json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . mysqli_connect_error()]));
}

// Fetch email account details
$sql = "SELECT * FROM `email_accounts` WHERE `email` = '$email_id'";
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

// Fetch emails
$emails = imap_search($inbox, 'ALL'); // Modify this search query if needed
$email_data = [];

if ($emails) {
    rsort($emails); // Sort emails in reverse order (newest first)
    foreach ($emails as $email_num) {
        $overview = imap_fetch_overview($inbox, $email_num, 0);
        $email_data[] = [
            'id' => $email_num, // Use the email ID for fetching details later
            'subject' => $overview[0]->subject,
            'from' => $overview[0]->from,
            'date' => $overview[0]->date,
        ];
    }

    echo json_encode(['status' => 'success', 'emails' => $email_data]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'No emails found.']);
}

imap_close($inbox);
?>
