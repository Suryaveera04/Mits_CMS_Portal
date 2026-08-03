<?php

// Dynamically detect BASE_URL so avatar URLs are never hardcoded to localhost
$_protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_subpath  = strpos($_SERVER['SCRIPT_NAME'] ?? '', '/mits-cms/') !== false ? '/mits-cms' : '';
define('BASE_URL', $_protocol . '://' . $_host . $_subpath . '/backend');

/*
|--------------------------------------------------------------------------
| CORS Configuration
|--------------------------------------------------------------------------
*/

$allowedOrigins = [
    'https://aicampus.mits.ac.in',
    'https://mits-cms-portal.netlify.app',
    'https://mits-cms.freedev.app',
    'http://localhost:5173',
    'http://127.0.0.1:5173',
    'http://localhost',
    'http://117.250.201.144',
    'http://117.250.201.144:80',
    'http://117.250.201.144:5173',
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

/*
|--------------------------------------------------------------------------
| JSON Response Header
|--------------------------------------------------------------------------
*/

if (!defined('SKIP_JSON_HEADER')) {
    header('Content-Type: application/json; charset=utf-8');
}

/*
|--------------------------------------------------------------------------
| Database Configuration
| Auto-switches between local Apache and production (InfinityFree)
|--------------------------------------------------------------------------
*/

$isLocal = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1', 'localhost:5173']);
$isCollege = in_array($_SERVER['HTTP_HOST'] ?? '', ['117.250.201.144', 'aicampus.mits.ac.in']);

if ($isLocal) {
    // ── Local Dev ─────────────────────────────────────────────────────────
    $host     = 'localhost';
    $dbname   = 'mits_cms';
    $username = 'root';
    $password = '';
} elseif ($isCollege) {
    // ── College Server ────────────────────────────────────────────────────
    $host     = 'localhost';
    $dbname   = 'mits_cms';
    $username = 'root';
    $password = '';
} else {
    // ── Production (InfinityFree) — kept for reference ────────────────────
    // $host     = 'sql205.infinityfree.com';
    // $dbname   = 'if0_42135264_mits_cms';
    // $username = 'if0_42135264';
    // $password = 'Suryamsv04';
    $host     = 'localhost';
    $dbname   = 'mits_cms';
    $username = 'root';
    $password = '';
}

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
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

} catch (PDOException $e) {

    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed'
    ]);

    exit();
}