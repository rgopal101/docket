<?php
// Include the necessary library for DB connection and user validation
include('../inc/lib.php');
$ttl = new TTL_Library();

if ($ttl->check_user() == true) {
    // Request data for filtering (if any)
    $requestData = $_REQUEST;

    $call_status = $requestData['call_status'];
    // Base SQL query for fetching pending call logs
    $sql = "SELECT id, call_number, name, status, created_at, notes, other_info 
            FROM `calls`
            WHERE `status` = '$call_status'";

    // Check if admin or not for user-specific filtering
    if ($ttl->check_admin() == false) {
        $sql .= " AND `user_id` = '" . $_SESSION['user_id'] . "'";
    }	

    // Apply any filters from the request data
    if (!empty($requestData['call_number'])) {
        $sql .= " AND `call_number` LIKE '%" . $requestData['call_number'] . "%'";
    }
    if (!empty($requestData['name'])) {
        $sql .= " AND `name` LIKE '%" . $requestData['name'] . "%'";
    }
    if (!empty($requestData['created_from'])) {
        $sql .= " AND `created_at` >= '" . $requestData['created_from'] . "'";
    }
    if (!empty($requestData['created_upto'])) {
        $sql .= " AND `created_at` <= '" . $requestData['created_upto'] . "'";
    }

    // Perform the initial query to get total data count
    $query = mysqli_query($ttl->conn(), $sql);
    $totalData = mysqli_num_rows($query);

    // Final query to fetch the filtered logs with pagination
    $sql .= " ORDER BY `created_at` DESC LIMIT " . $requestData['start'] . ", " . $requestData['length'];
    $query = mysqli_query($ttl->conn(), $sql);

    $data = [];
    while ($row = mysqli_fetch_array($query)) {
        $nestedData = [
            'id' => $row['id'],
            'call_number' => $row['call_number'],
            'name' => ucwords(strtolower($row['name'])),
            'status' => $row['status'],
            'created_at' => $row['created_at'],
            'notes' => $row['notes'],
            'other_info' => $row['other_info']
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
