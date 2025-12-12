<?php
// Include the necessary library for DB connection and user validation
include('../inc/lib.php');
$ttl = new TTL_Library();

if ($ttl->check_user() == true) {
    // Request data for filtering (if any)
    $requestData = $_REQUEST;

    // Base SQL query for fetching pending call logs
    $sql = "SELECT id, website, travel_type, assigned_agent, content, added_on FROM `tbl_formlead`";


    // Perform the initial query to get total data count
    $query = mysqli_query($ttl->conn(), $sql);
    $totalData = mysqli_num_rows($query);

    $query = mysqli_query($ttl->conn(), $sql);

    $data = [];
    while ($row = mysqli_fetch_array($query)) {
        $nestedData = [
            'id' => $row['id'],
            'website' => $row['website'],
        'travel_type' => $row['travel_type'], 
        'assigned_agent' => $row['assigned_agent'], 
            'content' => $row['content'],
            'added_on' => $row['added_on'],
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
