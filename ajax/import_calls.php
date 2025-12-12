<?php
include('../inc/lib.php');
//include_once('../ajax/auto_assign_call.php');

$ttl = new TTL_Library();

// Check if the request is a POST request and data is provided
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['data'])) {
    // Decode the JSON data from the request
    $data = json_decode($_POST['data'], true);

    // Validate the decoded data
    if (!is_array($data) || empty($data)) {
        echo json_encode(['status' => 'error', 'message' => 'No valid data received.']);
        exit;
    }

    $errors = [];
    foreach ($data as $entry) {
        // Validate individual fields in each row
        if (empty($entry['call_number']) || empty($entry['department']) || empty($entry['notes'])) {
            $errors[] = "Missing data in one or more fields for call_number: " . ($entry['call_number'] ?? 'Unknown');
            continue;
        }

        // Sanitize inputs to prevent SQL injection
        $call_number = mysqli_real_escape_string($ttl->conn(), $entry['call_number']);
        $department = mysqli_real_escape_string($ttl->conn(), $entry['department']);
        $notes = mysqli_real_escape_string($ttl->conn(), $entry['notes']);

        // Check if the call already exists in the database
        $check_call = mysqli_query($ttl->conn(), "SELECT * FROM `calls` WHERE `call_number` = '$call_number'");
        if (mysqli_num_rows($check_call) > 0) {
            $errors[] = "Call number already exists: $call_number";
            continue; // Skip if the call already exists
        }

        // Assign agent and insert into the table
        $assigned_agent = getNextAgent($department, getAgentsList($ttl, "Packages"));

        if ($assigned_agent == "No available agents in this department") {
            $errors[] = "No available agents for call number: $call_number";
            continue;
        }

        // Prepare SQL to insert the data
        $sql = "INSERT INTO `calls` (`call_number`, `name`, `other_info`, `notes`, `status`) 
                VALUES ('$call_number', '$assigned_agent', '$department', '$notes', 'Pending')";

        if (!mysqli_query($ttl->conn(), $sql)) {
            $errors[] = "Failed to insert call number: $call_number";
        }
    }

    // Return success or error response
    if (!empty($errors)) {
        echo json_encode(['status' => 'error', 'message' => implode(', ', $errors)]);
    } else {
        echo json_encode(['status' => 'success', 'message' => 'All calls imported successfully.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request. No valid data received.']);
}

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

    // Step 5: Filter agents whose departments contain the department string
    $eligibleAgents = array_filter($agents, function ($agent) use ($department) {
        // Check if the agent's department includes the call's department as a substring
        foreach ($agent['departments'] as $agentDepartment) {
            if (strpos($agentDepartment, $department) !== false) {
                return true; // If a match is found, return this agent
            }
        }
        return false; // No match found for this agent
    });

    // Reset array keys after filtering
    $eligibleAgents = array_values($eligibleAgents);

    // Check if there are eligible agents
    if (count($eligibleAgents) === 0) {
        // If no agents are found for the department, return a default value or handle the error
        return "No available agents in this department";
    }

    // Step 6: Calculate the next index for the department
    $nextIndex = ($tracker[$department] + 1) % count($eligibleAgents);

    // Get the assigned agent based on the next index
    $assignedAgent = $eligibleAgents[$nextIndex]['name'];

    // Update the tracker for the department
    $tracker[$department] = $nextIndex;

    // Save the updated tracker back to the file
    file_put_contents($filePath, json_encode($tracker));

    return $assignedAgent;
}

?>