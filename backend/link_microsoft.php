<?php
require_once 'config.php';
require_once 'jwt_utils.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }

$rawBody = file_get_contents('php://input');
$data = json_decode($rawBody, true);
if (!is_array($data)) $data = $_POST;

$identifier = trim($data['identifier'] ?? $data['email'] ?? '');
$password   = $data['password'] ?? '';
$role       = strtolower(trim($data['role'] ?? ''));
$msEmail    = trim($data['microsoft_email'] ?? '');
$msId       = trim($data['microsoft_id'] ?? '');

if (empty($identifier) || empty($password) || empty($role)) {
    echo json_encode(['success' => false, 'message' => 'MITS ID/Email, password, and role are required for linking']);
    exit;
}

if (empty($msEmail) && empty($msId)) {
    echo json_encode(['success' => false, 'message' => 'Microsoft account details missing']);
    exit;
}

switch ($role) {
    case 'admin':   $table = 'admin_login';   break;
    case 'hod':     $table = 'hod_login';     break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid role specified']);
        exit;
}

// Ensure columns exist
try {
    $cols = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('microsoft_id', $cols)) {
        $pdo->exec("ALTER TABLE `$table` ADD COLUMN `microsoft_id` VARCHAR(255) NULL");
    }
    if (!in_array('microsoft_email', $cols)) {
        $pdo->exec("ALTER TABLE `$table` ADD COLUMN `microsoft_email` VARCHAR(255) NULL");
    }
} catch (\Throwable $t) {
    // Continue safely
}

$cols = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
$hasEmail = in_array('email', $cols);

$user = null;
if ($hasEmail) {
    $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE LOWER(email) = LOWER(?) LIMIT 1");
    $stmt->execute([$identifier]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
}
if (!$user) {
    $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE LOWER(username) = LOWER(?) LIMIT 1");
    $stmt->execute([$identifier]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$user || ($user['password'] !== $password && !password_verify($password, $user['password']))) {
    echo json_encode(['success' => false, 'message' => 'Invalid MITS credentials. Please check your username and password.']);
    exit;
}

// Update Microsoft linking fields
try {
    $updateStmt = $pdo->prepare("UPDATE `$table` SET `microsoft_id` = ?, `microsoft_email` = ? WHERE `id` = ?");
    $updateStmt->execute([$msId, $msEmail, $user['id']]);
} catch (\Throwable $t) {
    echo json_encode(['success' => false, 'message' => 'Failed to save Microsoft link: ' . $t->getMessage()]);
    exit;
}

unset($user['password']);

$user['role'] = strtoupper($role);
$user['_id']  = $user['id'];
$user['name'] = $user['faculty_name'] ?? $user['name'] ?? $user['username'];
$user['department']    = $user['department']    ?? null;
$user['department_id'] = $user['department_id'] ?? null;
$user['microsoft_email'] = $msEmail;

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

echo json_encode([
    'success' => true,
    'user'    => $user,
    'token'   => $token,
    'message' => 'Microsoft account linked successfully!'
]);
?>
