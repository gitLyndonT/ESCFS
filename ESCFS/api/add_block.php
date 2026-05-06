<?php
header('Content-Type: application/json');
require_once '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['type']) || !isset($data['value'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid parameters']);
    exit();
}

$type = $data['type'];
$value = $data['value'];
$reason = $data['reason'] ?? 'Unauthorized';

$stmt = $conn->prepare("INSERT INTO blocked_items (item_type, item_value, reason) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $type, $value, $reason);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => $conn->error]);
}
?>
