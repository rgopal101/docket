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

$sql = "SELECT * FROM `tbl_menu`  where `idm`!='0'";
if(!empty($requestData['idm'])){  $sql.=" and `idm` ='".$requestData['idm']."'"; }
$query=mysqli_query($ttl->conn(),$sql);
$totalData = mysqli_num_rows($query);
$totalFiltered = $totalData;  
$sql = "SELECT *,(SELECT name FROM `tbl_menu` as t1 where `t1`.`id`=`tbl_menu`.`idm`)pmenu,(SELECT CONCAT(`firstname`,' ',`lastname`) FROM `tbl_user` where `tbl_user`.`id`=`tbl_menu`.`added_by`)admin FROM `tbl_menu`  where `idm`!='0'";
if(!empty($requestData['idm'])){  $sql.=" and `idm` ='".$requestData['idm']."'"; }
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
	$nestedData[] =$row['name'];  
	$nestedData[] =$row['pmenu'];   
	$nestedData[] =$row['link']; 
	$nestedData[] =$row['icon'];  
	$nestedData[] =$row['ord']; 
	$nestedData[] =$row['admin'];  
	$action='<div class="dropdown d-inline-block">';
	$action.='<button class="btn btn-soft-secondary btn-sm dropdown" type="button" data-bs-toggle="dropdown" aria-expanded="false">';
	$action.='<i class="ri-more-fill align-middle"></i></button>';
	$action.='<ul class="dropdown-menu dropdown-menu-end">';
	// $action.='<li><a href="#!" class="dropdown-item"><i class="ri-eye-fill align-bottom me-2 text-muted"></i> View</a></li>';
	$action.='<li><a class="dropdown-item edit-item-btn" href="secondary_menu.php?id='.base64_encode($row['id']).'"><i class="ri-pencil-fill align-bottom me-2 text-muted"></i> Edit</a></li>';
	$action.='<li><a class="dropdown-item remove-item-btn" value="'.base64_encode($row['id']).'" href="#" onclick="Del(this)"><i class="ri-delete-bin-fill align-bottom me-2 text-muted"></i> Delete</a></li>';
	$action.='</ul></div>'; 
	$nestedData[] =$action;	 
	$data[] = $nestedData; 
}
$json_data=array("draw"=> intval( $requestData['draw'] ),"recordsTotal"=> intval( $totalData ),"recordsFiltered" => intval( $totalFiltered ),"data"=> $data);
echo json_encode($json_data); 

?>

