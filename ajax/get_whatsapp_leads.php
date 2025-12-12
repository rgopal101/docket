<?php
require_once('../inc/lib.php');
$ttl = new TTL_Library();
$conn = $ttl->conn();
// DataTables request parameters
$start  = $_GET['start'] ?? 0;
$length = $_GET['length'] ?? 10;
$searchValue = $_GET['search']['value'] ?? '';

// Count totals for dashboard
$totalCountQuery = mysqli_query($conn, "SELECT COUNT(*) AS total FROM crm_queries");
$totalCount = mysqli_fetch_assoc($totalCountQuery)['total'];

$newWeekQuery = mysqli_query($conn, "
    SELECT COUNT(*) AS new_week 
    FROM crm_queries 
    WHERE YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)
");
$newWeek = mysqli_fetch_assoc($newWeekQuery)['new_week'];

// Main data query
$query = "SELECT * FROM crm_queries WHERE 1=1";
if (!empty($searchValue)) {
    $searchValue = mysqli_real_escape_string($conn, $searchValue);
    $query .= " AND (destination LIKE '%$searchValue%' OR requirements LIKE '%$searchValue%' OR notes LIKE '%$searchValue%')";
}

$totalFilteredQuery = mysqli_query($conn, $query);
$totalFiltered = mysqli_num_rows($totalFilteredQuery);

$query .= " ORDER BY created_at DESC LIMIT $start, $length";
$result = mysqli_query($conn, $query);

$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = [
        'id' => $row['id'],
        'contact_name' => $row['contact_name'],
        'contact_number' => $row['contact_number'], 
        'destination' => $row['destination'],
        'travel_type' => $row['travel_type'], 
        'assigned_agent' => $row['assigned_agent'], 
        'departure_date' => $row['departure_date'],
        'return_date' => $row['return_date'],
        'travelers' => $row['travelers'],
        'budget' => $row['budget'],
        'requirements' => $row['requirements'],
        'notes' => $row['notes'],
        'created_at' => $row['created_at'],
    ];
}

// Response for DataTables
$response = [
    "draw" => intval($_GET['draw'] ?? 1),
    "recordsTotal" => intval($totalCount),
    "recordsFiltered" => intval($totalFiltered),
    "data" => $data,
    "total" => $totalCount,
    "new_week" => $newWeek
];

header('Content-Type: application/json');
echo json_encode($response);
?>
