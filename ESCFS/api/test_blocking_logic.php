<?php
/**
 * test_blocking_logic.php
 * Automated test for server-side policy enforcement.
 */

// Simulate a POST request to log_activity.php
function test_policy($window_title, $url) {
    echo "Testing: Window=['$window_title'], URL=['$url']\n";
    
    $data = [
        "hostname" => "TEST-PC",
        "os_info" => "Windows 11",
        "cpu_info" => "Intel Core i7",
        "ram_info" => "16GB",
        "disk_info" => "512GB",
        "window_title" => $window_title,
        "url" => $url,
        "category" => "Uncategorized",
        "is_threat" => 0
    ];

    $options = [
        'http' => [
            'header'  => "Content-type: application/json\r\n",
            'method'  => 'POST',
            'content' => json_encode($data),
        ],
    ];

    $context  = stream_context_create($options);
    $result = file_get_contents('http://localhost/ESCFS/api/log_activity.php', false, $context);
    
    if ($result === FALSE) {
        echo "[!] Error calling API\n";
    } else {
        $response = json_decode($result, true);
        echo "[*] Response: Status=" . $response['status'] . ", is_threat=" . ($response['is_threat'] ?? 'N/A') . "\n";
        if (($response['is_threat'] ?? 0) == 1) {
            echo "[+] SUCCESS: Policy Enforced correctly.\n";
        } else {
            echo "[-] FAILURE: Policy NOT Enforced.\n";
        }
    }
    echo "-----------------------------------\n";
}

echo "Starting Server-Side Policy Enforcement Tests...\n\n";

// Test 1: Blocked URL (from database)
test_policy("Chrome - My Social Site", "http://scandal-site.com/video");

// Test 2: Smarter Matching (Facebook from DB)
test_policy("Facebook - Log In or Sign Up", "");

// Test 3: Blocked File/Window (from database)
test_policy("Calculator - Working", "calc.exe");

// Test 4: Safe Activity
test_policy("Visual Studio Code - Proj", "https://github.com/myrepo");

// Test 5: Hardcoded Keyword
test_policy("Hacking Tutorial", "http://some-site.net/hack");
?>
