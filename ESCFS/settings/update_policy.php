<?php
header('Content-Type: application/json');
require_once '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['policy_name']) || !isset($data['policy_value'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid data provided.']);
    exit();
}

$name = $data['policy_name'];
$value = $data['policy_value'];

$stmt = $conn->prepare("UPDATE system_policies SET policy_value = ? WHERE policy_name = ?");
$stmt->bind_param("ss", $value, $name);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database update failed.']);
}
?>
