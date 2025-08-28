<?php
// Configuration settings
define('LOG_DIRECTORY', getenv('LOG_DIR') ?: (PHP_OS === 'WINNT' ? 'X:/ACT/Logs/ACTSentinel/' : '/run/user/1000/gvfs/smb-share:server=10.12.100.19,share=t$/ACT/Logs/ACTSentinel/'));
define('LOG_FILE', 'ACTSentinel' . date('Ymd') . '.log');
define('MAX_ENTRIES', 1000);
define('WEBSOCKET_HOST', 'localhost');
define('WEBSOCKET_PORT', 8081);
define('BASE_URL', '/logslive');

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Time zone
date_default_timezone_set('America/Sao_Paulo');

// Database connection (if needed)
/*
$db_host = 'localhost';
$db_name = 'logsreader';
$db_user = 'your_username';
$db_pass = 'your_password';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
*/

// Helper functions
function formatFileSize($bytes) {
    if ($bytes === 0) return '0 B';
    $k = 1024;
    $sizes = ['B', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes) / log($k));
    return number_format($bytes / pow($k, $i), 1) . ' ' . $sizes[$i];
}

function sanitizeOutput($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

// Session security
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function checkCSRF() {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        http_response_code(403);
        die('Invalid CSRF token');
    }
}
