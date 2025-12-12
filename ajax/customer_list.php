<?php include('../inc/lib.php'); $ttl = new TTL_Library();
$requestData= $_REQUEST;
$columns = array(   
	0 =>'id', 
	1 =>'name', 
	2 =>'email', 
	3 =>'phone',  
	4 =>'id',  
	5 =>'id'  
);

$sql = "SELECT * FROM `tbl_user`  where `user_type`='1' and `del`='0' and `status`='0'"; 
$query=mysqli_query($ttl->conn(),$sql);
$totalData = mysqli_num_rows($query);
$totalFiltered = $totalData;  
$sql = "SELECT *,CONCAT(`firstname`,' ',`lastname`)fullname,(SELECT CONCAT(`firstname`,' ',`lastname`) from tbl_user as t1 WHERE t1.id=tbl_user.added_by)admin  FROM `tbl_user`  where `user_type`='1' and  `del`='0' and `status`='0'";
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
	$nestedData[] =$row['firstname'];
	$nestedData[] =$row['lastname'];  
	$nestedData[] =$row['email']; 
	$nestedData[] =$row['email2']; 
	$nestedData[] =$row['phone']; 
	$nestedData[] =$row['phone2'];     
	$nestedData[] =$row['admin']; 
	$nestedData[] =$row['created_on']; 
	
	$action='<div class="hstack gap-1 flex-wrap" style="width:80px">';
	$action.='<a href="view_customer.php?id='.base64_encode($row['id']).'"class="btn btn-sm btn-primary p-1 pt-0 pb-0"><i class="ri-eye-fill"></i></a>';
	$action.='<a href="edit_customer.php?id='.base64_encode($row['id']).'" class="btn btn-sm btn-success p-1 pt-0 pb-0"><i class="ri-pencil-fill"></i></a>';
	$action.='<a href="#" onclick="Del('.$row['id'].')" class="btn btn-sm btn-danger p-1 pt-0 pb-0"><i class="ri-delete-bin-fill"></i></a>';
	$action.='</div>';
		
 
	$nestedData[] =$action;	 
	$data[] = $nestedData; 
}
$json_data=array("draw"=> intval( $requestData['draw'] ),"recordsTotal"=> intval( $totalData ),"recordsFiltered" => intval( $totalFiltered ),"data"=> $data);
echo json_encode($json_data); 

?>

