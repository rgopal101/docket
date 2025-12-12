<?php
// Include the necessary library for DB connection and user validation
include('../inc/lib.php');
$ttl = new TTL_Library();

if ($ttl->check_user() == true) {
    // Request data for filtering (if any)
    $requestData = $_REQUEST;

    // Base SQL query for fetching pending call logs
    $sql = "SELECT id, application_number, name, passport_number, data, visa_type, status, partner, added_by FROM `tbl_visa_applications`";


    // Perform the initial query to get total data count
    $query = mysqli_query($ttl->conn(), $sql);
    $totalData = mysqli_num_rows($query);

    $query = mysqli_query($ttl->conn(), $sql);

    $data = [];
    while ($row = mysqli_fetch_array($query)) {
        $nestedData = [
            'id' => $row['id'],
            'application_number' => $row['application_number'],
            'name' => $row['name'],
            'passport_number' => $row['passport_number'],
            'data' => $row['data'],
            'visa_type' => $row['visa_type'],
            'status' => $row['status'],
            'partner' => $row['partner'],
            'added_by' => $row['added_by'],
        ];
        $data[] = $nestedData;
    }


    // Return the logs as JSON with total records and filtered records
    $json_data = [
        "draw" => intval($requestData['draw']),
        "recordsTotal" => intval($totalData),
        "recordsFiltered" => intval($totalData),
        "data" => $data
    ];

    echo json_encode($json_data);
}
?>
