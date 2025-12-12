<?php
require_once('../inc/lib.php');
$ttl = new TTL_Library();
$conn = $ttl->conn();
$id = intval($_POST['id']);
$note = mysqli_real_escape_string($conn, $_POST['note']);
mysqli_query($conn, "INSERT INTO lead_timeline (lead_id, note, date) VALUES ($id, '$note', NOW())");
echo json_encode(["success"=>true,"message"=>"Follow-up added successfully."]);
?>
