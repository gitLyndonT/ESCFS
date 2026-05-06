<?php
header('Content-Type: application/json');
require_once '../includes/db_connect.php';
require_once '../includes/auth_api.php';
verify_api_key();

// Get JSON data from request
$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['hostname'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid data']);
    exit();
}

$hostname     = $data['hostname'];
$window_title = $data['window_title'] ?? '';
$url          = $data['url'] ?? '';
// Use the IP reported by the agent (supports WiFi/dynamic IPs)
$ip_address   = $data['ip_address'] ?? $_SERVER['REMOTE_ADDR'];
$os_info      = $data['os_info'] ?? 'Unknown';
$stream_port  = intval($data['stream_port'] ?? 5555);

// 1. Ensure workstation exists/update status
$cpu_info  = $data['cpu_info'] ?? null;
$ram_info  = $data['ram_info'] ?? null;
$disk_info = $data['disk_info'] ?? null;

$stmt = $conn->prepare("INSERT INTO workstations (hostname, ip_address, os_info, cpu_info, ram_info, disk_info, stream_port, status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'online') 
                        ON DUPLICATE KEY UPDATE 
                        ip_address  = VALUES(ip_address), 
                        stream_port = VALUES(stream_port),
                        status      = 'online', 
                        last_seen   = CURRENT_TIMESTAMP,
                        cpu_info    = COALESCE(VALUES(cpu_info), cpu_info),
                        ram_info    = COALESCE(VALUES(ram_info), ram_info),
                        disk_info   = COALESCE(VALUES(disk_info), disk_info)");
$stmt->bind_param("ssssssi", $hostname, $ip_address, $os_info, $cpu_info, $ram_info, $disk_info, $stream_port);
$stmt->execute();

// Get workstation ID
$stmt = $conn->prepare("SELECT id FROM workstations WHERE hostname = ?");
$stmt->bind_param("s", $hostname);
$stmt->execute();
$workstation_id = $stmt->get_result()->fetch_assoc()['id'];

// 2. Policy Enforcement from Database
$is_threat = 0;
$category = 'Safe';

// Fetch blocked items
$blocks_result = $conn->query("SELECT item_type, item_value, reason FROM blocked_items");
$blocked_items = [];
if ($blocks_result) {
    while ($row = $blocks_result->fetch_assoc()) {
        $blocked_items[] = $row;
    }
}

// Check against blocked items
foreach ($blocked_items as $block) {
    $val = strtolower($block['item_value']);
    if ($block['item_type'] == 'URL') {
        // 1. Direct match
        if (stripos($url, $val) !== false || stripos($window_title, $val) !== false) {
            $is_threat = 1;
            $category = 'HIGH RISK';
            break;
        }
        
        // 2. Smarter matching: Extract keyword (domain)
        $clean_val = str_replace(['https://', 'http://', 'www.'], '', $val);
        $parts = explode('.', $clean_val);
        $keyword = $parts[0];
        
        if (strlen($keyword) > 3 && stripos($window_title, $keyword) !== false) {
            $is_threat = 1;
            $category = 'HIGH RISK';
            break;
        }
    } else if ($block['item_type'] == 'FILE') {
        // For files, check both window title and url (which might contain the process name)
        if (stripos($window_title, $val) !== false || stripos($url, $val) !== false) {
            $is_threat = 1;
            $category = 'PROHIBITED';
            break;
        }
    }
}

// Fallback to hardcoded keywords if not already a threat
if ($is_threat == 0) {
    $prohibited_keywords = ['malware', 'hack', 'phish'];
    foreach ($prohibited_keywords as $keyword) {
        if (stripos($url, $keyword) !== false || stripos($window_title, $keyword) !== false) {
            $is_threat = 1;
            $category = 'HIGH RISK';
            break;
        }
    }
}

// 3. Log the activity
$stmt = $conn->prepare("INSERT INTO activity_logs (workstation_id, window_title, url, category, is_threat) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("isssi", $workstation_id, $window_title, $url, $category, $is_threat);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'is_threat' => $is_threat]);
} else {
    echo json_encode(['status' => 'error', 'message' => $conn->error]);
}
?>
