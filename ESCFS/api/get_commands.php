<?php
header('Content-Type: application/json');
require_once '../includes/db_connect.php';
require_once '../includes/auth_api.php';
verify_api_key();

$hostname = $_GET['hostname'] ?? '';

if (!$hostname) {
    echo json_encode(['status' => 'error', 'message' => 'Missing hostname']);
    exit();
}

// Get workstation ID
$stmt = $conn->prepare("SELECT id FROM workstations WHERE hostname = ?");
$stmt->bind_param("s", $hostname);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();

if (!$res) {
    echo json_encode(['status' => 'error', 'message' => 'Workstation not found']);
    exit();
}

$workstation_id = $res['id'];

// Get pending commands
$stmt = $conn->prepare("SELECT id, command_type, command_value FROM remote_commands WHERE workstation_id = ? AND status = 'pending' ORDER BY created_at ASC");
$stmt->bind_param("i", $workstation_id);
$stmt->execute();
$result = $stmt->get_result();

$commands = [];
while ($row = $result->fetch_assoc()) {
    $commands[] = $row;
    
    // Mark as executed (or at least sent)
    $updateStmt = $conn->prepare("UPDATE remote_commands SET status = 'executed' WHERE id = ?");
    $updateStmt->bind_param("i", $row['id']);
    $updateStmt->execute();
}

echo json_encode(['status' => 'success', 'commands' => $commands]);
?>
