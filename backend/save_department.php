<?php
require_once 'config.php';
require_once 'auth_middleware.php';

$auth     = requireRole(['ADMIN']);
$data     = json_decode(file_get_contents('php://input'), true);

$code     = strtoupper(trim($data['code']        ?? ''));
$name     = trim($data['name']                   ?? '');
$hodName  = trim($data['hod_name']               ?? '');
$username = trim($data['hod_username']            ?? '');
$password = trim($data['hod_password']            ?? '');
$email    = trim($data['hod_email']               ?? '');

if (!$code || !$name || !$username || !$password) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'code, name, hod_username and hod_password are required']);
    exit;
}

// Duplicate checks
$check = $pdo->prepare("SELECT id FROM departments WHERE code = ?");
$check->execute([$code]);
if ($check->fetch()) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => "Department code '$code' already exists"]);
    exit;
}

$checkUser = $pdo->prepare("SELECT id FROM hod_login WHERE username = ?");
$checkUser->execute([$username]);
if ($checkUser->fetch()) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => "HOD username '$username' already exists"]);
    exit;
}

// Detect actual columns in hod_login
$hodCols = $pdo->query("SHOW COLUMNS FROM hod_login")->fetchAll(PDO::FETCH_COLUMN);
$hasFacultyName = in_array('faculty_name',  $hodCols);
$hasName        = in_array('name',          $hodCols);
$hasEmail       = in_array('email',         $hodCols);
$hasDeptId      = in_array('department_id', $hodCols);

// Detect actual columns in departments
$deptCols    = $pdo->query("SHOW COLUMNS FROM departments")->fetchAll(PDO::FETCH_COLUMN);
$hasHodEmail = in_array('hod_email', $deptCols);

try {
    $pdo->beginTransaction();

    // Insert department
    if ($hasHodEmail) {
        $pdo->prepare("INSERT INTO departments (code, name, hod_email) VALUES (?, ?, ?)")
            ->execute([$code, $name, $email]);
    } else {
        $pdo->prepare("INSERT INTO departments (code, name) VALUES (?, ?)")
            ->execute([$code, $name]);
    }
    $deptId = $pdo->lastInsertId();

    // Build HOD insert dynamically (plain text password — consistent with existing HODs)
    $insertCols = ['username', 'password', 'department'];
    $insertVals = [$username, $password, $name];

    if ($hasFacultyName) {
        $insertCols[] = 'faculty_name';
        $insertVals[] = $hodName ?: $username;
    } elseif ($hasName) {
        $insertCols[] = 'name';
        $insertVals[] = $hodName ?: $username;
    }

    if ($hasEmail) {
        $insertCols[] = 'email';
        $insertVals[] = $email;
    }

    if ($hasDeptId) {
        $insertCols[] = 'department_id';
        $insertVals[] = $deptId;
    }

    $placeholders = implode(', ', array_fill(0, count($insertCols), '?'));
    $pdo->prepare("INSERT INTO hod_login (" . implode(', ', $insertCols) . ") VALUES ($placeholders)")
        ->execute($insertVals);

    $pdo->commit();

    echo json_encode([
        'success'    => true,
        'department' => ['id' => $deptId, 'code' => $code, 'name' => $name],
    ]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Transaction failed: ' . $e->getMessage()]);
}
