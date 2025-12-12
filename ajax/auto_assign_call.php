<?php
include('../inc/lib.php');
$ttl = new TTL_Library();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Retrieve posted data
    $call_number = mysqli_real_escape_string($ttl->conn(), $_POST['call_number']);
    $department = mysqli_real_escape_string($ttl->conn(), $_POST['department']);
    $notes = mysqli_real_escape_string($ttl->conn(), $_POST['notes']);

    // Get the list of agents for the specified department
    $agents = getAgentsList($ttl, $department);

    // Check if the call number already exists
    $check_call = mysqli_query($ttl->conn(), "SELECT * FROM `calls` WHERE `call_number` = '$call_number'");

    if (mysqli_num_rows($check_call) > 0) {
        // If call exists, check the status and reassign if not Pending
        $call = mysqli_fetch_assoc($check_call);
        if ($call['status'] != 'Pending') {
            $assigned_agent = getNextAgent($department, $agents);

            if ($assigned_agent['name'] == "No available agents in this department") {
                echo json_encode(['status' => 'error', 'message' => 'No available agents in this department.']);
                exit;
            }

            // Update the call record
            $sql = "UPDATE `calls` SET `name` = '{$assigned_agent['name']}', `user_id` = '{$assigned_agent['user_id']}', `other_info` = '$department', `notes` = '$notes', `status` = 'Pending' WHERE `call_number` = '$call_number'";
        } else {
            echo json_encode(['status' => 'success', 'message' => 'Call is already pending.']);
            exit;
        }
    } else {
        // If call does not exist, assign an agent and insert a new call record
        $assigned_agent = getNextAgent($department, $agents);

        if ($assigned_agent['name'] == "No available agents in this department") {
            echo json_encode(['status' => 'error', 'message' => 'No available agents in this department.']);
            exit;
        }

        // Insert new call record
        $sql = "INSERT INTO `calls` (`call_number`, `name`, `user_id`, `other_info`, `notes`, `status`) 
                VALUES ('$call_number', '{$assigned_agent['name']}', '{$assigned_agent['user_id']}', '$department', '$notes', 'Pending')";
    }

    // Execute the query
    if (mysqli_query($ttl->conn(), $sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Call successfully assigned.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error assigning call.']);
    }
}

/**
 * Function to get the fixed list of agents with their departments and user_id
 */
function getAgentsList($ttl, $department) {
    // Fixed list of agents with user_id, name, and departments
    $fixedAgents = [
        [
            'user_id' => 5440,
            'name' => 'Sanjeev Kumar',
            'departments' => ['Packages']
        ],
        [
            'user_id' => 5441,
            'name' => 'Sukhmandeep Singh',
            'departments' => ['Packages']
        ],
        [
            'user_id' => 5443,
            'name' => 'Jaspreet Kaur',
            'departments' => ['Packages']
        ]
    ];

    // Filter agents based on the specified department
    $filteredAgents = array_filter($fixedAgents, function ($agent) use ($department) {
        return in_array($department, $agent['departments']);
    });

    return array_values($filteredAgents); // Re-index the array
}

/**
 * Function to get the next available agent from the department in round-robin order
 */
function getNextAgent($department, $agents) {
    $filePath = 'agent_tracker.json'; // File to track the last assigned agent per department
    $tracker = [];

    // Load the tracker data if it exists
    if (file_exists($filePath)) {
        $tracker = json_decode(file_get_contents($filePath), true);
    }

    // Initialize the department in the tracker if not present
    if (!isset($tracker[$department])) {
        $tracker[$department] = -1; // Start from before the first agent
    }

    // Check if there are eligible agents
    if (count($agents) === 0) {
        return ["name" => "No available agents in this department", "user_id" => null];
    }

    // Calculate the next index for the department
    $nextIndex = ($tracker[$department] + 1) % count($agents);

    // Get the assigned agent based on the next index
    $assignedAgent = [
        "name" => $agents[$nextIndex]['name'],
        "user_id" => $agents[$nextIndex]['user_id']
    ];

    // Update the tracker for the department
    $tracker[$department] = $nextIndex;

    // Save the updated tracker back to the file
    file_put_contents($filePath, json_encode($tracker, JSON_PRETTY_PRINT));

    return $assignedAgent;
}
?>