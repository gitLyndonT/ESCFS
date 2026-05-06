<?php
// Mock a registration request
$data = [
    'hostname' => 'PC8',
    'ip_address' => '10.10.10.111'
];

$ch = curl_init('http://localhost/ESCFS/api/register_endpoint.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$response = curl_exec($ch);
curl_close($ch);

echo "Response: " . $response . "\n";
?>
