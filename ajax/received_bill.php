<?php include('../inc/lib.php'); $ttl = new TTL_Library(); 
if($ttl->check_user()==true)
{  
	$requestData= $_REQUEST;
	$columns = array(  
		0 =>'id', 
		1 =>'ticket_id', 
		2 =>'invoiceNumber', 
		3 =>'companyName',  
		4 =>'sector',  
		7 =>'creditor'  
	); 
	
	//print_r($requestData); 
	$sql = "SELECT * FROM `tbl_bills` where `del`='0' and `added_on`>='2024-01-01 00:00:00'"; 
	if(!empty($requestData['ticket_id'])){  $sql.=" and `ticket_id` ='".$requestData['ticket_id']."'"; } 
	if(!empty($requestData['created_from'])){  $sql.=" and `added_on`>='".$requestData['created_from']."'"; }
	if(!empty($requestData['created_upto'])){  $sql.=" and `added_on`<='".$requestData['created_upto']."'"; }
	if(!empty($requestData['departure_from'])){  $sql.=" and `travelDate`>='".$requestData['departure_from']."'"; }
	if(!empty($requestData['departure_upto'])){  $sql.=" and `returnDate`<='".$requestData['departure_upto']."'"; }
	if($requestData['id_status']!=""){  $sql.=" and `status` ='".$requestData['id_status']."'"; }  
	if(!empty($requestData['agent_id'])){  $sql.=" and `added_by` ='".$requestData['agent_id']."'"; } 
	 
	$query=mysqli_query($ttl->conn(),$sql);
	$totalData = mysqli_num_rows($query);
	$totalFiltered = $totalData;  
	$sql = "SELECT *,(SELECT CONCAT(`firstname`,' ',`lastname`) from tbl_user WHERE tbl_user.id=tbl_bills.added_by)admin,(SELECT CONCAT(`firstname`,' ',`lastname`) from tbl_user WHERE tbl_user.id=tbl_bills.approved_by)appr  FROM `tbl_bills` where `del`='0' and `added_on`>='2024-01-01 00:00:00'";
	if(!empty($requestData['ticket_id'])){  $sql.=" and `ticket_id` ='".$requestData['ticket_id']."'"; }	 
	if(!empty($requestData['created_from'])){  $sql.=" and `added_on`>='".$requestData['created_from']."'"; }
	if(!empty($requestData['created_upto'])){  $sql.=" and `added_on`<='".$requestData['created_upto']."'"; }
	if(!empty($requestData['departure_from'])){  $sql.=" and `travelDate`>='".$requestData['departure_from']."'"; }
	if(!empty($requestData['departure_upto'])){  $sql.=" and `returnDate`<='".$requestData['departure_upto']."'"; }
	if($requestData['id_status']!=""){  $sql.=" and `status` ='".$requestData['id_status']."'"; }  
	if(!empty($requestData['agent_id'])){  $sql.=" and `added_by` ='".$requestData['agent_id']."'"; } 
	if( !empty($requestData['search']['value']) )
	 {   
			$sql.=" AND ( ";
			$sql.=" `id` LIKE '%".$requestData['search']['value']."%'";  
			$sql.=" or `ticket_id`  LIKE '%".$requestData['search']['value']."%'";
			$sql.=" or `invoiceNumber`  LIKE '%".$requestData['search']['value']."%'";
			$sql.=" or `companyName`  LIKE '%".$requestData['search']['value']."%'"; 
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
		
		$nestedData[] =$row['appr'];  
		$nestedData[] =substr($row['approved_on'],0,4)!='0000'?substr($row['approved_on'],0,10):'';    
		$action='<div class="hstack gap-1  justify-content-between" style="width:140px"  >';
		if($row['status']=='1')
		{			
			$action.='<a href="view_bill.php?bill_id='.base64_encode($row['id']).'"class="btn btn-sm btn-success p-1 pt-0 pb-0"><i class="ri-eye-fill"></i> View Bill</a>';
		}
		else
		{
		 	$action.='<a href="view_bill.php?bill_id='.base64_encode($row['id']).'"class="btn btn-sm btn-primary p-1 pt-0 pb-0"><i class="ri-eye-fill"></i> View & Confirm</a>';
		}
		$action.='<a onclick="Del('.$row['id'].')" href="#" class="btn btn-sm btn-danger p-1 pt-0 pb-0"><i class="ri-delete-bin-fill"></i></a>';
		$action.='</div>';
	    $nestedData[] =$status; 
		$nestedData[] =$action;	 
		$data[] = $nestedData; 
	}
	$json_data=array("draw"=> intval( $requestData['draw'] ),"recordsTotal"=> intval( $totalData ),"recordsFiltered" => intval( $totalFiltered ),"data"=> $data);
	echo json_encode($json_data); 
}
?>

