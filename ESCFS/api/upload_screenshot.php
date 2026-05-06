<?php
header('Content-Type: application/json');
require_once '../includes/db_connect.php';
require_once '../includes/auth_api.php';
verify_api_key();

$hostname = $_POST['hostname'] ?? '';
if (!$hostname) {
    echo json_encode(['status' => 'error', 'message' => 'Missing hostname']);
    exit();
}

if (!isset($_FILES['screenshot'])) {
    echo json_encode(['status' => 'error', 'message' => 'No file uploaded']);
    exit();
}

$file = $_FILES['screenshot'];
$upload_dir = '../screenshots/';
$filename = $hostname . '_latest.jpg';
$target_path = $upload_dir . $filename;

if (move_uploaded_file($file['tmp_name'], $target_path)) {
    echo json_encode(['status' => 'success', 'path' => 'screenshots/' . $filename]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to save file']);
}
?>
