<?php
require_once 'config.php';
define('SKIP_JSON_HEADER', true);
header('Content-Type: text/html; charset=utf-8');

$rawBody = file_get_contents('php://input');
$data    = json_decode($rawBody, true);
if (!is_array($data)) $data = $_POST;

$username = trim($data['username'] ?? '');
$password = $data['password'] ?? '';
$role     = strtolower($data['role'] ?? '');

echo "<pre>";
echo "Method: " . $_SERVER['REQUEST_METHOD'] . "\n";
echo "Raw body: " . htmlspecialchars($rawBody) . "\n\n";
echo "Parsed username: '" . htmlspecialchars($username) . "'\n";
echo "Parsed password: '" . htmlspecialchars($password) . "'\n";
echo "Parsed role:     '" . htmlspecialchars($role) . "'\n\n";

if ($username && $password && $role) {
    $tables = ['hod' => 'hod_login', 'admin' => 'admin_login', 'faculty' => 'faculty_login'];
    $table  = $tables[$role] ?? null;
    if ($table) {
        $stmt = $pdo->prepare("SELECT id, username, password FROM $table WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if (!$user) {
            echo "DB result: NO USER FOUND for username='$username' in $table\n";
            echo "\nAll usernames in $table:\n";
            foreach ($pdo->query("SELECT username FROM $table")->fetchAll() as $r)
                echo "  '{$r['username']}'\n";
        } else {
            $plain  = ($user['password'] === $password);
            $bcrypt = password_verify($password, $user['password']);
            echo "DB result: FOUND id={$user['id']}\n";
            echo "Plain match:  " . ($plain  ? 'YES' : 'NO') . "\n";
            echo "Bcrypt match: " . ($bcrypt ? 'YES' : 'NO') . "\n";
            echo ($plain || $bcrypt) ? "→ LOGIN WOULD SUCCEED\n" : "→ LOGIN WOULD FAIL\n";
        }
    } else {
        echo "Invalid role: '$role'\n";
    }
} else {
    echo "Missing fields — send POST with username, password, role\n";
    echo "\nOr visit: debug_login2.php?u=csehod&p=Mits@123&r=hod\n";
    // Also support GET for quick browser test
    $u = $_GET['u'] ?? ''; $p = $_GET['p'] ?? ''; $r = $_GET['r'] ?? '';
    if ($u && $p && $r) {
        header('Location: debug_login2.php');
        // re-run with GET params as POST simulation
        $data = ['username'=>$u,'password'=>$p,'role'=>$r];
        $username=$u; $password=$p; $role=$r;
        echo "\nGET test: u=$u p=$p r=$r\n";
        $tables = ['hod'=>'hod_login','admin'=>'admin_login','faculty'=>'faculty_login'];
        $table  = $tables[$role] ?? null;
        if ($table) {
            $stmt = $pdo->prepare("SELECT id, username, password FROM $table WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            if (!$user) {
                echo "NO USER FOUND\n";
            } else {
                $plain  = ($user['password'] === $password);
                $bcrypt = password_verify($password, $user['password']);
                echo "FOUND id={$user['id']} | plain=" . ($plain?'YES':'NO') . " | bcrypt=" . ($bcrypt?'YES':'NO') . "\n";
                echo ($plain||$bcrypt) ? "→ LOGIN WOULD SUCCEED\n" : "→ LOGIN WOULD FAIL\n";
            }
        }
    }
}
echo "</pre>";
?>
