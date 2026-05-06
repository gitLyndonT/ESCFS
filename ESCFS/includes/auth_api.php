<?php
/**
 * ESCFS API Authentication Helper
 * Verifies the API secret key from incoming requests.
 * Include this at the top of all API endpoints.
 */

require_once __DIR__ . '/config.php';

function verify_api_key() {
    // Check header: Authorization: Bearer <key>
    $headers = getallheaders();
    $auth_header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    
    $provided_key = '';
    if (strpos($auth_header, 'Bearer ') === 0) {
        $provided_key = substr($auth_header, 7);
    }
    
    // Also accept as POST field for backwards compatibility during transition
    if (empty($provided_key)) {
        $provided_key = $_POST['api_key'] ?? '';
    }
    // Also accept in JSON body
    if (empty($provided_key)) {
        $body = json_decode(file_get_contents('php://input'), true);
        if ($body && isset($body['api_key'])) {
            $provided_key = $body['api_key'];
        }
    }
    
    if (empty($provided_key) || !hash_equals(API_SECRET_KEY, $provided_key)) {
        http_response_code(401);
        echo json_encode([
            'status' => 'error',
            'message' => 'Unauthorized: Invalid or missing API key.'
        ]);
        exit();
    }
}
?>
