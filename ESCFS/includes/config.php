<?php
// Project configuration
define('BASE_URL', '/ESCFS');
define('APP_PATH', dirname(__DIR__));

// API Security Key — KEEP THIS SECRET. Copy this key to agent.py.
define('API_SECRET_KEY', 'ESCFS-DICT-DIGOS-2026-K7x#mP9@qR3nZ1wL');

// Helper to get absolute URLs
function url($path) {
    return BASE_URL . '/' . ltrim($path, '/');
}
?>
