<?php
header('Content-Type: application/json');
require_once '../includes/db_connect.php';

/**
 * agent_proxy.php
 * A server-side proxy for forwarding commands to the agent's Flask server.
 * This avoids CORS issues in the admin browser.
 * 
 * POST body: { "hostname": "...", "endpoint": "/kill|/control|/takeover|/info", "payload": {...} }
 */

session_start();
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$data     = json_decode(file_get_contents('php://input'), true);
$hostname = $data['hostname'] ?? '';
$endpoint = $data['endpoint'] ?? '';
$payload  = $data['payload'] ?? [];

if (!$hostname || !$endpoint) {
    echo json_encode(['status' => 'error', 'message' => 'Missing hostname or endpoint']);
    exit();
}

// Whitelist allowed endpoints to prevent abuse
$allowed = ['/kill', '/control', '/takeover', '/info', '/processes'];
if (!in_array($endpoint, $allowed)) {
    echo json_encode(['status' => 'error', 'message' => 'Endpoint not allowed']);
    exit();
}

// Get agent IP and port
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
$agentURL  = "http://{$agentIP}:{$agentPort}{$endpoint}";

// Forward the request
$jsonPayload = json_encode($payload);
$ctx = stream_context_create([
    'http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/json\r\nContent-Length: " . strlen($jsonPayload) . "\r\n",
        'content' => $jsonPayload,
        'timeout' => 8,
    ]
]);

$result = @file_get_contents($agentURL, false, $ctx);
if ($result === false) {
    echo json_encode(['status' => 'error', 'message' => "Agent unreachable at {$agentURL}"]);
    exit();
}

echo $result;
?>
