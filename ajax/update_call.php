<?php
include('../inc/lib.php');
$ttl = new TTL_Library();

// Check if the user is authenticated
if ($ttl->check_user() == false) {
    echo json_encode(['status' => 'error', 'message' => 'User not authenticated.']);
    exit();
}

if (isset($_POST['call_id']) && isset($_POST['status'])) {
    $call_id = $_POST['call_id'];
    $status = $_POST['status'];

    // Sanitize the input to prevent SQL injection
    $call_id = (int)$call_id;
    $status = htmlspecialchars($status);

    // Update the call status in the database
    $query = "UPDATE calls SET status = '$status' WHERE id = $call_id";
    $result = mysqli_query($ttl->conn(), $query);

    if ($result) {
        echo json_encode(['status' => 'success', 'message' => 'Call status updated successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update call status.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid parameters.']);
}
?>
