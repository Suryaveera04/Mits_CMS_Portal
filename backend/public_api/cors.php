<?php
$allowedOrigins = [
    'https://aicampus.mits.ac.in',
    'https://www.mits.ac.in',
    'http://mits.ac.in',
    'https://mits-cms-portal.netlify.app',
    'https://mits-cms.freedev.app',
    'http://localhost:5173',
    'http://127.0.0.1:5173',
    'http://localhost',
    'http://117.250.201.144',
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowedOrigin = in_array($origin, $allowedOrigins) ? $origin : '*';

header('Access-Control-Allow-Origin: ' . $allowedOrigin);
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}
