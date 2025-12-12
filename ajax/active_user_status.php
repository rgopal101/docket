<?php
include('../inc/lib.php');
$ttl = new TTL_Library();
session_start();
$requestData = $_REQUEST;
$columns = array(
    0 => 'id',
    1 => 'name',
    2 => 'email',
    3 => 'phone',
    4 => 'id',
    5 => 'id'
);

$sql = "SELECT *,CONCAT(`firstname`,' ',`lastname`) fullname, 
        (SELECT CONCAT(`firstname`,' ',`lastname`) from tbl_user as t1 WHERE t1.id=tbl_user.added_by) admin 
        FROM `tbl_user` 
        WHERE `user_type` = '0' AND `del` = '0' AND `status` = '0'";

if (!empty($requestData['search']['value'])) {
    $sql .= " AND (";
    $sql .= "`id` LIKE '%" . $requestData['search']['value'] . "%'";
    $sql .= " OR `name` LIKE '%" . $requestData['search']['value'] . "%'";
    $sql .= " OR `phone` LIKE '%" . $requestData['search']['value'] . "%'";
    $sql .= " OR `email` LIKE '%" . $requestData['search']['value'] . "%'";
    $sql .= ")";
}

$query = mysqli_query($ttl->conn(), $sql);
$totalData = mysqli_num_rows($query);
$totalFiltered = $totalData;
$sql .= " ORDER BY " . $columns[$requestData['order'][0]['column']] . " " . $requestData['order'][0]['dir'] . " LIMIT " . $requestData['start'] . " ," . $requestData['length'] . " ";
$query = mysqli_query($ttl->conn(), $sql);

$data = array();
while ($row = mysqli_fetch_array($query)) {
    $nestedData = array();
    //$nestedData[] = $row['id'];
    $nestedData[] = $row['fullname'];
    $nestedData[] = $row['last_login'];

    // Fetch the latest log entry for this user
    $activityQuery = "SELECT * FROM tbl_userlog WHERE idlogin = " . intval($row['id']) . " ORDER BY id DESC LIMIT 1";
    $activityResult = mysqli_query($ttl->conn(), $activityQuery);
    $activityRow = mysqli_fetch_assoc($activityResult);

    // Determine user status
    $statusHTML = '<div style="display: flex; align-items: center; font-family: Arial, sans-serif;">';
    if ($activityRow) {
        if ($activityRow['s_end'] == "0000-00-00 00:00:00") {
            if ($activityRow['s_start'] != "0000-00-00 00:00:00") {
                // Get today's date in the format of `s_start`
                $today = date("Y-m-d");

                // Check if `s_start` is today
                if (date("Y-m-d", strtotime($activityRow['s_start'])) == $today) {
                    if ($activityRow['uf'] == 1) {
                        $statusHTML .= '<span style="width: 10px; height: 10px; background-color: orange; border-radius: 50%; display: inline-block; margin-right: 8px;"></span>';
                        $statusHTML .= '<span style="color: orange; font-weight: bold;">ON BREAK</span>';
                    } else {
                        $statusHTML .= '<span style="width: 10px; height: 10px; background-color: green; border-radius: 50%; display: inline-block; margin-right: 8px;"></span>';
                        $statusHTML .= '<span style="color: green; font-weight: bold;">ONLINE</span>';
                    }
                } else {
                    // `s_start` is not today's date
                    $statusHTML .= '<span style="width: 10px; height: 10px; background-color: red; border-radius: 50%; display: inline-block; margin-right: 8px;"></span>';
                    $statusHTML .= '<span style="color: red; font-weight: bold;">OFFLINE</span>';
                }
            }
        } else {
            // `s_end` is not "0000-00-00 00:00:00", meaning the user has logged out
            $statusHTML .= '<span style="width: 10px; height: 10px; background-color: red; border-radius: 50%; display: inline-block; margin-right: 8px;"></span>';
            $statusHTML .= '<span style="color: red; font-weight: bold;">OFFLINE</span>';
        }

    } else {
        $statusHTML .= '<span style="width: 10px; height: 10px; background-color: gray; border-radius: 50%; display: inline-block; margin-right: 8px;"></span>';
        $statusHTML .= '<span style="color: gray; font-weight: bold;">UNKNOWN</span>';
    }
    $statusHTML .= '</div>';

    $nestedData[] = $statusHTML;

    $action = '<div class="hstack gap-1 flex-wrap" style="width:60px">';
    $action .= '<a href="edit_user.php?uf=1&id=' . base64_encode($row['id']) . '" class="btn btn-sm btn-success p-1 pt-0 pb-0"><i class="ri-pencil-fill"></i></a>';
    $action .= '<a onclick="Del(' . $row['id'] . ')" href="#" class="btn btn-sm btn-danger p-1 pt-0 pb-0"><i class="ri-delete-bin-fill"></i></a>';
    $action .= '</div>';
    $nestedData[] = $action;

    $data[] = $nestedData;
}

$json_data = array(
    "draw" => intval($requestData['draw']),
    "recordsTotal" => intval($totalData),
    "recordsFiltered" => intval($totalFiltered),
    "data" => $data
);

echo json_encode($json_data);
?>

