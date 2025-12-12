<?php include('../inc/lib.php'); $ttl = new TTL_Library(); 
if($ttl->check_user()==true)
{
	$requestData= $_REQUEST;
	$columns = array(  
		0 =>'added_on', 
		1 =>'name', 
		2 =>'email', 
		3 =>'phone',  
		4 =>'id',  
		7 =>'departure_date'  
	); 
	
	$sql = "SELECT * FROM `tbl_ticket` where `tkt_status`='36' and `del`='0'";
	if($ttl->check_admin()==false){ $sql.=" and `added_by`='".$_SESSION['user_id']."'";}
	if(!empty($requestData['first_name'])){  $sql.=" and `first_name` ='".$requestData['first_name']."'"; }
	if(!empty($requestData['last_name'])){  $sql.=" and `last_name` ='".$requestData['last_name']."'"; }
	if(!empty($requestData['email'])){  $sql.=" and (`email` ='".$requestData['email']."' or `email2` ='".$requestData['email']."')"; }
	if(!empty($requestData['phone'])){ $sql.=" and (`phone1` ='".$requestData['phone']."' or `phone1` ='".$requestData['phone']."')"; }
	if(!empty($requestData['ticket_id'])){  $sql.=" and `id` ='".$requestData['ticket_id']."'"; }
	if(!empty($requestData['pnr_no'])){  $sql.=" and `id` in (select docket_id from `tbl_pnr` where `pnr_ctry_dest` like '%".$requestData['pnr_no']."%') "; }
	if(!empty($requestData['created_from'])){  $sql.=" and `added_on`>='".$requestData['created_from']."'"; }
	if(!empty($requestData['created_upto'])){  $sql.=" and `added_on`<='".$requestData['created_upto']."'"; }
	if(!empty($requestData['departure_from'])){  $sql.=" and `departure_date`>='".$requestData['departure_from']."'"; }
	if(!empty($requestData['departure_upto'])){  $sql.=" and `departure_date`<='".$requestData['departure_upto']."'"; }
	if(!empty($requestData['tkt_status'])){  $sql.=" and `tkt_status` ='".$requestData['tkt_status']."'"; } 
	if(!empty($requestData['added_by'])){  $sql.=" and `added_by` ='".$requestData['added_by']."'"; } 
	 
	$query=mysqli_query($ttl->conn(),$sql);
	$totalData = mysqli_num_rows($query);
	$totalFiltered = $totalData;  
	$sql = "SELECT *,CONCAT(`first_name`,' ',`last_name`)user_name,(SELECT name FROM `tbl_tags` where `tbl_tags`.`id`=`tbl_ticket`.`tkt_status`)status,(SELECT CONCAT(`firstname`,' ',`lastname`) from tbl_user WHERE tbl_user.id=tbl_ticket.added_by)admin  FROM `tbl_ticket`  where `tkt_status`='36' and `del`='0'";
	if($ttl->check_admin()==false){ $sql.=" and `added_by`='".$_SESSION['user_id']."'";}
	if(!empty($requestData['first_name'])){  $sql.=" and `first_name` ='".$requestData['first_name']."'"; }
	if(!empty($requestData['last_name'])){  $sql.=" and `last_name` ='".$requestData['last_name']."'"; }
	if(!empty($requestData['email'])){  $sql.=" and (`email` ='".$requestData['email']."' or `email2` ='".$requestData['email']."')"; }
	if(!empty($requestData['phone'])){ $sql.=" and (`phone1` ='".$requestData['phone']."' or `phone1` ='".$requestData['phone']."')"; }
	if(!empty($requestData['ticket_id'])){  $sql.=" and `id` ='".$requestData['ticket_id']."'"; }
	if(!empty($requestData['pnr_no'])){  $sql.=" and `id` in (select docket_id from `tbl_pnr` where `pnr_ctry_dest` like '%".$requestData['pnr_no']."%') "; }
	if(!empty($requestData['created_from'])){  $sql.=" and `added_on`>='".$requestData['created_from']."'"; }
	if(!empty($requestData['created_upto'])){  $sql.=" and `added_on`<='".$requestData['created_upto']."'"; }
	if(!empty($requestData['departure_from'])){  $sql.=" and `departure_date`>='".$requestData['departure_from']."'"; }
	if(!empty($requestData['departure_upto'])){  $sql.=" and `departure_date`<='".$requestData['departure_upto']."'"; }
	if(!empty($requestData['tkt_status'])){  $sql.=" and `tkt_status` ='".$requestData['tkt_status']."'"; } 
	if(!empty($requestData['added_by'])){  $sql.=" and `added_by` ='".$requestData['added_by']."'"; } 
	if( !empty($requestData['search']['value']) )
	 {   
			$sql.=" AND ( ";
			$sql.=" `id` LIKE '%".$requestData['search']['value']."%'"; 
			$sql.=" or `name`  LIKE '%".$requestData['search']['value']."%'";
			$sql.=" or `phone1`  LIKE '%".$requestData['search']['value']."%'";
			$sql.=" or `email`  LIKE '%".$requestData['search']['value']."%'"; 
			$sql.=")"; 
	}
	
	$query=mysqli_query($ttl->conn(),$sql);
	$totalFiltered = mysqli_num_rows($query);  
	$sql.=" ORDER BY ". $columns[$requestData['order'][0]['column']]." ".$requestData['order'][0]['dir']."  LIMIT ".$requestData['start']." ,".$requestData['length']."   ";
	$query=mysqli_query($ttl->conn(),$sql); 
	$data = array();
	while( $row=mysqli_fetch_array($query) )
	 {         			  
		$nestedData=array();  
		$nestedData[] =$row['id'];  
		$nestedData[] =$row['added_on']; 
		$nestedData[] =ucwords(strtolower($row['user_name']));  
		$nestedData[] =strtolower($row['email']); 
		if(!empty($row['phone1'])){ $nestedData[] =$row['phone1'];  }else{$nestedData[] =$row['phone2'];}
		$nestedData[] =$row['origin']; 
		$nestedData[] =$row['destination']; 
		$nestedData[] =substr($row['departure_date'],0,10); 
		$nestedData[] =substr($row['return_date'],0,4)!='0000'?substr($row['return_date'],0,10):'';   
		$nestedData[] =$row['admin']; 
		$status='';
		if($row['tkt_status']=='33'){$status='<span class="badge bg-success-subtle text-success"><strong>'.$row['status'].'</strong></span>';}
		if($row['tkt_status']=='34'){$status='<span class="badge bg-warning-subtle text-warning"><strong>'.$row['status'].'</strong></span>';}
		if($row['tkt_status']=='35'){$status='<span class="badge bg-danger-subtle text-danger	"><strong>'.$row['status'].'</strong></span>';}
		if($row['tkt_status']=='36'){$status='<span class="badge bg-info-subtle text-info"><strong>'.$row['status'].'</strong></span>';}
		
		$nestedData[] =$status;  
		$action='<div class="hstack gap-1 flex-wrap" style="width:80px">';
		$action.='<a href="view_ticket.php?docket_id='.base64_encode($row['id']).'"class="btn btn-sm btn-primary p-1 pt-0 pb-0"><i class="ri-eye-fill"></i></a>';
		$action.='<a href="edit_ticket.php?docket_id='.base64_encode($row['id']).'" class="btn btn-sm btn-success p-1 pt-0 pb-0"><i class="ri-pencil-fill"></i></a>';
		$action.='<a value="'.base64_encode($row['id']).'" href="#" onclick="Del(this)" class="btn btn-sm btn-danger p-1 pt-0 pb-0"><i class="ri-delete-bin-fill"></i></a>';
		$action.='</div>';
	 
		$nestedData[] =$action;	 
		$data[] = $nestedData; 
	}
	$json_data=array("draw"=> intval( $requestData['draw'] ),"recordsTotal"=> intval( $totalData ),"recordsFiltered" => intval( $totalFiltered ),"data"=> $data);
	echo json_encode($json_data); 
}
?>

