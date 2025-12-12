<?php include('../inc/lib.php'); $ttl = new TTL_Library();
$requestData= $_REQUEST;
$columns = array(  
	0 =>'id', 
	1 =>'name_6', 
	2 =>'country', 
	3 =>'phone',  
);

$sql = "SELECT * FROM `tbl_checklist`  where  `del`='0'"; 
$query=mysqli_query($ttl->conn(),$sql);
$totalData = mysqli_num_rows($query);
$totalFiltered = $totalData;  
$sql = "SELECT *,(SELECT CONCAT(`firstname`,' ',`lastname`) FROM `tbl_user` where `tbl_user`.`id`=`tbl_checklist`.`added_by`)admin FROM `tbl_checklist`  where `del`='0'";
 
if( !empty($requestData['search']['value']) )
 {   
	    $sql.=" AND ( ";
		$sql.="`id`  LIKE '%".$requestData['search']['value']."%'";
		$sql.=" or `checklist_for`  LIKE '%".$requestData['search']['value']."%'"; 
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
	$nestedData[] =$row['checklist_for'];    
	$nestedData[] =$row['admin'];  
	$nestedData[] =$row['added_on'];  
	$action='<div class="hstack gap-1 flex-wrap" style="width:80px">';
	$action.='<a href="edit_checklist.php?id='.base64_encode($row['id']).'"class="btn btn-sm btn-primary p-1 pt-0 pb-0" title="View/Edit"><i class="ri-pencil-fill"></i></a>';
	$action.='<a href="checklist_pdf.php?id='.base64_encode($row['id']).'"class="btn btn-sm btn-warning p-1 pt-0 pb-0" title="Download PDF"><i class="ri-file-pdf-2-line"></i></a>';
	if($ttl->check_admin()==true)
	{    
		$action.='<a onclick="Del('.$row['id'].')" class="btn btn-sm btn-danger p-1 pt-0 pb-0"><i class="ri-delete-bin-fill"></i></a>';
	}
	 
	$action.='</div>';
 
	$nestedData[] =$action;
	$data[] = $nestedData; 
}
$json_data=array("draw"=> intval( $requestData['draw'] ),"recordsTotal"=> intval( $totalData ),"recordsFiltered" => intval( $totalFiltered ),"data"=> $data);
echo json_encode($json_data); 

?>

