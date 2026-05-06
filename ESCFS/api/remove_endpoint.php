<?php
header('Content-Type: application/json');
require_once '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['hostname'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid data']);
    exit();
}

$hostname = $data['hostname'];

// Delete workstation (cascading deletes activity logs and remote commands)
$stmt = $conn->prepare("DELETE FROM workstations WHERE hostname = ?");
$stmt->bind_param("s", $hostname);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(['status' => 'success', 'message' => 'Workstation removed successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Workstation not found.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to remove workstation: ' . $conn->error]);
}
?>
