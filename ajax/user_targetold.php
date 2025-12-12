<?php include('../inc/lib.php'); $ttl = new TTL_Library();
$requestData= $_REQUEST;
$columns = array(  
	0 =>'target_upto', 
	1 =>'name', 
	2 =>'email', 
	3 =>'phone',  
	4 =>'id',  
	5 =>'id'  
);

$sql = "SELECT * FROM `tbl_target`  where `del`='0'";  
if(!empty($requestData['user_id'])){  $sql.=" and `user_id` ='".$requestData['user_id']."'"; } 

$query=mysqli_query($ttl->conn(),$sql);
$totalData = mysqli_num_rows($query);
$totalFiltered = $totalData;  
$sql = "SELECT *,(SELECT CONCAT(`firstname`,' ',`lastname`) from tbl_user as t1 WHERE t1.id=tbl_target.user_id)user,(SELECT CONCAT(`firstname`,' ',`lastname`)  from tbl_user as t1 WHERE t1.id=tbl_target.added_by)admin  FROM `tbl_target`  where `del`='0'";
if(!empty($requestData['date_from'])){  $sql.=" and `target_from`>='".$requestData['date_from']." 00:00:00'"; }
if(!empty($requestData['date_upto'])){  $sql.=" and `target_upto`<='".$requestData['date_upto']." 23:59:59'"; }  
if(!empty($requestData['user_id'])){  $sql.=" and `user_id` ='".$requestData['user_id']."'"; } 
if( !empty($requestData['search']['value']) )
 {   
	    $sql.=" AND ( ";
		$sql.="`id`  LIKE '%".$requestData['search']['value']."%'";
		$sql.=" or `name`  LIKE '%".$requestData['search']['value']."%'";
		$sql.=" or `phone`  LIKE '%".$requestData['search']['value']."%'";
		$sql.=" or `email`  LIKE '%".$requestData['search']['value']."%'"; 
		$sql.=")"; 
}

$query=mysqli_query($ttl->conn(),$sql);
$totalFiltered = mysqli_num_rows($query);  
$sql.=" ORDER BY ". $columns[$requestData['order'][0]['column']]."   ".$requestData['order'][0]['dir']."  LIMIT ".$requestData['start']." ,".$requestData['length']."   ";
$query=mysqli_query($ttl->conn(),$sql); 
$data = array();
while( $row=mysqli_fetch_array($query) )
 {         			  
	$nestedData=array();  
	$nestedData[] =$row['id']; 
	$nestedData[] =$row['target']; 
	$nestedData[] =substr($row['target_from'],0,10); 
	$nestedData[] =substr($row['target_upto'],0,10); 
	$nestedData[] =$row['achieve_target']; 
	$nestedData[] =$row['admin']; 
	$nestedData[] =substr($row['added_on'],0,10);  
	$action='<div class="hstack gap-1 flex-wrap" style="width:60px">'; 
	$action.='<a href="edit_user.php?uf=3&id='.base64_encode($row['user_id']).'&tid='.base64_encode($row['id']).'" class="btn btn-sm btn-success p-1 pt-0 pb-0"><i class="ri-pencil-fill"></i></a>';
	$action.='<a onclick="Del('.$row['id'].')" href="#" class="btn btn-sm btn-danger p-1 pt-0 pb-0"><i class="ri-delete-bin-fill"></i></a>';
	$action.='</div>'; 
	$nestedData[] =$action;	  
	$data[] = $nestedData; 
}
$json_data=array("draw"=> intval( $requestData['draw'] ),"recordsTotal"=> intval( $totalData ),"recordsFiltered" => intval( $totalFiltered ),"data"=> $data);
echo json_encode($json_data); 

?>

