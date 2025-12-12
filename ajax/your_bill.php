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
	
	$sql = "SELECT * FROM `tbl_bills` where `del`='0' and `added_by`='".$_SESSION['user_id']."'"; 
	if(!empty($requestData['ticket_id'])){  $sql.=" and `id` ='".$requestData['ticket_id']."'"; }
	if(!empty($requestData['pnr_no'])){  $sql.=" and `id` in (select docket_id from `tbl_pnr` where `pnr_ctry_dest` like '%".$requestData['pnr_no']."%') "; }
	if(!empty($requestData['created_from'])){  $sql.=" and `added_on`>='".$requestData['created_from']."'"; }
	if(!empty($requestData['created_upto'])){  $sql.=" and `added_on`<='".$requestData['created_upto']."'"; }
	if(!empty($requestData['departure_from'])){  $sql.=" and `departure_date`>='".$requestData['departure_from']."'"; }
	if(!empty($requestData['departure_upto'])){  $sql.=" and `departure_date`<='".$requestData['departure_upto']."'"; }
	if(!empty($requestData['tkt_status'])){  $sql.=" and `tkt_status` ='".$requestData['tkt_status']."'"; }  
	 
	$query=mysqli_query($ttl->conn(),$sql);
	$totalData = mysqli_num_rows($query);
	$totalFiltered = $totalData;  
	$sql = "SELECT *,(SELECT CONCAT(`firstname`,' ',`lastname`) from tbl_user WHERE tbl_user.id=tbl_bills.added_by)admin,(SELECT CONCAT(`firstname`,' ',`lastname`) from tbl_user WHERE tbl_user.id=tbl_bills.approved_by)appr  FROM `tbl_bills`  where `del`='0' and `added_by`='".$_SESSION['user_id']."' ";
	if(!empty($requestData['ticket_id'])){  $sql.=" and `id` ='".$requestData['ticket_id']."'"; }
	if(!empty($requestData['pnr_no'])){  $sql.=" and `id` in (select docket_id from `tbl_pnr` where `pnr_ctry_dest` like '%".$requestData['pnr_no']."%') "; }
	if(!empty($requestData['created_from'])){  $sql.=" and `added_on`>='".$requestData['created_from']."'"; }
	if(!empty($requestData['created_upto'])){  $sql.=" and `added_on`<='".$requestData['created_upto']."'"; }
	if(!empty($requestData['departure_from'])){  $sql.=" and `departure_date`>='".$requestData['departure_from']."'"; }
	if(!empty($requestData['departure_upto'])){  $sql.=" and `departure_date`<='".$requestData['departure_upto']."'"; }
	if(!empty($requestData['tkt_status'])){  $sql.=" and `tkt_status` ='".$requestData['tkt_status']."'"; }  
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
		$nestedData[] =$row['ticket_id'];  
		$nestedData[] =$row['invoiceNumber']; 
		$nestedData[] =$row['companyName']; 
		$nestedData[] =$row['sector']; 
		$nestedData[] =$row['creditor'];  
		$nestedData[] =$row['admin'];  
		$nestedData[] =substr($row['added_on'],0,4)!='0000'?substr($row['added_on'],0,10):'';    
		$status='';
		if($row['status']=='1'){$status='<span class="badge bg-success text-dark"><strong>Approved</strong></span>';}
		if($row['status']=='0'){$status='<span class="badge bg-warning text-dark"><strong>Pending</strong></span>';} 
		$nestedData[] =$status; 
		$nestedData[] =$row['appr'];  
		$nestedData[] =substr($row['approved_on'],0,4)!='0000'?substr($row['approved_on'],0,10):'';    
		$action='<div class="hstack gap-1 flex-wrap" style="width:40px">';
		$action.='<a href="view_bill.php?bill_id='.base64_encode($row['id']).'"class="btn btn-sm btn-primary p-1 pt-0 pb-0"><i class="ri-eye-fill"></i> View Bill</a>'; 
		$action.='</div>';
	 
		$nestedData[] =$action;	 
		$data[] = $nestedData; 
	}
	$json_data=array("draw"=> intval( $requestData['draw'] ),"recordsTotal"=> intval( $totalData ),"recordsFiltered" => intval( $totalFiltered ),"data"=> $data);
	echo json_encode($json_data); 
}
?>

