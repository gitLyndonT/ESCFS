<?php
header('Content-Type: application/json');
require_once '../includes/db_connect.php';
require_once '../includes/auth_api.php';
verify_api_key();

/**
 * get_processes.php
 * Called by sessions.php frontend via proxy.
 * Fetches the live process list from the target agent's Flask server.
 */

$hostname = $_GET['hostname'] ?? '';
if (!$hostname) {
    echo json_encode(['status' => 'error', 'message' => 'Missing hostname']);
    exit();
}

// Get the agent's IP address and stream port from the database
$stmt = $conn->prepare("SELECT ip_address, stream_port FROM workstations WHERE hostname = ?");
$stmt->bind_param("s", $hostname);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    echo json_encode(['status' => 'error', 'message' => 'Workstation not found']);
    exit();
}

$agentIP   = $row['ip_address'];
$agentPort = $row['stream_port'] ?? 5555;
$agentURL  = "http://{$agentIP}:{$agentPort}/processes";

// Proxy the request to the agent's Flask server
$ctx = stream_context_create(['http' => ['timeout' => 5]]);
$result = @file_get_contents($agentURL, false, $ctx);

if ($result === false) {
    echo json_encode(['status' => 'error', 'message' => "Could not reach agent at {$agentURL}"]);
    exit();
}

echo $result;
?>
