<?php session_start();
include('inc/lib.php');include('mail_function.php'); 
$ttl = new TTL_Library(); extract($_REQUEST);  
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// (Make sure this is only once in the file)
require_once 'phpmailer/vendor/autoload.php'; // adjust path as per your structure

// after include lib.php and session_start()
$current_user_id = isset($_SESSION['id']) ? (int)$_SESSION['id'] : 0;
$office_id = 0;
if ($current_user_id > 0) {
    $u = mysqli_fetch_assoc(mysqli_query($conn, "SELECT office_id FROM tbl_user WHERE id=".$current_user_id));
    $office_id = (int)($u['office_id'] ?? 0);
}


if(isset($_REQUEST['Sign_In'])) {
    // Connect to the database
    $conn = $ttl->conn();

    // Sanitize user input
    $username = mysqli_real_escape_string($conn, $_REQUEST['username']);
    $password = mysqli_real_escape_string($conn, $_REQUEST['password']);

    // Query to check the user credentials
    $check = mysqli_query($conn, "SELECT * FROM `tbl_user` WHERE (`email`='$username' OR `username`='$username') AND `password`='" . md5($password) . "' AND `del`='0'");

    if(mysqli_num_rows($check) != 0) {
        $data = mysqli_fetch_assoc($check); 
        // Get the user's IP address
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $user_ip = $_SERVER['HTTP_X_FORWARDED_FOR'];

        } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $user_ip = $_SERVER['HTTP_CLIENT_IP'];

        } else {
            //$user_ip = '127.0.0.1';
           	$user_ip = $_SERVER['REMOTE_ADDR'];
        }

        // Fetch the allowed IPs from the database using a helper function
        $allowed_ips = $ttl->get_ip_list($conn);

        // Check if the user's IP is in the allowed list
        if(in_array($user_ip, $allowed_ips) || $data['id']==13 || $data['id']==5433 || $data['id']==5420 || $data['id']==5443) {
					/***** NEW: Block mobile browsers *****/
					function isMobileBrowser() {
						// Very small, practical check
						$ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
						return preg_match('/(android|webos|iphone|ipad|ipod|blackberry|iemobile|opera mini)/i', $ua);
					}

					if (isMobileBrowser() && !in_array($data['id'], [5425, 5426, 13])) {
						$ttl->alert_danger("Login Failed: Mobile browsers are not permitted.");
						header("location:index.php");
						exit;
					}
					/***** End mobile-block *****/
            // Check if the user is active
            if($data['status'] == 0) {
                $created = date('Y-m-d H:i:s');
                $_SESSION['user_id'] = $data['id'];
                $_SESSION['user_type'] = $data['user_type'];
				setcookie('user_id', $_SESSION['user_id'], time() + (8 * 3600), "/", "", true, true); // 8 hours expiration

                // Update the user's active status and last login time
                mysqli_query($conn, "UPDATE `tbl_user` SET `active_status`='1',`last_login`='$created' WHERE `id`='" . $_SESSION['user_id'] . "'");

                // Handle break and login sessions if they exist
                if(isset($_SESSION['break_id'])) {
                    $data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM `tbl_userlog` WHERE `id`='".$_SESSION['break_id']."'"));
                    $start_date = new DateTime($data['s_start']);
                    $since_start = $start_date->diff(new DateTime($created));
                    $total = $since_start->h.':'.$since_start->i.':'.$since_start->s;
                    mysqli_query($conn, "UPDATE `tbl_userlog` SET `s_end`='$created',`total`='$total',`end_by`=`idlogin` WHERE `id`='".$_SESSION['break_id']."'");
                    unset($_SESSION["break_id"]);
                }

                if(isset($_SESSION['login_id'])) {
                    $data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM `tbl_userlog` WHERE `id`='".$_SESSION['login_id']."'"));
                    $start_date = new DateTime($data['s_start']);
                    $since_start = $start_date->diff(new DateTime($created));
                    $total = $since_start->h.':'.$since_start->i.':'.$since_start->s;
                    mysqli_query($conn, "UPDATE `tbl_userlog` SET `s_end`='$created',`total`='$total',`end_by`=`idlogin` WHERE `id`='".$_SESSION['login_id']."'");
                    unset($_SESSION["login_id"]);
                }

                // Insert a new login session record
                mysqli_query($conn, "INSERT INTO `tbl_userlog` (`idlogin`, `s_start`, `uf`) VALUES ('".$_SESSION['user_id']."','$created','0')");
                $_SESSION['login_id'] = mysqli_insert_id($conn);
				//setcookie('login_id', $_SESSION['login_id'], time() + (8 * 3600), "/", "", true, true); // 8 hours expiration

                // Display success message
                $ttl->alert_success("Login Successfully");

                // Redirect user based on their user type
                if($_SESSION['user_type'] == 0) {
                    // Generate the user's menu
                    $menu = "";
                    $pm = mysqli_query($ttl->conn(), "SELECT * FROM `tbl_menu` WHERE `idm`='0' AND id IN (SELECT `idpmenu` FROM `tbl_menuperm` WHERE `uf`='1' AND `utype` IN (SELECT id_for FROM `tbl_perm` WHERE `uf`='1' AND `id_user_menu`='".$_SESSION['user_id']."') AND `udep` IN (SELECT id_for FROM `tbl_perm` WHERE `uf`='2' AND `id_user_menu`='".$_SESSION['user_id']."')) ORDER BY ord");
                    while($prow = mysqli_fetch_array($pm)) {
                        $sm = mysqli_query($ttl->conn(), "SELECT * FROM `tbl_menu` WHERE idm='".$prow['id']."' AND id IN (SELECT `idmenu` FROM `tbl_menuperm` WHERE `idpmenu`='".$prow['id']."' AND `uf`='2' AND `utype` IN (SELECT id_for FROM `tbl_perm` WHERE `uf`='1' AND `id_user_menu`='".$_SESSION['user_id']."') AND `udep` IN (SELECT id_for FROM `tbl_perm` WHERE `uf`='2' AND `id_user_menu`='".$_SESSION['user_id']."')) ORDER BY ord ASC");
                        if(mysqli_num_rows($sm) > 0) {
                            $menu .= "<li class='nav-item'><a href='#subm".$prow['id']."' class='nav-link menu-link' data-bs-toggle='collapse' role='button' aria-expanded='false' aria-controls='sidebarDashboards'>";
                            $menu .= "<i class='".$prow['icon']."'></i> <span data-key='t-dashboards'>".$prow['name']."</span></a>";
                            $menu .= '<div class="collapse menu-dropdown" id="subm'.$prow['id'].'"> <ul class="nav nav-sm flex-column">';
                            while($srow = mysqli_fetch_array($sm)) {
                                $menu .= "<li class='nav-item'><a class='nav-link' href='".$srow['link']."'>".$srow['name']."</a></li>";
                            }
                            $menu .= "</ul></div></li>";
                        } else {
                            $menu .= "<li class='nav-item'><a class='nav-link menu-link' href='".$prow['link']."'><i class='".$prow['icon']."'></i> <span data-key='t-widgets'>".$prow['name']."</span></a></li>";
                        }
                    }
                    $_SESSION['menu'] = $menu;
                    header("location:dashboard.php");
                } else {
                    header("location:my_account.php");
                }
            } else {
                // Account deactivated
                $ttl->alert_danger("Login Deactivated By Admin");
                header("location:index.php");
            }
        } else {
            // Unauthorized IP
            $ttl->alert_danger("Login Failed: Unauthorized Network. ");
            header("location:index.php");
        }
    } else {
        // Incorrect username or password
        $ttl->alert_danger("Username Or Password Not Matched!!!");
        header("location:index.php");
    }
}

if (isset($_POST['create_leaverequest'])) {
    $conn = $ttl->conn(); 
    $leave_id = $_POST['leave_id'] ?? null; // Check if it's an edit
    $employee_id = $_POST['employee_id'];
    $leave_type = $_POST['leave_type'];
    $from_date = $_POST['from_date'] ?? NULL;
    $to_date = $_POST['to_date'] ?? NULL;
    $single_date = $_POST['single_date'] ?? NULL;
    $time_option = $_POST['time_option'] ?? NULL;
    $description = $_POST['description'] ?? NULL;

    // Sanitize inputs to prevent SQL injection
    $employee_id = $conn->real_escape_string($employee_id);
    $leave_type = $conn->real_escape_string($leave_type);
    $from_date = $conn->real_escape_string($from_date);
    $to_date = $conn->real_escape_string($to_date);
    $single_date = $conn->real_escape_string($single_date);
    $time_option = $conn->real_escape_string($time_option);
    $description = $conn->real_escape_string($description);

    if ($leave_id) {
        // Update query for editing leave request
        $query = "UPDATE tbl_leave_requests SET employee_id = ?, leave_type = ?, from_date = ?, to_date = ?, single_date = ?, time_option = ?, description = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("issssssi", $employee_id, $leave_type, $from_date, $to_date, $single_date, $time_option, $description, $leave_id);
        if ($stmt->execute()) {
            $ttl->alert_success("Leave request updated successfully.");
        } else {
            $ttl->alert_error("Error updating leave request.");
        }
    } else {
        // Insert query for creating new leave request
        $checkBalanceQuery = "SELECT * FROM tbl_leave_balances WHERE employee_id = ?";
        $stmt = $conn->prepare($checkBalanceQuery);
        $stmt->bind_param("i", $employee_id);
        $stmt->execute();
        $result = $stmt->get_result();
        // If no balance entry exists, insert a new one with default leave values
        if ($result->num_rows == 0) {
            $insertBalanceQuery = "INSERT INTO tbl_leave_balances (employee_id, total_leaves_remaining, monthly_leaves_remaining)
                                   VALUES (?, 24, 2)";
            $stmt = $conn->prepare($insertBalanceQuery);
            $stmt->bind_param("i", $employee_id);
            $stmt->execute();
        }
        // Insert query for creating new leave request
        $query = "INSERT INTO tbl_leave_requests (employee_id, leave_type, from_date, to_date, single_date, time_option, description) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("issssss", $employee_id, $leave_type, $from_date, $to_date, $single_date, $time_option, $description);
        $stmt->execute();
        $ttl->alert_success("Leave request created successfully.");
    }
    header("location:leave_request.php");
    exit;
}

if (isset($_POST['get_leave_requests'])) {
    $user_id = $_SESSION['user_id'];
    $is_admin = $ttl->check_admin();
    $leave_requests = $ttl->get_leave_requests($user_id, $is_admin);
    echo json_encode($leave_requests); // Return leave requests as JSON
    exit;
}
if (isset($_POST['check_admin'])) {
    // Check if the user is an admin
    $isAdmin = $ttl->check_admin(); // Call the check_admin function

    echo json_encode(['isAdmin' => $isAdmin]);
    exit;
}
if (isset($_REQUEST['get_leave_details'])) {
    // Connect to the database
    $conn = $ttl->conn();

    // Check if leave_id is provided
    $leave_id = $_POST['leave_id'] ?? null;

    if (!$leave_id) {
        echo json_encode(['error' => 'Leave ID is required for editing.']);
        exit;
    }

    // Query to get the leave request details by ID
    $query = "SELECT lr.*, CONCAT(e.firstname, ' ', e.lastname) AS employee_name 
              FROM tbl_leave_requests lr 
              JOIN tbl_user e ON lr.employee_id = e.id
              WHERE lr.id = ?";

    // Prepare and execute query
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $leave_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $leave_request = $result->fetch_assoc();
        echo json_encode($leave_request); // Return the leave request data
    } else {
        echo json_encode(['error' => 'Leave request not found.']);
    }

    exit;
}

if (isset($_POST['delete_leave_request'])) {
    // Connect to the database
    $conn = $ttl->conn();

    // Get the ID of the leave request to delete
    $leaveId = $_POST['id'];

    // Prepare the DELETE query
    $query = "DELETE FROM tbl_leave_requests WHERE id = ?";
    
    // Prepare and execute the statement
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $leaveId);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Database query failed: ' . $stmt->error]);
    }
    
    $stmt->close();
    $conn->close();
    exit;
}

if (isset($_POST['approve_leave'])) {
	$conn = $ttl->conn();
    $leave_id = intval($_POST['leave_id']); // Sanitize input
    // Fetch the leave request details
    $query = "SELECT employee_id, from_date, to_date FROM tbl_leave_requests WHERE id = $leave_id";
    $result = $conn->query($query);
    if ($result->num_rows > 0) {
        $leave = $result->fetch_assoc();
        $employee_id = $leave['employee_id'];
        $from_date = new DateTime($leave['from_date']);
        $to_date = new DateTime($leave['to_date']);
        // Calculate the number of days for the leave
        $leave_days = $to_date->diff($from_date)->days + 1;
        // Fetch current remaining leaves for the employee from the new table
        $remainingLeavesQuery = "
            SELECT total_leaves_remaining, monthly_leaves_remaining 
            FROM tbl_leave_balances 
            WHERE employee_id = $employee_id";
        $remainingLeavesResult = $conn->query($remainingLeavesQuery);
        if ($remainingLeavesResult->num_rows > 0) {
            $remainingLeaves = $remainingLeavesResult->fetch_assoc();
            $total_leaves_remaining = $remainingLeaves['total_leaves_remaining'];
            $monthly_leaves_remaining = $remainingLeaves['monthly_leaves_remaining'];
            // Validate if requested leave days exceed remaining balance
           // if ($leave_days > $total_leaves_remaining) {
            //    echo json_encode(['success' => false, 'message' => 'Error: Insufficient total leave balance.']);
            //    exit;
           // }
            // Update the remaining total and monthly leaves
            $new_total_leaves_remaining = $total_leaves_remaining - $leave_days;
            $new_monthly_leaves_remaining = $monthly_leaves_remaining - $leave_days;
            $updateLeavesQuery = "
                UPDATE tbl_leave_balances 
                SET total_leaves_remaining = ?, monthly_leaves_remaining = ?
                WHERE employee_id = ?";
            $stmt = $conn->prepare($updateLeavesQuery);
            $stmt->bind_param('dii', $new_total_leaves_remaining, $new_monthly_leaves_remaining, $employee_id);
            $stmt->execute();
            // Approve the leave request
            $approveQuery = "UPDATE tbl_leave_requests SET status = 'Approved' WHERE id = $leave_id";
            if ($conn->query($approveQuery) === TRUE) {
                echo json_encode(['success' => true, 'message' => 'Leave request approved and leave balances updated.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error updating leave status: ' . $conn->error]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: Could not fetch remaining leave balances for the employee.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Leave request not found.']);
    }
    exit;
}

if (isset($_POST['reject_leave'])) {
	$conn = $ttl->conn();

    $leave_id = intval($_POST['leave_id']); // Sanitize the input
    $query = "UPDATE tbl_leave_requests SET status='Rejected' WHERE id=$leave_id";
    
    if ($conn->query($query) === TRUE) {
        echo json_encode(['success' => true, 'message' => 'Leave request rejected.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error rejecting leave request: ' . $conn->error]);
    }
    exit;
}

if(isset($_REQUEST['Break']))
{
	$conn=$ttl->conn();
	$created=date('Y-m-d H:i:s'); 
	if(isset($_SESSION['break_id']))
	{ 
		$data=mysqli_fetch_assoc(mysqli_query($conn,"select * from `tbl_userlog` where `id`='".$_SESSION['break_id']."'"));
		$start_date =new DateTime($data['s_start']);
		$since_start = $start_date->diff(new DateTime($created));	
		$total= $since_start->h.':'.$since_start->i.':'.$since_start->s; 
		mysqli_query($conn,"update `tbl_userlog` set `s_end`='$created',`total`='$total',end_by=idlogin where `id`='".$_SESSION['break_id']."'");
		unset($_SESSION["break_id"]);
	}
	
	if(isset($_SESSION['login_id']))
	{
		$data=mysqli_fetch_assoc(mysqli_query($conn,"select * from `tbl_userlog` where `id`='".$_SESSION['login_id']."'"));
		$start_date =new DateTime($data['s_start']);
		$since_start = $start_date->diff(new DateTime($created));	
		$total= $since_start->h.':'.$since_start->i.':'.$since_start->s; 
		mysqli_query($conn,"update `tbl_userlog` set `s_end`='$created',`total`='$total',end_by=idlogin where `id`='".$_SESSION['login_id']."'");
		unset($_SESSION["login_id"]);
	}				  
	
	mysqli_query($conn,"INSERT INTO `tbl_userlog` (`idlogin`, `s_start`, `uf`) VALUES ('".$_SESSION['user_id']."','$created','1')");
	$_SESSION['break_id']=mysqli_insert_id($conn); 
	setcookie('break_id', $_SESSION['break_id'], time() + (8 * 3600), "/", "", true, true); // 8 hours expiration
	mysqli_query($conn,"UPDATE `tbl_user` set `active_status`='0',`last_login`='".date('Y-m-d H:i:s')."' where `id`='". $_SESSION['user_id']."'");   
	
	unset($_SESSION["user_id"]);
	unset($_SESSION["user_type"]);
	$ttl->alert_success("Break Started Successfully");
	header("location:break.php");
				  
}


if (isset($_REQUEST['Add_Pmenu']))
{
    $added_by = $_SESSION['user_id'];
    $added_on = date('Y-m-d H:i:s');
    $query = "INSERT INTO `tbl_menu` (`name`, `link`, `idm`, `icon`, `ord` ,`added_on`, `added_by`) VALUES ('$name', '$link', '0', '$icon', '$ord', '$added_on', '$added_by')";
    if (mysqli_query($ttl->conn(), $query))
    {
        $ttl->alert_success("Primary Menu Added Successfully"); 
        header("location:primary_menu.php");
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time..");
        header("location:primary_menu.php");
    }
}

if (isset($_REQUEST['Update_Pmenu']))
{
    $query = "update `tbl_menu` set `name`='$name', `link`='$link', `icon`='$icon', `ord`='$ord' where `id`='$id'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("Primary Menu Updated Successfully"); 
        header("location:primary_menu.php");
    }
   else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time..");
        header("location:primary_menu.php");
    }
}

if (isset($_REQUEST['Del_Pmenu']))
{
    $query = "update `tbl_menu` set `del`='1'  where `id`='" . base64_decode($Del_Pmenu) . "'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("Primary Menu Deleted Successfully"); 
        header("location:primary_menu.php");
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:primary_menu.php");
    }
}

if (isset($_REQUEST['Add_Smenu']))
{
    $added_by = $_SESSION['user_id'];
    $added_on = date('Y-m-d H:i:s');
    $query = "INSERT INTO `tbl_menu` (`name`, `link`, `idm`, `icon`, `ord` ,`added_on`, `added_by`) VALUES ('$name', '$link', '$idm', '', '$ord', '$added_on', '$added_by')";
    if (mysqli_query($ttl->conn(), $query))
    {
        $ttl->alert_success("Secondary Menu Added Successfully"); 
        header("location:secondary_menu.php");
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:secondary_menu.php");
    }
}

if (isset($_REQUEST['Update_Smenu']))
{
    $query = "update `tbl_menu` set `name`='$name', `link`='$link', `idm`='$idm', `ord`='$ord' where `id`='$id'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("Secondary Menu Updated Successfully"); 
        header("location:secondary_menu.php");
    }
   else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time..");
        header("location:secondary_menu.php");
    }
}

if (isset($_REQUEST['Del_Smenu']))
{
    $query = "update `tbl_menu` set `del`='1'  where `id`='" . base64_decode($Del_Pmenu) . "'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("Secondary Menu Deleted Successfully"); 
        header("location:secondary_menu.php");
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:secondary_menu.php");
    }
}


if (isset($_REQUEST['Add_TagType']))
{
    $added_by = $_SESSION['user_id'];
    $added_on = date('Y-m-d H:i:s');
    $query = "INSERT INTO `tbl_tags` (`name`, `idtp`, `ord`, `added_on`, `added_by` ,`del`) VALUES ('$name', '0', '$ord', '$added_on', '$added_by', '0')";
    if (mysqli_query($ttl->conn(), $query))
    {
        $ttl->alert_success("Tag Type Added Successfully"); 
        header("location:tag_type.php");
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:tag_type.php");
    }
}

if (isset($_REQUEST['Update_TagType']))
{
    $query = "update `tbl_tags` set `name`='$name', `ord`='$ord' where `id`='$id'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("Tag Type Updated Successfully"); 
        header("location:tag_type.php");
    }
   else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:tag_type.php");
    }
}

if (isset($_REQUEST['Del_TagType']))
{
    $query = "update `tbl_tags` set `del`='1'  where `id`='" . base64_decode($Del_Pmenu) . "'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("Tag Type Deleted Successfully"); 
        header("location:tag_type.php");
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:tag_type.php");
    }
}

if (isset($_REQUEST['Add_Tag']))
{
    $added_by = $_SESSION['user_id'];
    $added_on = date('Y-m-d H:i:s');
    $query = "INSERT INTO `tbl_tags` (`name`, `idtp`, `ord`, `added_on`, `added_by` ,`del`) VALUES ('$name', '$idtp', '$ord', '$added_on', '$added_by', '0')";
    if (mysqli_query($ttl->conn(), $query))
    {
        $ttl->alert_success("Tag Type Added Successfully"); 
        header("location:manage_tag.php");
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time..");
        header("location:manage_tag.php");
    }
}

if (isset($_REQUEST['Update_Tag']))
{
    $query = "update `tbl_tags` set `name`='$name', `idtp`='$idtp', `ord`='$ord' where `id`='$id'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("Tag Type Updated Successfully"); 
        header("location:manage_tag.php");
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:manage_tag.php");
    }
}

if (isset($_REQUEST['Del_Tag']))
{
    $query = "update `tbl_tags` set `del`='1'  where `id`='" . base64_decode($Del_Pmenu) . "'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("Tag Type Deleted Successfully"); 
        header("location:manage_tag.php");
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:manage_tag.php");
    }
}

if (isset($_REQUEST['Add_Supplier']))
{
    $added_by = $_SESSION['user_id'];
    $added_on = date('Y-m-d H:i:s');
    $query = "INSERT INTO `tbl_supplier` (`name`, `location`, `id_type`, `email`, `added_on`, `added_by` ,`del`) VALUES ('$name', '".mysqli_real_escape_string($ttl->conn(),$location)."', '$id_type', '$email', '$added_on', '$added_by', '0')";
    if (mysqli_query($ttl->conn(), $query))
    {
        $ttl->alert_success("Supplier Added Successfully"); 
        header("location:manage_supplier.php");
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:manage_supplier.php");
    }
}

if (isset($_REQUEST['Update_Supplier']))
{
    $query = "update `tbl_supplier` set `name`='$name', `location`='".mysqli_real_escape_string($ttl->conn(),$location)."', `id_type`='$id_type'  where `id`='$id'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("Supplier Updated Successfully"); 
        header("location:manage_supplier.php");
    }
   else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time..");
        header("location:manage_supplier.php");
    }
}

if (isset($_REQUEST['Del_Supplier']))
{
    $query = "update `tbl_supplier` set `del`='1'  where `id`='" . base64_decode($Del_Pmenu) . "'";
    if (mysqli_query($ttl->conn(), $query))
    {
		$ttl->alert_success("Supplier Deleted Successfully"); 
        header("location:manage_supplier.php");
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time..");
        header("location:manage_supplier.php");
    }
}

if (isset($_REQUEST['Add_IP']))
{
    $added_by = $_SESSION['user_id'];
    $added_on = date('Y-m-d H:i:s');
    $query = "INSERT INTO `tbl_ip` (`name`, `ip`, `added_on`, `added_by` ,`del`) VALUES ('$name', '$ip', '$added_on', '$added_by', '0')";
    if (mysqli_query($ttl->conn(), $query))
    {
        $ttl->alert_success("IP Added Successfully"); 
        header("location:manage_ip.php");
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:manage_ip.php");
    }
}

if (isset($_REQUEST['Update_IP']))
{
    $query = "update `tbl_ip` set `name`='$name', `ip`='$ip'  where `id`='$id'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("IP Updated Successfully"); 
        header("location:manage_ip.php");
    }
   else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time..");
        header("location:manage_ip.php");
    }
}

if (isset($_REQUEST['DEL_IP']))
{
    $query = "update `tbl_ip` set `del`='1'  where `id`='" . $ID. "'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("IP Deleted Successfully");  
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time..");  
    }
}

if (isset($_REQUEST['Add_Airline']))
{
    $added_by = $_SESSION['user_id'];
    $added_on = date('Y-m-d H:i:s');
    $query = "INSERT INTO `tbl_airline` (`name`, `code`,  `added_on`, `added_by` ,`del`) VALUES ('".mysqli_real_escape_string($ttl->conn(),$name)."', '".mysqli_real_escape_string($ttl->conn(),$code)."', '$added_on', '$added_by', '0')";
    if (mysqli_query($ttl->conn(), $query))
    {
        $ttl->alert_success("Airline Added Successfully"); 
        header("location:manage_airline.php");
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:manage_airline.php");
    }
}

if (isset($_REQUEST['Update_Airline']))
{
    $query = "update `tbl_airline` set `name`='".mysqli_real_escape_string($ttl->conn(),$name)."', `code`='".mysqli_real_escape_string($ttl->conn(),$code)."'   where `id`='$id'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("Airline Updated Successfully"); 
        header("location:manage_airline.php");
    }
   else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:manage_airline.php");
    }
}

if (isset($_REQUEST['Del_Airline']))
{
    $query = "update `tbl_airline` set `del`='1'  where `id`='" . base64_decode($Del_Pmenu) . "'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("Airline Deleted Successfully"); 
        header("location:manage_airline.php");
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:manage_airline.php");
    }
}

if (isset($_REQUEST['Add_User']))
{
    $added_by = $_SESSION['user_id'];
    $created_on = date('Y-m-d H:i:s'); 
	$conn=$ttl->conn();
	$pic='/images/male.png';if($gender=='Female'){$pic='/images/female.png';}
	$password=md5($pass_val);
	 
    $query = "INSERT INTO `tbl_user` (`firstname`, `lastname`, `email`, `email2`, `phone`, `phone2`, `gender`, `address`, `pic`, `username`, `password`, `pass_val`, `user_type`, `last_login`, `added_by`, `created_on`, `status`, `del`) VALUES ('$firstname', '$lastname', '$email', '$email2', '$phone', '$phone2', '$gender', '$address', '$pic', '$username', '$password', '$pass_val', '0', '0000-00-00 00:00:00', '$added_by', '$created_on', '0', '0')";
    if(mysqli_query($conn,$query))
    {
		$id_user=mysqli_insert_id($conn);
		if(!empty($uer_type))
		{
			foreach($uer_type as $key =>$n)
			{
			  $id_uf= $uer_type[$key];
			  $inq="INSERT INTO `tbl_perm` (`id_user_menu`, `id_for`, `uf`, `added_by`, `added_on`) VALUES ('$id_user', '$id_uf', '1', '$added_by', '$created_on')"; 
			  mysqli_query($conn,$inq);
			} 
		}
		
		if(!empty($department))
		{
			foreach($department as $key =>$n)
			{
			   $id_uf= $department[$key];
			   $inq="INSERT INTO `tbl_perm` (`id_user_menu`, `id_for`, `uf`, `added_by`, `added_on`) VALUES ('$id_user', '$id_uf', '2', '$added_by', '$created_on')"; 
			   mysqli_query($conn,$inq) ;
			} 
		}  
        $ttl->alert_success("User Added Successfully"); 
        header("location:edit_user.php?id=".base64_encode($id_user));
    }
   else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time..");
        header("location:add_user.php");
    }
}

if (isset($_REQUEST['Update_User']))
{
    $added_by = $_SESSION['user_id'];
	$office_id = !empty($_POST['office_id']) ? (int)$_POST['office_id'] : '2';
    $created_on = date('Y-m-d H:i:s'); 
	$conn=$ttl->conn();
	$pic='/images/male.png';if($gender=='Female'){$pic='/images/female.png';}
	$password=md5($pass_val);
    $query = "Update `tbl_user` SET `firstname`='$firstname', `lastname`='$lastname', `email`='$email', `email2`='$email2', `phone`='$phone', `phone2`='$phone2', `gender`='$gender', `address`='$address', `office_id`='$office_id'  where `id`='$id'";
    if(mysqli_query($conn,$query))
    {  
        $ttl->alert_success("User Updated Successfully"); 
        header("location:edit_user.php?uf=1&id=".base64_encode($id));
    }
   else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
         header("location:edit_user.php?uf=1&id=".base64_encode($id));
    }
}

if (isset($_REQUEST['Update_User_Login']))
{
    $added_by = $_SESSION['user_id'];
    $created_on = date('Y-m-d H:i:s'); 
	$conn=$ttl->conn(); 
	$password=md5($pass_val);
    $query = "Update `tbl_user` SET `username`='$username',`password`='$password',`pass_val`='$pass_val'  where `id`='$id'";
    if(mysqli_query($conn,$query))
    {  
        $ttl->alert_success("User Login Detail Updated Successfully"); 
        header("location:edit_user.php?uf=2&id=".base64_encode($id));
    }
   else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
         header("location:edit_user.php?uf=2&id=".base64_encode($id));
    }
}


if (isset($_REQUEST['Add_Customer']))
{
    $added_by = $_SESSION['user_id'];
    $created_on = date('Y-m-d H:i:s'); 
	$conn=$ttl->conn();
	$pic='/images/male.png';if($gender=='Female'){$pic='/images/female.png';}
	$password=md5($pass_val);
	 
    $query = "INSERT INTO `tbl_user` (`firstname`, `lastname`, `email`, `email2`, `phone`, `phone2`, `gender`, `address`, `pic`, `username`, `password`, `pass_val`, `user_type`, `last_login`, `added_by`, `created_on`, `status`, `del`) VALUES ('$firstname', '$lastname', '$email', '$email2', '$phone', '$phone2', '$gender', '$address', '$pic', '$username', '$password', '$pass_val', '1', '0000-00-00 00:00:00', '$added_by', '$created_on', '0', '0')";
    if(mysqli_query($conn,$query))
    {
		$id_user=mysqli_insert_id($conn); 
        $ttl->alert_success("User Added Successfully"); 
        header("location:edit_user.php?id=".base64_encode($id_user));
    }
   else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
       header("location:add_user.php");
    }
}

if (isset($_REQUEST['Update_Customer']))
{
    $added_by = $_SESSION['user_id'];
    $created_on = date('Y-m-d H:i:s'); 
	$conn=$ttl->conn();
	$pic='/images/male.png';if($gender=='Female'){$pic='/images/female.png';}
	$password=md5($pass_val);
    $query = "Update `tbl_user` SET `firstname`='$firstname', `lastname`='$lastname', `email`='$email', `email2`='$email2', `phone`='$phone', `phone2`='$phone2', `gender`='$gender', `address`='$address'  where `id`='$id'";
    if(mysqli_query($conn,$query))
    {  
        $ttl->alert_success("Customer Updated Successfully"); 
        header("location:edit_customer.php?id=".base64_encode($id));
    }
   else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
         header("location:edit_customer.php?id=".base64_encode($id));
    }
}

if (isset($_REQUEST['Change_Customer_Pass']))
{
    $added_by = $_SESSION['user_id'];
    $created_on = date('Y-m-d H:i:s'); 
	$conn=$ttl->conn(); 
	if($new_pass==$confirm_pass)
	{
		$password=md5($new_pass);
		$query = "Update `tbl_user` SET  `pass_val`='$new_pass',  `password`='$password'  where `id`='$id'";
		if(mysqli_query($conn,$query))
		{  
			$ttl->alert_success("User Password Updated Successfully"); 
			header("location:edit_customer.php?id=".base64_encode($id));
		}
	   else
		{
			 $ttl->alert_danger("There is something wrong with server please try after some time.."); 
			 header("location:edit_customer.php?id=".base64_encode($id));
		}
	}
	else
	{
		$ttl->alert_danger("New Password Not Matching With Confirm Password.."); 
		header("location:edit_customer.php?id=".base64_encode($id));
	}
}




if (isset($_REQUEST['UpUserPERM']))
{
    $conn=$ttl->conn();
	 $added_by = $_SESSION['user_id'];
    $created_on = date('Y-m-d H:i:s'); 
	if(mysqli_num_rows(mysqli_query($conn,"select id from `tbl_perm` where `id_user_menu`='".$id_user_menu."' and `id_for`='".$id_for."' and `uf`='$uf'"))>0)
	{
	   mysqli_query($conn,"delete from `tbl_perm` where `id_user_menu`='".$id_user_menu."' and `id_for`='".$id_for."' and `uf`='$uf'");
	   echo "<small style='color: red;'>Pemission Removed Successfully</small>";
	}
	else
	{
	  mysqli_query($conn,"INSERT INTO `tbl_perm` (`id_user_menu`, `id_for`, `uf`, `added_by`, `added_on`) VALUES ('$id_user_menu', '$id_for', '$uf', '$added_by', '$created_on')");
	 echo "<small style='color: green;'>Pemission Assigned Successfully</small>";
	} 
	 
}


if (isset($_REQUEST['UpUserST']))
{
    $conn=$ttl->conn();
	$check = mysqli_query($conn,"select id from  `tbl_user`  where `id`='". $_REQUEST['ID']."' and `status`='1'");
    if (mysqli_num_rows($check)==0)
    {        
		mysqli_query($conn,"UPDATE `tbl_user` set `status`='1' where `id`='". $_REQUEST['ID']."'");
		$ttl->alert_success("User Blocked Successfully.."); 
    }
    else
    {
        mysqli_query($conn,"UPDATE `tbl_user` set `status`='0' where `id`='". $_REQUEST['ID']."'");
		$ttl->alert_success("User Un-Blocked Successfully..");  
    }
	$ttl->get_alert();
}

if (isset($_REQUEST['UpDelST']))
{
    $conn=$ttl->conn();
	$check = mysqli_query($conn,"select id from  `tbl_user`  where `id`='". $_REQUEST['ID']."' and `del`='1'");
    if (mysqli_num_rows($check)==0)
    {        
		mysqli_query($conn,"UPDATE `tbl_user` set `del`='1' where `id`='". $_REQUEST['ID']."'");
		$ttl->alert_success("User Deleted Successfully.."); 
    }
    else
    {
        mysqli_query($conn,"UPDATE `tbl_user` set `del`='0' where `id`='". $_REQUEST['ID']."'");
		$ttl->alert_success("User Un-Deleted Successfully..");  
    }
	$ttl->get_alert();
}

if (isset($_REQUEST['DEL_PNR']))
{
    $conn=$ttl->conn();
	mysqli_query($conn,"Delete from `tbl_pnr`  where `id`='". $ID."'"); 
	$ttl->alert_success("PNR Deleted Successfully.."); 
	$ttl->get_alert();
}

if (isset($_REQUEST['Quick_Ticket']))
{
    $added_by = $_SESSION['user_id'];
    $added_on = date('Y-m-d H:i:s'); 
	$conn=$ttl->conn(); 
	$cust_id=0;
	$sql="select * from `tbl_customer` where `id`!='0' and ( `phone1`='$phone1' ";   
	if(!empty($email)){ $sql.=" or `email`='$email' "; } 
	   $sql.=" )";  
	$check_sql=mysqli_query($conn,$sql);
	if(mysqli_num_rows($check_sql)==0)
	{
			 $c_query="INSERT INTO `tbl_customer` (`title`, `firstname`, `lastname`, `email`, `email2`, `phone1`, `phone2`, `company_name`, `added_by`, `edited_by`, `created_on`, `modified_on`, `status`, `del`) VALUES ('$id_title', '$first_name', '$last_name', '$email', '$email2', '$phone1', '$phone2' , '$company_name', '$added_by', '$added_by' , '$added_on', '$added_on', '0', '0')";
		     mysqli_query($conn,$c_query); 
			 $cust_id=mysqli_insert_id($conn); 
	}
	else
	{
		$cust_data=mysqli_fetch_assoc($check_sql);
		$cust_id=$cust_data['id']; 
	}  
	 
	 
   echo $query = "INSERT INTO `tbl_ticket` (`cust_id`, `id_title`, `first_name`, `last_name`, `email`, `email2`, `phone1`, `phone2`, `company_name`, `nationality`, `travel_type`, `origin`, `destination`, `departure_date`, `return_date`, `customer_type`, `source`, `refferal`, `tkt_status`, `follow_date`, `sold_date`, `lost_reason`, `added_by`, `edited_by`, `added_on`, `edited_on`, `del`) VALUES ('$cust_id', '$id_title', '$first_name', '$last_name', '$email', '$email2', '$phone1', '$phone2', '$company_name', '$nationality', '$travel_type', '".mysqli_real_escape_string($conn,$origin)."', '".mysqli_real_escape_string($conn,$destination)."', '$departure_date', '$return_date', '$customer_type', '$source', '$refferal', '$tkt_status', '$follow_date', '$sold_date', '$lost_reason', '$added_by', '$added_by', '$added_on', '$added_on', '$del')";
   if(mysqli_query($conn,$query))
    {  
		$docket_id=mysqli_insert_id($conn);
		$ttl->alert_success("Docket Created Successfully.."); 
		header("location:edit_ticket.php?docket_id=".base64_encode($docket_id));
    }
   else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
       header("location:create_ticket.php");
    } 
}

if (isset($_REQUEST['Create_Ticket']))
{
    // ensure session started
    if (!isset($_SESSION)) session_start();

    $added_by = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    $added_on = date('Y-m-d H:i:s');
    $conn     = $ttl->conn();

    // Office id coming from hidden field in create_ticket.php
    $office_id = isset($_REQUEST['office_id']) ? (int)$_REQUEST['office_id'] : 0;

    // Ticket Status fields
    $tkt_status   = isset($_REQUEST['tkt_status']) ? (int)$_REQUEST['tkt_status'] : 0;
    $follow_date  = !empty($_REQUEST['follow_date']) ? $_REQUEST['follow_date'] : '0000-00-00';
    $sold_date    = !empty($_REQUEST['sold_date'])   ? $_REQUEST['sold_date']   : '0000-00-00';
    $lost_reason  = isset($_REQUEST['lost_reason'])  ? (int)$_REQUEST['lost_reason'] : 0;
    $remarks_data = isset($_REQUEST['remarks_data']) ? trim($_REQUEST['remarks_data']) : '';

    // Defensive defaults for vars that may not be present
    $refferal = isset($_REQUEST['refferal']) ? trim($_REQUEST['refferal']) : '';
    $del      = isset($_REQUEST['del']) ? (int)$_REQUEST['del'] : 0;

    // Normalise based on status (same pattern as edit)
    if ($tkt_status == 33) {           // SOLD
        if ($sold_date == '0000-00-00') {
            $sold_date = date('Y-m-d');
        }
        $follow_date = '0000-00-00';
    } elseif ($tkt_status == 35) {     // LOST
        $sold_date   = '0000-00-00';
        $follow_date = '0000-00-00';
    } elseif ($tkt_status == 36) {     // FOLLOW UP
        $sold_date   = '0000-00-00';
        // lost_reason can stay
    } else {
        $follow_date = '0000-00-00';
        $sold_date   = '0000-00-00';
        $lost_reason = 0;
    }

    // --- read core fields (defensive) ---
    $id_title     = isset($_REQUEST['id_title']) ? $_REQUEST['id_title'] : '';
    $first_name   = isset($_REQUEST['first_name']) ? trim($_REQUEST['first_name']) : '';
    $last_name    = isset($_REQUEST['last_name']) ? trim($_REQUEST['last_name']) : '';
    $email        = isset($_REQUEST['email']) ? trim($_REQUEST['email']) : '';
    $email2       = isset($_REQUEST['email2']) ? trim($_REQUEST['email2']) : '';
    $phone1_raw   = isset($_REQUEST['phone1']) ? $_REQUEST['phone1'] : '';
    $phone2_raw   = isset($_REQUEST['phone2']) ? $_REQUEST['phone2'] : '';
    $company_name = isset($_REQUEST['company_name']) ? trim($_REQUEST['company_name']) : '';

    $nationality    = isset($_REQUEST['nationality']) ? $_REQUEST['nationality'] : '';
    $travel_type    = isset($_REQUEST['travel_type']) ? $_REQUEST['travel_type'] : '';
    $origin         = isset($_REQUEST['origin']) ? trim($_REQUEST['origin']) : '';
    $destination    = isset($_REQUEST['destination']) ? trim($_REQUEST['destination']) : '';
    $departure_date = isset($_REQUEST['departure_date']) ? $_REQUEST['departure_date'] : '';
    $return_date    = isset($_REQUEST['return_date']) ? $_REQUEST['return_date'] : '';
    $customer_type  = isset($_REQUEST['customer_type']) ? $_REQUEST['customer_type'] : '';
    $source         = isset($_REQUEST['source']) ? $_REQUEST['source'] : '';

    // normalize phone (strip non-digits)
    $phone1 = preg_replace('/\D+/', '', (string)$phone1_raw);
    $phone2 = preg_replace('/\D+/', '', (string)$phone2_raw);

    // passenger arrays (defensive)
    $p_first_name  = isset($_REQUEST['p_first_name']) ? (array)$_REQUEST['p_first_name'] : [];
    $p_last_name   = isset($_REQUEST['p_last_name']) ? (array)$_REQUEST['p_last_name'] : [];
    $p_type        = isset($_REQUEST['p_type']) ? (array)$_REQUEST['p_type'] : [];
    $p_age         = isset($_REQUEST['p_age']) ? (array)$_REQUEST['p_age'] : [];
    $p_nationality = isset($_REQUEST['p_nationality']) ? (array)$_REQUEST['p_nationality'] : [];
    $p_visa_status = isset($_REQUEST['p_visa_status']) ? (array)$_REQUEST['p_visa_status'] : [];

    // -----------------------------
    // Customer lookup - only on non-empty fields (fixes matching empty phone2)
    // -----------------------------
    $cust_id = 0;
    $where = [];
    if ($phone1 !== '') { $where[] = "`phone1`='" . mysqli_real_escape_string($conn, $phone1) . "'"; }
    if ($phone2 !== '') { $where[] = "`phone2`='" . mysqli_real_escape_string($conn, $phone2) . "'"; }
    if ($email !== '')  { $where[] = "`email`='" . mysqli_real_escape_string($conn, $email) . "'"; }
    if ($email2 !== '') { $where[] = "`email2`='" . mysqli_real_escape_string($conn, $email2) . "'"; }

    if (!empty($where)) {
        $sql = "SELECT id FROM `tbl_customer` WHERE (" . implode(' OR ', $where) . ") LIMIT 1";
        $check_sql = mysqli_query($conn, $sql);
        if ($check_sql && mysqli_num_rows($check_sql) > 0) {
            $cust_data = mysqli_fetch_assoc($check_sql);
            $cust_id = (int)$cust_data['id'];
        } else {
            $cust_id = 0;
        }
    } else {
        // no identifiers provided
        $cust_id = 0;
    }

    // If customer not found, insert new
    if ($cust_id == 0)
    {
        $c_q = "INSERT INTO `tbl_customer`
            (`title`, `firstname`, `lastname`, `email`, `email2`, `phone1`, `phone2`, `company_name`, `added_by`, `edited_by`, `created_on`, `modified_on`, `status`, `del`)
            VALUES (
                '" . mysqli_real_escape_string($conn, $id_title) . "',
                '" . mysqli_real_escape_string($conn, $first_name) . "',
                '" . mysqli_real_escape_string($conn, $last_name) . "',
                '" . mysqli_real_escape_string($conn, $email) . "',
                '" . mysqli_real_escape_string($conn, $email2) . "',
                '" . mysqli_real_escape_string($conn, $phone1) . "',
                '" . mysqli_real_escape_string($conn, $phone2) . "',
                '" . mysqli_real_escape_string($conn, $company_name) . "',
                '$added_by', '$added_by', '$added_on', '$added_on', '0', '0'
            )";
        mysqli_query($conn, $c_q);
        $cust_id = (int)mysqli_insert_id($conn);
    }

    // -----------------------------
    // Insert ticket
    // -----------------------------
    $esc_origin = mysqli_real_escape_string($conn, $origin);
    $esc_destination = mysqli_real_escape_string($conn, $destination);

    $query = "INSERT INTO `tbl_ticket`
    (`cust_id`, `id_title`, `office_id`, `first_name`, `last_name`, `email`, `email2`, `phone1`, `phone2`, `company_name`, `nationality`, `travel_type`, `origin`, `destination`, `departure_date`, `return_date`, `customer_type`, `source`, `refferal`, `tkt_status`, `follow_date`, `sold_date`, `lost_reason`, `added_by`, `edited_by`, `added_on`, `edited_on`, `id_concern`, `id_sconcern`, `id_cstatus`, `del`)
    VALUES (
        '" . (int)$cust_id . "',
        '" . mysqli_real_escape_string($conn, $id_title) . "',
        '" . (int)$office_id . "',
        '" . mysqli_real_escape_string($conn, $first_name) . "',
        '" . mysqli_real_escape_string($conn, $last_name) . "',
        '" . mysqli_real_escape_string($conn, $email) . "',
        '" . mysqli_real_escape_string($conn, $email2) . "',
        '" . mysqli_real_escape_string($conn, $phone1) . "',
        '" . mysqli_real_escape_string($conn, $phone2) . "',
        '" . mysqli_real_escape_string($conn, $company_name) . "',
        '" . mysqli_real_escape_string($conn, $nationality) . "',
        '" . mysqli_real_escape_string($conn, $travel_type) . "',
        '$esc_origin',
        '$esc_destination',
        '" . mysqli_real_escape_string($conn, $departure_date) . "',
        '" . mysqli_real_escape_string($conn, $return_date) . "',
        '" . mysqli_real_escape_string($conn, $customer_type) . "',
        '" . mysqli_real_escape_string($conn, $source) . "',
        '" . mysqli_real_escape_string($conn, $refferal) . "',
        '" . (int)$tkt_status . "',
        '" . mysqli_real_escape_string($conn, $follow_date) . "',
        '" . mysqli_real_escape_string($conn, $sold_date) . "',
        '" . (int)$lost_reason . "',
        '$added_by', '$added_by', '$added_on', '$added_on',
        '0','0','0','" . (int)$del . "'
    )";

    if(mysqli_query($conn,$query))
    {
        $docket_id=mysqli_insert_id($conn);

        // -----------------------------
        // Passengers
        // -----------------------------
        if(isset($_REQUEST['p_first_name']))
        {
            for($i=0;$i<count($p_first_name);$i++)
            {
                if(trim($p_first_name[$i])!="")
                {
                    $pf = mysqli_real_escape_string($conn, $p_first_name[$i]);
                    $pl = mysqli_real_escape_string($conn, isset($p_last_name[$i]) ? $p_last_name[$i] : '');
                    $pt = mysqli_real_escape_string($conn, isset($p_type[$i]) ? $p_type[$i] : '');
                    $pa = isset($p_age[$i]) ? (int)$p_age[$i] : 0;
                    $pn = mysqli_real_escape_string($conn, isset($p_nationality[$i]) ? $p_nationality[$i] : '');
                    $pv = mysqli_real_escape_string($conn, isset($p_visa_status[$i]) ? $p_visa_status[$i] : '');

                    $p_insert="INSERT INTO `tbl_passenger` (`docket_id`, `first_name`, `last_name`, `type`, `age`, `nationality`, `visa_status`) VALUES ('" . (int)$docket_id . "', '$pf', '$pl', '$pt', '" . (int)$pa . "', '$pn', '$pv')";
                    mysqli_query($conn,$p_insert);
                }
            }
        }

        // -----------------------------
        // Flights
        // -----------------------------
        if(isset($_REQUEST['flight_pnr']))
        {
            $flight_pnr = (array)$_REQUEST['flight_pnr'];
            $flight_airline = isset($_REQUEST['flight_airline']) ? (array)$_REQUEST['flight_airline'] : [];
            $flight_adult = isset($_REQUEST['flight_adult']) ? (array)$_REQUEST['flight_adult'] : [];
            $flight_child = isset($_REQUEST['flight_child']) ? (array)$_REQUEST['flight_child'] : [];
            $flight_infant = isset($_REQUEST['flight_infant']) ? (array)$_REQUEST['flight_infant'] : [];
            $flight_supplier = isset($_REQUEST['flight_supplier']) ? (array)$_REQUEST['flight_supplier'] : [];
            $flight_departure_date = isset($_REQUEST['flight_departure_date']) ? (array)$_REQUEST['flight_departure_date'] : [];
            $flight_return_date = isset($_REQUEST['flight_return_date']) ? (array)$_REQUEST['flight_return_date'] : [];
            $flight_cust_price = isset($_REQUEST['flight_cust_price']) ? (array)$_REQUEST['flight_cust_price'] : [];
            $flight_comp_cost = isset($_REQUEST['flight_comp_cost']) ? (array)$_REQUEST['flight_comp_cost'] : [];
            $flight_tkt_st = isset($_REQUEST['flight_tkt_st']) ? (array)$_REQUEST['flight_tkt_st'] : [];

            for($i=0;$i<count($flight_pnr);$i++)
            {
                if(trim($flight_pnr[$i])!="")
                {
                    $custp = isset($flight_cust_price[$i]) && $flight_cust_price[$i] !== '' ? (float)$flight_cust_price[$i] : 0;
                    $compp = isset($flight_comp_cost[$i]) && $flight_comp_cost[$i] !== '' ? (float)$flight_comp_cost[$i] : 0;
                    $margin=round($custp - $compp,2);

                    $flight_pnr_query="INSERT INTO `tbl_pnr` (`docket_id`, `pnr_ctry_dest`, `al_psp_htl`, `adult`, `child`, `infant`, `supplier`, `departure_date`, `return_date`, `comp_cost`, `cust_price`, `margin`, `tkt_st`, `updated_by`, `updated_on`, `added_by`, `added_on`, `uf`, `del`) VALUES ('" . (int)$docket_id . "', '" . mysqli_real_escape_string($conn, $flight_pnr[$i]) . "', '" . mysqli_real_escape_string($conn, isset($flight_airline[$i]) ? $flight_airline[$i] : '') . "', '" . (int)(isset($flight_adult[$i]) ? $flight_adult[$i] : 0) . "', '" . (int)(isset($flight_child[$i]) ? $flight_child[$i] : 0) . "', '" . (int)(isset($flight_infant[$i]) ? $flight_infant[$i] : 0) . "', '" . (int)(isset($flight_supplier[$i]) ? $flight_supplier[$i] : 0) . "', '" . mysqli_real_escape_string($conn, isset($flight_departure_date[$i]) ? $flight_departure_date[$i] : '0000-00-00 00:00:00') . "', '" . mysqli_real_escape_string($conn, isset($flight_return_date[$i]) ? $flight_return_date[$i] : '0000-00-00 00:00:00') . "', '" . mysqli_real_escape_string($conn, $compp) . "', '" . mysqli_real_escape_string($conn, $custp) . "', '" . mysqli_real_escape_string($conn, $margin) . "', '" . mysqli_real_escape_string($conn, (isset($flight_tkt_st[$i]) ? $flight_tkt_st[$i] : 0)) . "', '$added_by', '$added_on', '$added_by', '$added_on', '1', '0')";
                    mysqli_query($conn,$flight_pnr_query);
                }
            }
        }

        // -----------------------------
        // Hotels
        // -----------------------------
        if(isset($_REQUEST['hotel_destination']))
        {
            $hotel_destination = (array)$_REQUEST['hotel_destination'];
            $hotel_name = isset($_REQUEST['hotel_name']) ? (array)$_REQUEST['hotel_name'] : [];
            $hotel_adult = isset($_REQUEST['hotel_adult']) ? (array)$_REQUEST['hotel_adult'] : [];
            $hotel_child = isset($_REQUEST['hotel_child']) ? (array)$_REQUEST['hotel_child'] : [];
            $hotel_supplier = isset($_REQUEST['hotel_supplier']) ? (array)$_REQUEST['hotel_supplier'] : [];
            $check_in = isset($_REQUEST['check_in']) ? (array)$_REQUEST['check_in'] : [];
            $check_out = isset($_REQUEST['check_out']) ? (array)$_REQUEST['check_out'] : [];
            $hotel_cust_price = isset($_REQUEST['hotel_cust_price']) ? (array)$_REQUEST['hotel_cust_price'] : [];
            $hotel_comp_cost = isset($_REQUEST['hotel_comp_cost']) ? (array)$_REQUEST['hotel_comp_cost'] : [];

            for($i=0;$i<count($hotel_destination);$i++)
            {
                if(trim($hotel_destination[$i])!="")
                {
                    $custp = isset($hotel_cust_price[$i]) && $hotel_cust_price[$i] !== '' ? (float)$hotel_cust_price[$i] : 0;
                    $compp = isset($hotel_comp_cost[$i]) && $hotel_comp_cost[$i] !== '' ? (float)$hotel_comp_cost[$i] : 0;
                    $margin=round($custp - $compp,2);

                    $hotel_pnr_query="INSERT INTO `tbl_pnr` (`docket_id`, `pnr_ctry_dest`, `al_psp_htl`, `adult`, `child`, `infant`, `supplier`, `departure_date`, `return_date`, `comp_cost`, `cust_price`, `margin`, `tkt_st`, `updated_by`, `updated_on`, `added_by`, `added_on`, `uf`, `del`) VALUES ('" . (int)$docket_id . "', '" . mysqli_real_escape_string($conn, $hotel_destination[$i]) . "', '" . mysqli_real_escape_string($conn, isset($hotel_name[$i]) ? $hotel_name[$i] : '') . "', '" . (int)(isset($hotel_adult[$i]) ? $hotel_adult[$i] : 0) . "', '" . (int)(isset($hotel_child[$i]) ? $hotel_child[$i] : 0) . "', '0', '" . (int)(isset($hotel_supplier[$i]) ? $hotel_supplier[$i] : 0) . "', '" . mysqli_real_escape_string($conn, isset($check_in[$i]) ? $check_in[$i] : '0000-00-00 00:00:00') . "', '" . mysqli_real_escape_string($conn, isset($check_out[$i]) ? $check_out[$i] : '0000-00-00 00:00:00') . "', '" . mysqli_real_escape_string($conn, $compp) . "', '" . mysqli_real_escape_string($conn, $custp) . "', '" . mysqli_real_escape_string($conn, $margin) . "', '0', '$added_by', '$added_on', '$added_by', '$added_on', '2', '0')";
                    mysqli_query($conn,$hotel_pnr_query);
                }
            }
        }

        // -----------------------------
        // Visas
        // -----------------------------
        if(isset($_REQUEST['country_name']))
        {
            $country_name = (array)$_REQUEST['country_name'];
            $passport_detail = isset($_REQUEST['passport_detail']) ? (array)$_REQUEST['passport_detail'] : [];
            $visa_supplier = isset($_REQUEST['visa_supplier']) ? (array)$_REQUEST['visa_supplier'] : [];
            $visa_cust_price = isset($_REQUEST['visa_cust_price']) ? (array)$_REQUEST['visa_cust_price'] : [];
            $visa_comp_cost = isset($_REQUEST['visa_comp_cost']) ? (array)$_REQUEST['visa_comp_cost'] : [];

            for($i=0;$i<count($country_name);$i++)
            {
                if(trim($country_name[$i])!="")
                {
                    $custp = isset($visa_cust_price[$i]) && $visa_cust_price[$i] !== '' ? (float)$visa_cust_price[$i] : 0;
                    $compp = isset($visa_comp_cost[$i]) && $visa_comp_cost[$i] !== '' ? (float)$visa_comp_cost[$i] : 0;
                    $margin=round($custp - $compp,2);

                    $visa_pnr_query="INSERT INTO `tbl_pnr` (`docket_id`, `pnr_ctry_dest`, `al_psp_htl`, `adult`, `child`, `infant`, `supplier`, `departure_date`, `return_date`, `comp_cost`, `cust_price`, `margin`, `tkt_st`, `updated_by`, `updated_on`, `added_by`, `added_on`, `uf`, `del`) VALUES ('" . (int)$docket_id . "', '" . mysqli_real_escape_string($conn, $country_name[$i]) . "', '" . mysqli_real_escape_string($conn, isset($passport_detail[$i]) ? $passport_detail[$i] : '') . "', '0', '0', '0', '" . (int)(isset($visa_supplier[$i]) ? $visa_supplier[$i] : 0) . "', '0000-00-00 00:00:00', '0000-00-00 00:00:00', '" . mysqli_real_escape_string($conn, $compp) . "', '" . mysqli_real_escape_string($conn, $custp) . "', '" . mysqli_real_escape_string($conn, $margin) . "', '0', '$added_by', '$added_on', '$added_by', '$added_on', '3', '0')";
                    mysqli_query($conn,$visa_pnr_query);
                }
            }
        }

        // -----------------------------
        // Transport (matches Add_Transport HTML fields)
        // fields: trans_from[], trans_to[], trans_vehicle[], trans_date[], trans_supplier[], trans_comp_cost[], trans_cust_price[]
        // uf = 4
        // -----------------------------
        if (isset($_REQUEST['trans_from']) && is_array($_REQUEST['trans_from'])) {
            $trans_from = (array)$_REQUEST['trans_from'];
            $trans_to = isset($_REQUEST['trans_to']) ? (array)$_REQUEST['trans_to'] : [];
            $trans_vehicle = isset($_REQUEST['trans_vehicle']) ? (array)$_REQUEST['trans_vehicle'] : [];
            $trans_date = isset($_REQUEST['trans_date']) ? (array)$_REQUEST['trans_date'] : [];
            $trans_supplier = isset($_REQUEST['trans_supplier']) ? (array)$_REQUEST['trans_supplier'] : [];
            $trans_comp_cost = isset($_REQUEST['trans_comp_cost']) ? (array)$_REQUEST['trans_comp_cost'] : [];
            $trans_cust_price = isset($_REQUEST['trans_cust_price']) ? (array)$_REQUEST['trans_cust_price'] : [];

            for ($i = 0; $i < count($trans_from); $i++) {
                $from = isset($trans_from[$i]) ? trim($trans_from[$i]) : '';
                $to = isset($trans_to[$i]) ? trim($trans_to[$i]) : '';
                $vehicle = isset($trans_vehicle[$i]) ? trim($trans_vehicle[$i]) : '';
                $name = $from;
                if ($to !== '') $name = $name !== '' ? $name . ' → ' . $to : $to;
                if ($vehicle !== '') $name .= ($name !== '' ? ' - ' : '') . $vehicle;

                $date_from = isset($trans_date[$i]) && trim($trans_date[$i]) !== '' ? $trans_date[$i] : '0000-00-00 00:00:00';
                $supplier = isset($trans_supplier[$i]) && $trans_supplier[$i] !== '' ? (int)$trans_supplier[$i] : 0;
                $custp = isset($trans_cust_price[$i]) && $trans_cust_price[$i] !== '' ? (float)$trans_cust_price[$i] : 0;
                $compp = isset($trans_comp_cost[$i]) && $trans_comp_cost[$i] !== '' ? (float)$trans_comp_cost[$i] : 0;
                $margin = round($custp - $compp, 2);

                if ($name === '' && $compp == 0 && $custp == 0 && $supplier == 0) {
                    error_log("Transport: skipped empty index $i");
                    continue;
                }

                $trans_q = "INSERT INTO `tbl_pnr`
                    (`docket_id`, `pnr_ctry_dest`, `al_psp_htl`, `adult`, `child`, `infant`, `supplier`,
                     `departure_date`, `return_date`, `comp_cost`, `cust_price`, `margin`, `tkt_st`,
                     `updated_by`, `updated_on`, `added_by`, `added_on`, `uf`, `del`)
                    VALUES (
                        '" . (int)$docket_id . "',
                        '" . mysqli_real_escape_string($conn, $name) . "',
                        '',
                        '0', '0', '0',
                        '" . (int)$supplier . "',
                        '" . mysqli_real_escape_string($conn, $date_from) . "',
                        '0000-00-00 00:00:00',
                        '" . mysqli_real_escape_string($conn, $compp) . "',
                        '" . mysqli_real_escape_string($conn, $custp) . "',
                        '" . mysqli_real_escape_string($conn, $margin) . "',
                        '0', '$added_by', '$added_on', '$added_by', '$added_on', '4', '0'
                    )";
                if (!mysqli_query($conn, $trans_q)) {
                    error_log("Transport insert failed at index $i: " . mysqli_error($conn));
                }
            }
        }

        // -----------------------------
        // Activities (matches Add_Activity)
        // fields: activity_name[], activity_location[], activity_date[], activity_supplier[], activity_comp_cost[], activity_cust_price[]
        // uf = 5
        // -----------------------------
        if (isset($_REQUEST['activity_name']) && is_array($_REQUEST['activity_name'])) {
            $activity_name = (array)$_REQUEST['activity_name'];
            $activity_location = isset($_REQUEST['activity_location']) ? (array)$_REQUEST['activity_location'] : [];
            $activity_date = isset($_REQUEST['activity_date']) ? (array)$_REQUEST['activity_date'] : [];
            $activity_supplier = isset($_REQUEST['activity_supplier']) ? (array)$_REQUEST['activity_supplier'] : [];
            $activity_comp_cost = isset($_REQUEST['activity_comp_cost']) ? (array)$_REQUEST['activity_comp_cost'] : [];
            $activity_cust_price = isset($_REQUEST['activity_cust_price']) ? (array)$_REQUEST['activity_cust_price'] : [];

            for ($i = 0; $i < count($activity_name); $i++) {
                $an = isset($activity_name[$i]) ? trim($activity_name[$i]) : '';
                $al = isset($activity_location[$i]) ? trim($activity_location[$i]) : '';
                $name = $an;
                if ($al !== '') $name = $name !== '' ? $name . ' - ' . $al : $al;

                $date_from = isset($activity_date[$i]) && trim($activity_date[$i]) !== '' ? $activity_date[$i] : '0000-00-00 00:00:00';
                $supplier = isset($activity_supplier[$i]) && $activity_supplier[$i] !== '' ? (int)$activity_supplier[$i] : 0;
                $custp = isset($activity_cust_price[$i]) && $activity_cust_price[$i] !== '' ? (float)$activity_cust_price[$i] : 0;
                $compp = isset($activity_comp_cost[$i]) && $activity_comp_cost[$i] !== '' ? (float)$activity_comp_cost[$i] : 0;
                $margin = round($custp - $compp, 2);

                if ($name === '' && $compp == 0 && $custp == 0 && $supplier == 0) {
                    error_log("Activity: skipped empty index $i");
                    continue;
                }

                $act_q = "INSERT INTO `tbl_pnr`
                    (`docket_id`, `pnr_ctry_dest`, `al_psp_htl`, `adult`, `child`, `infant`, `supplier`,
                     `departure_date`, `return_date`, `comp_cost`, `cust_price`, `margin`, `tkt_st`,
                     `updated_by`, `updated_on`, `added_by`, `added_on`, `uf`, `del`)
                    VALUES (
                        '" . (int)$docket_id . "',
                        '" . mysqli_real_escape_string($conn, $name) . "',
                        '',
                        '0', '0', '0',
                        '" . (int)$supplier . "',
                        '" . mysqli_real_escape_string($conn, $date_from) . "',
                        '0000-00-00 00:00:00',
                        '" . mysqli_real_escape_string($conn, $compp) . "',
                        '" . mysqli_real_escape_string($conn, $custp) . "',
                        '" . mysqli_real_escape_string($conn, $margin) . "',
                        '0', '$added_by', '$added_on', '$added_by', '$added_on', '5', '0'
                    )";
                if (!mysqli_query($conn, $act_q)) {
                    error_log("Activity insert failed at index $i: " . mysqli_error($conn));
                }
            }
        }

        // -----------------------------
        // Sightseeing (matches Add_Sightseeing)
        // fields: sight_place[], sight_city[], sight_date[], sight_supplier[], sight_comp_cost[], sight_cust_price[]
        // uf = 6
        // -----------------------------
        if (isset($_REQUEST['sight_place']) && is_array($_REQUEST['sight_place'])) {
            $sight_place = (array)$_REQUEST['sight_place'];
            $sight_city  = isset($_REQUEST['sight_city']) ? (array)$_REQUEST['sight_city'] : [];
            $sight_date  = isset($_REQUEST['sight_date']) ? (array)$_REQUEST['sight_date'] : [];
            $sight_supplier = isset($_REQUEST['sight_supplier']) ? (array)$_REQUEST['sight_supplier'] : [];
            $sight_comp_cost = isset($_REQUEST['sight_comp_cost']) ? (array)$_REQUEST['sight_comp_cost'] : [];
            $sight_cust_price = isset($_REQUEST['sight_cust_price']) ? (array)$_REQUEST['sight_cust_price'] : [];

            for ($i = 0; $i < count($sight_place); $i++) {
                $place = isset($sight_place[$i]) ? trim($sight_place[$i]) : '';
                $city  = isset($sight_city[$i]) ? trim($sight_city[$i]) : '';
                $name  = $place !== '' ? $place : '';
                if ($city !== '') {
                    $name = $name !== '' ? $name . ' - ' . $city : $city;
                }

                $custp = isset($sight_cust_price[$i]) && $sight_cust_price[$i] !== '' ? (float)$sight_cust_price[$i] : 0.0;
                $compp = isset($sight_comp_cost[$i]) && $sight_comp_cost[$i] !== '' ? (float)$sight_comp_cost[$i] : 0.0;
                $supplier = isset($sight_supplier[$i]) && $sight_supplier[$i] !== '' ? (int)$sight_supplier[$i] : 0;
                $date_from = isset($sight_date[$i]) && trim($sight_date[$i]) !== '' ? $sight_date[$i] : '0000-00-00 00:00:00';

                $margin = round($custp - $compp, 2);

                if ($name === '' && $compp == 0 && $custp == 0 && $supplier == 0) {
                    error_log("Sightseeing: skipped empty index $i");
                    continue;
                }

                $sight_q = "INSERT INTO `tbl_pnr`
                    (`docket_id`, `pnr_ctry_dest`, `al_psp_htl`, `adult`, `child`, `infant`, `supplier`,
                     `departure_date`, `return_date`, `comp_cost`, `cust_price`, `margin`, `tkt_st`,
                     `updated_by`, `updated_on`, `added_by`, `added_on`, `uf`, `del`)
                    VALUES (
                        '" . (int)$docket_id . "',
                        '" . mysqli_real_escape_string($conn, $name) . "',
                        '',
                        '0', '0', '0',
                        '" . (int)$supplier . "',
                        '" . mysqli_real_escape_string($conn, $date_from) . "',
                        '0000-00-00 00:00:00',
                        '" . mysqli_real_escape_string($conn, $compp) . "',
                        '" . mysqli_real_escape_string($conn, $custp) . "',
                        '" . mysqli_real_escape_string($conn, $margin) . "',
                        '0', '$added_by', '$added_on', '$added_by', '$added_on', '6', '0'
                    )";

                if (!mysqli_query($conn, $sight_q)) {
                    error_log("Sightseeing insert failed at index $i: " . mysqli_error($conn) . " -- SQL: " . substr($sight_q,0,300));
                }
            }
        } else {
            // no sightseeing blocks submitted
            error_log("Sightseeing: request has no sight_place[] array");
        }

        // -----------------------------
        // Documents (existing)
        // -----------------------------
        if (!empty($_FILES['documents']['error'])) {
            foreach($_FILES['documents']['error'] as $k=>$v)
            {
                if ($v !== UPLOAD_ERR_OK) continue;
                $ext = strtolower(pathinfo($_FILES["documents"]["name"][$k], PATHINFO_EXTENSION));
                $filename =  $docket_id . "_" . date("YmdHi_") . uniqid() . '.' . $ext;
                $file_size = (int)$_FILES["documents"]["size"][$k];
                $file_type = mime_content_type($_FILES["documents"]["tmp_name"][$k]);
                $target_dir = __DIR__ . '/attachment/';
                if (!is_dir($target_dir)) mkdir($target_dir, 0755, true);
                $target_file = $target_dir . $filename;
                if(move_uploaded_file($_FILES["documents"]["tmp_name"][$k], $target_file))
                {
                    $doc_query="INSERT INTO `tbl_document` (`docket_id`, `file_name`, `file_path`, `file_size`, `file_type`, `uf`, `added_by`, `added_on`) VALUES ('" . (int)$docket_id . "', '" . mysqli_real_escape_string($conn, $filename) . "', '" . mysqli_real_escape_string($conn, $target_file) . "', '" . (int)$file_size . "', '" . mysqli_real_escape_string($conn, $file_type) . "', '1', '$added_by', '$added_on')";
                    mysqli_query($conn,$doc_query);
                }
            }
        }

        // -----------------------------
        // Remarks (existing)
        // -----------------------------
        if (!empty($remarks_data)) {
            if ($added_by == "2025") {
                $added_by = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : $added_by;
            }
            if ($added_on == "0000-00-00 00:00:00") {
                $added_on = date("Y-m-d H:i:s");
            }

            $remarks_query = "INSERT INTO `tbl_remark` (`docket_id`, `remark`, `remark_date`, `remark_by`, `uf`)
                              VALUES ('" . (int)$docket_id . "', '" . mysqli_real_escape_string($conn, $remarks_data) . "', '" . mysqli_real_escape_string($conn, $added_on) . "', '" . (int)$added_by . "', '1')";
            mysqli_query($conn,$remarks_query);
        }

        $ttl->alert_success("Docket Created Successfully..");
        header("location:edit_ticket.php?docket_id=".base64_encode($docket_id));
        exit;
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time..");
        header("location:create_ticket.php");
        exit;
    }
}

if (isset($_REQUEST['Update_SP_Ticket']))
{
	$edited_by = $_SESSION['user_id'];
    $edited_on = date('Y-m-d H:i:s'); 
	$conn=$ttl->conn(); 
	$update_query = "UPDATE `tbl_ticket` SET `id_concern`='$id_concern', `id_sconcern`='$id_sconcern', `id_cstatus`='$id_cstatus'  where `id`='$docket_id'";
	mysqli_query($conn,$update_query);
	
	if(!empty($sp_checks))
	{
		foreach($sp_checks as $sp_check)
		{ 
			mysqli_query($conn,"UPDATE `tbl_passenger` SET `sp_check`='1' where `id`='$sp_check'"); 
		}
	}
	
	if(!empty($remarks_data))
	{
		$remarks_query="INSERT INTO `tbl_remark` (`docket_id`, `remark`, `remark_date`, `remark_by`, `uf`) VALUES ('$docket_id', '".mysqli_real_escape_string($conn, $remarks_data)."', '$edited_on', '$edited_by', '2')";
		mysqli_query($conn,$remarks_query);	 
	} 
	
	header("location:edit_ticket.php?uf=2&docket_id=".base64_encode($docket_id));
	$ttl->alert_success("Docket Updated Successfully.."); 
}

if (isset($_REQUEST['Update_Ticket']))
{
    $conn = $ttl->conn();

    // --- Basic meta ---
    $reward_response = "-";
    $edited_by       = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    $edited_on       = date('Y-m-d H:i:s');
    $docket_id       = isset($_REQUEST['docket_id']) ? (int)$_REQUEST['docket_id'] : 0;

    // --- Ticket status & follow-up fields ---
    $tkt_status  = isset($_REQUEST['tkt_status']) ? (int)$_REQUEST['tkt_status'] : 0;
    $lost_reason = isset($_REQUEST['lost_reason']) ? (int)$_REQUEST['lost_reason'] : 0;

    // Dates defaults
    $follow_date = !empty($_REQUEST['follow_date']) ? $_REQUEST['follow_date'] : '0000-00-00';
    $sold_date   = !empty($_REQUEST['sold_date'])   ? $_REQUEST['sold_date']   : '0000-00-00';

    // --- Office ID based on logged-in user ---
    $office_id = 0;
    if (!empty($_SESSION['user_id'])) {
        $u_id = (int)$_SESSION['user_id'];
        $u_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT office_id FROM tbl_user WHERE id=".$u_id));
        if (!empty($u_row['office_id'])) {
            $office_id = (int)$u_row['office_id'];
        }
    }

    // --- Main ticket update ---
    $update_query = "
        UPDATE `tbl_ticket` SET 
            `id_title`      = '$id_title',
            `first_name`    = '$first_name',
            `last_name`     = '$last_name',
            `email`         = '$email',
            `email2`        = '$email2',
            `phone1`        = '$phone1',
            `phone2`        = '$phone2',
            `company_name`  = '$company_name',
            `nationality`   = '$nationality',
            `travel_type`   = '$travel_type',
            `origin`        = '".mysqli_real_escape_string($conn, $origin)."',
            `destination`   = '".mysqli_real_escape_string($conn, $destination)."',
            `departure_date`= '$departure_date',
            `return_date`   = '$return_date',
            `customer_type` = '$customer_type',
            `source`        = '$source',
            `tkt_status`    = '$tkt_status',
            `follow_date`   = '$follow_date',
            `sold_date`     = '$sold_date',
            `lost_reason`   = '$lost_reason',
            `edited_by`     = '$edited_by',
            `edited_on`     = '$edited_on',
            `office_id`     = '$office_id'
        WHERE `id` = '$docket_id'
    ";
    mysqli_query($conn, $update_query);


    // add reward points if status is 'SOLD' (ID = 33)
    function generateRandomString($length = 10) {
        return substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, $length);
    }

    // Check if the ticket status is 'sold'
    if ($tkt_status == 33) {
        // Fetch the total amount
        $amount_query = "SELECT SUM(cust_price) as total_amount FROM tbl_pnr WHERE `docket_id`='$docket_id'";
        $result = mysqli_query($conn, $amount_query);
        $row = mysqli_fetch_assoc($result);
        $total_amount = $row['total_amount'];

        // Calculate reward
        $reward = (1 * $total_amount) / 100;

        // Fetch the customer ID
        $cust_id_query = "SELECT cust_id FROM tbl_ticket WHERE `id`='$docket_id'";
        $result = mysqli_query($conn, $cust_id_query);
        $row = mysqli_fetch_assoc($result);
        $cust_id = $row['cust_id'];

        // Generate a unique transaction ID
        do {
            $transaction_id = generateRandomString(10);
            $check_query = "SELECT COUNT(*) as count FROM `tbl_rewards` WHERE `transaction_id` = '$transaction_id'";
            $result = mysqli_query($conn, $check_query);
            $row = mysqli_fetch_assoc($result);
        } while ($row['count'] > 0);

        // Insert the reward into the tbl_reward_schedule table
        $reward_query = "
            INSERT INTO `tbl_reward_schedule`
                (`ticket_id`, `user_id`, `departure_date`, `reward_points`, `reward_status`, `transaction_id`, `processed_on`) 
            VALUES 
                ('$docket_id', '$cust_id', '$departure_date', '$reward', 'pending', '$transaction_id', NULL)
        ";

        if (!mysqli_query($conn, $reward_query)) {
            echo "Error: " . mysqli_error($conn);
        }
    }


    if(isset($_REQUEST['p_first_name']))
    {  
        for($i=0;$i<count($p_first_name);$i++)
        { 
            if($p_first_name[$i]!="")
            { 
                $p_insert="INSERT INTO `tbl_passenger` (`docket_id`, `first_name`, `last_name`, `type`, `age`, `nationality`, `visa_status`) VALUES ('$docket_id', '".$p_first_name[$i]."', '".$p_last_name[$i]."', '".$p_type[$i]."', '".$p_age[$i]."', '".$p_nationality[$i]."', '".$p_visa_status[$i]."')";
                mysqli_query($conn,$p_insert);	 
            }
        }
    }
    
    if(isset($_REQUEST['passenger_ids']))
    {
        foreach($passenger_ids as $passenger_id)
        { 
           $first_name="first_name_".$passenger_id; $first_name=$_REQUEST[$first_name];
           $last_name="last_name_".$passenger_id; $last_name=$_REQUEST[$last_name];
           $type="type_".$passenger_id; $type=$_REQUEST[$type];
           $age="age_".$passenger_id; $age=$_REQUEST[$age];
           $nationality="nationality_".$passenger_id; $nationality=$_REQUEST[$nationality];
           $visa_status="visa_status_".$passenger_id; $visa_status=$_REQUEST[$visa_status];
           $p_update="UPDATE  `tbl_passenger` SET  `first_name`='$first_name', `last_name`='$last_name', `type`='$type', `age`='$age', `nationality`='$nationality', `visa_status`='$visa_status' where `id`='$passenger_id'";
           mysqli_query($conn,$p_update);	 
        }
    }
    
    if(isset($_REQUEST['flight_pnr']))
    {  
        for($i=0;$i<count($flight_pnr);$i++)
        { 
            if($flight_pnr[$i]!="")
            { 
                if(empty($flight_cust_price[$i])){$flight_cust_price[$i]=0;}
                if(empty($flight_comp_cost[$i])){$flight_comp_cost[$i]=0;}
                $margin=round($flight_cust_price[$i]-$flight_comp_cost[$i],02);
                $flight_pnr_query="INSERT INTO `tbl_pnr` (`docket_id`, `pnr_ctry_dest`, `al_psp_htl`, `adult`, `child`, `infant`, `supplier`, `departure_date`, `return_date`, `comp_cost`, `cust_price`, `margin`, `tkt_st`, `updated_by`, `updated_on`, `added_by`, `added_on`, `uf`, `del`) VALUES ('$docket_id', '".$flight_pnr[$i]."', '".$flight_airline[$i]."', '".$flight_adult[$i]."', '".$flight_child[$i]."', '".$flight_infant[$i]."', '".$flight_supplier[$i]."', '".$flight_departure_date[$i]."', '".$flight_return_date[$i]."', '".$flight_comp_cost[$i]."', '".$flight_cust_price[$i]."', '".$margin."', '".$flight_tkt_st[$i]."', '$edited_by', '$edited_on', '$edited_by', '$edited_on', '1', '0')"; 
                mysqli_query($conn,$flight_pnr_query);	 
            }
        }
    }
    
    if(isset($_REQUEST['flight_pnr_ids']))
    {
        foreach($flight_pnr_ids as $pnr_id)
        { 
            $flight_pnr="flight_pnr_".$pnr_id; $flight_pnr=$_REQUEST[$flight_pnr];
            $flight_airline="flight_airline_".$pnr_id; $flight_airline=$_REQUEST[$flight_airline];
            $flight_adult="flight_adult_".$pnr_id; $flight_adult=$_REQUEST[$flight_adult];
            $flight_child="flight_child_".$pnr_id; $flight_child=$_REQUEST[$flight_child];
            $flight_infant="flight_infant_".$pnr_id; $flight_infant=$_REQUEST[$flight_infant];
            $flight_supplier="flight_supplier_".$pnr_id; $flight_supplier=$_REQUEST[$flight_supplier];
            $flight_departure_date="flight_departure_date_".$pnr_id; $flight_departure_date=$_REQUEST[$flight_departure_date];
            $flight_return_date="flight_return_date_".$pnr_id; $flight_return_date=$_REQUEST[$flight_return_date];
            $flight_comp_cost="flight_comp_cost_".$pnr_id; $flight_comp_cost=$_REQUEST[$flight_comp_cost]; 
            $flight_cust_price="flight_cust_price_".$pnr_id; $flight_cust_price=$_REQUEST[$flight_cust_price]; 
            $flight_tkt_st="flight_tkt_st_".$pnr_id; $flight_tkt_st=$_REQUEST[$flight_tkt_st];  
            if(empty($flight_cust_price)){$flight_cust_price=0;}
            if(empty($flight_comp_cost)){$flight_comp_cost=0;}
            $margin=round($flight_cust_price-$flight_comp_cost,02); 
            $flight_pnr_update="UPDATE `tbl_pnr` SET  `pnr_ctry_dest`='$flight_pnr', `al_psp_htl`='$flight_airline', `adult`='$flight_adult', `child`='$flight_child', `infant`='$flight_infant', `supplier`='$flight_supplier', `departure_date`='$flight_departure_date', `return_date`='$flight_return_date', `comp_cost`='$flight_comp_cost', `cust_price`='$flight_cust_price', `margin`='$margin', `tkt_st`='$flight_tkt_st', `updated_by`='$edited_by', `updated_on`='$edited_on' where `id`='$pnr_id'"; 
            mysqli_query($conn,$flight_pnr_update);	  
        }
    }
    
    
    if(isset($_REQUEST['hotel_destination']))
    {  
        for($i=0;$i<count($_REQUEST['hotel_destination']);$i++)
        { 
            if($hotel_destination[$i]!="")
            { 
                if(empty($hotel_cust_price[$i])){$hotel_cust_price[$i]=0;}
                if(empty($hotel_comp_cost[$i])){$hotel_comp_cost[$i]=0;}
                $margin=round($hotel_cust_price[$i]-$hotel_comp_cost[$i],02);
                $hotel_pnr_query="INSERT INTO `tbl_pnr` (`docket_id`, `pnr_ctry_dest`, `al_psp_htl`, `adult`, `child`, `infant`, `supplier`, `departure_date`, `return_date`, `comp_cost`, `cust_price`, `margin`, `tkt_st`, `updated_by`, `updated_on`, `added_by`, `added_on`, `uf`, `del`) VALUES ('$docket_id', '".$hotel_destination[$i]."', '".$hotel_name[$i]."', '".$hotel_adult[$i]."', '".$hotel_child[$i]."', '0', '".$hotel_supplier[$i]."', '".$check_in[$i]."', '".$check_out[$i]."', '".$hotel_comp_cost[$i]."', '".$hotel_cust_price[$i]."', '".$margin."', '0', '$edited_by', '$edited_on', '$edited_by', '$edited_on', '2', '0')"; 
                mysqli_query($conn,$hotel_pnr_query);	 
                echo "<hr>";
            }
        }
    }
    
    if(isset($_REQUEST['hotel_pnr_ids']))
    {
        foreach($hotel_pnr_ids as $pnr_id)
        { 
            $hotel_destination="hotel_destination_".$pnr_id; $hotel_destination=$_REQUEST[$hotel_destination];
            $hotel_name="hotel_name_".$pnr_id; $hotel_name=$_REQUEST[$hotel_name];
            $hotel_adult="hotel_adult_".$pnr_id; $hotel_adult=$_REQUEST[$hotel_adult];
            $hotel_child="hotel_child_".$pnr_id; $hotel_child=$_REQUEST[$hotel_child]; 
            $hotel_supplier="hotel_supplier_".$pnr_id; $hotel_supplier=$_REQUEST[$hotel_supplier];
            $check_in="check_in_".$pnr_id; $check_in=$_REQUEST[$check_in];
            $check_out="check_out_".$pnr_id; $check_out=$_REQUEST[$check_out];
            $hotel_comp_cost="hotel_comp_cost_".$pnr_id; $hotel_comp_cost=$_REQUEST[$hotel_comp_cost]; 
            $hotel_cust_price="hotel_cust_price_".$pnr_id; $hotel_cust_price=$_REQUEST[$hotel_cust_price]; 
             
            if(empty($hotel_cust_price)){$hotel_cust_price=0;}
            if(empty($hotel_comp_cost)){$hotel_comp_cost=0;}
            $margin=round($hotel_cust_price-$hotel_comp_cost,02); 
            $hotel_pnr_update="UPDATE `tbl_pnr` SET  `pnr_ctry_dest`='$hotel_destination', `al_psp_htl`='$hotel_name', `adult`='$hotel_adult', `child`='$hotel_child', `supplier`='$hotel_supplier', `departure_date`='$check_in', `return_date`='$check_out', `comp_cost`='$hotel_comp_cost', `cust_price`='$hotel_cust_price', `margin`='$margin', `updated_by`='$edited_by', `updated_on`='$edited_on' where `id`='$pnr_id'"; 
            mysqli_query($conn,$hotel_pnr_update);	  
        }
    }
     
    if(isset($_REQUEST['country_name']))
    {  
        for($i=0;$i<count($_REQUEST['country_name']);$i++)
        { 
            if($country_name[$i]!="")
            { 
                if(empty($visa_cust_price[$i])){$visa_cust_price[$i]=0;}
                if(empty($visa_comp_cost[$i])){$visa_comp_cost[$i]=0;}
                $margin=round($visa_cust_price[$i]-$visa_comp_cost[$i],02);
                $visa_pnr_query="INSERT INTO `tbl_pnr` (`docket_id`, `pnr_ctry_dest`, `al_psp_htl`, `adult`, `child`, `infant`, `supplier`, `departure_date`, `return_date`, `comp_cost`, `cust_price`, `margin`, `tkt_st`, `updated_by`, `updated_on`, `added_by`, `added_on`, `uf`, `del`) VALUES ('$docket_id', '".$country_name[$i]."', '".$passport_detail[$i]."', '0', '0', '0', '".$visa_supplier[$i]."', '0000-00-00 00:00:00', '0000-00-00 00:00:00', '".$visa_comp_cost[$i]."', '".$visa_cust_price[$i]."', '".$margin."', '0', '$edited_by', '$edited_on', '$edited_by', '$edited_on', '3', '0')"; 
                mysqli_query($conn,$visa_pnr_query);	 
                echo "<hr>";
            }
        }
    }
    
    if(isset($_REQUEST['visa_pnr_ids'])) 
    {
        foreach($visa_pnr_ids as $pnr_id)
        { 
            $country_name="country_name_".$pnr_id; $country_name=$_REQUEST[$country_name];
            $passport_detail="passport_detail_".$pnr_id; $passport_detail=$_REQUEST[$passport_detail]; 
            $visa_supplier="visa_supplier_".$pnr_id; $visa_supplier=$_REQUEST[$visa_supplier]; 
            $visa_comp_cost="visa_comp_cost_".$pnr_id; $visa_comp_cost=$_REQUEST[$visa_comp_cost]; 
            $visa_cust_price="visa_cust_price_".$pnr_id; $visa_cust_price=$_REQUEST[$visa_cust_price];  
            if(empty($visa_cust_price)){$visa_cust_price=0;}
            if(empty($visa_comp_cost)){$visa_comp_cost=0;}
            $margin=round($visa_cust_price-$visa_comp_cost,02); 
            $hotel_pnr_update="UPDATE `tbl_pnr` SET  `pnr_ctry_dest`='$country_name', `al_psp_htl`='$passport_detail', `supplier`='$visa_supplier', `comp_cost`='$visa_comp_cost', `cust_price`='$visa_cust_price', `margin`='$margin', `updated_by`='$edited_by', `updated_on`='$edited_on' where `id`='$pnr_id'"; 
            mysqli_query($conn,$hotel_pnr_update);	  
        }
    }
    
    if(isset($_FILES['documents']['error']))
    { 
         foreach($_FILES['documents']['error'] as $k=>$v)
         { 
            $filename =  $docket_id."_".date("YmdHi_").uniqid().'.'.pathinfo($_FILES["documents"]["name"][$k], PATHINFO_EXTENSION);  
            $file_size = $_FILES["documents"]["size"][$k];  
            $file_type = $_FILES["documents"]["type"][$k];  
            $target_file='attachment/'.$filename; 
            if(move_uploaded_file($_FILES["documents"]["tmp_name"][$k],$target_file)) 
            {  
                $doc_query="INSERT INTO `tbl_document` (`docket_id`, `file_name`, `file_path`, `file_size`, `file_type`, `uf`, `added_by`, `added_on`) VALUES ('$docket_id', '$filename', '$target_file', '$file_size', '$file_type', '1', '$edited_by', '$edited_on');";
                mysqli_query($conn,$doc_query);   
            } 		
         }
     }
    
    if(!empty($remarks_data))
    {
        $remarks_query="INSERT INTO `tbl_remark` (`docket_id`, `remark`, `remark_date`, `remark_by`, `uf`) VALUES ('$docket_id', '".mysqli_real_escape_string($conn, $remarks_data)."', '$edited_on', '$edited_by', '1')";
        mysqli_query($conn,$remarks_query);	 
    }

    header("location:edit_ticket.php?uf=1&docket_id=".base64_encode($docket_id));
    $ttl->alert_success("Docket Updated Successfully..");
}


if (isset($_REQUEST['Update_PS_Ticket']))
{
    $edited_by = $_SESSION['user_id'];
    $edited_on = date('Y-m-d H:i:s'); 
	$conn=$ttl->conn(); 
     
	if(isset($_REQUEST['flight_pnr']))
	{  
		for($i=0;$i<count($flight_pnr);$i++)
		{ 
			if($flight_pnr[$i]!="")
			{ 
				if(empty($flight_cust_price[$i])){$flight_cust_price[$i]=0;}
				if(empty($flight_comp_cost[$i])){$flight_comp_cost[$i]=0;}
				$margin=round($flight_cust_price[$i]-$flight_comp_cost[$i],02);
			  	$flight_pnr_query="INSERT INTO `tbl_pspnr` (`docket_id`, `id_concern`, `id_agent`, `id_status`,`psdate`, `pnr_ctry_dest`, `al_psp_htl`, `adult`, `child`, `infant`, `supplier`, `departure_date`, `return_date`, `comp_cost`, `cust_price`, `margin`, `tkt_st`, `updated_by`, `updated_on`, `added_by`, `added_on`, `uf`, `del`) VALUES ('$docket_id', '".$flight_concern[$i]."', '".$flight_agent[$i]."', '".$flight_status[$i]."', '".$flight_psdate[$i]."', '".$flight_pnr[$i]."', '".$flight_airline[$i]."', '".$flight_adult[$i]."', '".$flight_child[$i]."', '".$flight_infant[$i]."', '".$flight_supplier[$i]."', '".$flight_departure_date[$i]."', '".$flight_return_date[$i]."', '".$flight_comp_cost[$i]."', '".$flight_cust_price[$i]."', '".$margin."', '".$flight_tkt_st[$i]."', '$edited_by', '$edited_on', '$edited_by', '$edited_on', '1', '0')"; 
			 	mysqli_query($conn,$flight_pnr_query);	 
			}
		}
	}
	
	if(isset($_REQUEST['flight_pnr_ids']))
	{
		foreach($flight_pnr_ids as $pnr_id)
		{ 
		    $flight_concern="flight_concern_".$pnr_id; $flight_concern=$_REQUEST[$flight_concern];
			$flight_agent="flight_agent_".$pnr_id; $flight_agent=$_REQUEST[$flight_agent];
			$flight_status="flight_status_".$pnr_id; $flight_status=$_REQUEST[$flight_status];
			$flight_psdate="flight_psdate_".$pnr_id; $flight_psdate=$_REQUEST[$flight_psdate];
			$flight_pnr="flight_pnr_".$pnr_id; $flight_pnr=$_REQUEST[$flight_pnr];
			$flight_airline="flight_airline_".$pnr_id; $flight_airline=$_REQUEST[$flight_airline];
			$flight_adult="flight_adult_".$pnr_id; $flight_adult=$_REQUEST[$flight_adult];
			$flight_child="flight_child_".$pnr_id; $flight_child=$_REQUEST[$flight_child];
			$flight_infant="flight_infant_".$pnr_id; $flight_infant=$_REQUEST[$flight_infant];
			$flight_supplier="flight_supplier_".$pnr_id; $flight_supplier=$_REQUEST[$flight_supplier];
			$flight_departure_date="flight_departure_date_".$pnr_id; $flight_departure_date=$_REQUEST[$flight_departure_date];
			$flight_return_date="flight_return_date_".$pnr_id; $flight_return_date=$_REQUEST[$flight_return_date];
			$flight_comp_cost="flight_comp_cost_".$pnr_id; $flight_comp_cost=$_REQUEST[$flight_comp_cost]; 
			$flight_cust_price="flight_cust_price_".$pnr_id; $flight_cust_price=$_REQUEST[$flight_cust_price]; 
			$flight_tkt_st="flight_tkt_st_".$pnr_id; $flight_tkt_st=$_REQUEST[$flight_tkt_st];  
			if(empty($flight_cust_price)){$flight_cust_price=0;}
			if(empty($flight_comp_cost)){$flight_comp_cost=0;}
			$margin=round($flight_cust_price-$flight_comp_cost,02); 
			$flight_pnr_update="UPDATE `tbl_pspnr` SET  `id_concern`='$flight_concern', `id_agent`='$flight_agent', `id_status`='$flight_status', `psdate`='$flight_psdate', `pnr_ctry_dest`='$flight_pnr', `al_psp_htl`='$flight_airline', `adult`='$flight_adult', `child`='$flight_child', `infant`='$flight_infant', `supplier`='$flight_supplier', `departure_date`='$flight_departure_date', `return_date`='$flight_return_date', `comp_cost`='$flight_comp_cost', `cust_price`='$flight_cust_price', `margin`='$margin', `tkt_st`='$flight_tkt_st', `updated_by`='$edited_by', `updated_on`='$edited_on' where `id`='$pnr_id'"; 
			mysqli_query($conn,$flight_pnr_update);	  
		}
	}
	  
	if(isset($_REQUEST['hotel_destination']))
	{  
		for($i=0;$i<count($_REQUEST['hotel_destination']);$i++)
		{ 
			if($hotel_destination[$i]!="")
			{  
				if(empty($hotel_cust_price[$i])){$hotel_cust_price[$i]=0;}
				if(empty($hotel_comp_cost[$i])){$hotel_comp_cost[$i]=0;}
				$margin=round($hotel_cust_price[$i]-$hotel_comp_cost[$i],02);
			 	$hotel_pnr_query="INSERT INTO `tbl_pspnr` (`docket_id`, `id_concern`, `id_agent`, `id_status`,`psdate`, `pnr_ctry_dest`, `al_psp_htl`, `adult`, `child`, `infant`, `supplier`, `departure_date`, `return_date`, `comp_cost`, `cust_price`, `margin`, `tkt_st`, `updated_by`, `updated_on`, `added_by`, `added_on`, `uf`, `del`) VALUES ('$docket_id', '".$hotel_concern[$i]."', '".$hotel_agent[$i]."', '".$hotel_status[$i]."', '".$hotel_psdate[$i]."', '".$hotel_destination[$i]."', '".$hotel_name[$i]."', '".$hotel_adult[$i]."', '".$hotel_child[$i]."', '0', '".$hotel_supplier[$i]."', '".$check_in[$i]."', '".$check_out[$i]."', '".$hotel_comp_cost[$i]."', '".$hotel_cust_price[$i]."', '".$margin."', '0', '$edited_by', '$edited_on', '$edited_by', '$edited_on', '2', '0')"; 
			 	mysqli_query($conn,$hotel_pnr_query);	 
				echo "<hr>";
			}
		}
	}
	
	if(isset($_REQUEST['hotel_pnr_ids']))
	{
		foreach($hotel_pnr_ids as $pnr_id)
		{ 
			$hotel_concern="hotel_concern_".$pnr_id; $hotel_concern=$_REQUEST[$hotel_concern];
			$hotel_agent="hotel_agent_".$pnr_id; $hotel_agent=$_REQUEST[$hotel_agent];
			$hotel_status="hotel_status_".$pnr_id; $hotel_status=$_REQUEST[$hotel_status];
			$hotel_psdate="hotel_psdate_".$pnr_id; $hotel_psdate=$_REQUEST[$hotel_psdate];
			$hotel_destination="hotel_destination_".$pnr_id; $hotel_destination=$_REQUEST[$hotel_destination];
			$hotel_name="hotel_name_".$pnr_id; $hotel_name=$_REQUEST[$hotel_name];
			$hotel_adult="hotel_adult_".$pnr_id; $hotel_adult=$_REQUEST[$hotel_adult];
			$hotel_child="hotel_child_".$pnr_id; $hotel_child=$_REQUEST[$hotel_child]; 
			$hotel_supplier="hotel_supplier_".$pnr_id; $hotel_supplier=$_REQUEST[$hotel_supplier];
			$check_in="check_in_".$pnr_id; $check_in=$_REQUEST[$check_in];
			$check_out="check_out_".$pnr_id; $check_out=$_REQUEST[$check_out];
			$hotel_comp_cost="hotel_comp_cost_".$pnr_id; $hotel_comp_cost=$_REQUEST[$hotel_comp_cost]; 
			$hotel_cust_price="hotel_cust_price_".$pnr_id; $hotel_cust_price=$_REQUEST[$hotel_cust_price]; 
			 
			if(empty($hotel_cust_price)){$hotel_cust_price=0;}
			if(empty($hotel_comp_cost)){$hotel_comp_cost=0;}
			$margin=round($hotel_cust_price-$hotel_comp_cost,02); 
			$hotel_pnr_update="UPDATE `tbl_pspnr` SET  `id_concern`='$hotel_concern', `id_agent`='$hotel_agent', `id_status`='$hotel_status', `psdate`='$hotel_psdate', `pnr_ctry_dest`='$hotel_destination', `al_psp_htl`='$hotel_name', `adult`='$hotel_adult', `child`='$hotel_child', `supplier`='$hotel_supplier', `departure_date`='$check_in', `return_date`='$check_out', `comp_cost`='$hotel_comp_cost', `cust_price`='$hotel_cust_price', `margin`='$margin', `updated_by`='$edited_by', `updated_on`='$edited_on' where `id`='$pnr_id'"; 
			mysqli_query($conn,$hotel_pnr_update);	  
		}
	} 
	
	if(isset($_REQUEST['country_name']))
	{  
		for($i=0;$i<count($_REQUEST['country_name']);$i++)
		{ 
			if($country_name[$i]!="")
			{ 
				if(empty($visa_cust_price[$i])){$visa_cust_price[$i]=0;}
				if(empty($visa_comp_cost[$i])){$visa_comp_cost[$i]=0;}
				$margin=round($visa_cust_price[$i]-$visa_comp_cost[$i],02);
			 	echo $visa_pnr_query="INSERT INTO `tbl_pspnr` (`docket_id`, `id_concern`, `id_agent`, `id_status`,`psdate`, `pnr_ctry_dest`, `al_psp_htl`, `adult`, `child`, `infant`, `supplier`, `departure_date`, `return_date`, `comp_cost`, `cust_price`, `margin`, `tkt_st`, `updated_by`, `updated_on`, `added_by`, `added_on`, `uf`, `del`) VALUES ('$docket_id', '".$visa_concern[$i]."', '".$visa_agent[$i]."', '".$visa_status[$i]."', '".$visa_psdate[$i]."', '".$country_name[$i]."', '".$passport_detail[$i]."', '0', '0', '0', '".$visa_supplier[$i]."', '0000-00-00 00:00:00', '0000-00-00 00:00:00', '".$visa_comp_cost[$i]."', '".$visa_cust_price[$i]."', '".$margin."', '0', '$edited_by', '$edited_on', '$edited_by', '$edited_on', '3', '0')"; 
			 	mysqli_query($conn,$visa_pnr_query);	 
				echo "<hr>";
			}
		}
	}
	
	if(isset($_REQUEST['visa_pnr_ids'])) 
	{
		foreach($visa_pnr_ids as $pnr_id)
		{ 
		    $visa_concern="visa_concern_".$pnr_id; $visa_concern=$_REQUEST[$visa_concern];
			$visa_agent="visa_agent_".$pnr_id; $visa_agent=$_REQUEST[$visa_agent];
			$visa_status="visa_status_".$pnr_id; $visa_status=$_REQUEST[$visa_status];
			$visa_psdate="visa_psdate_".$pnr_id; $visa_psdate=$_REQUEST[$visa_psdate];
			$country_name="country_name_".$pnr_id; $country_name=$_REQUEST[$country_name];
			$passport_detail="passport_detail_".$pnr_id; $passport_detail=$_REQUEST[$passport_detail]; 
			$visa_supplier="visa_supplier_".$pnr_id; $visa_supplier=$_REQUEST[$visa_supplier]; 
			$visa_comp_cost="visa_comp_cost_".$pnr_id; $visa_comp_cost=$_REQUEST[$visa_comp_cost]; 
			$visa_cust_price="visa_cust_price_".$pnr_id; $visa_cust_price=$_REQUEST[$visa_cust_price];  
			if(empty($visa_cust_price)){$visa_cust_price=0;}
			if(empty($visa_comp_cost_)){$visa_comp_cost_=0;}
			$margin=round($visa_cust_price-$visa_comp_cost,02); 
			$visa_pnr_update="UPDATE `tbl_pspnr` SET  `id_concern`='$visa_concern', `id_agent`='$visa_agent', `id_status`='$visa_status', `psdate`='$visa_psdate', `pnr_ctry_dest`='$country_name', `al_psp_htl`='$passport_detail', `supplier`='$visa_supplier', `comp_cost`='$visa_comp_cost', `cust_price`='$visa_cust_price', `margin`='$margin', `updated_by`='$edited_by', `updated_on`='$edited_on' where `id`='$pnr_id'"; 
			mysqli_query($conn,$visa_pnr_update);	  
		}
	}
	
	if(isset($_FILES['documents']['error']))
	{ 
		 foreach($_FILES['documents']['error'] as $k=>$v)
		 { 
			$filename =  $docket_id."_".date("YmdHi_").uniqid().'.'.pathinfo($_FILES["documents"]["name"][$k], PATHINFO_EXTENSION);  
			$file_size = $_FILES["documents"]["size"][$k];  
			$file_type = $_FILES["documents"]["type"][$k];  
			$target_file='attachment/'.$filename; 
			if(move_uploaded_file($_FILES["documents"]["tmp_name"][$k],$target_file)) 
			{  
				echo $doc_query="INSERT INTO `tbl_document` (`docket_id`, `file_name`, `file_path`, `file_size`, `file_type`, `uf`, `added_by`, `added_on`) VALUES ('$docket_id', '$filename', '$target_file', '$file_size', '$file_type', '3', '$edited_by', '$edited_on');";
				mysqli_query($conn,$doc_query);   
			} 		
		 }
	 }
	
	if(!empty($remarks_data))
	{
			$remarks_query="INSERT INTO `tbl_remark` (`docket_id`, `remark`, `remark_date`, `remark_by`, `uf`) VALUES ('$docket_id', '".mysqli_real_escape_string($conn, $remarks_data)."', '$edited_on', '$edited_by', '3')";
			mysqli_query($conn,$remarks_query);	 
	}
	
	header("location:edit_ticket.php?uf=3&docket_id=".base64_encode($docket_id));
	$ttl->alert_success("Docket Updated Successfully.."); 
}


if(isset($_REQUEST['Add_PNR']))
{
						 
	  $id=rand("123456789",1); 
	  $update_pnr='<fieldset class="content-group p-10" id="rand_'.$id.'" ><legend class="text-bold">PNR - </legend><div class="row">'; 
	  $update_pnr.='<div class="col-lg-3 mt-2">';
	  $update_pnr.='<div class="input-group"> <span class="input-group-text">PNR</span>';
	  $update_pnr.='<input type="text" class="form-control validate[minSize[6],maxSize[6]]" name="flight_pnr[]"/>';
	  $update_pnr.='</div></div>';
	  
	  $update_pnr.='<div class="col-lg-3 mt-2">';
	  $update_pnr.='<div class="input-group"> <span class="input-group-text ">Adult</span>';
	  $update_pnr.='<input type="text" class="form-control " name="flight_adult[]" />';
	  $update_pnr.='</div></div>';
	  
	  $update_pnr.='<div class="col-lg-3 mt-2">';
	  $update_pnr.='<div class="input-group"> <span class="input-group-text ">Child</span>';
	  $update_pnr.='<input type="text" class="form-control " name="flight_child[]" />';
	  $update_pnr.='</div></div>';
							  
	  $update_pnr.='<div class="col-lg-2 mt-2">';
	  $update_pnr.='<div class="input-group"> <span class="input-group-text ">Infant</span>';
	  $update_pnr.='<input type="text" class="form-control " name="flight_infant[]" />';
	  $update_pnr.='</div></div>';  
	  
	  $update_pnr.='<div class="col-lg-1 mt-2 text-right">';
	  $update_pnr.='<button class="btn btn-danger btn-sm mt 2 float-end me-2"  type="button" title="Delete"  onClick="DelPnr1('.$id.');"> <i class="bx bxs-trash"></i> </button>';  
	  $update_pnr.='</div>';  
	  
	  $update_pnr.='<div class="col-lg-3 mt-2">';
	  $update_pnr.='<div class="input-group"> <span class="input-group-text ">Airline</span>';
	  $update_pnr.='<input type="text" class="form-control airline  validate[minSize[2],maxSize[2]]" name="flight_airline[]" />';
	  $update_pnr.='</div></div>'; 						 
	 
	 $update_pnr.='<div class="col-lg-3 mt-2">';
	 $update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">Supplier</span>';
	 $update_pnr.='<select name="flight_supplier[]" class="form-control select-search validate[required]">'; 
	 $update_pnr.='<option value="">Choose Supplier</option>';  
	 $a=mysqli_query($ttl->conn(),"select id,name from `tbl_supplier` where `id_type`='6' and `del`='0'");   
	 while($row=mysqli_fetch_array($a))
	 {  
		$update_pnr.='<option  value="'.$row['id'].'">'.$row['name'].'</option>';
	 }  
	  $update_pnr.='</select>'; 
	  $update_pnr.='</div></div>';
	 
	  $update_pnr.='<div class="col-lg-3 mt-2">';
	  $update_pnr.='<div class="input-group"> <span class="input-group-text ">Departure Date</span>';
	  $update_pnr.='<input type="text" class="form-control  selector" name="flight_departure_date[]" />';
	  $update_pnr.='</div></div>'; 
	  
	  $update_pnr.='<div class="col-lg-3 mt-2">';
	  $update_pnr.='<div class="input-group"> <span class="input-group-text ">Return Date</span>';
	  $update_pnr.='<input type="text" class="form-control  selector" name="flight_return_date[]" />';
	  $update_pnr.='</div></div>';  
	  
	 
	  $update_pnr.='<div class="col-lg-3 mt-2">';
	  $update_pnr.='<div class="input-group"> <span class="input-group-text ">Company Cost</span>';
	  $update_pnr.='<input type="text" class="form-control " name="flight_comp_cost[]" />';
	  $update_pnr.='</div></div>';
	  
	  
	  $update_pnr.='<div class="col-lg-3 mt-2">';
	  $update_pnr.='<div class="input-group"> <span class="input-group-text ">Customer Price</span>';
	  $update_pnr.='<input type="text" class="form-control " name="flight_cust_price[]" />';
	  $update_pnr.='</div></div>';

	  $update_pnr.='<div class="col-lg-3 mt-2">';
	  $update_pnr.='<div class="input-group"> <span class="input-group-text ">Margin</span>';
	  $update_pnr.='<input type="text" class="form-control " name="flight_margin[]" disabled />';
	  $update_pnr.='</div></div>';  
	   
	  $update_pnr.='<div class="col-lg-3 mt-2">';
	  $update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">TKT_Status</span>'; 
	  $update_pnr.='<select name="flight_tkt_st[]" class="form-control select-search validate[required]">';  
	  $update_pnr.='<option  value="0">Not Sent</option>';
	  $update_pnr.='<option  value="1">Sent</option>';  
	  $update_pnr.='</select>'; 
	  $update_pnr.='</div></div>';    
 echo $update_pnr.='</row></fieldset>';


}

if(isset($_REQUEST['Add_Hotel']))
{
						 
		  $id=rand("123456789",1); 
		  $update_pnr='<fieldset class="content-group p-10" id="rand_'.$id.'" ><legend class="text-bold">Hotel - </legend><div class="row">'; 
		  $update_pnr.='<div class="col-lg-3 mt-2">';
		  $update_pnr.='<div class="input-group"> <span class="input-group-text">Destination</span>';
		  $update_pnr.='<input type="text" class="form-control" name="hotel_destination[]"/>';
		  $update_pnr.='</div></div>';
		  
		 $update_pnr.='<div class="col-lg-3 mt-2">';
		 $update_pnr.='<div class="input-group"> <span class="inpu.t-group-text">Hotel Name</span>';
		 $update_pnr.='<input type="text" class="form-control" name="hotel_name[]"/>';
		 $update_pnr.='</div></div>';
		  
		 $update_pnr.='<div class="col-lg-3 mt-2">';
		 $update_pnr.='<div class="input-group"> <span class="input-group-text ">Adult</span>';
		 $update_pnr.='<input type="text" class="form-control " name="hotel_adult[]" />';
		 $update_pnr.='</div></div>';
		  
		 $update_pnr.='<div class="col-lg-2 mt-2">';
		 $update_pnr.='<div class="input-group"> <span class="input-group-text ">Child</span>';
		 $update_pnr.='<input type="text" class="form-control " name="hotel_child[]" />';
		 $update_pnr.='</div></div>';

		 $update_pnr.='<div class="col-lg-1 mt-2 text-right">';
		 $update_pnr.='<button class="btn btn-danger btn-sm mt 2 float-end me-2"  type="button" title="Delete"  onClick="DelPnr1('.$id.');"> <i class="bx bxs-trash"></i> </button>';
		 $update_pnr.='</div>';

		 $update_pnr.='<div class="col-lg-3 mt-2">';
		 $update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">Supplier</span>';
		 $update_pnr.='<select name="hotel_supplier[]" class="form-control select-search">';
		 $update_pnr.='<option value="">Choose Supplier</option>';
		 $a=mysqli_query($ttl->conn(),"select id,name from `tbl_supplier` where `id_type`='8' and `del`='0'");
		 while($row=mysqli_fetch_array($a))
		 {
			$update_pnr.='<option  value="'.$row['id'].'">'.$row['name'].'</option>';
		 }
		 $update_pnr.='</select>';
		 $update_pnr.='</div></div>';
		  
		 $update_pnr.='<div class="col-lg-3 mt-2">';
		 $update_pnr.='<div class="input-group"> <span class="input-group-text ">Company Cost</span>';
		 $update_pnr.='<input type="text" class="form-control " name="hotel_comp_cost[]" />';
		 $update_pnr.='</div></div>';

		  $update_pnr.='<div class="col-lg-3 mt-2">';
		  $update_pnr.='<div class="input-group"> <span class="input-group-text ">Customer Price</span>';
		  $update_pnr.='<input type="text" class="form-control " name="hotel_cust_price[]" />';
		  $update_pnr.='</div></div>'; 
		 
		  $update_pnr.='<div class="col-lg-3 mt-2">';
		  $update_pnr.='<div class="input-group"> <span class="input-group-text ">Margin</span>';
		  $update_pnr.='<input type="text" class="form-control " name="hotel_margin[]" disabled />';
		  $update_pnr.='</div></div>';  
		  
		  $update_pnr.='<div class="col-lg-3 mt-2">';
		  $update_pnr.='<div class="input-group"> <span class="input-group-text ">Check-IN</span>';
		  $update_pnr.='<input type="text" class="form-control  selector" name="check_in[]" />';
		  $update_pnr.='</div></div>'; 
		  
		  $update_pnr.='<div class="col-lg-3 mt-2">';
		  $update_pnr.='<div class="input-group"> <span class="input-group-text ">Check-Out</span>';
		  $update_pnr.='<input type="text" class="form-control  selector" name="check_out[]" />';
		  $update_pnr.='</div></div>';  
		  
	  
	 echo  $update_pnr.='</row></fieldset>';


}


if(isset($_REQUEST['Add_Visa']))
{
						 
		$id=rand("123456789",1); 
		$update_pnr='<fieldset class="content-group p-10" id="rand_'.$id.'" ><legend class="text-bold">Visa - </legend><div class="row">'; 
		$update_pnr.='<div class="col-lg-4 mt-2">';
		$update_pnr.='<div class="input-group"> <span class="input-group-text">Country Name</span>';
		$update_pnr.='<input type="text" class="form-control" name="country_name[]"/>';
		$update_pnr.='</div></div>';
		
		$update_pnr.='<div class="col-lg-4 mt-2">';
		$update_pnr.='<div class="input-group"> <span class="input-group-text">Passport Detail</span>';
		$update_pnr.='<input type="text" class="form-control" name="passport_detail[]"/>';
		$update_pnr.='</div></div>';  
	   
	   $update_pnr.='<div class="col-lg-3 mt-2">';
	   $update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">Supplier</span>';
	   $update_pnr.='<select name="visa_supplier[]" class="form-control select-search">'; 
	   $update_pnr.='<option value="">Choose Supplier</option>';  
	   $a=mysqli_query($ttl->conn(),"select id,name from `tbl_supplier` where `id_type`='11' and `del`='0'");  
	   while($row=mysqli_fetch_array($a))
	   {  
		  $update_pnr.='<option  value="'.$row['id'].'">'.$row['name'].'</option>';
	   }  
		$update_pnr.='</select>'; 
		$update_pnr.='</div></div>';
		
		$update_pnr.='<div class="col-lg-1 mt-2 text-right">';
		$update_pnr.='<button class="btn btn-danger btn-sm mt 2 float-end me-2"  type="button" title="Delete"  onClick="DelPnr1('.$id.');"> <i class="bx bxs-trash"></i> </button>';  
		$update_pnr.='</div>';  
		
		$update_pnr.='<div class="col-lg-4 mt-2">';
		$update_pnr.='<div class="input-group"> <span class="input-group-text ">Company Cost</span>';
		$update_pnr.='<input type="text" class="form-control " name="visa_comp_cost[]" />';
		$update_pnr.='</div></div>';
		
		
		$update_pnr.='<div class="col-lg-4 mt-2">';
		$update_pnr.='<div class="input-group"> <span class="input-group-text ">Customer Price</span>';
		$update_pnr.='<input type="text" class="form-control " name="visa_cust_price[]" />';
		$update_pnr.='</div></div>'; 
		
		
		$update_pnr.='<div class="col-lg-4 mt-2">';
		$update_pnr.='<div class="input-group"> <span class="input-group-text ">Margin</span>';
		$update_pnr.='<input type="text" class="form-control " name="visa_margin[]" disabled />';
		$update_pnr.='</div></div>';    
   echo $update_pnr.='</row></fieldset>'; 
}

if(isset($_REQUEST['Add_Transport'])){
  $id = rand(1,999999);
  $update_pnr = '<fieldset class="content-group p-10" id="rand_'.$id.'"><legend class="text-bold">Transport - </legend><div class="row">';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">From</span><input type="text" class="form-control" name="trans_from[]"></div></div>';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">To</span><input type="text" class="form-control" name="trans_to[]"></div></div>';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">Vehicle</span><input type="text" class="form-control" name="trans_vehicle[]"></div></div>';
  $update_pnr .= '<div class="col-lg-2 mt-2 text-end"><button class="btn btn-danger btn-sm mt-2 float-end me-2" type="button" onClick="DelPnr1('.$id.')"><i class="bx bxs-trash"></i></button></div>';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">Date</span><input type="text" class="form-control selector" name="trans_date[]"></div></div>';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">Supplier</span><select name="trans_supplier[]" class="form-control select-search"><option value="">Choose Supplier</option>';
  $a=mysqli_query($ttl->conn(),"select id,name from `tbl_supplier` where del=0");while($row=mysqli_fetch_array($a)){$update_pnr.='<option value="'.$row['id'].'">'.$row['name'].'</option>';}
  $update_pnr .= '</select></div></div>';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">Company Cost</span><input type="text" class="form-control" name="trans_comp_cost[]"></div></div>';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">Customer Price</span><input type="text" class="form-control" name="trans_cust_price[]"></div></div>';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">Margin</span><input type="text" class="form-control" name="trans_margin[]" disabled></div></div>';
  echo $update_pnr .= '</div></fieldset>';
}

if(isset($_REQUEST['Add_Activity'])){
  $id = rand(1,999999);
  $update_pnr = '<fieldset class="content-group p-10" id="rand_'.$id.'"><legend class="text-bold">Activity - </legend><div class="row">';
  $update_pnr .= '<div class="col-lg-4 mt-2"><div class="input-group"><span class="input-group-text">Activity Name</span><input type="text" class="form-control" name="activity_name[]"></div></div>';
  $update_pnr .= '<div class="col-lg-4 mt-2"><div class="input-group"><span class="input-group-text">Location</span><input type="text" class="form-control" name="activity_location[]"></div></div>';
  $update_pnr .= '<div class="col-lg-2 mt-2 text-end"><button class="btn btn-danger btn-sm mt-2 float-end me-2" type="button" onClick="DelPnr1('.$id.')"><i class="bx bxs-trash"></i></button></div>';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">Date</span><input type="text" class="form-control selector" name="activity_date[]"></div></div>';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">Supplier</span><select name="activity_supplier[]" class="form-control select-search"><option value="">Choose Supplier</option>';
  $a=mysqli_query($ttl->conn(),"select id,name from `tbl_supplier` where del=0");while($row=mysqli_fetch_array($a)){$update_pnr.='<option value="'.$row['id'].'">'.$row['name'].'</option>';}
  $update_pnr .= '</select></div></div>';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">Company Cost</span><input type="text" class="form-control" name="activity_comp_cost[]"></div></div>';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">Customer Price</span><input type="text" class="form-control" name="activity_cust_price[]"></div></div>';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">Margin</span><input type="text" class="form-control" name="activity_margin[]" disabled></div></div>';
  echo $update_pnr .= '</div></fieldset>';
}

if(isset($_REQUEST['Add_Sightseeing'])){
  $id = rand(1,999999);
  $update_pnr = '<fieldset class="content-group p-10" id="rand_'.$id.'"><legend class="text-bold">Sightseeing - </legend><div class="row">';
  $update_pnr .= '<div class="col-lg-4 mt-2"><div class="input-group"><span class="input-group-text">Place</span><input type="text" class="form-control" name="sight_place[]"></div></div>';
  $update_pnr .= '<div class="col-lg-4 mt-2"><div class="input-group"><span class="input-group-text">City</span><input type="text" class="form-control" name="sight_city[]"></div></div>';
  $update_pnr .= '<div class="col-lg-2 mt-2 text-end"><button class="btn btn-danger btn-sm mt-2 float-end me-2" type="button" onClick="DelPnr1('.$id.')"><i class="bx bxs-trash"></i></button></div>';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">Date</span><input type="text" class="form-control selector" name="sight_date[]"></div></div>';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">Supplier</span><select name="sight_supplier[]" class="form-control select-search"><option value="">Choose Supplier</option>';
  $a=mysqli_query($ttl->conn(),"select id,name from `tbl_supplier` where del=0");while($row=mysqli_fetch_array($a)){$update_pnr.='<option value="'.$row['id'].'">'.$row['name'].'</option>';}
  $update_pnr .= '</select></div></div>';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">Company Cost</span><input type="text" class="form-control" name="sight_comp_cost[]"></div></div>';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">Customer Price</span><input type="text" class="form-control" name="sight_cust_price[]"></div></div>';
  $update_pnr .= '<div class="col-lg-3 mt-2"><div class="input-group"><span class="input-group-text">Margin</span><input type="text" class="form-control" name="sight_margin[]" disabled></div></div>';
  echo $update_pnr .= '</div></fieldset>';
}


if(isset($_REQUEST['Add_PSPNR']))
{
						 
	$id=rand("123456789",1); 
	$update_pnr='<fieldset class="content-group p-10" id="rand_'.$id.'" ><legend class="text-bold">PNR - </legend><div class="row">';  
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">Concern</span>';
	$update_pnr.='<select name="flight_concern[]" class="form-control select-search validate[required]">';  
	$update_pnr.='<option value="">Choose Concern</option>';  
	$a=mysqli_query($ttl->conn(),"select id,name from `tbl_tags` where `idtp`='76' and `del`='0' order by ord");    
	while($row=mysqli_fetch_array($a))
	{  
	$update_pnr.='<option  value="'.$row['id'].'">'.$row['name'].'</option>';
	}  
	$update_pnr.='</select>'; 
	$update_pnr.='</div></div>';
	
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">PS AGENT</span>';
	$update_pnr.='<select name="flight_agent[]" class="form-control select-search validate[required]">'; 
	$update_pnr.='<option value="">Choose Agent</option>';  
	$a=mysqli_query($ttl->conn(),"select id,CONCAT(`firstname`,' ',`lastname`)name from `tbl_user` where `user_type`='0' and `del`='0' and `status`='0'");   
	while($row=mysqli_fetch_array($a))
	{  
	$update_pnr.='<option  value="'.$row['id'].'">'.$row['name'].'</option>';
	}  
	$update_pnr.='</select>'; 
	$update_pnr.='</div></div>';
	
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">Status</span>';
	$update_pnr.='<select name="flight_status[]" class="form-control select-search validate[required]">'; 
	$update_pnr.='<option value="">Choose Status</option>';  
	$a=mysqli_query($ttl->conn(),"select id,name from `tbl_tags` where `idtp`='78' and `del`='0' order by ord");  
	while($row=mysqli_fetch_array($a))
	{  
	$update_pnr.='<option  value="'.$row['id'].'">'.$row['name'].'</option>';
	}  
	$update_pnr.='</select>'; 
	$update_pnr.='</div></div>';
	
	$update_pnr.='<div class="col-lg-2 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Date</span>';
	$update_pnr.='<input type="text" class="form-control  selector" name="flight_psdate[]"/>';
	$update_pnr.='</div></div>'; 
	
	$update_pnr.='<div class="col-lg-1 mt-2 text-right">';
	$update_pnr.='<button class="btn btn-danger btn-sm mt 2 float-end me-2"  type="button" title="Delete"  onClick="DelPnr1('.$id.');"> <i class="bx bxs-trash"></i> </button>';  
	$update_pnr.='</div>';  
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text">PNR</span>';
	$update_pnr.='<input type="text" class="form-control validate[minSize[6],maxSize[6]]" name="flight_pnr[]"/>';
	$update_pnr.='</div></div>';
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Adult</span>';
	$update_pnr.='<input type="text" class="form-control " name="flight_adult[]" />';
	$update_pnr.='</div></div>';
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Child</span>';
	$update_pnr.='<input type="text" class="form-control " name="flight_child[]" />';
	$update_pnr.='</div></div>';
					  
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Infant</span>';
	$update_pnr.='<input type="text" class="form-control " name="flight_infant[]" />';
	$update_pnr.='</div></div>';   
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Airline</span>';
	$update_pnr.='<input type="text" class="form-control airline  validate[minSize[2],maxSize[2]]" name="flight_airline[]" />';
	$update_pnr.='</div></div>'; 						 
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">Supplier</span>';
	$update_pnr.='<select name="flight_supplier[]" class="form-control select-search validate[required]">'; 
	$update_pnr.='<option value="">Choose Supplier</option>';  
	$a=mysqli_query($ttl->conn(),"select id,name from `tbl_supplier` where `id_type`='6' and `del`='0'");  
	while($row=mysqli_fetch_array($a))
	{  
	$update_pnr.='<option  value="'.$row['id'].'">'.$row['name'].'</option>';
	}  
	$update_pnr.='</select>'; 
	$update_pnr.='</div></div>';
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Departure Date</span>';
	$update_pnr.='<input type="text" class="form-control  selector" name="flight_departure_date[]" />';
	$update_pnr.='</div></div>'; 
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Return Date</span>';
	$update_pnr.='<input type="text" class="form-control  selector" name="flight_return_date[]" />';
	$update_pnr.='</div></div>';  
	
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Company Cost</span>';
	$update_pnr.='<input type="text" class="form-control " name="flight_comp_cost[]" />';
	$update_pnr.='</div></div>';
	
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Customer Price</span>';
	$update_pnr.='<input type="text" class="form-control " name="flight_cust_price[]" />';
	$update_pnr.='</div></div>';
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Margin</span>';
	$update_pnr.='<input type="text" class="form-control " name="flight_margin[]" disabled />';
	$update_pnr.='</div></div>';  
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">TKT_Status</span>'; 
	$update_pnr.='<select name="flight_tkt_st[]" class="form-control select-search validate[required]">';  
	$update_pnr.='<option  value="0">Not Sent</option>';
	$update_pnr.='<option  value="1">Sent</option>';  
	$update_pnr.='</select>'; 
	$update_pnr.='</div></div>';    
	echo $update_pnr.='</row></fieldset>';  
}

if(isset($_REQUEST['Add_PSHotel']))
{						 
	$id=rand("123456789",1); 
	$update_pnr='<fieldset class="content-group p-10" id="rand_'.$id.'" ><legend class="text-bold">Hotel - </legend><div class="row">';  
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">Concern</span>';
	$update_pnr.='<select name="hotel_concern[]" class="form-control select-search validate[required]">'; 
	$update_pnr.='<option value="">Choose Concern</option>';  
	$a=mysqli_query($ttl->conn(),"select id,name from `tbl_tags` where `idtp`='76' and `del`='0' order by ord");   
	while($row=mysqli_fetch_array($a))
	{  
	$update_pnr.='<option  value="'.$row['id'].'">'.$row['name'].'</option>';
	}  
	$update_pnr.='</select>'; 
	$update_pnr.='</div></div>';
	
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">PS AGENT</span>';
	$update_pnr.='<select name="hotel_agent[]" class="form-control select-search validate[required]">'; 
	$update_pnr.='<option value="">Choose Agent</option>';  
	$a=mysqli_query($ttl->conn(),"select id,CONCAT(`firstname`,' ',`lastname`)name from `tbl_user` where `user_type`='0' and `del`='0' and `status`='0'");   
	while($row=mysqli_fetch_array($a))
	{  
	$update_pnr.='<option  value="'.$row['id'].'">'.$row['name'].'</option>';
	}  
	$update_pnr.='</select>'; 
	$update_pnr.='</div></div>';
	
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">Status</span>';
	$update_pnr.='<select name="hotel_status[]" class="form-control select-search validate[required]">'; 
	$update_pnr.='<option value="">Choose Status</option>';  
	$a=mysqli_query($ttl->conn(),"select id,name from `tbl_tags` where `idtp`='78' and `del`='0' order by ord");  
	while($row=mysqli_fetch_array($a))
	{  
	$update_pnr.='<option  value="'.$row['id'].'">'.$row['name'].'</option>';
	}  
	$update_pnr.='</select>'; 
	$update_pnr.='</div></div>';
	
	$update_pnr.='<div class="col-lg-2 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Date</span>';
	$update_pnr.='<input type="text" class="form-control  selector" name="hotel_psdate[]"/>';
	$update_pnr.='</div></div>'; 
	
	$update_pnr.='<div class="col-lg-1 mt-2 text-right">';
	$update_pnr.='<button class="btn btn-danger btn-sm mt 2 float-end me-2"  type="button" title="Delete"  onClick="DelPnr1('.$id.');"> <i class="bx bxs-trash"></i> </button>';  
	$update_pnr.='</div>'; 
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text">Destination</span>';
	$update_pnr.='<input type="text" class="form-control" name="hotel_destination[]"/>';
	$update_pnr.='</div></div>';
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text">Hotel Name</span>';
	$update_pnr.='<input type="text" class="form-control" name="hotel_name[]"/>';
	$update_pnr.='</div></div>';
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Adult</span>';
	$update_pnr.='<input type="text" class="form-control " name="hotel_adult[]" />';
	$update_pnr.='</div></div>';
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Child</span>';
	$update_pnr.='<input type="text" class="form-control " name="hotel_child[]" />';
	$update_pnr.='</div></div>';  
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">Supplier</span>';
	$update_pnr.='<select name="hotel_supplier[]" class="form-control select-search">'; 
	$update_pnr.='<option value="">Choose Supplier</option>';  
	$a=mysqli_query($ttl->conn(),"select id,name from `tbl_supplier` where `id_type`='8' and `del`='0'");   
	while($row=mysqli_fetch_array($a))
	{  
	$update_pnr.='<option  value="'.$row['id'].'">'.$row['name'].'</option>';
	}  
	$update_pnr.='</select>'; 
	$update_pnr.='</div></div>'; 
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Company Cost</span>';
	$update_pnr.='<input type="text" class="form-control " name="hotel_comp_cost[]" />';
	$update_pnr.='</div></div>';
	
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Customer Price</span>';
	$update_pnr.='<input type="text" class="form-control " name="hotel_cust_price[]" />';
	$update_pnr.='</div></div>'; 
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Margin</span>';
	$update_pnr.='<input type="text" class="form-control " name="hotel_margin[]" disabled />';
	$update_pnr.='</div></div>';  
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Check-IN</span>';
	$update_pnr.='<input type="text" class="form-control  selector" name="check_in[]" />';
	$update_pnr.='</div></div>'; 
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Check-Out</span>';
	$update_pnr.='<input type="text" class="form-control  selector" name="check_out[]" />';
	$update_pnr.='</div></div>';   
	echo $update_pnr.='</row></fieldset>'; 
}


if(isset($_REQUEST['Add_PSVisa']))
{
						 
	$id=rand("123456789",1); 
	$update_pnr='<fieldset class="content-group p-10" id="rand_'.$id.'" ><legend class="text-bold">Visa - </legend><div class="row">'; 
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">Concern</span>';
	$update_pnr.='<select name="visa_concern[]" class="form-control select-search validate[required]">'; 
	$update_pnr.='<option value="">Choose Concern</option>';  
	$a=mysqli_query($ttl->conn(),"select id,name from `tbl_tags` where `idtp`='76' and `del`='0' order by ord");   
	while($row=mysqli_fetch_array($a)) 
	{  
	$update_pnr.='<option  value="'.$row['id'].'">'.$row['name'].'</option>';
	}  
	$update_pnr.='</select>'; 
	$update_pnr.='</div></div>';
	
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">PS AGENT</span>';
	$update_pnr.='<select name="visa_agent[]" class="form-control select-search validate[required]">'; 
	$update_pnr.='<option value="">Choose Agent</option>';  
	$a=mysqli_query($ttl->conn(),"select id,CONCAT(`firstname`,' ',`lastname`)name from `tbl_user` where `user_type`='0' and `del`='0' and `status`='0'");   
	while($row=mysqli_fetch_array($a)) 
	{  
	$update_pnr.='<option  value="'.$row['id'].'">'.$row['name'].'</option>';
	}  
	$update_pnr.='</select>'; 
	$update_pnr.='</div></div>';		
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">Status</span>';
	$update_pnr.='<select name="hotel_status[]" class="form-control select-search validate[required]">'; 
	$update_pnr.='<option value="">Choose Status</option>';  
	$a=mysqli_query($ttl->conn(),"select id,name from `tbl_tags` where `idtp`='78' and `del`='0' order by ord");  
	while($row=mysqli_fetch_array($a)) 
	{  
	$update_pnr.='<option  value="'.$row['id'].'">'.$row['name'].'</option>';
	}  
	$update_pnr.='</select>'; 
	$update_pnr.='</div></div>';
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Date</span>';
	$update_pnr.='<input type="text" class="form-control  selector" name="visa_psdate[]" />';
	$update_pnr.='</div></div>';   
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text">Country Name</span>';
	$update_pnr.='<input type="text" class="form-control" name="country_name[]"/>';
	$update_pnr.='</div></div>';
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text">Passport Detail</span>';
	$update_pnr.='<input type="text" class="form-control" name="passport_detail[]"/>';
	$update_pnr.='</div></div>';  
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">Supplier</span>';
	$update_pnr.='<select name="visa_supplier[]" class="form-control select-search">'; 
	$update_pnr.='<option value="">Choose Supplier</option>';  
	$a=mysqli_query($ttl->conn(),"select id,name from `tbl_supplier` where `id_type`='11' and `del`='0'");   
	while($row=mysqli_fetch_array($a)) 
	{  
	$update_pnr.='<option  value="'.$row['id'].'">'.$row['name'].'</option>';
	}  
	$update_pnr.='</select>'; 
	$update_pnr.='</div></div>'; 
	
	$update_pnr.='<div class="col-lg-3 mt-2 text-right">';
	$update_pnr.='<button class="btn btn-danger btn-sm mt 2 float-end me-2"  type="button" title="Delete"  onClick="DelPnr1('.$id.');"> <i class="bx bxs-trash"></i> </button>';  
	$update_pnr.='</div>';  
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Company Cost</span>';
	$update_pnr.='<input type="text" class="form-control " name="visa_comp_cost[]" />';
	$update_pnr.='</div></div>'; 
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Customer Price</span>';
	$update_pnr.='<input type="text" class="form-control " name="visa_cust_price[]" />';
	$update_pnr.='</div></div>';  
	
	$update_pnr.='<div class="col-lg-3 mt-2">';
	$update_pnr.='<div class="input-group"> <span class="input-group-text ">Margin</span>';
	$update_pnr.='<input type="text" class="form-control " name="visa_margin[]" disabled />';
	$update_pnr.='</div></div>';   
	echo $update_pnr.='</row></fieldset>';  
}

 
if(isset($_REQUEST['Menu_Perm']))
{ 
	 	$conn=$ttl->conn();
		$added_by = $_SESSION['user_id'];
        $added_on = date('Y-m-d H:i:s'); 
		
		if(mysqli_num_rows(mysqli_query($conn,"select id from `tbl_menuperm` where `utype`='".$utype."' and `udep`='".$udep."'  and `idpmenu`='".$idpmenu."'  and `idmenu`='".$idmenu."' and `uf`='$uf'"))>0)
		{
		   mysqli_query($conn,"delete from `tbl_menuperm` where `utype`='".$utype."' and `udep`='".$udep."'  and `idpmenu`='".$idpmenu."'  and `idmenu`='".$idmenu."' and `uf`='$uf'");
		   echo "<small style='color: red;'>Pemission Removed Successfully</small>";
		}
		else
		{
		  mysqli_query($conn,"insert into tbl_menuperm (`utype`, `udep`, `idpmenu`, `idmenu`, `uf`,`added_by`, `added_on`) values ('".$utype."','".$udep."','".$idpmenu."','".$idmenu."','".$uf."','".$added_by."','".$added_on."')");
		 echo "<small style='color: green;'>Pemission Assigned Successfully</small>";
		} 

}

if (isset($_REQUEST['Create_Task']))
{
    $added_by = $_SESSION['user_id'];
    $added_on = date('Y-m-d H:i:s');
    $query = "INSERT INTO `tbl_task` (`task_title`, `task_type`, `task_date`, `editor_data`, `added_by`, `added_on`, `del_status`) VALUES ('$task_title', '$task_type', '$task_date', '".mysqli_real_escape_string($ttl->conn(),$editor_data)."', '$added_by', '$added_on', '0')";
    if (mysqli_query($ttl->conn(), $query))
    {
        $ttl->alert_success("Task Added Successfully"); 
        header("location:add_task.php");
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:add_task.php");
    }
}

if (isset($_REQUEST['Update_Task']))
{
    $query = "update `tbl_task` set `task_title`='$task_title', `task_type`='$task_type', `task_date`='$task_date', `editor_data`='".mysqli_real_escape_string($ttl->conn(),$editor_data)."' where `id`='$id'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("Task Updated Successfully"); 
       header("location:edit_task.php?id=".base64_encode($id));
    }
   else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:edit_task.php?id=".base64_encode($id));
    }
}

if (isset($_REQUEST['Del_Task']))
{
    $query = "update `tbl_task` set `del_status`='1'  where `id`='".$ID."'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("Task Deleted Successfully");  
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time..");  
    }
	$ttl->get_alert();
}



if(isset($_REQUEST['Change_User']))
{
	$user_data=$ttl->get_user($ID); 
    mysqli_query($ttl->conn(),"Update `tbl_user` SET `chat_id`='$ID' where `id`='".$_SESSION['user_id']."'"); 
	$data='<div class="d-flex align-items-center" >';
	$data.='<div class="flex-shrink-0 chat-user-img';
	if($user_data['active_status']==1){ $data.=' online ';}
	$data.=' user-own-img align-self-center me-3 ms-0">';
	$data.='<img src="assets/'.$user_data['pic'].'" class="rounded-circle avatar-xs" alt="">';
	$data.='<span class="user-status"></span></div>';
	
	$data.='<div class="flex-grow-1 overflow-hidden">';
    $data.='<h5 class="text-truncate mb-0 fs-16">';
	$data.='<a class="text-reset username" data-bs-toggle="offcanvas" href="#userProfileCanvasExample" aria-controls="userProfileCanvasExample">'.$user_data['name'].'</a></h5>';
    $data.='<p class="text-truncate text-muted fs-14 mb-0 userStatus"><small>Online</small></p>';
  echo  $data.='</div></div>';
	
}

if (isset($_REQUEST['Send_Msg']))
{ 
	$outgoing_id = $_SESSION['user_id'];
	$date_time = date('Y-m-d H:i:s');
    $incoming_id = mysqli_real_escape_string($ttl->conn(), $_POST['incoming_id']);
    $message = mysqli_real_escape_string($ttl->conn(), $_POST['message']); 
    $query = "INSERT INTO `tbl_chat` (incoming_msg_id, outgoing_msg_id, msg,date_time) VALUES ({$incoming_id}, {$outgoing_id}, '{$message}', '{$date_time}')"; 
    mysqli_query($ttl->conn(), $query);
}

if(isset($_REQUEST['Get_Supplier']))
{
	$id_type = $_POST["id_type"];  
	$a=mysqli_query($ttl->conn(),"select id,name,email from `tbl_supplier` where `id_type`='$id_type' and  `del`='0' order by name asc");  
   while($row=mysqli_fetch_array($a))
   {  
	  echo '<option  value="'.$row['id'].'">'.$row['name'].' ('.$row['email'].')</option>';
   }   
}	


if(isset($_REQUEST['Add_Checklist']))
{
    $added_by = $_SESSION['user_id'];
    $added_on = date('Y-m-d H:i:s');
	$conn=$ttl->conn();
    $query = "INSERT INTO `tbl_checklist` (`checklist_for`, `tourist_visa_1`, `tourist_visa_2`, `tourist_visa_3`, `business_visa_1`, `business_visa_2`, `business_visa_3`, `employed_visa_1`, `employed_visa_2`, `employed_visa_3`, `agricul_visa_1`, `agricul_visa_2`, `agricul_visa_3`, `agricul_visa_4`, `senior_visa_1`, `senior_visa_2`, `gov_visa_1`, `gov_visa_2`, `other_visa_1`, `other_visa_2`, `inviter_visa_1`, `inviter_visa_2`, `inviter_visa_3`, `inviter_visa_4`, `inviter_visa_5`, `inviter_visa_6`, `remarks`, `added_on`, `added_by`, `del`) VALUES ('".mysqli_real_escape_string($conn,$checklist_for)."', '".mysqli_real_escape_string($conn,$tourist_visa_1)."', '".mysqli_real_escape_string($conn,$tourist_visa_2)."', '".mysqli_real_escape_string($conn,$tourist_visa_3)."', '".mysqli_real_escape_string($conn,$business_visa_1)."', '".mysqli_real_escape_string($conn,$business_visa_2)."', '".mysqli_real_escape_string($conn,$business_visa_3)."', '".mysqli_real_escape_string($conn,$employed_visa_1)."', '".mysqli_real_escape_string($conn,$employed_visa_2)."', '".mysqli_real_escape_string($conn,$employed_visa_3)."', '".mysqli_real_escape_string($conn,$agricul_visa_1)."', '".mysqli_real_escape_string($conn,$agricul_visa_2)."', '".mysqli_real_escape_string($conn,$agricul_visa_3)."', '".mysqli_real_escape_string($conn,$agricul_visa_4)."', '".mysqli_real_escape_string($conn,$senior_visa_1)."', '".mysqli_real_escape_string($conn,$senior_visa_2)."', '".mysqli_real_escape_string($conn,$gov_visa_1)."', '".mysqli_real_escape_string($conn,$gov_visa_2)."', '".mysqli_real_escape_string($conn,$other_visa_1)."', '".mysqli_real_escape_string($conn,$other_visa_2)."', '".mysqli_real_escape_string($conn,$inviter_visa_1)."', '".mysqli_real_escape_string($conn,$inviter_visa_2)."', '".mysqli_real_escape_string($conn,$inviter_visa_3)."', '".mysqli_real_escape_string($conn,$inviter_visa_4)."', '".mysqli_real_escape_string($conn,$inviter_visa_5)."', '".mysqli_real_escape_string($conn,$inviter_visa_6)."', '".mysqli_real_escape_string($conn,$remarks)."', '$added_on', '$added_by', '0')";
    if (mysqli_query($conn, $query))
    { 
		$id=mysqli_insert_id($conn); 
		$ttl->alert_success("Checklist Added Successfully"); 
        header("location:edit_checklist.php?id=".base64_encode($id));
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:add_checklist.php");
    }
}


if(isset($_REQUEST['Update_Checklist']))
{ 
	$conn=$ttl->conn();
    $query = "UPDATE `tbl_checklist` SET `checklist_for`='".mysqli_real_escape_string($conn,$checklist_for)."', `tourist_visa_1`='".mysqli_real_escape_string($conn,$tourist_visa_1)."', `tourist_visa_2`='".mysqli_real_escape_string($conn,$tourist_visa_2)."', `tourist_visa_3`='".mysqli_real_escape_string($conn,$tourist_visa_3)."', `business_visa_1`='".mysqli_real_escape_string($conn,$business_visa_1)."', `business_visa_2`='".mysqli_real_escape_string($conn,$business_visa_2)."', `business_visa_3`='".mysqli_real_escape_string($conn,$business_visa_3)."', `employed_visa_1`='".mysqli_real_escape_string($conn,$employed_visa_1)."', `employed_visa_2`='".mysqli_real_escape_string($conn,$employed_visa_2)."', `employed_visa_3`='".mysqli_real_escape_string($conn,$employed_visa_3)."', `agricul_visa_1`='".mysqli_real_escape_string($conn,$agricul_visa_1)."', `agricul_visa_2`='".mysqli_real_escape_string($conn,$agricul_visa_2)."', `agricul_visa_3`='".mysqli_real_escape_string($conn,$agricul_visa_3)."', `agricul_visa_4`='".mysqli_real_escape_string($conn,$agricul_visa_4)."', `senior_visa_1`='".mysqli_real_escape_string($conn,$senior_visa_1)."', `senior_visa_2`='".mysqli_real_escape_string($conn,$senior_visa_2)."', `gov_visa_1`='".mysqli_real_escape_string($conn,$gov_visa_1)."', `gov_visa_2`='".mysqli_real_escape_string($conn,$gov_visa_2)."', `other_visa_1`='".mysqli_real_escape_string($conn,$other_visa_1)."', `other_visa_2`='".mysqli_real_escape_string($conn,$other_visa_2)."', `inviter_visa_1`='".mysqli_real_escape_string($conn,$inviter_visa_1)."', `inviter_visa_2`='".mysqli_real_escape_string($conn,$inviter_visa_2)."', `inviter_visa_3`='".mysqli_real_escape_string($conn,$inviter_visa_3)."', `inviter_visa_4`='".mysqli_real_escape_string($conn,$inviter_visa_4)."', `inviter_visa_5`='".mysqli_real_escape_string($conn,$inviter_visa_5)."', `inviter_visa_6`='".mysqli_real_escape_string($conn,$inviter_visa_6)."', `remarks`='".mysqli_real_escape_string($conn,$remarks)."' where `id`='$id'";
    if (mysqli_query($conn, $query))
    {  
		$ttl->alert_success("Checklist Updated Successfully"); 
        header("location:edit_checklist.php?id=".base64_encode($id));
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:edit_checklist.php?id=".base64_encode($id));
    }
}


if (isset($_REQUEST['Del_Checklist']))
{
    $query = "update `tbl_checklist` set `del`='1'  where `id`='".$ID."'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("Checklist Deleted Successfully");  
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time..");  
    }
	$ttl->get_alert();
}

if(isset($_REQUEST['Add_Agreement']))
{
    $added_by = $_SESSION['user_id'];
    $added_on = date('Y-m-d H:i:s');
	$conn=$ttl->conn();
    $query = "INSERT INTO `tbl_agreement` (`name_1`, `name_2`, `name_3`, `name_4`, `name_5`, `name_6`, `passport`, `country`, `visa_1`, `visa_2`, `amount`, `signatory`, `witness`, `customer`, `added_on`, `added_by`, `del`) VALUES ('".mysqli_real_escape_string($conn,$name_1)."', '".mysqli_real_escape_string($conn,$name_2)."', '".mysqli_real_escape_string($conn,$name_3)."', '".mysqli_real_escape_string($conn,$name_4)."', '".mysqli_real_escape_string($conn,$name_5)."', '".mysqli_real_escape_string($conn,$name_6)."', '".mysqli_real_escape_string($conn,$passport)."', '".mysqli_real_escape_string($conn,$country)."', '".mysqli_real_escape_string($conn,$visa_1)."', '".mysqli_real_escape_string($conn,$visa_2)."', '".mysqli_real_escape_string($conn,$amount)."', '".mysqli_real_escape_string($conn,$signatory)."', '".mysqli_real_escape_string($conn,$witness)."', '".mysqli_real_escape_string($conn,$customer)."', '$added_on', '$added_by', '0')";
    if (mysqli_query($conn,$query))
    { 
		  $id=mysqli_insert_id($conn); 
		$ttl->alert_success("Agreement Added Successfully"); 
		 header("location:edit_agreement.php?id=".base64_encode($id)); 
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:add_agreement.php");
    }
}

if (isset($_REQUEST['Update_Agreement']))
{
   $conn=$ttl->conn();
    $query = "UPDATE `tbl_agreement` SET `name_1`='".mysqli_real_escape_string($conn,$name_1)."', `name_2`='".mysqli_real_escape_string($conn,$name_2)."', `name_3`='".mysqli_real_escape_string($conn,$name_3)."', `name_4`='".mysqli_real_escape_string($conn,$name_4)."', `name_5`='".mysqli_real_escape_string($conn,$name_5)."', `name_6`='".mysqli_real_escape_string($conn,$name_6)."', `passport`='".mysqli_real_escape_string($conn,$passport)."', `country`='".mysqli_real_escape_string($conn,$country)."', `visa_1`='".mysqli_real_escape_string($conn,$visa_1)."', `visa_2`='".mysqli_real_escape_string($conn,$visa_2)."', `amount`='".mysqli_real_escape_string($conn,$amount)."', `signatory`='".mysqli_real_escape_string($conn,$signatory)."', `witness`='".mysqli_real_escape_string($conn,$witness)."', `customer`='".mysqli_real_escape_string($conn,$customer)."'  where `id`='$id'";
    if (mysqli_query($conn, $query))
    {  
		$ttl->alert_success("Agreement Updated Successfully"); 
        header("location:edit_agreement.php?id=".base64_encode($id));
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time.."); 
        header("location:edit_agreement.php?id=".base64_encode($id));
    }
	  
}

if (isset($_REQUEST['Del_Agreement']))
{
    $query = "update `tbl_agreement` set `del`='1'  where `id`='".$ID."'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("Agreement Deleted Successfully");  
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time..");  
    }
	$ttl->get_alert();
}

if (isset($_REQUEST['Create_Bill']))
{
    $data = mysqli_fetch_assoc(mysqli_query($ttl->conn(),"SELECT * FROM tbl_ticket where `id`='$docket_id'"));
    if (!empty($data))
    { 
		if ($data['tkt_status']=='33')
		{ 
			   header("location:create_bill.php?docket_id=$docket_id");
		}
		else
		{
			$ttl->alert_danger("Create Bill is applicable on for Sold Docket.");  
			 header("location:create_bill.php");
		}
    }
    else
    {
        $ttl->alert_danger("Please enter valid Docket ID");  
		 header("location:create_bill.php");
    }
}

if (isset($_REQUEST['Del_Bill']))
{
    $query = "update `tbl_bills` set `del`='1'  where `id`='".$ID."'";
    if (mysqli_query($ttl->conn(), $query))
    { 
		$ttl->alert_success("Bill Deleted Successfully");  
    }
    else
    {
        $ttl->alert_danger("There is something wrong with server please try after some time..");  
    }
	$ttl->get_alert();
}


if (isset($_REQUEST['Submit_Your_Bill']))
{
	$conn=$ttl->conn();
	$added_by = $_SESSION['user_id'];
    $added_on = date('Y-m-d H:i:s');
	$check = mysqli_query($conn,"SELECT * FROM `tbl_bills` where `ticket_id`='$ticket_id' and `del`='0'");
	if(mysqli_num_rows($check)==0)
	{
		$airline ='';
		$pnr='';
		$XO ='';
		$status='0';
		$query="INSERT INTO `tbl_bills` (`ticket_id`, `companyName`, `creditor`, `airline`, `doi`, `sector`, `class`, `deal`, `pnr`, `travelDate`, `returnDate`, `basefareAdult`, `YQAdult`, `taxesAdult`, `totalAdult`, `basefareChild`, `YQChild`, `taxesChild`, `totalChild`, `basefareInfant`, `YQInfant`, `taxesInfant`, `totalInfant`, `XO`, `invoiceNumber`, `status`, `gross1`, `gross2`, `commission1`, `commission2`, `remarks`, `referenceFrom`, `referenceType`, `added_by`, `added_on`, `del`) VALUES ('$ticket_id', '$companyName', '$creditor', '$airline', '$doi', '$sector', '$class', '$deal', '$pnr', '$travelDate', '$returnDate', '$basefareAdult', '$YQAdult', '$taxesAdult', '$totalAdult', '$basefareChild', '$YQChild', '$taxesChild', '$totalChild', '$basefareInfant', '$YQInfant', '$taxesInfant', '$totalInfant', '$XO', '$invoiceNumber', '$status', '$gross1', '$gross2', '$commission1', '$commission2', '".mysqli_real_escape_string($conn,$remarks)."', '', '', '$added_by', '$added_on', '0')";
		if(mysqli_query($conn,$query))
		{ 
			$id_uf=mysqli_insert_id($conn);
			$account_user = mysqli_fetch_assoc(mysqli_query($conn,"select GROUP_CONCAT(id_user_menu)added_for from `tbl_perm` WHERE `id_for`='63' and `uf`='2'")); 
			$added_for="0,";
			if(!empty($account_user)){$added_for.=$account_user['added_for'].",";} 
			mysqli_query($conn,"INSERT INTO `tbl_alert` (`use_for`, `id_uf`, `alert_title`, `alert_desc`, `added_for`, `added_by`, `added_on`, `read_st`) VALUES ('bill_created', '$id_uf', 'Bill Created', 'Bill Created - ID:$id_uf', '$added_for', '$added_by', '$added_on', '0')");
			
			$ttl->alert_success("Bill Created Successfully");  
			header("location:create_bill.php");
		}
		else
		{
			$ttl->alert_danger("There is something wrong with server please try after some time..");  
			header("location:create_bill.php");
		} 
	}
	else
	{
		 $ttl->alert_danger("Bill Already Created for Ticket ID: ".$ticket_id);  
		 header("location:create_bill.php");
	}


}

if (isset($_REQUEST['Add_Target']))
{
	$conn=$ttl->conn();
	$added_by = $_SESSION['user_id'];
    $added_on = date('Y-m-d H:i:s'); 
	$query = "INSERT INTO `tbl_target` (`user_id`, `target`, `achieve_target`, `target_from`, `target_upto`, `added_on`, `added_by`, `del`) VALUES ('$user_id', '$target', '0', '$target_from', '$target_upto', '$added_on', '$added_by', '0')"; 
	if(mysqli_query($conn,$query))
	{   
		$ttl->alert_success("Target Added Successfully");  
		header("location:edit_user.php?uf=3&id=".base64_encode($user_id));
	}
	else
	{
		$ttl->alert_danger("There is something wrong with server please try after some time..");  
		header("location:edit_user.php?uf=3&id=".base64_encode($user_id));
	}  
}

if (isset($_REQUEST['Update_Target']))
{
	$conn=$ttl->conn();
	$added_by = $_SESSION['user_id'];
    $added_on = date('Y-m-d H:i:s'); 
	$query = "UPDATE `tbl_target` SET `target`='$target', `target_from`='$target_from', `target_upto`='$target_upto', `added_on`='$added_on', `added_by`='$added_by' where `id`='$tid'"; 
	if(mysqli_query($conn,$query))
	{   
		$ttl->alert_success("Target Updated Successfully");  
		header("location:edit_user.php?uf=3&id=".base64_encode($user_id));
	}
	else
	{
		$ttl->alert_danger("There is something wrong with server please try after some time..");  
		header("location:edit_user.php?uf=3&id=".base64_encode($user_id));
	}  
}


if (isset($_REQUEST['Del_Target']))
{
    $conn=$ttl->conn();
	mysqli_query($conn,"Delete from `tbl_target`  where `id`='". $ID."'"); 
	$ttl->alert_success("Target Deleted Successfully.."); 
	$ttl->get_alert();
}

if (isset($_REQUEST['Approve_Bil']))
{
	$conn=$ttl->conn();
	$approved_by = $_SESSION['user_id'];
    $approved_on = date('Y-m-d H:i:s'); 
	$query = "update `tbl_bills` set `invoiceNumber`='$invoiceNumber',`status`='1',`approved_by`='$approved_by',`approved_on`='$approved_on' where `id`='$bill_id'"; 
	if(mysqli_query($conn,$query))
	{ 
		mysqli_query($conn,"Update `tbl_alert` SET `read_st`='1' where `id_uf`='$bill_id' and `use_for`='bill_created'"); 
		$bill_data = mysqli_fetch_assoc(mysqli_query($conn,"SELECT added_by FROM `tbl_bills` where `id`='".$bill_id."'")); 
		$added_for="0,";
		if(!empty($bill_data)){$added_for.=$bill_data['added_by'].",";} 
		mysqli_query($conn,"INSERT INTO `tbl_alert` (`use_for`, `id_uf`, `alert_title`, `alert_desc`, `added_for`, `added_by`, `added_on`, `read_st`) VALUES ('bill_approved', '$bill_id', 'Bill Approved', 'Bill Approved - ID:$bill_id', '$added_for', '$approved_by', '$approved_on', '0')");
		$ttl->alert_success("Bill Approved Successfully");  
		header("location:received_bill.php");
	}
	else
	{
		$ttl->alert_danger("There is something wrong with server please try after some time..");  
		header("location:received_bill.php");
	}  
}

if (isset($_REQUEST['Create_Supplier_Query']))
{
	$conn=$ttl->conn();
	$added_by = $_SESSION['user_id'];
    $added_on = date('Y-m-d H:i:s'); 
	$prefix = $supplier = '';
	foreach ($supplier_ids as $supplier_id)
	{ 
		$supplier .= $prefix.$supplier_id;
		$prefix = ',';
	} 
	$query = "INSERT INTO `tbl_supplier_query` (`first_name`, `last_name`, `email`, `phone`, `travel_type`, `origin`, `destination`, `departure_date`, `return_date`, `supplier_ids`, `subject`, `editor_data`, `added_by`, `added_on`, `del`) VALUES ('$first_name', '$last_name', '$email', '$phone', '$travel_type', '".mysqli_real_escape_string($conn,$origin)."', '$destination', '$departure_date', '$return_date', '$supplier', '$subject', '".mysqli_real_escape_string($conn,$editor_data)."', '$added_by', '$added_on', '0')";   
	if(mysqli_query($conn,$query))
	{ 
		  $s_que=mysqli_query($conn,"select * from `tbl_supplier` where `id` in ($supplier) and `email`!=''");
		  while($s_row=mysqli_fetch_array($s_que))
		  { 
			$txt = '<html>';
			$txt .= '<head>';
			$txt .= '<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />';
			$txt .= '<title>ttlholidays.com</title>';
			$txt .= '</head>';
			$txt .= '<body>'; 
			$txt .= '<div name="Compose message area" style="width:100%;">'; 
			$txt .= '<div style="BACKGROUND:none transparent scroll repeat 0% 0%;FONT-FAMILY:Arial,Helvetica,sans-serif">';
			$txt .= '<div style="float:left;width:500px;border: 2px double #eb1b23;padding: 10px;">';
			$txt .= '<div style="BACKGROUND:#fff;width: 100%;float: left;box-sizing: border-box;border-bottom: 2px dotted #eb1b23;">';
			$txt .= '<div style="WIDTH:100%;float: left;"><img style="width: 100%;max-width: 250px;padding-bottom:10px;" src="https://docket.ttlholidays.com/assets/images/logo.png"></div>';
			$txt .= '</div>';
			$txt .= '<div style="BACKGROUND:#fcfcfc;">';
			$txt .= '<div style="padding: 20px 0px;min-height:400px;float: left;width: 100%;">Hello <br <strong>'.$s_row['name'].'</strong> <br><br>';
			$txt .= '<p style="font-size: 14px;;line-height: 20px;">'.$editor_data.'</p>'; 
			$txt .= '<table width="100%" border="1" cellspacing="0" cellpadding="2" align="center">';
			$txt .= '<tr><td width="30%"><strong>First Name</strong></td><td>'.$first_name.'</td></tr>';
			$txt .= '<tr><td width="30%"><strong>Last Name</strong></td><td>'.$last_name.'</td></tr>';
			$txt .= '<tr><td width="30%"><strong>Orgin</strong></td><td>'.$origin.'</td></tr>';
			$txt .= '<tr><td width="30%"><strong>Destination</strong></td><td>'.$destination.'</td></tr>';
			$txt .= '<tr><td width="30%"><strong>Departure Date</strong></td><td>'.$departure_date.'</td></tr>';
			$txt .= '<tr><td width="30%"><strong>Arrival/Return</strong></td><td>'.$return_date.'</td></tr>';
			$txt .= '<tr><td width="30%"><strong>Travel Type</strong></td><td>'.$ttl->get_tag_name($travel_type).'</td></tr>'; 
			$txt .= '</table>'; 
			$txt .= '</div>';
			$txt .= '<div style="padding-top: 7px;border-top: 2px dotted #353439;float: left;width: 100%;"> <img style="width: 100%;max-width: 140px" src="https://docket.ttlholidays.com/assets/images/logo.png">';
			$txt .= '<p style="font-size:12px;width: 100%;float: left;">www.ttlholidays.com</p>';
			$txt .= '</div>';
			$txt .= '</div>';
			$txt .= '</div>';
			$txt .= '</div>';
			$txt .= '</div>'; 
			$txt .= '</body></html>';  
			if($travel_type=='17' || $travel_type=='21' || $travel_type=='22' || $travel_type=='24')
			{
				GMAIL_SMTP_CC($s_row['email'],'holidays@ttlholidays.com','',$subject,$txt,'',''); 
			} 
			if($travel_type=='18' || $travel_type=='23')
			{
				GMAIL_SMTP_CC($s_row['email'],'airtickets@ttlholidays.com','',$subject,$txt,'',''); 
			} 
			if($travel_type=='19' || $travel_type=='20')
			{
				GMAIL_SMTP_CC($s_row['email'],'visa@ttlholidays.com','',$subject,$txt,'',''); 
			}  
		  } 
		  $ttl->alert_success("Supplier Query Created Successfully");  
		  header("location:create_supplier_query.php");
	}
	else
	{
		$ttl->alert_danger("There is something wrong with server please try after some time..");  
		header("location:create_supplier_query.php");
	}  
}

if (isset($_POST['Apply_Coupon'])) {
    $couponCode = mysqli_real_escape_string($ttl->conn(), $_POST['coupon_code']);
    $couponQuery = mysqli_query($ttl->conn(), "SELECT * FROM tbl_coupons WHERE code='$couponCode' AND status='active' AND expiry_date >= CURDATE()");
    if (mysqli_num_rows($couponQuery) > 0) {
        $couponData = mysqli_fetch_assoc($couponQuery);
        $discountAmount = $couponData['amount'];

        // Adjust the totals (apply the discount)
        $totals['topline'] -= $discountAmount;

        $_SESSION['applied_coupon'] = $couponCode; // Corrected from $coupon_code to $couponCode

        // Redirect with success message and pass discount amount in the URL
        header("location:create_bill.php?docket_id=".base64_encode($docket_id)."&discountAmount=".$discountAmount);
        $ttl->alert_success("Coupon Applied Successfully..");
        exit;
    } else {
        echo "<p class='text-danger'>Invalid or expired coupon code.</p>";
    }
}

// ================== SEND TICKET INVOICE EMAIL ==================
if (isset($_POST['Send_Ticket_Invoice_Email'])) {

    $conn = $ttl->conn();

    $docket_id = (int) $_POST['docket_id'];
    $ticket = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT * FROM tbl_ticket WHERE id = '".$docket_id."'")
    );

    if (!$ticket) {
        header("Location: view_ticket.php?docket_id=".urlencode(base64_encode($docket_id)));
        exit;
    }

    /* ---------- Office / currency based on ticket.office_id (with fallback to head office) ---------- */
    $office       = null;
    $currency_sym = '₹';
    $currency_code= 'INR';

    if (!empty($ticket['office_id'])) {
        $office_id = (int)$ticket['office_id'];
        $office = mysqli_fetch_assoc(
            mysqli_query($conn, "SELECT * FROM tbl_office WHERE id=".$office_id." AND is_active='1'")
        );
    }

    // Fallback: if no office assigned on ticket, try head office
    if (!$office) {
        $office = mysqli_fetch_assoc(
            mysqli_query($conn, "SELECT * FROM tbl_office WHERE is_head_office='1' AND is_active='1' ORDER BY ord LIMIT 1")
        );
    }

    if ($office) {
        if (!empty($office['currency_symbol'])) $currency_sym  = $office['currency_symbol'];
        if (!empty($office['currency_code']))   $currency_code = $office['currency_code'];
    }

    // Office-derived text bits (guard against nulls)
    if ($office) {
        $office_name = $office['company_legal_name']
            ? $office['company_legal_name']
            : ($office['office_name'] ?? 'TTL Holidays');
    } else {
        $office_name = 'TTL Holidays';
    }

    $office_addr_parts = [];
    if (!empty($office['address_line1'] ?? '')) $office_addr_parts[] = $office['address_line1'];
    if (!empty($office['address_line2'] ?? '')) $office_addr_parts[] = $office['address_line2'];
    if (!empty($office['city'] ?? ''))         $office_addr_parts[] = $office['city'];
    if (!empty($office['state'] ?? ''))        $office_addr_parts[] = $office['state'];
    if (!empty($office['pincode'] ?? ''))      $office_addr_parts[] = $office['pincode'];
    if (!empty($office['country_name'] ?? '')) $office_addr_parts[] = $office['country_name'];
    $office_addr = implode(', ', $office_addr_parts);

    $tax_line = '';
    if (!empty($office['tax_label'] ?? '') && !empty($office['tax_number'] ?? '')) {
        $tax_line = $office['tax_label'].': '.$office['tax_number'];
    }

    // Invoice number with office prefix if present
    $invoice_no = (string)$ticket['id'];
    if (!empty($office['invoice_prefix'] ?? '')) {
        $invoice_no = $office['invoice_prefix'].$ticket['id'];
    }

    // Passengers
    $passengers = mysqli_query(
        $conn,
        "SELECT p.*, 
                t1.name AS type_name,
                t2.name AS nat_name,
                t3.name AS visa_name
         FROM tbl_passenger p
         LEFT JOIN tbl_tags t1 ON t1.id = p.type
         LEFT JOIN tbl_tags t2 ON t2.id = p.nationality
         LEFT JOIN tbl_tags t3 ON t3.id = p.visa_status
         WHERE p.docket_id = '".$docket_id."'"
    );

    // PNR / bookings
    $pnrs = mysqli_query(
        $conn,
        "SELECT p.*, 
                s.name AS supplier_name,
                CASE p.uf 
                    WHEN 1 THEN 'Flight'
                    WHEN 2 THEN 'Hotel'
                    WHEN 3 THEN 'Visa'
                    WHEN 4 THEN 'Transport'
                    WHEN 5 THEN 'Activity'
                    WHEN 6 THEN 'Sightseeing'
                    ELSE 'Other'
                END AS service_type
         FROM tbl_pnr p
         LEFT JOIN tbl_supplier s ON s.id = p.supplier
         WHERE p.docket_id = '".$docket_id."'"
    );

    $totals = mysqli_fetch_assoc(
        mysqli_query($conn,
            "SELECT SUM(cust_price) AS topline,
                    SUM(comp_cost) AS cost,
                    SUM(margin) AS gpm
             FROM tbl_pnr
             WHERE docket_id = '".$docket_id."'"
        )
    );

    $topline = (float)($totals['topline'] ?? 0);
    $cost    = (float)($totals['cost'] ?? 0);
    $gpm     = (float)($totals['gpm'] ?? 0);

    $customer_name = trim(ucwords(strtolower((string)$ticket['first_name'].' '.(string)$ticket['last_name'])));
    $route = trim((string)$ticket['origin'].' → '.(string)$ticket['destination']);
    $dep   = (substr((string)$ticket['departure_date'],0,4)!='0000') ? substr((string)$ticket['departure_date'],0,10) : '';
    $ret   = (substr((string)$ticket['return_date'],0,4)!='0000') ? substr((string)$ticket['return_date'],0,10) : '';
    $travel_dates = $dep . ($ret ? ' to '.$ret : '');

    ob_start();
    ?>
    <html>
    <head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; font-size:13px; color:#333; }
        .wrapper { max-width:800px; margin:0 auto; padding:10px 0; }
        .header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:15px; }
        .brand h2 { margin:0; font-size:20px; }
        .brand small { color:#777; }
        .ticket-info { text-align:right; font-size:12px; width: -webkit-fill-available;}
        .ticket-info h3 { margin:0 0 5px; font-size:18px; }

        .section-title { margin:15px 0 5px; font-size:14px; font-weight:bold; border-bottom:1px solid #ddd; padding-bottom:3px; }

        table { width:100%; border-collapse:collapse; margin-top:5px; }
        th, td { border:1px solid #ddd; padding:6px 4px; font-size:12px; }
        th { background:#f8f8f8; text-align:left; }

        .totals { margin-top:10px; width:50%; float:right; text-align: right;}
        .totals td { border:none; padding:4px 2px; }
        .totals tr td:first-child { text-align:right; color:#555; }
        .totals tr td:last-child { text-align:right; font-weight:bold; }

        .footer { margin-top:20px; font-size:11px; color:#777; }
    </style>
    </head>
    <body>
    <div class="wrapper">
        <div class="header">
            <div class="brand">
                <h2><?php echo htmlspecialchars((string)$office_name); ?></h2>
                <small>
                    <?php if ($office_addr) { echo htmlspecialchars((string)$office_addr).'<br>'; } ?>
                    <?php if ($tax_line) { echo htmlspecialchars((string)$tax_line).'<br>'; } ?>
                    <?php if (!empty($office['phone_main'] ?? '')) { echo 'Phone: '.htmlspecialchars((string)$office['phone_main']).'<br>'; } ?>
                    <?php if (!empty($office['email_main'] ?? '')) { echo 'Email: '.htmlspecialchars((string)$office['email_main']); } ?>
                </small>
            </div>
            <div class="ticket-info">
                <h3>Invoice #<?php echo htmlspecialchars((string)$invoice_no); ?></h3>
                <div>Date: <?php echo date('Y-m-d'); ?></div>
                <div>Ticket ID: <?php echo htmlspecialchars((string)$ticket['id']); ?></div>
                <?php if (!empty($currency_code)) { ?>
                    <div>Currency: <?php echo htmlspecialchars((string)$currency_code); ?></div>
                <?php } ?>
            </div>
        </div>

        <p>Dear <?php echo htmlspecialchars((string)($customer_name ?: 'Customer')); ?>,</p>
        <p>Please find below the details of your booking invoice.</p>

        <div class="section-title">Customer</div>
        <table>
            <tr>
                <td style="width:50%;">
                    <strong><?php echo htmlspecialchars((string)($customer_name ?: 'Customer')); ?></strong><br>
                    Phone: <?php echo htmlspecialchars((string)$ticket['phone1']); ?><br>
                    Email: <?php echo htmlspecialchars(strtolower((string)$ticket['email'])); ?>
                </td>
                <td style="width:50%;">
                    Route: <?php echo htmlspecialchars((string)$route); ?><br>
                    Travel Dates: <?php echo htmlspecialchars((string)$travel_dates); ?><br>
                    Company: <?php echo htmlspecialchars((string)$ticket['company_name']); ?>
                </td>
            </tr>
        </table>

        <div class="section-title">Passengers</div>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Age</th>
                    <th>Nationality</th>
                    <th>Visa Status</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $sr = 1;
            mysqli_data_seek($passengers, 0);
            while($row = mysqli_fetch_assoc($passengers)): ?>
                <tr>
                    <td><?php echo $sr++; ?></td>
                    <td><?php echo htmlspecialchars((string)(($row['first_name'] ?? '').' '.($row['last_name'] ?? ''))); ?></td>
                    <td><?php echo htmlspecialchars((string)($row['type_name'] ?? '')); ?></td>
                    <td><?php echo htmlspecialchars((string)($row['age'] ?? '')); ?></td>
                    <td><?php echo htmlspecialchars((string)($row['nat_name'] ?? '')); ?></td>
                    <td><?php echo htmlspecialchars((string)($row['visa_name'] ?? '')); ?></td>
                </tr>
            <?php endwhile; ?>
            <?php if ($sr==1): ?>
                <tr><td colspan="6" style="text-align:center;">No passengers found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>

        <div class="section-title">Booking Summary</div>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Service</th>
                    <th>Description</th>
                    <th>Supplier</th>
                  <!--  <th style="text-align:right;">Cost (<?php echo htmlspecialchars((string)$currency_code); ?>)</th> --> 
                    <th style="text-align:right;">Total Cost (<?php echo htmlspecialchars((string)$currency_code); ?>)</th>
                <!--    <th style="text-align:right;">Margin (<?php echo htmlspecialchars((string)$currency_code); ?>)</th> -->
                </tr>
            </thead>
            <tbody>
            <?php
            $sr = 1;
            mysqli_data_seek($pnrs, 0);
            while($p = mysqli_fetch_assoc($pnrs)):
                $desc = (string)($p['pnr_ctry_dest'] ?? '');
                if (!empty($p['al_psp_htl'])) $desc .= ' / '.$p['al_psp_htl'];
            ?>
                <tr>
                    <td><?php echo $sr++; ?></td>
                    <td><?php echo htmlspecialchars((string)$p['service_type']); ?></td>
                    <td><?php echo htmlspecialchars((string)$desc); ?></td>
                    <td><?php echo htmlspecialchars((string)($p['supplier_name'] ?? '')); ?></td>
               <!--     <td style="text-align:right;"><?php echo $currency_sym.' '.number_format((float)$p['comp_cost'], 2); ?></td> -->
                    <td style="text-align:right;"><?php echo $currency_sym.' '.number_format((float)$p['cust_price'], 2); ?></td>
                <!--    <td style="text-align:right;"><?php echo $currency_sym.' '.number_format((float)$p['margin'], 2); ?></td> -->
                </tr>
            <?php endwhile; ?>
            <?php if ($sr==1): ?>
                <tr><td colspan="7" style="text-align:center;">No booking lines found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>

        <table class="totals">
          <!--  <tr><td>Total Cost:</td><td><?php echo $currency_sym.' '.number_format($cost, 2); ?></td></tr> -->
            <tr><td>Total Cost:</td><td><?php echo $currency_sym.' '.number_format($topline, 2); ?></td></tr>
          <!--  <tr><td>Total Margin:</td><td><?php echo $currency_sym.' '.number_format($gpm, 2); ?></td></tr> -->
        </table>
        <div style="clear:both;"></div>

        <div class="footer">
            If you have any questions, please reply to this email or contact our support.<br>
            Thank you for choosing us.
        </div>
    </div>
    </body>
    </html>
    <?php
    $bodyHtml = ob_get_clean();

    // ---- PHPMailer send ----
    try {
        $mail = new PHPMailer(true);

        // ===== SMTP CONFIG (Gmail) =====
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'itsupport@ttlholidays.com';
        $mail->Password   = 'xdfjvwpnhjfibmmm';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        // ================================

        // From & Reply-To
        $fromEmail = 'itsupport@ttlholidays.com';     // SMTP user
        $fromName  = $office_name ?: 'TTL Holidays';  // branch name
        $mail->setFrom($fromEmail, $fromName);

        if (!empty($office['email_main'] ?? '')) {
            $mail->addReplyTo($office['email_main'], $office_name);
        }

        $mail->addAddress($ticket['email'], $customer_name ?: $ticket['email']);

        $mail->isHTML(true);
        $mail->Subject = 'Invoice '.$invoice_no.' for Ticket #'.$ticket['id'];
        $mail->Body    = $bodyHtml;

        $mail->send();

        $ttl->alert_success("success");

    } catch (Exception $e) {
        $ttl->alert_danger("danger-".$mail->ErrorInfo);
    }

    header("Location: edit_ticket.php?docket_id=".urlencode(base64_encode($docket_id)));
    exit;
}

if (isset($_POST['create_event_calendar'])) {
    $conn = $ttl->conn();

    $title       = isset($_POST['title'])       ? trim($_POST['title'])       : '';
    $event_date  = isset($_POST['event_date'])  ? trim($_POST['event_date'])  : '';
    $event_type  = isset($_POST['event_type'])  ? trim($_POST['event_type'])  : 'other';
    $repeat_type = isset($_POST['repeat_type']) ? trim($_POST['repeat_type']) : 'none';
    $color       = isset($_POST['color'])       ? trim($_POST['color'])       : '#0d6efd';

    // Basic validation
    if ($title === '' || $event_date === '') {
        echo json_encode([
            'success' => false,
            'message' => 'Title and Date are required.'
        ]);
        exit;
    }

    // Normalize/whitelist event_type
	$validTypes = ['birthday','anniversary','holiday','meeting','other'];
	if (!in_array($event_type, $validTypes, true)) {
		$event_type = 'other';
	}


    // Normalize/whitelist repeat_type
    $validRepeat = ['none','yearly','monthly'];
    if (!in_array($repeat_type, $validRepeat, true)) {
        $repeat_type = 'none';
    }

    $title       = mysqli_real_escape_string($conn, $title);
    $event_date  = mysqli_real_escape_string($conn, $event_date);
    $event_type  = mysqli_real_escape_string($conn, $event_type);
    $repeat_type = mysqli_real_escape_string($conn, $repeat_type);
    $color       = mysqli_real_escape_string($conn, $color);

    $added_by = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

    $sql = "INSERT INTO `tbl_events_calendar`
            (`title`, `event_date`, `event_type`, `repeat_type`, `color`, `added_by`, `added_on`)
            VALUES
            ('$title', '$event_date', '$event_type', '$repeat_type', '$color', '$added_by', NOW())";

    if (mysqli_query($conn, $sql)) {
        echo json_encode([
            'success' => true,
            'message' => 'Event saved successfully.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'DB error while saving event.'
        ]);
    }
    exit;
}

if (isset($_POST['supplier_finance_detail'])) {
    $conn = $ttl->conn();

    $sid = isset($_POST['sid']) ? (int)$_POST['sid'] : 0;
    $df  = $_POST['df'] ?? '';
    $dt  = $_POST['dt'] ?? '';

    $where = " p.supplier = {$sid} AND p.del = 0 AND t.tkt_status = 33 ";

    if ($df !== '') {
        $df_sql = mysqli_real_escape_string($conn, $df);
        $where .= " AND t.sold_date >= '{$df_sql}' ";
    }
    if ($dt !== '') {
        $dt_sql = mysqli_real_escape_string($conn, $dt);
        $where .= " AND t.sold_date <= '{$dt_sql}' ";
    }

    $sql = "
        SELECT 
            p.docket_id,
            t.origin,
            t.destination,
            p.departure_date,
            p.adult,
            p.child,
            p.infant,
            p.comp_cost
        FROM tbl_pnr p
        INNER JOIN tbl_ticket t ON t.id = p.docket_id
        WHERE {$where}
        ORDER BY t.id DESC
    ";

    $res = mysqli_query($conn, $sql);

    $rows          = [];
    $totalPurchase = 0.0;

    if ($res) {
        while($r = mysqli_fetch_assoc($res)) {
            $pax      = (int)($r['adult'] ?? 0) + (int)($r['child'] ?? 0) + (int)($r['infant'] ?? 0);
            $purchase = (float)($r['comp_cost'] ?? 0);
            $totalPurchase += $purchase;

            $route = trim(
                (string)($r['origin'] ?? '') .
                (($r['origin'] ?? '') !== '' || ($r['destination'] ?? '') !== '' ? ' → ' : '') .
                (string)($r['destination'] ?? '')
            );

            $rows[] = [
                'ticket_no' => (string)$r['docket_id'],
                'route'     => $route !== '' ? $route : '-',
                'departure' => substr((string)$r['departure_date'],0,10),
                'pax'       => $pax,
                'purchase'  => round($purchase,2)
            ];
        }
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status'         => 'ok',
        'rows'           => $rows,
        'total_purchase' => $totalPurchase
    ]);
    exit;
}

/**
 * CSV export for a single supplier's ticket-level detail
 */
if (isset($_GET['supplier_finance_export'])) {
    $conn = $ttl->conn();

    $sid = isset($_GET['sid']) ? (int)$_GET['sid'] : 0;
    $df  = $_GET['df'] ?? '';
    $dt  = $_GET['dt'] ?? '';

    $where = " p.supplier = {$sid} AND p.del = 0 AND t.tkt_status = 33 ";

    if ($df !== '') {
        $df_sql = mysqli_real_escape_string($conn, $df);
        $where .= " AND t.sold_date >= '{$df_sql}' ";
    }
    if ($dt !== '') {
        $dt_sql = mysqli_real_escape_string($conn, $dt);
        $where .= " AND t.sold_date <= '{$dt_sql}' ";
    }

    $sql = "
        SELECT 
            p.docket_id,
            t.origin,
            t.destination,
            p.departure_date,
            p.adult,
            p.child,
            p.infant,
            p.comp_cost
        FROM tbl_pnr p
        INNER JOIN tbl_ticket t ON t.id = p.docket_id
        WHERE {$where}
        ORDER BY t.id DESC
    ";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="supplier_detail_'.$sid.'_'.date('Ymd_His').'.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Ticket #','Route','Departure','Pax','Purchase Price']);

    $res = mysqli_query($conn, $sql);
    if ($res) {
        while($r = mysqli_fetch_assoc($res)) {
            $pax      = (int)($r['adult'] ?? 0) + (int)($r['child'] ?? 0) + (int)($r['infant'] ?? 0);
            $purchase = (float)($r['comp_cost'] ?? 0);

            $route = trim(
                (string)($r['origin'] ?? '') .
                (($r['origin'] ?? '') !== '' || ($r['destination'] ?? '') !== '' ? ' → ' : '') .
                (string)($r['destination'] ?? '')
            );

            fputcsv($out, [
                (string)$r['docket_id'],
                $route !== '' ? $route : '-',
                substr((string)$r['departure_date'],0,10),
                $pax,
                number_format($purchase,2,'.','')
            ]);
        }
    }
    fclose($out);
    exit;
}

if (isset($_GET['get_supplier_bookings'])) {
    $ttl  = new TTL_Library();
    $conn = $ttl->conn();

    $sid = isset($_GET['sid']) ? (int)$_GET['sid'] : 0;
    $df  = $_GET['df'] ?? '';
    $dt  = $_GET['dt'] ?? '';

    if ($sid <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid supplier ID']);
        exit;
    }

    // base where: supplier + not deleted
    $where = "p.del = 0 AND p.supplier = {$sid}";

    if ($df !== '') {
        $df_sql = mysqli_real_escape_string($conn, $df);
        $where .= " AND p.departure_date >= '{$df_sql}'";
    }
    if ($dt !== '') {
        $dt_sql = mysqli_real_escape_string($conn, $dt);
        $where .= " AND p.departure_date <= '{$dt_sql}'";
    }

    // only SOLD tickets (tkt_status = 33)
    $sql = "
        SELECT 
            t.id AS ticket_id,
            t.origin,
            t.destination,
            t.first_name,
            t.last_name,
            p.departure_date,
            p.adult,
            p.child,
            p.infant
        FROM tbl_pnr p
        INNER JOIN tbl_ticket t 
            ON t.id = p.docket_id
        WHERE {$where}
          AND t.tkt_status = 33
        ORDER BY t.id DESC
        LIMIT 500
    ";

    $res = mysqli_query($conn, $sql);
    if (!$res) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'DB error: ' . mysqli_error($conn)
        ]);
        exit;
    }

    ob_start();
    while ($row = mysqli_fetch_assoc($res)) {
        $ticket_id  = (int)$row['ticket_id'];
        $origin     = trim($row['origin'] ?? '');
        $dest       = trim($row['destination'] ?? '');
        $route      = ($origin || $dest) ? ($origin . ' → ' . $dest) : '-';
        $dep        = $row['departure_date'] ?: '-';
        $pax        = (int)$row['adult'] + (int)$row['child'] + (int)$row['infant'];
        $cust_name  = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));

        echo '<tr>';
        echo '<td>'.htmlspecialchars($ticket_id).'</td>';
        echo '<td>'.htmlspecialchars($route).'</td>';
        echo '<td>'.htmlspecialchars($dep).'</td>';
        echo '<td>'.htmlspecialchars($pax ?: 0).'</td>';
        echo '<td>'.htmlspecialchars($cust_name ?: '-').'</td>';
        echo '</tr>';
    }
    $html = ob_get_clean();

    echo json_encode([
        'status' => 'ok',
        'html'   => $html
    ]);
    exit;
}

if (isset($_POST['Generate_Itinerary'])) {
    $travel_type   = $_POST['travel_type'] ?? '';
    $origin        = $_POST['origin'] ?? '';
    $destination   = $_POST['destination'] ?? '';
    $departure     = $_POST['departure_date'] ?? '';
    $return_date   = $_POST['return_date'] ?? '';
    $remarks       = $_POST['remarks'] ?? '';

    // Decode passengers and bookings (for future)
    $passengers = [];
    if (!empty($_POST['passengers_json'])) {
        $passengers = json_decode($_POST['passengers_json'], true);
    }
    $bookings = [];
    if (!empty($_POST['bookings_json'])) {
        $bookings = json_decode($_POST['bookings_json'], true);
    }

    $isPackage = stripos($travel_type, 'package') !== false;

        if ($isPackage) {
        // Use num_days from frontend only as a hint (AI will decide final structure)
        $num_days = isset($_POST['num_days']) ? (int)$_POST['num_days'] : null;

        $aiPayload = [
            'origin'      => $origin,
            'destination' => $destination,
            'departure'   => $departure,
            'return_date' => $return_date,
            'remarks'     => $remarks,
            'travel_type' => $travel_type,
            'num_days'    => $num_days,
            'passengers'  => $passengers,
            'bookings'    => $bookings,
        ];

        $itinerary = generate_package_itinerary_ai($aiPayload);

        if (!$itinerary) {
            // Fallback: send a very simple JSON so UI doesn't break
            $fallback = [
                'title' => 'Sample Package Itinerary (Fallback)',
                'days'  => [
                    [
                        'day'     => 1,
                        'date'    => $departure ?: '',
                        'title'   => 'Arrival & Check-in',
                        'summary' => 'Arrive and check-in. Final details to be added manually...',
                        'sectors' => []
                    ]
                ]
            ];
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($fallback);
            exit;
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($itinerary);
        exit;
    } else {
        // Non-package: simple HTML suggestion (keep as-is)
        echo '<h6 class="mb-1">AI Suggestions (Demo)</h6>
              <p class="mb-0 small">This is a placeholder response for non-package travel types.</p>';
        exit;
    }
}


// ================== SAVE ITINERARY (JSON + meta) ==================
if (isset($_POST['Save_Itinerary'])) {
    header('Content-Type: application/json');

    $conn = $ttl->conn();

    $docket_id = (int)($_POST['docket_id'] ?? 0);
    if ($docket_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid docket ID.']);
        exit;
    }

    $json_raw = $_POST['itinerary_json'] ?? '';
    $json     = mysqli_real_escape_string($conn, $json_raw);

    $inclusions = mysqli_real_escape_string($conn, $_POST['inclusions'] ?? '');
    $exclusions = mysqli_real_escape_string($conn, $_POST['exclusions'] ?? '');
    $terms      = mysqli_real_escape_string($conn, $_POST['terms'] ?? '');
    $cancel     = mysqli_real_escape_string($conn, $_POST['cancellation_policy'] ?? '');
    $pricing    = $_POST['pricing_mode'] ?? 'breakdown';
    if ($pricing !== 'single' && $pricing !== 'breakdown') {
        $pricing = 'breakdown';
    }

    $existsRes = mysqli_query(
        $conn,
        "SELECT id FROM tbl_ticket_itinerary WHERE docket_id=".$docket_id." LIMIT 1"
    );
    if ($existsRes && mysqli_num_rows($existsRes) > 0) {
        mysqli_query(
            $conn,
            "UPDATE tbl_ticket_itinerary
             SET itinerary_json      = '".$json."',
                 inclusions          = '".$inclusions."',
                 exclusions          = '".$exclusions."',
                 terms               = '".$terms."',
                 cancellation_policy = '".$cancel."',
                 pricing_mode        = '".$pricing."',
                 updated_at          = NOW()
             WHERE docket_id = ".$docket_id."
             LIMIT 1"
        );
    } else {
        mysqli_query(
            $conn,
            "INSERT INTO tbl_ticket_itinerary
                 (docket_id, itinerary_json, inclusions, exclusions, terms, cancellation_policy, pricing_mode, added_on)
             VALUES
                 (".$docket_id.",
                  '".$json."',
                  '".$inclusions."',
                  '".$exclusions."',
                  '".$terms."',
                  '".$cancel."',
                  '".$pricing."',
                  NOW())"
        );
    }

    echo json_encode(['status' => 'ok']);
    exit;
}

function generate_package_itinerary_ai(array $payload)
{
    /* ----------  DIAGNOSTIC LOG  ---------- */
    $logFile = __DIR__ . '/itinerary_debug.log';   // writable by php
    $trace   = function(string $msg) use ($logFile) {
        file_put_contents($logFile, date('[Y-m-d H:i:s] ') . $msg . PHP_EOL, FILE_APPEND);
    };
    $trace('----- generate_package_itinerary_ai() called -----');
    $trace('Raw payload: ' . json_encode($payload, JSON_UNESCAPED_SLASHES));

    /* ----------  CONFIG  ---------- */
    $apiKey = "sk-ox5AUAicQBeZsQZMYTatxiGGhyuc8kbhcx4iYfsn1EiQf1sk";
    $model  = "moonshot-v1-8k";
    $trace("Using key: " . substr($apiKey, 0, 10) . '...  model: ' . $model);

    /* ----------  UNPACK PAYLOAD  ---------- */
    $origin      = $payload['origin']      ?? '';
    $destination = $payload['destination'] ?? '';
    $departure   = $payload['departure']   ?? '';
    $return_date = $payload['return_date'] ?? '';
    $remarks     = $payload['remarks']     ?? '';
    $travel_type = $payload['travel_type'] ?? '';
    $num_days    = $payload['num_days']    ?? null;
    $passengers  = $payload['passengers']  ?? [];
    $bookings    = $payload['bookings']    ?? [];

    /* ----------  STRUCTURED TRIP CONTEXT (JSON)  ---------- */
    $tripContext = [
        'travel_type' => $travel_type,
        'origin'      => $origin,
        'destination' => $destination,
        'departure'   => $departure,
        'return_date' => $return_date,
        'remarks'     => $remarks,
        'num_days'    => $num_days,
        'passengers'  => $passengers,
        'bookings'    => $bookings
    ];

    $tripContextJson = json_encode($tripContext, JSON_UNESCAPED_SLASHES);
    $trace('Trip context JSON: ' . $tripContextJson);

    /* ----------  SCHEMA INSTRUCTIONS  ---------- */
    $schemaExplanation = <<<JSONSCHEMA
Return ONLY valid JSON (no markdown, no comments, no extra text) using this structure:

{
  "title": "Short package title (e.g. '5 Day Dubai Family Package')",
  "days": [
    {
      "day": 1,
      "date": "YYYY-MM-DD or empty string",
      "title": "Short title for the day",
      "summary": "1–3 sentence description of the day plan.",
      "sectors": [
        {
          "time_label": "Morning / Afternoon / Evening, etc.",
          "headline": "Short headline of activity or transfer",
          "details": "1–2 sentence description.",
          "image_url": ""
        }
      ]
    }
  ]
}
JSONSCHEMA;

    $systemMessage = "You are a professional holiday package designer working for a travel agency. "
        . "Create clear, practical, day-wise itineraries that a sales team can share with clients.";

    $userMessage =
        "Here is the trip context in JSON:\n\n" .
        $tripContextJson . "\n\n" .
        "Using the above JSON, create a {$travel_type} travel package itinerary.\n\n" .
        "Important rules:\n" .
        "- Use the dates and num_days from the JSON. If both dates and num_days are present, they must be consistent.\n" .
        "- First day should usually be arrival & check-in.\n" .
        "- Last day should usually be departure.\n" .
        "- Middle days should contain sightseeing / activities.\n" .
        "- If there are no exact dates, you can leave 'date' as an empty string.\n\n" .
        $schemaExplanation;

    /* ----------  REQUEST BODY  ---------- */
    $body = [
        'model'    => $model,
        'messages' => [
            ['role' => 'system', 'content' => $systemMessage],
            ['role' => 'user',   'content' => $userMessage],
        ],
        'temperature' => 0.7,
        // you can keep / adjust max_tokens as you like
        'max_tokens'  => 1024,
    ];
    $trace('Request body: ' . json_encode($body, JSON_UNESCAPED_SLASHES));

    /* ----------  HTTP CALL TO MOONSHOT  ---------- */
    $ch = curl_init('https://api.moonshot.cn/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS     => json_encode($body),
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response  = curl_exec($ch);
    $curlErr   = curl_error($ch);
    $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $trace('HTTP code: ' . $httpCode);
    if ($curlErr) {
        $trace('Curl error: ' . $curlErr);
    }
    $trace('Raw response: ' . $response);

    /* ----------  BASIC ERROR HANDLING  ---------- */
    if ($response === false || $httpCode < 200 || $httpCode >= 300) {
        $trace('Moonshot call failed – returning null');
        return null;
    }

    $data = json_decode($response, true);
    if (!$data || empty($data['choices'][0]['message']['content'])) {
        $trace('No usable content – returning null');
        return null;
    }

    $content = trim($data['choices'][0]['message']['content']);
    $trace('Content before fence strip: ' . $content);

    // strip ```json fences if model wraps it
    if (substr($content, 0, 3) === '```') {
        $content = preg_replace('/^```(json)?/i', '', $content);
        $content = preg_replace('/```$/', '', $content);
        $content = trim($content);
    }
    $trace('Content after fence strip: ' . $content);

    /* ----------  1) Try direct decode  ---------- */
    $itinerary = json_decode($content, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($itinerary) && !empty($itinerary['days'])) {
        $trace('Success – returning itinerary (direct decode)');
        return $itinerary;
    }

    $trace('Direct decode failed or empty days – starting salvage scan');

    /* ----------  2) Salvage: scan backwards for largest valid JSON prefix ---------- */
    $len = strlen($content);
    for ($i = $len; $i > 0; $i--) {
        $sub = substr($content, 0, $i);
        $tmp = json_decode($sub, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($tmp) && !empty($tmp['days'])) {
            $trace("Salvage succeeded at length $i – returning partial itinerary");
            return $tmp;
        }
    }

    $trace('Salvage scan failed – returning null');
    return null;
}


if (isset($_POST['Save_Ticket_Payment'])) {
    header('Content-Type: application/json');

    $ttl  = new TTL_Library();
    $conn = $ttl->conn();
    try {
        if (!isset($_SESSION)) {
            session_start();
        }

        // --- Ensure $conn (and $ttl) exist, no matter where this block sits ---
        if (!isset($conn) || !($conn instanceof mysqli)) {

            // Load library only if not already loaded
            if (!class_exists('TTL_Library')) {
                require_once __DIR__ . '/inc/lib.php';
            }

            if (!isset($ttl) || !($ttl instanceof TTL_Library)) {
                $ttl = new TTL_Library();
            }

            $conn = $ttl->conn();
        }
        // ---------------------------------------------------------------------

        // Basic inputs
        $docket_id      = isset($_POST['docket_id']) ? (int)$_POST['docket_id'] : 0;
        $status         = isset($_POST['payment_status']) ? trim($_POST['payment_status']) : '';
        $partial_amount = isset($_POST['partial_amount']) ? (float)$_POST['partial_amount'] : 0;
        $total_selling  = isset($_POST['total_selling']) ? (float)$_POST['total_selling'] : 0;
        $user_id        = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

        if ($docket_id <= 0) {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Invalid docket id.'
            ]);
            exit;
        }

        if (!in_array($status, ['pending', 'partial', 'paid'], true)) {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Invalid payment status.'
            ]);
            exit;
        }

        // Get total already paid so far
        $sqlAgg = "
            SELECT COALESCE(SUM(amount),0) AS total_paid
            FROM tbl_ticket_payment
            WHERE docket_id = {$docket_id}
        ";
        $resAgg = mysqli_query($conn, $sqlAgg);
        if (!$resAgg) {
            throw new Exception('DB error (agg): ' . mysqli_error($conn));
        }
        $rowAgg = mysqli_fetch_assoc($resAgg);
        $historicalPaid = $rowAgg ? (float)$rowAgg['total_paid'] : 0.0;

        // Remaining based on total_selling sent from front-end
        $remaining = $total_selling - $historicalPaid;
        if ($remaining < 0) {
            $remaining = 0;
        }

        $amountToInsert = 0.0;
        $finalStatus    = $status;

        // ----------------- Decision logic -----------------

        if ($status === 'pending') {

            // For "pending" we never record a payment row with amount.
            $amountToInsert = 0.0;

        } elseif ($status === 'partial') {

            if ($remaining <= 0) {
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'No balance remaining for partial payment.'
                ]);
                exit;
            }

            if ($partial_amount <= 0) {
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'Partial amount must be greater than zero.'
                ]);
                exit;
            }

            if ($partial_amount > $remaining) {
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'Partial amount cannot be more than remaining balance.'
                ]);
                exit;
            }

            $amountToInsert = $partial_amount;

        } elseif ($status === 'paid') {

            // For "Fully Paid", automatically use the remaining balance.
            if ($remaining > 0) {
                $amountToInsert = $remaining;
            } else {
                $amountToInsert = 0.0; // nothing left to pay
            }
        }

        // ----------------- Insert payment row (if any) -----------------

        if ($amountToInsert > 0) {
            $amountEsc = (float)$amountToInsert;
            $statusEsc = mysqli_real_escape_string($conn, $status);
            $userEsc   = (int)$user_id;

            $sqlIns = "
                INSERT INTO tbl_ticket_payment
                (docket_id, amount, status, payment_mode, reference_no, paid_on, remarks, added_by)
                VALUES
                (
                    {$docket_id},
                    {$amountEsc},
                    '{$statusEsc}',
                    NULL,
                    NULL,
                    NOW(),
                    NULL,
                    {$userEsc}
                )
            ";
            if (!mysqli_query($conn, $sqlIns)) {
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'DB insert failed: ' . mysqli_error($conn)
                ]);
                exit;
            }
        }

        // ----------------- Recalculate totals after insert -----------------

        $resAgg2 = mysqli_query(
            $conn,
            "SELECT COALESCE(SUM(amount),0) AS total_paid
             FROM tbl_ticket_payment
             WHERE docket_id = {$docket_id}"
        );
        if (!$resAgg2) {
            throw new Exception('DB error (agg2): ' . mysqli_error($conn));
        }

        $rowAgg2      = mysqli_fetch_assoc($resAgg2);
        $totalPaidNew = $rowAgg2 ? (float)$rowAgg2['total_paid'] : 0.0;

        $balanceNew = $total_selling - $totalPaidNew;
        if ($balanceNew < 0) {
            $balanceNew = 0;
        }

        // Decide final status purely from math
        if ($total_selling > 0 && $balanceNew <= 0) {
            $finalStatus = 'paid';
        } elseif ($totalPaidNew > 0 && $balanceNew > 0) {
            $finalStatus = 'partial';
        } else {
            $finalStatus = 'pending';
        }

        /* ---------- auto-create bill when ticket is FULLY PAID (once only) ---------- */
        if ($finalStatus === 'paid') {
            $ticketId = $docket_id;

            // skip if bill already exists
            $exists = mysqli_fetch_assoc(mysqli_query($conn,"
                SELECT id FROM tbl_bills WHERE ticket_id = $ticketId AND del = 0 LIMIT 1"));
            if (!$exists) {

                // basic ticket data
                $t = mysqli_fetch_assoc(mysqli_query($conn,"
                    SELECT company_name, origin, destination,
                           departure_date, return_date
                    FROM tbl_ticket WHERE id = $ticketId LIMIT 1"));

                // pick first flight supplier as creditor (optional)
                $supRow = mysqli_fetch_assoc(mysqli_query($conn,"
                    SELECT s.name
                    FROM tbl_pnr p
                    JOIN tbl_supplier s ON s.id = p.supplier
                    WHERE p.docket_id = $ticketId AND p.uf = 1
                    ORDER BY p.id LIMIT 1"));
                $creditor = $supRow['name'] ?? '';

                // grab first flight PNR for airline + pnr
                $flightRow = mysqli_fetch_assoc(mysqli_query($conn,"
                    SELECT al_psp_htl, pnr_ctry_dest
                    FROM tbl_pnr
                    WHERE docket_id = $ticketId AND uf = 1
                    ORDER BY id ASC LIMIT 1"));
                $airline = $flightRow['al_psp_htl'] ?? '';
                $pnr     = $flightRow['pnr_ctry_dest'] ?? '';

                // last remark
                $rmRow = mysqli_fetch_assoc(mysqli_query($conn,"
                    SELECT remark FROM tbl_remark
                    WHERE docket_id = $ticketId
                    ORDER BY id DESC LIMIT 1"));
                $billRemarks = $rmRow['remark'] ?? 'Auto-generated from ticket payment';

                $companyName = $t['company_name'] ?? '';
                $sector      = trim($t['origin'].' → '.$t['destination']);
                $doi         = date('Y-m-d');
                $travelDate  = substr($t['departure_date'],0,4) !== '0000' ? $t['departure_date'] : null;
                $returnDate  = substr($t['return_date'],0,4)   !== '0000' ? $t['return_date']   : null;
                $addedBy     = (int)$_SESSION['user_id'];
                $addedOn     = date('Y-m-d H:i:s');

                $ins = "INSERT INTO tbl_bills
                       (ticket_id, companyName, creditor, airline, doi, sector, class, deal,
                        pnr, travelDate, returnDate,
                        basefareAdult, YQAdult, taxesAdult, totalAdult,
                        basefareChild, YQChild, taxesChild, totalChild,
                        basefareInfant, YQInfant, taxesInfant, totalInfant,
                        XO, invoiceNumber, status,
                        gross1, gross2, commission1, commission2,
                        remarks, referenceFrom, referenceType,
                        added_by, added_on, del)
                       VALUES
                       ($ticketId,
                        '".mysqli_real_escape_string($conn,$companyName)."',
                        '".mysqli_real_escape_string($conn,$creditor)."',
                        '".mysqli_real_escape_string($conn,$airline)."',
                        '$doi',
                        '".mysqli_real_escape_string($conn,$sector)."',
                        '', '',
                        '".mysqli_real_escape_string($conn,$pnr)."',
                        ".($travelDate ? "'$travelDate'" : "NULL").",
                        ".($returnDate ? "'$returnDate'" : "NULL").",
                        0,0,0,0, 0,0,0,0, 0,0,0,0,
                        '', '', 0,
                        0,0,0,0,
                        '".mysqli_real_escape_string($conn,$billRemarks)."',
                        '', '',
                        $addedBy, '$addedOn', 0)";

                if (mysqli_query($conn, $ins)) {
                    $billId = mysqli_insert_id($conn);
                    // optional alert to accounting (copy of your original)
                    $acctUsers = mysqli_fetch_assoc(mysqli_query($conn,"
                        SELECT GROUP_CONCAT(id_user_menu) AS added_for
                        FROM tbl_perm WHERE id_for = 63 AND uf = 2"));
                    $addedFor = '0,'.(($acctUsers['added_for'] ?? '') ? $acctUsers['added_for'].',' : '');
                    mysqli_query($conn,"
                        INSERT INTO tbl_alert
                        (use_for, id_uf, alert_title, alert_desc, added_for, added_by, added_on, read_st)
                        VALUES
                        ('bill_created', $billId, 'Bill Created', 'Bill Created - ID:$billId',
                         '$addedFor', $addedBy, '$addedOn', 0)");
                }
            }
        }
        /* ---------- end auto-create bill ---------- */

        echo json_encode([
            'status'         => 'ok',
            'message'        => 'Payment saved.',
            'payment_status' => $finalStatus,
            'total_paid'     => $totalPaidNew,
            'balance'        => $balanceNew
        ]);
        exit;

    } catch (Throwable $e) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'Exception: ' . $e->getMessage()
        ]);
        exit;
    }
}
// ================== SEND ITINERARY EMAIL ==================
if (isset($_POST['Email_Itinerary'])) {

    // Make sure at top of file you have:
    // use PHPMailer\PHPMailer\PHPMailer;
    // use PHPMailer\PHPMailer\Exception;
    // require 'phpmailer/vendor/autoload.php';  (or your existing include)

    // Ensure TTL_Library exists
    if (!isset($ttl) || !($ttl instanceof TTL_Library)) {
        include_once 'inc/lib.php';
        $ttl = new TTL_Library();
    }
    include_once 'inc/itinerary_helper.php';

    $conn = $ttl->conn();
    $resp = ['status' => 'error', 'message' => 'Unknown error'];

    $docket_id = (int)($_POST['docket_id'] ?? 0);
    if ($docket_id <= 0) {
        $resp['message'] = 'Invalid docket_id.';
        header('Content-Type: application/json');
        echo json_encode($resp);
        exit;
    }

    // Ticket
    $ticketRes = mysqli_query($conn, "SELECT * FROM tbl_ticket WHERE id = '".$docket_id."' LIMIT 1");
    if (!$ticketRes || mysqli_num_rows($ticketRes) == 0) {
        $resp['message'] = 'Ticket not found.';
        header('Content-Type: application/json');
        echo json_encode($resp);
        exit;
    }
    $ticket = mysqli_fetch_assoc($ticketRes);

    // Must have customer email
    if (empty($ticket['email'])) {
        $resp['message'] = 'No customer email found on this ticket.';
        header('Content-Type: application/json');
        echo json_encode($resp);
        exit;
    }

    /* ---------- Office / currency based on ticket.office_id (with fallback to head office) ---------- */
    $office       = null;
    $currency_sym = '₹';
    $currency_code= 'INR';

    if (!empty($ticket['office_id'])) {
        $office_id = (int)$ticket['office_id'];
        $office = mysqli_fetch_assoc(
            mysqli_query($conn, "SELECT * FROM tbl_office WHERE id=".$office_id." AND is_active='1'")
        );
    }

    // Fallback: head office
    if (!$office) {
        $office = mysqli_fetch_assoc(
            mysqli_query($conn, "SELECT * FROM tbl_office WHERE is_head_office='1' AND is_active='1' ORDER BY ord LIMIT 1")
        );
    }

    if ($office) {
        if (!empty($office['currency_symbol'])) $currency_sym  = $office['currency_symbol'];
        if (!empty($office['currency_code']))   $currency_code = $office['currency_code'];
    }

    if ($office) {
        $office_name = $office['company_legal_name']
            ? $office['company_legal_name']
            : ($office['office_name'] ?? 'TTL Holidays');
    } else {
        $office_name = 'TTL Holidays';
    }

    $office_addr_parts = [];
    if (!empty($office['address_line1'] ?? '')) $office_addr_parts[] = $office['address_line1'];
    if (!empty($office['address_line2'] ?? '')) $office_addr_parts[] = $office['address_line2'];
    if (!empty($office['city'] ?? ''))         $office_addr_parts[] = $office['city'];
    if (!empty($office['state'] ?? ''))        $office_addr_parts[] = $office['state'];
    if (!empty($office['pincode'] ?? ''))      $office_addr_parts[] = $office['pincode'];
    if (!empty($office['country_name'] ?? '')) $office_addr_parts[] = $office['country_name'];
    $office_addr = implode(', ', $office_addr_parts);

    $tax_line = '';
    if (!empty($office['tax_label'] ?? '') && !empty($office['tax_number'] ?? '')) {
        $tax_line = $office['tax_label'].': '.$office['tax_number'];
    }

    // Customer name
    $customer_name = trim(ucwords(strtolower((string)$ticket['first_name'].' '.(string)$ticket['last_name'])));
    if ($customer_name === '') {
        $customer_name = 'Customer';
    }

    // Build base URL for images (logo + default + relative sector images)
    $scheme  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
    $host    = $_SERVER['HTTP_HOST'] ?? 'ttlholidays.com';
    $baseUrl = rtrim($scheme.$host, '/');

    $logoUrl   = $baseUrl.'/assets/images/ttl-logo-cdr.png';
    $bannerUrl = $baseUrl.'/assets/images/itinerary-default.jpg'; // default hero if no sector image

    // Load saved itinerary JSON
    $itiRow = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT * FROM tbl_ticket_itinerary WHERE docket_id=".$docket_id." LIMIT 1")
    );
    if (!$itiRow || empty($itiRow['itinerary_json'])) {
        $resp['message'] = 'No saved itinerary found for this ticket. Please generate and save itinerary first.';
        header('Content-Type: application/json');
        echo json_encode($resp);
        exit;
    }

    $itiData = json_decode($itiRow['itinerary_json'], true);
    $days    = $itiData['days'] ?? [];

    // --- Pricing summary + full PNR lists for email ---
    $sum = [
        'flights_comp' => 0,'flights_sell' => 0,
        'hotels_comp'  => 0,'hotels_sell'  => 0,
        'visas_comp'   => 0,'visas_sell'   => 0,
        'others_comp'  => 0,'others_sell'  => 0,
    ];

    $flightsList     = [];
    $hotelsList      = [];
    $visasList       = [];
    $transportList   = [];
    $activityList    = [];
    $sightseeingList = [];

    // Flights (uf = 1)
    $pnrFlights = mysqli_query($conn, "SELECT * FROM tbl_pnr WHERE docket_id=".$docket_id." AND uf='1'");
    if ($pnrFlights) {
        while($f = mysqli_fetch_assoc($pnrFlights)) {
            $sum['flights_comp'] += (float)$f['comp_cost'];
            $sum['flights_sell'] += (float)$f['cust_price'];
            $flightsList[] = $f;
        }
    }

    // Hotels (uf = 2)
    $pnrHotels = mysqli_query($conn, "SELECT * FROM tbl_pnr WHERE docket_id=".$docket_id." AND uf='2'");
    if ($pnrHotels) {
        while($h = mysqli_fetch_assoc($pnrHotels)) {
            $sum['hotels_comp'] += (float)$h['comp_cost'];
            $sum['hotels_sell'] += (float)$h['cust_price'];
            $hotelsList[] = $h;
        }
    }

    // Visas (uf = 3)
    $pnrVisas = mysqli_query($conn, "SELECT * FROM tbl_pnr WHERE docket_id=".$docket_id." AND uf='3'");
    if ($pnrVisas) {
        while($v = mysqli_fetch_assoc($pnrVisas)) {
            $sum['visas_comp'] += (float)$v['comp_cost'];
            $sum['visas_sell'] += (float)$v['cust_price'];
            $visasList[] = $v;
        }
    }

    // Transport (uf = 4)
    $pnrTransport = mysqli_query($conn, "SELECT * FROM tbl_pnr WHERE docket_id=".$docket_id." AND uf='4'");
    if ($pnrTransport) {
        while($t = mysqli_fetch_assoc($pnrTransport)) {
            $sum['others_comp'] += (float)$t['comp_cost'];
            $sum['others_sell'] += (float)$t['cust_price'];
            $transportList[] = $t;
        }
    }

    // Activities (uf = 5)
    $pnrActivity = mysqli_query($conn, "SELECT * FROM tbl_pnr WHERE docket_id=".$docket_id." AND uf='5'");
    if ($pnrActivity) {
        while($a = mysqli_fetch_assoc($pnrActivity)) {
            $sum['others_comp'] += (float)$a['comp_cost'];
            $sum['others_sell'] += (float)$a['cust_price'];
            $activityList[] = $a;
        }
    }

    // Sightseeing (uf = 6)
    $pnrSight = mysqli_query($conn, "SELECT * FROM tbl_pnr WHERE docket_id=".$docket_id." AND uf='6'");
    if ($pnrSight) {
        while($s = mysqli_fetch_assoc($pnrSight)) {
            $sum['others_comp'] += (float)$s['comp_cost'];
            $sum['others_sell'] += (float)$s['cust_price'];
            $sightseeingList[] = $s;
        }
    }

    $grandComp   = $sum['flights_comp'] + $sum['hotels_comp'] + $sum['visas_comp'] + $sum['others_comp'];
    $grandSell   = $sum['flights_sell'] + $sum['hotels_sell'] + $sum['visas_sell'] + $sum['others_sell'];
    $grandMargin = $grandSell - $grandComp;

    $cur = $currency_sym.' ';

    // Route + dates
    $route = '';
    if (!empty($ticket['origin']) || !empty($ticket['destination'])) {
        $route = trim(($ticket['origin'] ?? '').' → '.($ticket['destination'] ?? ''));
    }
    $dd = (!empty($ticket['departure_date']) && substr($ticket['departure_date'],0,4)!='0000')
        ? substr($ticket['departure_date'],0,10)
        : '';
    $rd = (!empty($ticket['return_date']) && substr($ticket['return_date'],0,4)!='0000')
        ? substr($ticket['return_date'],0,10)
        : '';

    // ---- Build EMAIL-FRIENDLY HTML (tables + inline styles) ----
    ob_start();
    ?>
    <html>
    <head>
        <meta charset="utf-8">
        <title>Travel Itinerary</title>
    </head>
    <body style="margin:0; padding:0; background:#f4f4f4; font-family:Arial, sans-serif; font-size:13px; color:#333;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f4f4f4; padding:20px 0;">
        <tr>
            <td align="center">
                <table width="800" cellpadding="0" cellspacing="0" border="0" style="background:#ffffff; border-radius:6px; overflow:hidden;">
                    <!-- HEADER -->
                    <tr>
                        <td style="padding:12px 18px; border-bottom:1px solid #e5e5e5;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td valign="top" style="width:60px;">
                                        <img src="<?php echo htmlspecialchars($logoUrl); ?>" alt="Logo" style="display:block; width:48px; height:48px; border-radius:8px; border:1px solid #e0e0e0; object-fit:contain;">
                                    </td>
                                    <td valign="top" style="font-size:12px; padding-left:10px;">
                                        <div style="font-size:18px; font-weight:bold; color:#0d6efd;"><?php echo htmlspecialchars($office_name); ?></div>
                                        <div style="color:#666; line-height:1.3; margin-top:2px;">
                                            <?php if ($office_addr) { echo htmlspecialchars($office_addr).'<br>'; } ?>
                                            <?php if ($tax_line) { echo htmlspecialchars($tax_line).'<br>'; } ?>
                                            <?php if (!empty($office['phone_main'] ?? '')) { echo 'Phone: '.htmlspecialchars($office['phone_main']).'<br>'; } ?>
                                            <?php if (!empty($office['email_main'] ?? '')) { echo 'Email: '.htmlspecialchars($office['email_main']); } ?>
                                        </div>
                                    </td>
                                    <td valign="top" align="right" style="font-size:12px;">
                                        <div style="font-size:16px; font-weight:bold; margin-bottom:4px;">Travel Itinerary</div>
                                        <div>Ticket ID: <strong><?php echo htmlspecialchars((string)$ticket['id']); ?></strong></div>
                                        <div>Date: <strong><?php echo date('Y-m-d'); ?></strong></div>
                                        <div>Currency: <strong><?php echo htmlspecialchars($currency_code); ?></strong></div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- BANNER (generic header image) -->
                    <tr>
                        <td>
                            <img src="<?php echo htmlspecialchars($bannerUrl); ?>" alt="Itinerary" style="display:block; width:100%; max-height:260px; object-fit:cover;">
                        </td>
                    </tr>

                    <!-- GREETING & TRIP SUMMARY -->
                    <tr>
                        <td style="padding:14px 18px 10px 18px; font-size:13px;">
                            <p style="margin:0 0 8px 0;">Dear <?php echo htmlspecialchars($customer_name); ?>,</p>
                            <p style="margin:0 0 10px 0;">
                                Please find below your detailed travel itinerary for your upcoming trip.
                            </p>

                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:5px;">
                                <tr>
                                    <!-- Traveller -->
                                    <td valign="top" style="width:33%; padding:8px 6px; border:1px solid #e5e5e5; border-radius:4px;">
                                        <div style="font-size:11px; text-transform:uppercase; color:#777; margin-bottom:2px;">Traveller</div>
                                        <div style="font-size:13px; font-weight:bold; margin-bottom:3px;"><?php echo htmlspecialchars($customer_name ?: 'Customer'); ?></div>
                                        <?php if (!empty($ticket['phone1'])): ?>
                                            <div style="font-size:12px;">Phone: <?php echo htmlspecialchars($ticket['phone1']); ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($ticket['email'])): ?>
                                            <div style="font-size:12px;">Email: <?php echo htmlspecialchars(strtolower($ticket['email'])); ?></div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Trip -->
                                    <td valign="top" style="width:33%; padding:8px 6px; border:1px solid #e5e5e5; border-radius:4px;">
                                        <div style="font-size:11px; text-transform:uppercase; color:#777; margin-bottom:2px;">Trip Detail</div>
                                        <div style="font-size:12px;">
                                            <strong>Route:</strong> <?php echo htmlspecialchars($route ?: '-'); ?><br>
                                            <strong>Dates:</strong>
                                            <?php
                                            if ($dd) {
                                                echo htmlspecialchars($dd);
                                                if ($rd) echo ' – '.htmlspecialchars($rd);
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </div>
                                    </td>

                                    <!-- Price -->
                                    <td valign="top" style="width:33%; padding:8px 6px; border:1px solid #e5e5e5; border-radius:4px;">
                                        <div style="font-size:11px; text-transform:uppercase; color:#777; margin-bottom:2px;">Price Summary</div>
                                        <div style="font-size:12px;">
                                            <strong>Total Package:</strong><br>
                                            <span style="font-size:14px; font-weight:bold;">
                                                <?php echo $cur.number_format($grandSell,2); ?>
                                            </span><br>
                                            <span style="font-size:11px; color:#555;">
                                                (Flights: <?php echo $cur.number_format($sum['flights_sell'],2); ?>,
                                                Hotels: <?php echo $cur.number_format($sum['hotels_sell'],2); ?>,
                                                Visas: <?php echo $cur.number_format($sum['visas_sell'],2); ?>)
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- DAY-WISE ITINERARY -->
                    <tr>
                        <td style="padding:6px 18px 14px 18px;">
                            <div style="font-size:12px; font-weight:bold; margin:10px 0 6px 0; border-bottom:1px solid #e0e0e0; padding-bottom:3px;">
                                Day-wise Itinerary
                            </div>

                            <?php if (!empty($days)): ?>
                                <?php foreach ($days as $day): ?>
                                    <?php
                                    $dayNum  = $day['day'] ?? '';
                                    $dateVal = $day['date'] ?? '';
                                    $title   = $day['title'] ?? '';
                                    $summary = $day['summary'] ?? '';
                                    $sectors = $day['sectors'] ?? [];

                                    // --- pick hero image for this day ---
                                    $dayImg = $bannerUrl; // default fallback
                                    if (!empty($sectors)) {
                                        foreach ($sectors as $s) {
                                            if (!empty($s['image_url'])) {
                                                $dayImg = $s['image_url'];
                                                break;
                                            }
                                        }
                                    }
                                    // make image absolute if it's relative
                                    if ($dayImg && strpos($dayImg, 'http://') !== 0 && strpos($dayImg, 'https://') !== 0) {
                                        if ($dayImg[0] !== '/') {
                                            $dayImg = $baseUrl . '/' . $dayImg;
                                        } else {
                                            $dayImg = $baseUrl . $dayImg;
                                        }
                                    }
                                    ?>
                                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:10px; border:1px solid #e5e5e5; border-radius:4px;">
                                        <tr>
                                            <td colspan="2" style="background:#0d6efd; color:#ffffff; padding:6px 8px; font-size:12px; font-weight:bold;">
                                                <span>
                                                    Day <?php echo htmlspecialchars((string)$dayNum); ?>
                                                    <?php if ($title): ?> – <?php echo htmlspecialchars($title); ?><?php endif; ?>
                                                </span>
                                                <?php if ($dateVal): ?>
                                                    <span style="float:right; font-size:11px; opacity:0.9;">
                                                        <?php echo htmlspecialchars($dateVal); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>

                                        <?php if (!empty($dayImg)): ?>
                                            <tr>
                                                <td colspan="2" style="padding:0;">
                                                    <img src="<?php echo htmlspecialchars($dayImg); ?>" alt="" style="display:block; width:100%; max-height:220px; object-fit:cover;">
                                                </td>
                                            </tr>
                                        <?php endif; ?>

                                        <?php if ($summary): ?>
                                            <tr>
                                                <td colspan="2" style="padding:8px 8px 4px 8px; font-size:12px; color:#444;">
                                                    <?php echo nl2br(htmlspecialchars($summary)); ?>
                                                </td>
                                            </tr>
                                        <?php endif; ?>

                                        <?php if (!empty($sectors)): ?>
                                            <tr>
                                                <td colspan="2" style="padding:4px 8px 8px 8px;">
                                                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:11px;">
                                                        <tr>
                                                            <th align="left" style="padding:4px 3px; border-bottom:1px solid #e5e5e5;">Time</th>
                                                            <th align="left" style="padding:4px 3px; border-bottom:1px solid #e5e5e5;">Activity</th>
                                                            <th align="left" style="padding:4px 3px; border-bottom:1px solid #e5e5e5;">Details</th>
                                                        </tr>
                                                        <?php foreach ($sectors as $s): ?>
                                                            <?php
                                                            $timeLabel = $s['time_label'] ?? '';
                                                            $headline  = $s['headline']   ?? '';
                                                            $details   = $s['details']    ?? '';
                                                            if ($timeLabel === '' && $headline === '' && $details === '') continue;
                                                            ?>
                                                            <tr>
                                                                <td valign="top" style="padding:4px 3px; border-bottom:1px solid #f1f1f1; width:70px;">
                                                                    <?php echo htmlspecialchars($timeLabel); ?>
                                                                </td>
                                                                <td valign="top" style="padding:4px 3px; border-bottom:1px solid #f1f1f1; width:160px;">
                                                                    <strong><?php echo htmlspecialchars($headline); ?></strong>
                                                                </td>
                                                                <td valign="top" style="padding:4px 3px; border-bottom:1px solid #f1f1f1;">
                                                                    <?php echo htmlspecialchars($details); ?>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </table>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </table>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div style="font-size:12px; color:#777;">No day-wise details available.</div>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <!-- BOOKING DETAILS (Flights / Hotels / Visas / Others) -->
                    <tr>
                        <td style="padding:6px 18px 14px 18px;">
                            <div style="font-size:12px; font-weight:bold; margin:10px 0 6px 0; border-bottom:1px solid #e0e0e0; padding-bottom:3px;">
                                Booking Details
                            </div>

                            <!-- Flights -->
                            <div style="font-size:11px; font-weight:bold; margin:6px 0 3px 0;">Flights</div>
                            <?php if (!empty($flightsList)): ?>
                                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; font-size:11px; margin-bottom:8px;">
                                    <tr style="background:#f5f5f5;">
                                        <th align="left"  style="padding:4px 5px; border:1px solid #e5e5e5;">PNR</th>
                                        <th align="left"  style="padding:4px 5px; border:1px solid #e5e5e5;">Airline</th>
                                        <th align="left"  style="padding:4px 5px; border:1px solid #e5e5e5;">Dates</th>
                                        <th align="left"  style="padding:4px 5px; border:1px solid #e5e5e5;">Pax</th>
                                        <th align="right" style="padding:4px 5px; border:1px solid #e5e5e5;">Selling</th>
                                    </tr>
                                    <?php foreach ($flightsList as $f): ?>
                                        <tr>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5;"><?php echo htmlspecialchars($f['pnr_ctry_dest']); ?></td>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5;"><?php echo htmlspecialchars($f['al_psp_htl']); ?></td>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5;">
                                                <?php
                                                $fdd = substr((string)$f['departure_date'],0,10);
                                                $frd = substr((string)$f['return_date'],0,10);
                                                if (substr((string)$f['departure_date'],0,4)!='0000') {
                                                    echo htmlspecialchars($fdd);
                                                    if (substr((string)$f['return_date'],0,4)!='0000') {
                                                        echo ' – '.htmlspecialchars($frd);
                                                    }
                                                } else {
                                                    echo '-';
                                                }
                                                ?>
                                            </td>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5;">
                                                A: <?php echo (int)$f['adult']; ?>,
                                                C: <?php echo (int)$f['child']; ?>,
                                                I: <?php echo (int)$f['infant']; ?>
                                            </td>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5; text-align:right;">
                                                <?php echo $cur.number_format((float)$f['cust_price'],2); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </table>
                            <?php else: ?>
                                <div style="font-size:11px; color:#777; margin-bottom:8px;">No flights added.</div>
                            <?php endif; ?>

                            <!-- Hotels -->
                            <div style="font-size:11px; font-weight:bold; margin:6px 0 3px 0;">Hotels</div>
                            <?php if (!empty($hotelsList)): ?>
                                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; font-size:11px; margin-bottom:8px;">
                                    <tr style="background:#f5f5f5;">
                                        <th align="left"  style="padding:4px 5px; border:1px solid #e5e5e5;">Destination</th>
                                        <th align="left"  style="padding:4px 5px; border:1px solid #e5e5e5;">Hotel</th>
                                        <th align="left"  style="padding:4px 5px; border:1px solid #e5e5e5;">Stay</th>
                                        <th align="left"  style="padding:4px 5px; border:1px solid #e5e5e5;">Pax</th>
                                        <th align="right" style="padding:4px 5px; border:1px solid #e5e5e5;">Selling</th>
                                    </tr>
                                    <?php foreach ($hotelsList as $h): ?>
                                        <tr>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5;"><?php echo htmlspecialchars($h['pnr_ctry_dest']); ?></td>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5;"><?php echo htmlspecialchars($h['al_psp_htl']); ?></td>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5;">
                                                <?php
                                                $ci = substr((string)$h['departure_date'],0,10);
                                                $co = substr((string)$h['return_date'],0,10);
                                                if (substr((string)$h['departure_date'],0,4)!='0000') {
                                                    echo htmlspecialchars($ci);
                                                    if (substr((string)$h['return_date'],0,4)!='0000') {
                                                        echo ' – '.htmlspecialchars($co);
                                                    }
                                                } else {
                                                    echo '-';
                                                }
                                                ?>
                                            </td>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5;">
                                                A: <?php echo (int)$h['adult']; ?>,
                                                C: <?php echo (int)$h['child']; ?>
                                            </td>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5; text-align:right;">
                                                <?php echo $cur.number_format((float)$h['cust_price'],2); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </table>
                            <?php else: ?>
                                <div style="font-size:11px; color:#777; margin-bottom:8px;">No hotels added.</div>
                            <?php endif; ?>

                            <!-- Visas -->
                            <div style="font-size:11px; font-weight:bold; margin:6px 0 3px 0;">Visas</div>
                            <?php if (!empty($visasList)): ?>
                                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; font-size:11px; margin-bottom:8px;">
                                    <tr style="background:#f5f5f5;">
                                        <th align="left"  style="padding:4px 5px; border:1px solid #e5e5e5;">Country</th>
                                        <th align="left"  style="padding:4px 5px; border:1px solid #e5e5e5;">Passport Detail</th>
                                        <th align="right" style="padding:4px 5px; border:1px solid #e5e5e5;">Selling</th>
                                    </tr>
                                    <?php foreach ($visasList as $v): ?>
                                        <tr>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5;"><?php echo htmlspecialchars($v['pnr_ctry_dest']); ?></td>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5;"><?php echo htmlspecialchars($v['al_psp_htl']); ?></td>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5; text-align:right;">
                                                <?php echo $cur.number_format((float)$v['cust_price'],2); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </table>
                            <?php else: ?>
                                <div style="font-size:11px; color:#777; margin-bottom:8px;">No visas added.</div>
                            <?php endif; ?>

                            <!-- Others (Transport / Activities / Sightseeing) -->
                            <div style="font-size:11px; font-weight:bold; margin:6px 0 3px 0;">Other Services</div>
                            <?php if (!empty($transportList) || !empty($activityList) || !empty($sightseeingList)): ?>
                                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; font-size:11px; margin-bottom:8px;">
                                    <tr style="background:#f5f5f5;">
                                        <th align="left"  style="padding:4px 5px; border:1px solid #e5e5e5;">Type</th>
                                        <th align="left"  style="padding:4px 5px; border:1px solid #e5e5e5;">Description</th>
                                        <th align="right" style="padding:4px 5px; border:1px solid #e5e5e5;">Selling</th>
                                    </tr>

                                    <?php foreach ($transportList as $t): ?>
                                        <?php
                                        $desc = (string)($t['pnr_ctry_dest'] ?? '');
                                        if (!empty($t['al_psp_htl'])) $desc .= ' / '.$t['al_psp_htl'];
                                        ?>
                                        <tr>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5;">Transport</td>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5;"><?php echo htmlspecialchars($desc); ?></td>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5; text-align:right;">
                                                <?php echo $cur.number_format((float)$t['cust_price'],2); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>

                                    <?php foreach ($activityList as $a): ?>
                                        <?php
                                        $desc = (string)($a['pnr_ctry_dest'] ?? '');
                                        if (!empty($a['al_psp_htl'])) $desc .= ' / '.$a['al_psp_htl'];
                                        ?>
                                        <tr>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5;">Activity</td>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5;"><?php echo htmlspecialchars($desc); ?></td>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5; text-align:right;">
                                                <?php echo $cur.number_format((float)$a['cust_price'],2); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>

                                    <?php foreach ($sightseeingList as $s): ?>
                                        <?php
                                        $desc = (string)($s['pnr_ctry_dest'] ?? '');
                                        if (!empty($s['al_psp_htl'])) $desc .= ' / '.$s['al_psp_htl'];
                                        ?>
                                        <tr>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5;">Sightseeing</td>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5;"><?php echo htmlspecialchars($desc); ?></td>
                                            <td style="padding:4px 5px; border:1px solid #e5e5e5; text-align:right;">
                                                <?php echo $cur.number_format((float)$s['cust_price'],2); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>

                                </table>
                            <?php else: ?>
                                <div style="font-size:11px; color:#777; margin-bottom:8px;">No other services added.</div>
                            <?php endif; ?>

                        </td>
                    </tr>

                    <!-- FOOTER -->
                    <tr>
                        <td style="padding:10px 18px 14px 18px; border-top:1px solid #e5e5e5; font-size:11px; color:#777;">
                            If you need any changes or clarification about this itinerary, please reply to this email and our team will be happy to assist you.<br>
                            <br>
                            Warm regards,<br>
                            <?php echo htmlspecialchars($office_name); ?>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
    </body>
    </html>
    <?php
    $bodyHtml = ob_get_clean();

    // ---- PHPMailer send (same config as invoice email) ----
    try {
        $mail = new PHPMailer(true);

        // ===== SMTP CONFIG (Gmail) =====
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'itsupport@ttlholidays.com';
        $mail->Password   = 'xdfjvwpnhjfibmmm';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        // ================================

        // From & Reply-To
        $fromEmail = 'itsupport@ttlholidays.com';
        $fromName  = $office_name ?: 'TTL Holidays';
        $mail->setFrom($fromEmail, $fromName);

        if (!empty($office['email_main'] ?? '')) {
            $mail->addReplyTo($office['email_main'], $office_name);
        }

        $mail->addAddress($ticket['email'], $customer_name);

        $mail->isHTML(true);
        $mail->Subject = 'Your Travel Itinerary - Ticket #'.$ticket['id'];
        $mail->Body    = $bodyHtml;

        $mail->send();

        $resp['status']  = 'ok';
        $resp['message'] = 'Itinerary email sent successfully.';

    } catch (Exception $e) {
        $resp['message'] = 'Mailer error: '.$mail->ErrorInfo;
    }

    header('Content-Type: application/json');
    echo json_encode($resp);
    exit;
}
