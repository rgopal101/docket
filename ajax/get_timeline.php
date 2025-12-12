<?php
require_once('../inc/lib.php');
$ttl = new TTL_Library();
$conn = $ttl->conn();
$id = intval($_GET['id']);
$q = mysqli_query($conn, "SELECT * FROM lead_timeline WHERE lead_id=$id ORDER BY date DESC");
$data = [];
while($r = mysqli_fetch_assoc($q)){
    $data[] = $r;
}
echo json_encode(["success"=>true,"data"=>$data]);
?>
