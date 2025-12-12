<?php
include('../inc/lib.php');
require_once '../phpexcel/Classes/PHPExcel.php'; // Include PHPExcel library

$ttl = new TTL_Library();
$con = $ttl->conn();

if ($ttl->check_user() == true) {

    $from_date = $_REQUEST["created_from"];
    $to_date = $_REQUEST["created_upto"];
    $days = round((strtotime($to_date) - strtotime($from_date)) / (60 * 60 * 24));

    $sql = "SELECT id, CONCAT(firstname, ' ', lastname) AS fullname
            FROM tbl_user
            WHERE id IN (SELECT DISTINCT idlogin FROM tbl_userlog WHERE s_start > '$from_date' AND s_start < '$to_date')";
    $query = mysqli_query($con, $sql);

    $objPHPExcel = new PHPExcel();
    $sheet = $objPHPExcel->getActiveSheet();

    // Header row with formatting
    $sheet->setCellValue('A1', 'Name');
    $col = 2;
    $date = $from_date;
    for ($i = 0; $i <= $days; $i++) {
        $sheet->setCellValueByColumnAndRow($col, 1, date("d/m", strtotime($date)));
        $sheet->setCellValueByColumnAndRow($col, 2, 'Login');
        $sheet->setCellValueByColumnAndRow($col + 1, 2, 'Logout');
        $sheet->setCellValueByColumnAndRow($col + 2, 2, 'Break Time');
        $col += 3;
        $date = date("Y-m-d", strtotime("+1 day", strtotime($date)));
    }

    // Apply header formatting
    $headerStyle = [
        'font' => [
            'bold' => true,
            'color' => ['rgb' => 'FFFFFF'],
        ],
        'alignment' => [
            'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
            'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
        ],
        'fill' => [
            'type' => PHPExcel_Style_Fill::FILL_SOLID,
            'startcolor' => ['rgb' => '4F81BD'], // Header background color
        ],
        'borders' => [
            'allborders' => [
                'style' => PHPExcel_Style_Border::BORDER_THIN,
                'color' => ['rgb' => '000000'],
            ],
        ],
    ];

    $sheet->getStyle('A1:' . $sheet->getHighestColumn() . '2')->applyFromArray($headerStyle);

    // Data rows with borders
    $rowIndex = 3;
    while ($row = mysqli_fetch_array($query)) {
        $sheet->setCellValue('A' . $rowIndex, $row['fullname']);
        $col = 2;
        $date = $from_date;
        for ($i = 0; $i <= $days; $i++) {
            $start_1 = date("Y-m-d 00:00:00", strtotime($date));
            $end_1 = date("Y-m-d 23:59:59", strtotime($date));

            $login_query = "SELECT MIN(s_start) AS login_time FROM tbl_userlog WHERE idlogin = " . $row['id'] . " AND s_start > '$start_1' AND s_start < '$end_1'";
            $login_time = mysqli_fetch_array(mysqli_query($con, $login_query))['login_time'] ?? '00:00:00';

            $logout_query = "SELECT MAX(s_end) AS logout_time FROM tbl_userlog WHERE idlogin = " . $row['id'] . " AND s_start > '$start_1' AND s_start < '$end_1'";
            $logout_time = mysqli_fetch_array(mysqli_query($con, $logout_query))['logout_time'] ?? '00:00:00';

            $break_query = "SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(total))) AS break_time FROM tbl_userlog WHERE uf = 1 AND idlogin = " . $row['id'] . " AND s_start > '$start_1' AND s_start < '$end_1'";
            $break_time = mysqli_fetch_array(mysqli_query($con, $break_query))['break_time'] ?? '00:00:00';

            $sheet->setCellValueByColumnAndRow($col, $rowIndex, $login_time);
            $sheet->setCellValueByColumnAndRow($col + 1, $rowIndex, $logout_time);
            $sheet->setCellValueByColumnAndRow($col + 2, $rowIndex, $break_time);
            $col += 3;
            $date = date("Y-m-d", strtotime("+1 day", strtotime($date)));
        }

        // Apply border to data cells
        $sheet->getStyle('A' . $rowIndex . ':' . $sheet->getHighestColumn() . $rowIndex)
            ->applyFromArray([
                'borders' => [
                    'allborders' => [
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ],
            ]);

        $rowIndex++;
    }

    // Output Excel file
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="attendance.xlsx"');
    header('Cache-Control: max-age=0');

    $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
    $objWriter->save('php://output');
    exit;
}
?>
