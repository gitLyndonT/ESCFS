<?php
header('Content-Type: application/json');
require_once '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['hostname']) || !isset($data['command_type'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid data']);
    exit();
}

$hostname = $data['hostname'];
$cmd_type = $data['command_type'];
$cmd_val = $data['command_value'] ?? '';

// Get workstation ID
$stmt = $conn->prepare("SELECT id FROM workstations WHERE hostname = ?");
$stmt->bind_param("s", $hostname);
$stmt->execute();
$workstation_id = $stmt->get_result()->fetch_assoc()['id'];

// Insert command
$stmt = $conn->prepare("INSERT INTO remote_commands (workstation_id, command_type, command_value) VALUES (?, ?, ?)");
$stmt->bind_param("iss", $workstation_id, $cmd_type, $cmd_val);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error']);
}
?>
