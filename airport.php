<?php include('inc/lib.php'); $ttl = new TTL_Library();

$connect=$ttl->conn();   
mysqli_set_charset($connect, "utf8");
$request = mysqli_real_escape_string($connect, $_POST["query"]);
  $query = "SELECT * FROM tbl_airport WHERE code LIKE '%".$request."%' or cityName LIKE '%".$request."%' order by code, name";

$result = mysqli_query($connect, $query);

$data = array();

if(mysqli_num_rows($result) > 0)
{
 while($row = mysqli_fetch_assoc($result))
 {
  $data[] = $row['code']." - ".$row['cityName'].", ".$row['name'];  
 }
 echo json_encode($data);
}
?>