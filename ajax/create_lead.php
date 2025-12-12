<?php
require_once('../inc/lib.php');
$ttl = new TTL_Library();
$conn = $ttl->conn();
$name = $_POST['name'];
$phone = $_POST['phone'];
$email = $_POST['email'];
$travel_type = $_POST['travel_type'];
$destination = $_POST['destination'];
$agent = $_POST['assigned_agent'];
$remarks = $_POST['remarks'];

$sql = "INSERT INTO manual_leads (name, phone, email, travel_type, destination, assigned_agent, remarks, created_at)
VALUES ('$name','$phone','$email','$travel_type','$destination','$agent','$remarks',NOW())";

if(mysqli_query($conn, $sql)){
    echo json_encode(["success"=>true,"message"=>"Lead added successfully."]);
} else {
    echo json_encode(["success"=>false,"message"=>"Failed to save lead."]);
}
?>
