<?php
// Include the necessary library for DB connection and user validation
include('../inc/lib.php');
$ttl = new TTL_Library();

// Check if the user is authenticated
if ($ttl->check_user() == true) {
    // Today's date for call statistics
    $today = date('Y-m-d');

    // SQL query for call stats (total calls today)
    $sql = "SELECT COUNT(*) as total_calls FROM `calls` WHERE DATE(created_at) = ?";

    // Check for successful DB connection
    $conn = $ttl->conn();
    if (!$conn) {
        die("Database connection failed: " . mysqli_connect_error());
    }

    // Prepare statement for total calls
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        die("Failed to prepare statement: " . $conn->error);
    }

    // Bind the parameters and execute
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $stmt->bind_result($today_calls);
    $stmt->fetch();
    $stmt->close();

    // SQL query for pending calls
    $sql_pending = "SELECT COUNT(*) as pending_calls FROM `calls` WHERE status = 'pending' AND DATE(created_at) = ?";
    $stmt = $conn->prepare($sql_pending);
    if ($stmt === false) {
        die("Failed to prepare statement: " . $conn->error);
    }

    $stmt->bind_param("s", $today);
    $stmt->execute();
    $stmt->bind_result($pending_calls);
    $stmt->fetch();
    $stmt->close();

    // SQL query for accepted calls
    $sql_accepted = "SELECT COUNT(*) as accepted_calls FROM `calls` WHERE status = 'accepted' AND DATE(created_at) = ?";
    $stmt = $conn->prepare($sql_accepted);
    if ($stmt === false) {
        die("Failed to prepare statement: " . $conn->error);
    }

    $stmt->bind_param("s", $today);
    $stmt->execute();
    $stmt->bind_result($accepted_calls);
    $stmt->fetch();
    $stmt->close();

    // SQL query for rejected calls
    $sql_rejected = "SELECT COUNT(*) as rejected_calls FROM `calls` WHERE status = 'rejected' AND DATE(created_at) = ?";
    $stmt = $conn->prepare($sql_rejected);
    if ($stmt === false) {
        die("Failed to prepare statement: " . $conn->error);
    }

    $stmt->bind_param("s", $today);
    $stmt->execute();
    $stmt->bind_result($rejected_calls);
    $stmt->fetch();
    $stmt->close();

    // Return statistics as JSON
    $stats = [
        'today_calls' => $today_calls,
        'pending_calls' => $pending_calls,
        'accepted_calls' => $accepted_calls,
        'rejected_calls' => $rejected_calls
    ];

    echo json_encode($stats);
}
?>
