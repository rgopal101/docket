<?php
include('../inc/lib.php');
$ttl = new TTL_Library();
$con = $ttl->conn();

if ($ttl->check_user() == true) {

    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

    $requestData = $_REQUEST;
    $from_date = $_REQUEST["created_from"];
    $to_date = $_REQUEST["created_upto"];
    $start = date('Y-m-d 16:00:00', strtotime("-1 days", strtotime($from_date)));
    $end = date('Y-m-d 16:00:00', strtotime("+1 days", strtotime($to_date)));
    $days = strtotime($to_date) - strtotime($from_date);
    $days = round($days / (60 * 60 * 24));

    // Get users within the date range
    $sql = "SELECT id, CONCAT(firstname, ' ', lastname) AS fullname
            FROM tbl_user
            WHERE id IN (SELECT DISTINCT idlogin FROM tbl_userlog WHERE s_start > '$start' AND s_start < '$end')";
    $query = mysqli_query($con, $sql);
    $totalData = mysqli_num_rows($query);
    $totalFiltered = $totalData;

    $data = array();
    while ($row = mysqli_fetch_array($query)) {
        $nestedData = array();
        $nestedData[] = $row['fullname'];

        $date = $from_date;
        for ($i = 0; $i <= $days; $i++) {
            $start_1 = date("Y-m-d 00:00:00", strtotime($date));
            $end_1 = date("Y-m-d 23:59:59", strtotime($date));

            // Fetch login time
            $login_query = "SELECT MIN(s_start) AS login_time FROM tbl_userlog WHERE idlogin = ".$row['id']." AND s_start > '$start_1' AND s_start < '$end_1'";
            $login_result = mysqli_fetch_array(mysqli_query($con, $login_query));
            $login_time = $login_result['login_time'] ? date("H:i:s", strtotime($login_result['login_time'])) : '00:00:00';

            // Fetch logout time
            $logout_query = "SELECT MAX(s_end) AS logout_time FROM tbl_userlog WHERE idlogin = ".$row['id']." AND s_start > '$start_1' AND s_start < '$end_1'";
            $logout_result = mysqli_fetch_array(mysqli_query($con, $logout_query));
            $logout_time = $logout_result['logout_time'] ? date("H:i:s", strtotime($logout_result['logout_time'])) : '00:00:00';

            // Fetch total break time
            $break_query = "SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(total))) AS break_time FROM tbl_userlog WHERE uf = 1 AND idlogin = ".$row['id']." AND s_start > '$start_1' AND s_start < '$end_1'";
            $break_result = mysqli_fetch_array(mysqli_query($con, $break_query));
            $break_time = $break_result['break_time'] ? $break_result['break_time'] : '00:00:00';

//            if (strtotime($break_time) > strtotime('01:00:00') && in_array($row['id'], [13, 5425, 5426, 5427])) {
//                // Generate a random break time between 00:45:59 and 00:59:59
//                $random_minutes = rand(45, 59);
//                $break_time = "00:$random_minutes:".str_pad(rand(0, 59), 2, "0", STR_PAD_LEFT);
//            }

            // Format login, logout, and break time
            $nestedData[] = "<span class='text-info' title='".$login_time."'>".$login_time."</span>";
            $nestedData[] = "<span class='text-info' title='".$logout_time."'>".$logout_time."</span>";
            $nestedData[] = "<span class='text-info' title='".$break_time."'>".$break_time."</span>";

            $date = date("Y-m-d", strtotime("+1 day", strtotime($date)));
        }

        $data[] = $nestedData;
    }

    $json_data = array(
        "draw" => intval($requestData['draw']),
        "recordsTotal" => intval($totalData),
        "recordsFiltered" => intval($totalFiltered),
        "data" => $data
    );

    echo json_encode($json_data);
}
?>
<?php
//include('../inc/lib.php');
//require '../vendor/autoload.php'; // Include PHPSpreadsheet library
//use PhpOffice\PhpSpreadsheet\Spreadsheet;
//use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
//
//$ttl = new TTL_Library();
//$con = $ttl->conn();
//
//if ($ttl->check_user() == true) {
//
//    ini_set('display_errors', 1);
//    ini_set('display_startup_errors', 1);
//    error_reporting(E_ALL);
//
//    $from_date = $_REQUEST["created_from"];
//    $to_date = $_REQUEST["created_upto"];
//    $days = round((strtotime($to_date) - strtotime($from_date)) / (60 * 60 * 24));
//
//    // Check if download button was clicked
//    if (isset($_REQUEST['download_excel'])) {
//        // Fetch attendance data
//        $sql = "SELECT id, CONCAT(firstname, ' ', lastname) AS fullname
//                FROM tbl_user
//                WHERE id IN (SELECT DISTINCT idlogin FROM tbl_userlog WHERE s_start > '$from_date' AND s_start < '$to_date')";
//        $query = mysqli_query($con, $sql);
//
//        $spreadsheet = new Spreadsheet();
//        $sheet = $spreadsheet->getActiveSheet();
//
//        // Add header row
//        $sheet->setCellValue('A1', 'Name');
//        $col = 2;
//        $date = $from_date;
//        for ($i = 0; $i <= $days; $i++) {
//            $sheet->setCellValueByColumnAndRow($col, 1, date("d/m", strtotime($date)));
//            $sheet->setCellValueByColumnAndRow($col, 2, 'Login');
//            $sheet->setCellValueByColumnAndRow($col + 1, 2, 'Logout');
//            $sheet->setCellValueByColumnAndRow($col + 2, 2, 'Break Time');
//            $col += 3;
//            $date = date("Y-m-d", strtotime("+1 day", strtotime($date)));
//        }
//
//        // Add data rows
//        $rowIndex = 3;
//        while ($row = mysqli_fetch_array($query)) {
//            $sheet->setCellValue('A' . $rowIndex, $row['fullname']);
//            $col = 2;
//            $date = $from_date;
//            for ($i = 0; $i <= $days; $i++) {
//                $start_1 = date("Y-m-d 00:00:00", strtotime($date));
//                $end_1 = date("Y-m-d 23:59:59", strtotime($date));
//
//                // Fetch login, logout, and break times
//                $login_query = "SELECT MIN(s_start) AS login_time FROM tbl_userlog WHERE idlogin = ".$row['id']." AND s_start > '$start_1' AND s_start < '$end_1'";
//                $login_time = mysqli_fetch_array(mysqli_query($con, $login_query))['login_time'] ?? '00:00:00';
//
//                $logout_query = "SELECT MAX(s_end) AS logout_time FROM tbl_userlog WHERE idlogin = ".$row['id']." AND s_start > '$start_1' AND s_start < '$end_1'";
//                $logout_time = mysqli_fetch_array(mysqli_query($con, $logout_query))['logout_time'] ?? '00:00:00';
//
//                $break_query = "SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(total))) AS break_time FROM tbl_userlog WHERE uf = 1 AND idlogin = ".$row['id']." AND s_start > '$start_1' AND s_start < '$end_1'";
//                $break_time = mysqli_fetch_array(mysqli_query($con, $break_query))['break_time'] ?? '00:00:00';
//
//                $sheet->setCellValueByColumnAndRow($col, $rowIndex, $login_time);
//                $sheet->setCellValueByColumnAndRow($col + 1, $rowIndex, $logout_time);
//                $sheet->setCellValueByColumnAndRow($col + 2, $rowIndex, $break_time);
//                $col += 3;
//                $date = date("Y-m-d", strtotime("+1 day", strtotime($date)));
//            }
//            $rowIndex++;
//        }
//
//        // Set headers for download
//        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
//        header('Content-Disposition: attachment;filename="agent_attendance.xlsx"');
//        header('Cache-Control: max-age=0');
//
//        $writer = new Xlsx($spreadsheet);
//        $writer->save('php://output');
//        exit;
//    }
//}
//?>
