<?php

$_host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_isCollege = in_array($_host, ['117.250.201.144', 'aicampus.mits.ac.in']);
$_isLocal   = in_array($_host, ['localhost', '127.0.0.1']);

if ($_isLocal || $_isCollege) {
    $host     = 'localhost';
    $dbname   = 'mits_cms';
    $username = 'root';
    $password = '';
} else {
    // InfinityFree — kept for reference
    // $host     = 'sql205.infinityfree.com';
    // $dbname   = 'if0_42135264_mits_cms';
    // $username = 'if0_42135264';
    // $password = 'Suryamsv04';
    $host     = 'localhost';
    $dbname   = 'mits_cms';
    $username = 'root';
    $password = '';
}

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'DB connection failed']);
    exit;
}

function cmsCodeFromKey(string $key): ?string {
    $map = [
        'cse'   => 'CSE',
        'ce'    => 'CIVIL',
        'eee'   => 'EEE',
        'me'    => 'MECH',
        'ece'   => 'ECE',
        'ai'    => 'AI',
        'aiml'  => 'AIML',
        'cseds' => 'DS',
        'csecs' => 'CS',
        'bsh'   => 'BSH',
    ];
    return $map[strtolower($key)] ?? null;
}

function getDeptId(PDO $pdo, string $cmsCode): ?int {
    $stmt = $pdo->prepare("SELECT id FROM departments WHERE code = ? LIMIT 1");
    $stmt->execute([$cmsCode]);
    $id = $stmt->fetchColumn();
    return $id !== false ? (int)$id : null;
}
