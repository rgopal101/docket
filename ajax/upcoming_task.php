<?php include('../inc/lib.php'); $ttl = new TTL_Library(); 
if($ttl->check_user()==true)
{  
	$requestData= $_REQUEST;
	$columns = array(  
		0 =>'task_date', 
		1 =>'task_title', 
		2 =>'id', 
		3 =>'id',  
		4 =>'id',  
		7 =>'id'  
	); 
	
	
	$sql = "SELECT * from `tbl_task` where `del_status`='0' and `task_date`>='".date('Y-m-d 00:00:00')."'";
	if( !empty($requestData['task_title'])){ $sql.=" and `task_title` like '%".$requestData['task_title']."%'";}
	if( !empty($requestData['task_type'])){ $sql.=" and `task_type`='".$requestData['task_type']."'";}
	if( !empty($requestData['task_date'])){ $sql.=" and `task_date`<='".$requestData['task_date']." 23:59:59'";}   
	if( !empty($requestData['search']['value']) )
	 {   
			$sql.=" AND ( ";
			$sql.=" `id`  LIKE '%".$requestData['search']['value']."%'";  
			$sql.=" OR `task_title` like  '%".$requestData['search']['value']."%'"; 
			$sql.=")";  
	} 
	 
	$query=mysqli_query($ttl->conn(),$sql);
	$totalData = mysqli_num_rows($query);
	$totalFiltered = $totalData;  
	$sql = "SELECT *,(SELECT CONCAT(`firstname`,' ',`lastname`) from tbl_user WHERE tbl_user.id=tbl_task.added_by)admin,(SELECT name FROM `tbl_tags` where `tbl_tags`.`id`=`tbl_task`.`task_type`)type from `tbl_task` where `del_status`='0' and `task_date`>='".date('Y-m-d 00:00:00')."'";
	if( !empty($requestData['task_title'])){ $sql.=" and `task_title` like '%".$requestData['task_title']."%'";}
	if( !empty($requestData['task_type'])){ $sql.=" and `task_type`='".$requestData['task_type']."'";}
	if( !empty($requestData['task_date'])){ $sql.=" and `task_date`<='".$requestData['task_date']." 23:59:59'";}   
	if( !empty($requestData['search']['value']) )
	 {   
			$sql.=" AND ( ";
			$sql.=" `id`  LIKE '%".$requestData['search']['value']."%'";  
			$sql.=" OR `task_title` like  '%".$requestData['search']['value']."%'"; 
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
		$nestedData[] =$row['task_title'];  
		$nestedData[] =$row['type'];  
		$nestedData[] =substr($row['task_date'],0,4)!='0000'?substr($row['task_date'],0,10):'';   
		$nestedData[] =$row['admin'];  
		$action='<div class="hstack gap-1 flex-wrap" style="width:80px">'; 
		$action.='<a href="edit_task.php?id='.base64_encode($row['id']).'" class="btn btn-sm btn-success p-1 pt-0 pb-0"><i class="ri-pencil-fill"></i></a>';
		$action.='<a  href="#" onclick="Del('.$row['id'].')" class="btn btn-sm btn-danger p-1 pt-0 pb-0"><i class="ri-delete-bin-fill"></i></a>';
		$action.='</div>'; 
		$nestedData[] =$action;	 
		$data[] = $nestedData; 
	}
	$json_data=array("draw"=> intval( $requestData['draw'] ),"recordsTotal"=> intval( $totalData ),"recordsFiltered" => intval( $totalFiltered ),"data"=> $data);
	echo json_encode($json_data); 
}
?>

