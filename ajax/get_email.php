<?php
include('../inc/lib.php');
$ttl = new TTL_Library();
$requestData = $_GET['id'];

if ($ttl->check_user() == false) {
    echo json_encode(["status" => "error", "message" => "User not authenticated."]);
    exit;
}

$email = $ttl->get_email_details($requestData); // Assuming this function fetches the email by ID

if ($email) {
    echo json_encode(["status" => "success", "email" => $email]);
} else {
    echo json_encode(["status" => "error", "message" => "Email not found."]);
}
?>
