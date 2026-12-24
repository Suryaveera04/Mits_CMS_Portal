<?php
require_once 'config.php';
require_once 'jwt_utils.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }

$rawBody = file_get_contents('php://input');
$data = json_decode($rawBody, true);
if (!is_array($data)) $data = $_POST;

$msEmail = trim($data['email'] ?? '');
$msId    = trim($data['microsoft_id'] ?? $data['id'] ?? '');
$msName  = trim($data['name'] ?? '');
$reqRole = strtolower(trim($data['role'] ?? ''));

if (empty($msEmail) && empty($msId)) {
    echo json_encode(['success' => false, 'message' => 'Microsoft email or ID required']);
    exit;
}

// Ensure microsoft_id and microsoft_email columns exist in all login tables
$ensureCols = function($tableName) use ($pdo) {
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM `$tableName`")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('microsoft_id', $cols)) {
            $pdo->exec("ALTER TABLE `$tableName` ADD COLUMN `microsoft_id` VARCHAR(255) NULL");
        }
        if (!in_array('microsoft_email', $cols)) {
            $pdo->exec("ALTER TABLE `$tableName` ADD COLUMN `microsoft_email` VARCHAR(255) NULL");
        }
    } catch (\Throwable $t) {
        // Table or alter may vary by permission, continue safely
    }
};

$tablesToSearch = [];
if (!empty($reqRole)) {
    if ($reqRole === 'admin')   $tablesToSearch['admin']   = 'admin_login';
    if ($reqRole === 'hod')     $tablesToSearch['hod']     = 'hod_login';
}

// Fallback or full search across all roles (Admin -> HOD)
if (empty($tablesToSearch)) {
    $tablesToSearch = [
        'admin'   => 'admin_login',
        'hod'     => 'hod_login',
    ];
}

$matchedUser = null;
$matchedRole = null;
$matchedTable = null;

foreach ($tablesToSearch as $role => $tableName) {
    $ensureCols($tableName);

    // Check available columns
    $cols = $pdo->query("SHOW COLUMNS FROM `$tableName`")->fetchAll(PDO::FETCH_COLUMN);
    $hasMsId    = in_array('microsoft_id', $cols);
    $hasMsEmail = in_array('microsoft_email', $cols);
    $hasEmail   = in_array('email', $cols);

    // 1. Try matching by microsoft_id
    if ($hasMsId && !empty($msId)) {
        $stmt = $pdo->prepare("SELECT * FROM `$tableName` WHERE microsoft_id = ? LIMIT 1");
        $stmt->execute([$msId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $matchedUser = $row;
            $matchedRole = $role;
            $matchedTable = $tableName;
            break;
        }
    }

    // 2. Try matching by microsoft_email
    if ($hasMsEmail && !empty($msEmail)) {
        $stmt = $pdo->prepare("SELECT * FROM `$tableName` WHERE LOWER(microsoft_email) = LOWER(?) LIMIT 1");
        $stmt->execute([$msEmail]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $matchedUser = $row;
            $matchedRole = $role;
            $matchedTable = $tableName;
            break;
        }
    }

    // 3. Try matching by regular email
    if ($hasEmail && !empty($msEmail)) {
        $stmt = $pdo->prepare("SELECT * FROM `$tableName` WHERE LOWER(email) = LOWER(?) LIMIT 1");
        $stmt->execute([$msEmail]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $matchedUser = $row;
            $matchedRole = $role;
            $matchedTable = $tableName;
            break;
        }
    }

    // 4. Try matching username as email
    if (!empty($msEmail)) {
        $stmt = $pdo->prepare("SELECT * FROM `$tableName` WHERE LOWER(username) = LOWER(?) LIMIT 1");
        $stmt->execute([$msEmail]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $matchedUser = $row;
            $matchedRole = $role;
            $matchedTable = $tableName;
            break;
        }
    }
}

// If no user found, inform frontend to allow first-time password linking
if (!$matchedUser) {
    echo json_encode([
        'success'      => false,
        'not_linked'   => true,
        'message'      => 'No MITS CMS account is linked to this Microsoft account yet.',
        'microsoft_email' => $msEmail,
        'microsoft_id'    => $msId,
        'name'            => $msName,
    ]);
    exit;
}

// User found! Auto-update microsoft_id and microsoft_email if empty or different
try {
    $cols = $pdo->query("SHOW COLUMNS FROM `$matchedTable`")->fetchAll(PDO::FETCH_COLUMN);
    $updates = [];
    $updateParams = [];

    if (in_array('microsoft_id', $cols) && !empty($msId) && ($matchedUser['microsoft_id'] ?? '') !== $msId) {
        $updates[] = "microsoft_id = ?";
        $updateParams[] = $msId;
    }
    if (in_array('microsoft_email', $cols) && !empty($msEmail) && strtolower($matchedUser['microsoft_email'] ?? '') !== strtolower($msEmail)) {
        $updates[] = "microsoft_email = ?";
        $updateParams[] = $msEmail;
    }

    if (!empty($updates)) {
        $updateParams[] = $matchedUser['id'];
        $sql = "UPDATE `$matchedTable` SET " . implode(', ', $updates) . " WHERE id = ?";
        $pdo->prepare($sql)->execute($updateParams);
    }
} catch (\Throwable $t) {
    // Non-fatal, proceed with login
}

unset($matchedUser['password']);

$matchedUser['role'] = strtoupper($matchedRole);
$matchedUser['_id']  = $matchedUser['id'];
$matchedUser['name'] = $matchedUser['faculty_name'] ?? $matchedUser['name'] ?? $matchedUser['username'] ?? $msName;
$matchedUser['department']    = $matchedUser['department']    ?? null;
$matchedUser['department_id'] = $matchedUser['department_id'] ?? null;

$hasAvatar = !empty($matchedUser['avatar']);
unset($matchedUser['avatar']);
$matchedUser['avatar'] = $hasAvatar
    ? BASE_URL . "/get_avatar.php?id={$matchedUser['id']}&role={$matchedRole}&t=" . time()
    : null;

$token = generateJWT([
    'id'            => $matchedUser['id'],
    'username'      => $matchedUser['username'] ?? $msEmail,
    'role'          => $matchedUser['role'],
    'department_id' => $matchedUser['department_id'],
    'department'    => $matchedUser['department']
]);

echo json_encode([
    'success' => true,
    'user'    => $matchedUser,
    'token'   => $token,
    'message' => 'Signed in with Microsoft successfully'
]);
?>
