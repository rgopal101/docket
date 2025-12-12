<?php
// Include necessary files for database connection
include('../inc/lib.php');

// Check if the user is logged in
$ttl = new TTL_Library();
if ($ttl->check_user() == false) {
    header("location:index.php");
    exit();
}

// Check if the call_id is passed in the request
if (isset($_GET['call_id']) && !empty($_GET['call_id'])) {
    $call_id = $_GET['call_id']; // Retrieve the call_id passed via GET

    // Sanitize the call_id to prevent SQL injection
    $call_id = mysqli_real_escape_string($ttl->conn(), $call_id); // Assuming $conn is the database connection

    // MySQL query to fetch the call details based on call_id
    $sql = "SELECT * FROM calls WHERE id = '$call_id'";
    $result = mysqli_query($ttl->conn(), $sql); // Using the $conn object directly for the DB connection

    if ($result && mysqli_num_rows($result) > 0) {
        // Fetch the call details as an associative array
        $call = mysqli_fetch_assoc($result);

        // Prepare the response data to be returned as JSON
        $response = array(
            'status' => 'success',
            'call_number' => $call['call_number'],
            'department' => $call['other_info'],
            'notes' => $call['notes']
        );
    } else {
        // If no data is found, send an error response
        $response = array(
            'status' => 'error',
            'message' => 'Call details not found.'
        );
    }

    // Output the response as a JSON object
    echo json_encode($response);
} else {
    // If no call_id is provided, send an error response
    echo json_encode(array('status' => 'error', 'message' => 'Call ID is required.'));
}
?>
