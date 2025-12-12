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
	$sql = "SELECT * FROM `tbl_ticket` where `del`='0'";
	if(!empty($requestData['first_name'])){  $sql.=" and `first_name` ='".$requestData['first_name']."'"; }
	if(!empty($requestData['last_name'])){  $sql.=" and `last_name` ='".$requestData['last_name']."'"; }
	if(!empty($requestData['customer_type'])){  $sql.=" and `customer_type` ='".$requestData['customer_type']."'"; }
	if(!empty($requestData['source'])){  $sql.=" and `source` ='".$requestData['source']."'"; }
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
	if(!empty($requestData['destination'])){  $sql.=" and `destination` LIKE '%".$requestData['destination']."%'";  }
	 
	$query=mysqli_query($ttl->conn(),$sql);
	$totalData = mysqli_num_rows($query);
	$totalFiltered = $totalData;  
	$sql = "SELECT t.*, 
               CONCAT(t.first_name, ' ', t.last_name) AS user_name,
               (SELECT name FROM tbl_tags WHERE tbl_tags.id = t.tkt_status) AS status,
               (SELECT CONCAT(u.firstname, ' ', u.lastname) FROM tbl_user u WHERE u.id = t.added_by) AS admin,
               (SELECT name FROM tbl_tags WHERE tbl_tags.id = t.customer_type) AS customer_type,
               (SELECT name FROM tbl_tags WHERE tbl_tags.id = t.source) AS source
        FROM tbl_ticket t 
        WHERE t.del = '0'";
	if(!empty($requestData['first_name'])){  $sql.=" and `first_name` ='".$requestData['first_name']."'"; }
	if(!empty($requestData['last_name'])){  $sql.=" and `last_name` ='".$requestData['last_name']."'"; }
	if(!empty($requestData['customer_type'])){  $sql.=" and `customer_type` ='".$requestData['customer_type']."'"; }
	if(!empty($requestData['source'])){  $sql.=" and `source` ='".$requestData['source']."'"; }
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
	if(!empty($requestData['destination'])){  $sql.=" and `destination` LIKE '%".$requestData['destination']."%'";  }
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
		 $nestedData[] =$row['customer_type'];
		 $nestedData[] =$row['source'];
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
		$action.='<a onclick="Del('.$row['id'].')" href="#" class="btn btn-sm btn-danger p-1 pt-0 pb-0"><i class="ri-delete-bin-fill"></i></a>';
		$action.='</div>';
	 
		$nestedData[] =$action;	 
		$data[] = $nestedData; 
	}
	$json_data=array("draw"=> intval( $requestData['draw'] ),"recordsTotal"=> intval( $totalData ),"recordsFiltered" => intval( $totalFiltered ),"data"=> $data);
	echo json_encode($json_data); 
}


if (isset($_POST['export']) && $_POST['export'] === 'true') {
	$sql = "SELECT t.*, 
                   CONCAT(t.first_name, ' ', t.last_name) AS user_name,
                   (SELECT name FROM tbl_tags WHERE tbl_tags.id = t.tkt_status) AS status,
                   (SELECT CONCAT(u.firstname, ' ', u.lastname) FROM tbl_user u WHERE u.id = t.added_by) AS admin,
                   (SELECT name FROM tbl_tags WHERE tbl_tags.id = t.customer_type) AS customer_type,
                   (SELECT name FROM tbl_tags WHERE tbl_tags.id = t.source) AS source
            FROM tbl_ticket t 
            WHERE t.del = '0'";

	// Apply the same filters as in your normal query
	if (!empty($_POST['first_name'])) {
		$sql .= " AND t.first_name = '" . mysqli_real_escape_string($ttl->conn(), $_POST['first_name']) . "'";
	}
	// Add other filters here...

	$query = mysqli_query($ttl->conn(), $sql);
	$data = [];
	while ($row = mysqli_fetch_assoc($query)) {
		$data[] = [
			'TID' => $row['id'],
			'Created_On' => $row['added_on'],
			'Name' => ucwords(strtolower($row['user_name'])),
			'Customer_Type' => $row['customer_type'],
			'Source' => $row['source'],
			'Email' => strtolower($row['email']),
			'Phone' => !empty($row['phone1']) ? $row['phone1'] : $row['phone2'],
			'Origin' => $row['origin'],
			'Destination' => $row['destination'],
			'Departure_Date' => substr($row['departure_date'], 0, 10),
			'Arrival_Date' => substr($row['return_date'], 0, 4) != '0000' ? substr($row['return_date'], 0, 10) : '',
			'Added_By' => $row['admin'],
			'Status' => $row['status'],
		];
	}

	echo json_encode(['data' => $data]);
	exit;
}
?>

