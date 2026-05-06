<?php
session_start();
header('Content-Type: application/json');
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$pin = $data['security_pin'] ?? '';

if (empty($pin) || strlen($pin) < 4) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid PIN.']);
    exit();
}

$stmt = $conn->prepare("UPDATE admins SET security_pin = ? WHERE id = ?");
$stmt->bind_param("si", $pin, $_SESSION['admin_id']);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error.']);
}
?>
