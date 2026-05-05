<?php

if (!ob_get_level()) ob_start();

ini_set('display_errors', '0');
error_reporting(E_ALL);

// ── Database credentials ────────────────────────────────────
define('DB_HOST',     'localhost');
define('DB_NAME',     'autonova');
define('DB_USER',     'root');       // default XAMPP username
define('DB_PASS',     '');           // default XAMPP password (empty)
define('DB_CHARSET',  'utf8mb4');

// ── Establish PDO connection ─────────────────────────────────
function getDB(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST
             . ';dbname='    . DB_NAME
             . ';charset='   . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // throw exceptions on error
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // return arrays by default
            PDO::ATTR_EMULATE_PREPARES   => false,                   // use real prepared statements
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Never expose raw error to browser in production
            error_log('DB Connection failed: ' . $e->getMessage());
            http_response_code(500);
            die(json_encode([
                'success' => false,
                'message' => 'Database connection error. Please try again later.'
            ]));
        }
    }

    return $pdo;
}

// ── App-wide settings ────────────────────────────────────────
define('APP_NAME',    'Autonova');
define('BASE_URL',    'http://localhost/autonova');   // change when deployed
define('FRONTEND_URL', BASE_URL . '/frontend');
define('BACKEND_URL',  BASE_URL . '/backend');

// ── Session configuration ────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);   // block JS access to session cookie
    ini_set('session.use_strict_mode', 1);
    session_start();
}

// ── Helper: check if user is logged in ──────────────────────
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

// ── Helper: check if logged-in user is admin ────────────────
function isAdmin(): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// ── Helper: redirect shorthand ───────────────────────────────
function redirect(string $path): void {
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

// ── Helper: return JSON response and stop execution ──────────
function jsonResponse(bool $success, string $message, array $data = []): void {
    // Discard any buffered output (PHP notices, warnings, etc.)
    // so the browser only ever receives valid JSON.
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(array_merge(
        ['success' => $success, 'message' => $message],
        $data
    ));
    exit;
}
