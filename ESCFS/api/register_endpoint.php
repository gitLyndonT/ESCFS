<?php
header('Content-Type: application/json');
require_once '../includes/db_connect.php';
require_once '../includes/auth_api.php';
verify_api_key();

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['hostname']) || !isset($data['ip_address'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid data. Both Hostname and IP are required.']);
    exit();
}

$hostname = trim($data['hostname']);
$ip_address = trim($data['ip_address']);

// Basic validation
if (empty($hostname) || empty($ip_address)) {
    echo json_encode(['status' => 'error', 'message' => 'Hostname and IP address cannot be empty.']);
    exit();
}

// Check if workstation already exists
$stmt = $conn->prepare("SELECT id FROM workstations WHERE hostname = ? OR ip_address = ?");
$stmt->bind_param("ss", $hostname, $ip_address);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();

if ($existing) {
    // Update existing workstation
    $stmt = $conn->prepare("UPDATE workstations SET ip_address = ?, hostname = ?, status = 'offline' WHERE id = ?");
    $stmt->bind_param("ssi", $ip_address, $hostname, $existing['id']);
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Workstation record updated successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update workstation.']);
    }
    exit();
}

// Insert new workstation
$stmt = $conn->prepare("INSERT INTO workstations (hostname, ip_address, status) VALUES (?, ?, 'offline')");
$stmt->bind_param("ss", $hostname, $ip_address);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Workstation registered successfully.']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to register workstation.']);
}
?>
