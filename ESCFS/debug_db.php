<?php
require_once 'includes/db_connect.php';
$result = $conn->query("SELECT * FROM workstations");
$data = [];
while($row = $result->fetch_assoc()) {
    $data[] = $row;
}
echo json_encode($data, JSON_PRETTY_PRINT);
?>
