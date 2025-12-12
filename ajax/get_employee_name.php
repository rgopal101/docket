<?php
// Include database connection
include('../inc/lib.php'); // Adjust the path as needed
$ttl = new TTL_Library();
$conn = $ttl->conn();

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit;
}

// Check if the request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST requests are allowed.']);
    exit;
}

// Check if employee_id is provided
if (!isset($_POST['employee_id'])) {
    echo json_encode(['success' => false, 'message' => 'employee_id not sent.']);
    exit;
}

$employee_id = intval($_POST['employee_id']);

// Debug: Log received employee_id
error_log("Received employee_id: " . $employee_id);

// Prepare the query to fetch employee name
$query = "SELECT CONCAT(firstname, ' ', lastname) AS employee_name, COALESCE(email2, email) AS email FROM tbl_user WHERE id = ?";
$stmt = $conn->prepare($query);

if ($stmt) {
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        echo json_encode(['success' => true, 'employee_name' => $row['employee_name'], 'employee_email' => $row['email']]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Employee not found.']);
    }

    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to prepare statement.']);
}

$conn->close();
?>
