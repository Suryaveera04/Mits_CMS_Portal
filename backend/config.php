<?php

// Dynamically detect BASE_URL
$_protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_subpath  = strpos($_SERVER['SCRIPT_NAME'] ?? '', '/mits-cms/') !== false ? '/mits-cms' : '';
define('BASE_URL', $_protocol . '://' . $_host . $_subpath . '/backend');

/*
|--------------------------------------------------------------------------
| CORS Configuration
| Add your frontend domain(s) to this list
|--------------------------------------------------------------------------
*/

$allowedOrigins = [
    'https://aicampus.mits.ac.in',
    'https://mits-cms-portal.netlify.app',
    'https://mits-cms.freedev.app',
    'http://localhost:5173',
    'http://127.0.0.1:5173',
    'http://localhost',
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if ($origin && in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: $origin");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    header("Access-Control-Allow-Credentials: true");
} else {
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}

if (!defined('SKIP_JSON_HEADER')) {
    header('Content-Type: application/json; charset=utf-8');
}

/*
|--------------------------------------------------------------------------
| Database Configuration
| Auto-detects environment, supports local overrides, env vars, or defaults
|--------------------------------------------------------------------------
*/

// Check for local server overrides if present
if (file_exists(__DIR__ . '/db_config.local.php')) {
    require_once __DIR__ . '/db_config.local.php';
}

$host     = getenv('DB_HOST') ?: ($host     ?? 'localhost');
$dbname   = getenv('DB_NAME') ?: ($dbname   ?? 'mits_cms');
$username = getenv('DB_USER') ?: ($username ?? 'root');
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($password ?? '');

/*
|--------------------------------------------------------------------------
| PDO Connection
|--------------------------------------------------------------------------
*/

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $e->getMessage()
    ]);
    exit();
}
