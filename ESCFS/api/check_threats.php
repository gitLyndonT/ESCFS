<?php
header('Content-Type: application/json');
require_once '../includes/db_connect.php';

// Polling for threats in the last 10 seconds
$stmt = $conn->prepare("
    SELECT al.id, al.category, al.window_title, w.hostname 
    FROM activity_logs al 
    JOIN workstations w ON al.workstation_id = w.id 
    WHERE al.is_threat = 1 AND al.timestamp > (NOW() - INTERVAL 10 SECOND)
    ORDER BY al.timestamp DESC 
    LIMIT 5
");
$stmt->execute();
$result = $stmt->get_result();

$threats = [];
while ($row = $result->fetch_assoc()) {
    $threats[] = $row;
}

echo json_encode(['status' => 'success', 'data' => $threats]);
?>
