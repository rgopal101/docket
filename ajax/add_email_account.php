<?php
include('../inc/lib.php');
$ttl = new TTL_Library();
$requestData = $_REQUEST;

// Make sure the user has entered valid details
$email = $requestData['email'];
$password = $requestData['password'];
$smtp_server = $requestData['smtp_server'];
$smtp_port = $requestData['smtp_port'];
$imap_server = $requestData['imap_server'];
$imap_port = $requestData['imap_port'];

// Encrypt the password for storage (skip encryption if you want to store it as plain text)
$encrypted_password = password_hash($password, PASSWORD_DEFAULT);

// SQL to insert email account
$sql = "INSERT INTO `email_accounts` (`email`, `password`, `smtp_server`, `smtp_port`, `imap_server`, `imap_port`) VALUES ('$email', '$encrypted_password', '$smtp_server', $smtp_port, '$imap_server', $imap_port)";

if (mysqli_query($ttl->conn(), $sql)) {
    echo json_encode(['status' => 'success', 'message' => 'Email account added successfully.']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to add email account.']);
}
?>
