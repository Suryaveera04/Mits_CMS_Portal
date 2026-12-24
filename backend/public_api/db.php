<?php

if (!isset($pdo) || !($pdo instanceof PDO)) {
    if (file_exists(__DIR__ . '/../config.php')) {
        require_once __DIR__ . '/../config.php';
    }
}

// Fallback if config.php did not initialize $pdo
if (!isset($pdo) || !($pdo instanceof PDO)) {
    if (file_exists(__DIR__ . '/../db_config.local.php')) {
        require_once __DIR__ . '/../db_config.local.php';
    }

    $host     = getenv('DB_HOST') ?: ($host     ?? 'localhost');
    $dbname   = getenv('DB_NAME') ?: ($dbname   ?? 'mits_cms');
    $username = getenv('DB_USER') ?: ($username ?? 'root');
    $password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($password ?? '');

    try {
        $pdo = new PDO(
            "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
            $username,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'DB connection failed: ' . $e->getMessage()]);
        exit;
    }
}

function cmsCodeFromKey(string $key, ?PDO $pdo = null): ?string {
    $clean = trim($key);
    if ($clean === '') return null;
    $lower = strtolower($clean);

    $map = [
        'cse'   => 'CSE',
        'ce'    => 'CIVIL',
        'civil' => 'CIVIL',
        'eee'   => 'EEE',
        'me'    => 'MECH',
        'mech'  => 'MECH',
        'ece'   => 'ECE',
        'ai'    => 'AI',
        'aiml'  => 'AIML',
        'cseds' => 'DS',
        'ds'    => 'DS',
        'csecs' => 'CS',
        'cs'    => 'CS',
        'bsh'        => 'BSH',
        'english'    => 'BSH',
        'humanities' => 'BSH',
        'mca'        => 'MCA',
        'mba'        => 'MBA',
        'cst'        => 'CST',
        'physics'    => 'PHYSICS',
        'maths'      => 'MATHS',
        'mathematics'=> 'MATHS',
        'chemistry'  => 'CHEMISTRY',
    ];

    if (isset($map[$lower])) {
        return $map[$lower];
    }

    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare("SELECT code FROM departments WHERE LOWER(code) = ? OR LOWER(name) = ? LIMIT 1");
            $stmt->execute([$lower, $lower]);
            $foundCode = $stmt->fetchColumn();
            if ($foundCode) {
                return strtoupper($foundCode);
            }
        } catch (\Exception $e) {}
    }

    return strtoupper($clean);
}

function getDeptId(PDO $pdo, string $cmsCode): ?int {
    try {
        $stmt = $pdo->prepare("SELECT id FROM departments WHERE UPPER(code) = UPPER(?) OR UPPER(name) = UPPER(?) OR name LIKE ? LIMIT 1");
        $stmt->execute([$cmsCode, $cmsCode, '%' . $cmsCode . '%']);
        $id = $stmt->fetchColumn();
        if ($id !== false && $id !== null) {
            return (int)$id;
        }

        // Auto-seed missing department into departments table
        $names = [
            'MCA'   => 'Master of Computer Applications',
            'MBA'   => 'Master of Business Administration',
            'CSE'   => 'Computer Science & Engineering',
            'CIVIL' => 'Civil Engineering',
            'EEE'   => 'Electrical & Electronics Engineering',
            'ECE'   => 'Electronics & Communication Engineering',
            'MECH'  => 'Mechanical Engineering',
            'AI'    => 'Computer Science & Engineering (AI)',
            'AIML'  => 'Computer Science & Engineering (AIML)',
            'DS'    => 'Computer Science & Engineering (Data Science)',
            'CS'    => 'Computer Science & Engineering (Cyber Security)',
            'BSH'       => 'Basic Sciences & Humanities',
            'CST'       => 'Computer Science & Technology',
            'PHYSICS'   => 'Physics',
            'MATHS'     => 'Mathematics',
            'CHEMISTRY' => 'Chemistry',
        ];
        $upper = strtoupper($cmsCode);
        $name = $names[$upper] ?? $upper;

        $ins = $pdo->prepare("INSERT INTO departments (code, name) VALUES (?, ?)");
        $ins->execute([$upper, $name]);
        return (int)$pdo->lastInsertId();
    } catch (\Exception $e) {
        return null;
    }
}
