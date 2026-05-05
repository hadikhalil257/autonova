<?php
require_once __DIR__ . '/config.php';

if (!isLoggedIn() || !isAdmin() || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit('Not found');
}

error_reporting(E_ALL);
ini_set('display_errors', '1');

echo "<pre style='font-family:monospace;padding:20px;background:#1a1a2e;color:#e8c97a;'>";
echo "PHP Version: " . PHP_VERSION . "\n\n";

// Try to include config
echo "--- Testing config.php ---\n";
try {
    require_once __DIR__ . '/config.php';
    echo "config.php: OK\n";
} catch (Throwable $e) {
    echo "config.php ERROR: " . $e->getMessage() . " on line " . $e->getLine() . "\n";
}

// Try auth.php syntax check
echo "\n--- Checking auth.php syntax ---\n";
$authFile = __DIR__ . '/auth.php';
if (!file_exists($authFile)) {
    echo "auth.php: FILE NOT FOUND at {$authFile}\n";
} else {
    $output = shell_exec('php -l ' . escapeshellarg($authFile) . ' 2>&1');
    echo "auth.php lint: " . ($output ?: "shell_exec disabled") . "\n";
}

// Try DB connection
echo "\n--- Testing DB connection ---\n";
try {
    $db = getDB();
    echo "Database: CONNECTED to 'autonova'\n";
    $count = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    echo "Users table: {$count} rows\n";
} catch (Throwable $e) {
    echo "Database ERROR: " . $e->getMessage() . "\n";
}

echo "\n--- Done ---\n";
echo "</pre>";
