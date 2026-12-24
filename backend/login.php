<?php
require_once 'config.php';
require_once 'jwt_utils.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }

$rawBody = file_get_contents('php://input');
$data = json_decode($rawBody, true);
if (!is_array($data)) $data = $_POST;

$email    = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$role     = strtolower($data['role'] ?? '');

if (empty($email) || empty($password) || empty($role)) {
    echo json_encode(['success' => false, 'message' => 'All fields required']);
    exit;
}

switch ($role) {
    case 'admin':   $table = 'admin_login';   break;
    case 'hod':     $table = 'hod_login';     break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid role']);
        exit;
}

// Try email first, then fall back to username (handles accounts with no email set)
$cols     = $pdo->query("SHOW COLUMNS FROM $table")->fetchAll(PDO::FETCH_COLUMN);
$hasEmail = in_array('email', $cols);

$user = null;
if ($hasEmail) {
    $stmt = $pdo->prepare("SELECT * FROM $table WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
}
// Fallback: treat input as username if no match by email
if (!$user) {
    $stmt = $pdo->prepare("SELECT * FROM $table WHERE username = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$user || ($user['password'] !== $password && !password_verify($password, $user['password']))) {
    echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
    exit;
}

unset($user['password']);

$user['role'] = strtoupper($role);
$user['_id']  = $user['id'];
$user['name'] = $user['faculty_name'] ?? $user['name'] ?? $user['username'];
$user['department']    = $user['department']    ?? null;
$user['department_id'] = $user['department_id'] ?? null;

if ($role === 'hod') {
    $deptCode = trim($user['department'] ?? '');
    $deptId = intval($user['department_id'] ?? 0);

    // Resolve from departments table
    $deptRow = null;
    if ($deptId > 0) {
        $dStmt = $pdo->prepare("SELECT id, code, name FROM departments WHERE id = ? LIMIT 1");
        $dStmt->execute([$deptId]);
        $deptRow = $dStmt->fetch(PDO::FETCH_ASSOC);
    }
    if (!$deptRow && !empty($deptCode)) {
        $dStmt = $pdo->prepare("SELECT id, code, name FROM departments WHERE code = ? OR name = ? OR LOWER(code) = LOWER(?) OR LOWER(name) = LOWER(?) LIMIT 1");
        $dStmt->execute([$deptCode, $deptCode, $deptCode, $deptCode]);
        $deptRow = $dStmt->fetch(PDO::FETCH_ASSOC);
    }

    // Auto-seed missing department into departments table
    if (!$deptRow && !empty($deptCode)) {
        $deptNames = [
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
        $upperCode = strtoupper($deptCode);
        $dName = $deptNames[$upperCode] ?? $deptCode;
        try {
            $ins = $pdo->prepare("INSERT INTO departments (code, name) VALUES (?, ?)");
            $ins->execute([$upperCode, $dName]);
            $deptRow = ['id' => $pdo->lastInsertId(), 'code' => $upperCode, 'name' => $dName];
        } catch (\Exception $e) {}
    }

    if ($deptRow) {
        $user['department_id']   = intval($deptRow['id']);
        $user['department']      = $deptRow['code'];
        $user['department_name'] = $deptRow['name'];

        // Auto-heal hod_login in MySQL permanently
        try {
            $pdo->prepare("UPDATE hod_login SET department_id = ?, department = ? WHERE id = ?")
                ->execute([$deptRow['id'], $deptRow['code'], $user['id']]);
        } catch (\Exception $e) {}
    }
}

$hasAvatar = !empty($user['avatar']);
unset($user['avatar']);
$user['avatar'] = $hasAvatar
    ? BASE_URL . "/get_avatar.php?id={$user['id']}&role={$role}&t=" . time()
    : null;

$token = generateJWT([
    'id'            => $user['id'],
    'username'      => $user['username'],
    'role'          => $user['role'],
    'department_id' => $user['department_id'],
    'department'    => $user['department']
]);

echo json_encode(['success' => true, 'user' => $user, 'token' => $token]);
?>
