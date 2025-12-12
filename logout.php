<?php session_start();ob_start(); include('inc/lib.php');$ttl = new TTL_Library(); $conn=$ttl->conn();
$created=date('Y-m-d H:i:s'); 
if(isset($_SESSION['break_id']))
{ 
	$data=mysqli_fetch_assoc(mysqli_query($conn,"select * from `tbl_userlog` where `id`='".$_SESSION['break_id']."'"));
	$start_date =new DateTime($data['s_start']);
	$since_start = $start_date->diff(new DateTime($created));	
	$total= $since_start->h.':'.$since_start->i.':'.$since_start->s; 
	mysqli_query($conn,"update `tbl_userlog` set `s_end`='$created',`total`='$total',`end_by`=`idlogin` where `id`='".$_SESSION['break_id']."'");
	unset($_SESSION["break_id"]);
}

if(isset($_SESSION['login_id']))
{
	$data=mysqli_fetch_assoc(mysqli_query($conn,"select * from `tbl_userlog` where `id`='".$_SESSION['login_id']."'"));
	$start_date =new DateTime($data['s_start']);
	$since_start = $start_date->diff(new DateTime($created));	
	$total= $since_start->h.':'.$since_start->i.':'.$since_start->s; 
	mysqli_query($conn,"update `tbl_userlog` set `s_end`='$created',`total`='$total',`end_by`=`idlogin` where `id`='".$_SESSION['login_id']."'");
	unset($_SESSION["login_id"]);
}				  
mysqli_query($conn,"UPDATE `tbl_user` set `active_status`='0',`last_login`='".date('Y-m-d H:i:s')."' where `id`='". $_SESSION['user_id']."'");  				 
session_destroy();
header("location:index.php");
