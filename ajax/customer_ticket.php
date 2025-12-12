<?php include('../inc/lib.php'); $ttl = new TTL_Library(); 
$requestData= $_REQUEST;
$columns = array(  
	0 =>'added_on', 
	1 =>'name', 
	2 =>'email', 
	3 =>'phone',  
	4 =>'id',  
	5 =>'id'  
);

$sql = "SELECT * FROM `tbl_ticket` where `del`='0' and `cust_id`='".$requestData['cust_id']."'"; 
 
$query=mysqli_query($ttl->conn(),$sql);
$totalData = mysqli_num_rows($query);
$totalFiltered = $totalData;  
$sql = "SELECT *,CONCAT(`first_name`,' ',`last_name`)user_name,(SELECT name FROM `tbl_tags` where `tbl_tags`.`id`=`tbl_ticket`.`tkt_status`)status,(SELECT CONCAT(`firstname`,' ',`lastname`) from tbl_user WHERE tbl_user.id=tbl_ticket.added_by)admin  FROM `tbl_ticket`  where `del`='0' and `cust_id`='".$requestData['cust_id']."'"; 
if( !empty($requestData['search']['value']) )
 {   
	    $sql.=" AND ( ";
		$sql.="`id`  LIKE '%".$requestData['search']['value']."%'";
		$sql.=" or `name`  LIKE '%".$requestData['search']['value']."%'";
		$sql.=" or `phone1`  LIKE '%".$requestData['search']['value']."%'";
		$sql.=" or `email`  LIKE '%".$requestData['search']['value']."%'"; 
		$sql.=")"; 
}

$query=mysqli_query($ttl->conn(),$sql);
$totalFiltered = mysqli_num_rows($query);  
$sql.=" ORDER BY ". $columns[$requestData['order'][0]['column']]." DESC  LIMIT ".$requestData['start']." ,".$requestData['length']."   ";
$query=mysqli_query($ttl->conn(),$sql); 
$data = array();
while( $row=mysqli_fetch_array($query) )
 {         			  
	$nestedData=array();  
	$nestedData[] =$row['id'];  
	$nestedData[] =$row['added_on']; 
	//$nestedData[] =$row['user_name'];  
	//$nestedData[] =$row['email']; 
	//if(!empty($row['phone1'])){ $nestedData[] =$row['phone1'];  }else{$nestedData[] =$row['phone2'];}
	$nestedData[] =$row['origin']; 
	$nestedData[] =$row['destination']; 
	$nestedData[] =substr($row['departure_date'],0,10); 
	$nestedData[] =substr($row['return_date'],0,10);  
	
	//$nestedData[] =$row['admin']; 
	
	if($row['tkt_status']=='33'){$status='<span class="badge bg-success-subtle text-success"><strong>'.$row['status'].'</strong></span>';}
	if($row['tkt_status']=='34'){$status='<span class="badge bg-warning-subtle text-warning"><strong>'.$row['status'].'</strong></span>';}
	if($row['tkt_status']=='35'){$status='<span class="badge bg-danger-subtle text-danger	"><strong>'.$row['status'].'</strong></span>';}
	if($row['tkt_status']=='36'){$status='<span class="badge bg-info-subtle text-info"><strong>'.$row['status'].'</strong></span>';}
	
	$nestedData[] =$status;  
	$action='<div class="hstack gap-1 flex-wrap" style="width:60px">';
    $action.='<a target="_blank" href="view_ticket.php?docket_id='.base64_encode($row['id']).'"class="btn btn-sm btn-primary p-1 pt-0 pb-0"><i class="ri-eye-fill"></i></a>';
    $action.='<a target="_blank" href="edit_ticket.php?docket_id='.base64_encode($row['id']).'" class="btn btn-sm btn-success p-1 pt-0 pb-0"><i class="ri-pencil-fill"></i></a>'; 
    $action.='</div>';
	 
	/*$action='<div class="dropdown d-inline-block">';
	$action.='<button class="btn btn-soft-secondary btn-sm dropdown" type="button" data-bs-toggle="dropdown" aria-expanded="false">';
	$action.='<i class="ri-more-fill align-middle"></i></button>';
	$action.='<ul class="dropdown-menu dropdown-menu-end">';
	$action.='<li><a class="dropdown-item" href="view_customer.php?id='.base64_encode($row['id']).'"><i class="ri-eye-fill align-bottom me-2 text-primary"></i> View</a></li>';
	$action.='<li><a class="dropdown-item edit-item-btn" href="edit_customer.php?id='.base64_encode($row['id']).'"><i class="ri-pencil-fill align-bottom me-2 text-success"></i> Edit</a></li>';
	$action.='<li><a class="dropdown-item remove-item-btn" value="'.base64_encode($row['id']).'" href="#" onclick="Del(this)"><i class="ri-delete-bin-fill align-bottom me-2 text-danger"></i> Delete</a></li>';
	$action.='</ul></div>'; */
	$nestedData[] =$action;	 
	$data[] = $nestedData; 
}
$json_data=array("draw"=> intval( $requestData['draw'] ),"recordsTotal"=> intval( $totalData ),"recordsFiltered" => intval( $totalFiltered ),"data"=> $data);
echo json_encode($json_data); 

?>

