<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    die("Unauthorized");
}

$filename = "ESCFS_Security_Report_" . date('Y-m-d_His') . ".csv";

// Set headers for download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '";');

$output = fopen('php://output', 'w');

// Set CSV headers
fputcsv($output, ['ID', 'Hostname', 'IP Address', 'Window Title', 'URL', 'Category', 'Is Threat', 'Timestamp']);

// Fetch logs
$query = "
    SELECT al.id, w.hostname, w.ip_address, al.window_title, al.url, al.category, al.is_threat, al.timestamp 
    FROM activity_logs al 
    JOIN workstations w ON al.workstation_id = w.id 
    ORDER BY al.timestamp DESC
";
$result = $conn->query($query);

while ($row = $result->fetch_assoc()) {
    fputcsv($output, $row);
}

fclose($output);
exit();
?>
