<?php
require_once('../inc/lib.php');
$ttl = new TTL_Library();
$conn = $ttl->conn();
$travel_type = $_GET['travel_type'] ?? '';
$destination = $_GET['destination'] ?? '';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$agent = $_GET['agent'] ?? '';

$query = "SELECT * FROM manual_leads WHERE 1=1";
if($travel_type) $query .= " AND travel_type='$travel_type'";
if($destination) $query .= " AND destination LIKE '%$destination%'";
if($agent) $query .= " AND assigned_agent='$agent'";
if($from && $to) $query .= " AND DATE(created_at) BETWEEN '$from' AND '$to'";

$result = mysqli_query($conn, $query);
$data = [];
while($r = mysqli_fetch_assoc($result)){
    $data[] = $r;
}
echo json_encode(["data"=>$data]);
?>
