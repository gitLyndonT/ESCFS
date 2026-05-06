<?php
header('Content-Type: application/json');
require_once '../includes/db_connect.php';
require_once '../includes/auth_api.php';
verify_api_key();

$result = $conn->query("SELECT item_type, item_value, reason FROM blocked_items");
$blocks = [];

while ($row = $result->fetch_assoc()) {
    $blocks[] = $row;
}

echo json_encode(['status' => 'success', 'blocks' => $blocks]);
?>
