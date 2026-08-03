<?php
require_once 'config.php';
define('SKIP_JSON_HEADER', true);
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html><html><body><pre><?php

// 1. Fix departments.hod_email nullable
try {
    $pdo->exec("ALTER TABLE departments MODIFY COLUMN hod_email VARCHAR(255) NULL DEFAULT NULL");
    echo "✓ departments.hod_email is now nullable\n";
} catch (Exception $e) {
    echo "ℹ hod_email fix skipped: " . $e->getMessage() . "\n";
}

// 2. Reset ALL bcrypt-hashed HOD passwords to plain text Mits@123
$hods = $pdo->query("SELECT id, username, password FROM hod_login")->fetchAll();
$fixed = 0;
foreach ($hods as $h) {
    if (str_starts_with($h['password'], '$2y$')) {
        $pdo->prepare("UPDATE hod_login SET password = 'Mits@123' WHERE id = ?")
            ->execute([$h['id']]);
        echo "✓ Reset id={$h['id']} username={$h['username']} → plain: Mits@123\n";
        $fixed++;
    }
}
if ($fixed === 0) echo "ℹ No bcrypt passwords found\n";

// 3. Show all HOD accounts + password type
echo "\n--- hod_login state ---\n";
$rows = $pdo->query("SELECT id, username, department, department_id, LEFT(password,10) as pw FROM hod_login")->fetchAll();
foreach ($rows as $r) {
    $type = str_starts_with($r['pw'], '$2y$') ? 'BCRYPT' : 'PLAIN';
    echo "id={$r['id']} | user={$r['username']} | dept={$r['department']} | dept_id={$r['department_id']} | pw=$type\n";
}

// 4. Test login logic for a known HOD
echo "\n--- Login simulation: csehod / Mits@123 ---\n";
$stmt = $pdo->prepare("SELECT * FROM hod_login WHERE username = ?");
$stmt->execute(['csehod']);
$user = $stmt->fetch();
if (!$user) {
    echo "✗ csehod not found\n";
} else {
    $plain  = ($user['password'] === 'Mits@123');
    $bcrypt = password_verify('Mits@123', $user['password']);
    echo "Plain match: " . ($plain ? 'YES' : 'NO') . "\n";
    echo "Bcrypt match: " . ($bcrypt ? 'YES' : 'NO') . "\n";
    echo ($plain || $bcrypt) ? "✓ LOGIN WOULD SUCCEED\n" : "✗ LOGIN WOULD FAIL\n";
}

// 5. Check admin_login
echo "\n--- admin_login state ---\n";
$admins = $pdo->query("SELECT id, username, LEFT(password,10) as pw FROM admin_login")->fetchAll();
foreach ($admins as $a) {
    $type = str_starts_with($a['pw'], '$2y$') ? 'BCRYPT' : 'PLAIN';
    echo "id={$a['id']} | user={$a['username']} | pw=$type\n";
}

// 6. Check faculty_login
echo "\n--- faculty_login (first 5) ---\n";
$facs = $pdo->query("SELECT id, username, LEFT(password,10) as pw FROM faculty_login LIMIT 5")->fetchAll();
foreach ($facs as $f) {
    $type = str_starts_with($f['pw'], '$2y$') ? 'BCRYPT' : 'PLAIN';
    echo "id={$f['id']} | user={$f['username']} | pw=$type\n";
}

echo "\n✓ Done.\n";
?></pre></body></html>
