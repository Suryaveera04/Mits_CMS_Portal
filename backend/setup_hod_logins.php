<?php
// backend/setup_hod_logins.php
// Creates or updates the 5 HOD logins specified by administrator
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

$accounts = [
    [
        'dept_id'    => 13,
        'dept_code'  => 'BSH',
        'dept_name'  => 'Basic Sciences & Humanities',
        'name'       => 'Humanities HoD',
        'username'   => 'humanitieshod',
        'email'      => 'humanitieshod@mits.ac.in',
        'password'   => 'Surya@123',
    ],
    [
        'dept_id'    => 14,
        'dept_code'  => 'PHYSICS',
        'dept_name'  => 'Physics',
        'name'       => 'HoD-Physics Department',
        'username'   => 'physicshod',
        'email'      => 'physicshod@mits.ac.in',
        'password'   => 'Surya@123',
    ],
    [
        'dept_id'    => 15,
        'dept_code'  => 'MATHS',
        'dept_name'  => 'Mathematics',
        'name'       => 'HoD-Mathematics Department',
        'username'   => 'mathshod',
        'email'      => 'mathshod@mits.ac.in',
        'password'   => 'Surya@123',
    ],
    [
        'dept_id'    => 16,
        'dept_code'  => 'CHEMISTRY',
        'dept_name'  => 'Chemistry',
        'name'       => 'HoD-Chemistry Department',
        'username'   => 'chemistryhod',
        'email'      => 'chemistryhod@mits.ac.in',
        'password'   => 'Surya@123',
    ],
    [
        'dept_id'    => 6,
        'dept_code'  => 'CST',
        'dept_name'  => 'Computer Science & Technology',
        'name'       => 'HoD-Computer Science & Technology',
        'username'   => 'csthod',
        'email'      => 'csthod@mits.ac.in',
        'password'   => 'Surya@123',
    ],
];

try {
    // 1. Detect actual columns in hod_login
    $hodCols = $pdo->query("SHOW COLUMNS FROM hod_login")->fetchAll(PDO::FETCH_COLUMN);
    $hasName        = in_array('name',          $hodCols);
    $hasFacultyName = in_array('faculty_name',  $hodCols);
    $hasEmail       = in_array('email',         $hodCols);
    $hasDeptId      = in_array('department_id', $hodCols);
    $hasRole        = in_array('role',          $hodCols);

    // If department_id or email column is missing in hod_login, add them
    if (!$hasEmail) {
        $pdo->exec("ALTER TABLE `hod_login` ADD COLUMN `email` VARCHAR(255) NULL");
        $hasEmail = true;
    }
    if (!$hasDeptId) {
        $pdo->exec("ALTER TABLE `hod_login` ADD COLUMN `department_id` INT UNSIGNED NULL");
        $hasDeptId = true;
    }

    $results = [];

    foreach ($accounts as $acc) {
        // Step A: Ensure department exists in departments table
        $stmt = $pdo->prepare("SELECT id FROM departments WHERE id = ?");
        $stmt->execute([$acc['dept_id']]);
        $existingDept = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingDept) {
            $pdo->prepare("UPDATE departments SET code = ?, name = ? WHERE id = ?")
                ->execute([$acc['dept_code'], $acc['dept_name'], $acc['dept_id']]);
        } else {
            // Also check by code
            $stmt = $pdo->prepare("SELECT id FROM departments WHERE code = ?");
            $stmt->execute([$acc['dept_code']]);
            $byCode = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($byCode) {
                $acc['dept_id'] = (int)$byCode['id'];
                $pdo->prepare("UPDATE departments SET name = ? WHERE id = ?")
                    ->execute([$acc['dept_name'], $acc['dept_id']]);
            } else {
                $pdo->prepare("INSERT INTO departments (id, code, name) VALUES (?, ?, ?)")
                    ->execute([$acc['dept_id'], $acc['dept_code'], $acc['dept_name']]);
            }
        }

        // Step B: Find existing HOD in hod_login
        // Match by department_id, email, username, or department name/code
        $findStmt = $pdo->prepare("
            SELECT id FROM hod_login 
            WHERE department_id = ? 
               OR email = ? 
               OR username = ? 
               OR department = ? 
               OR department = ?
            LIMIT 1
        ");
        $findStmt->execute([
            $acc['dept_id'],
            $acc['email'],
            $acc['username'],
            $acc['dept_name'],
            $acc['dept_code']
        ]);
        $existingHod = $findStmt->fetch(PDO::FETCH_ASSOC);

        if ($existingHod) {
            $hodId = $existingHod['id'];
            $updates = [
                'username = ?',
                'password = ?',
                'department = ?',
                'department_id = ?',
                'email = ?',
            ];
            $params = [
                $acc['username'],
                $acc['password'],
                $acc['dept_name'],
                $acc['dept_id'],
                $acc['email'],
            ];

            if ($hasFacultyName) {
                $updates[] = 'faculty_name = ?';
                $params[]  = $acc['name'];
            }
            if ($hasName) {
                $updates[] = 'name = ?';
                $params[]  = $acc['name'];
            }
            if ($hasRole) {
                $updates[] = 'role = ?';
                $params[]  = 'HOD';
            }

            $params[] = $hodId;
            $sql = "UPDATE hod_login SET " . implode(', ', $updates) . " WHERE id = ?";
            $pdo->prepare($sql)->execute($params);

            $results[] = [
                'action'        => 'updated',
                'id'            => $hodId,
                'username'      => $acc['username'],
                'email'         => $acc['email'],
                'department'    => $acc['dept_name'],
                'department_id' => $acc['dept_id'],
            ];
        } else {
            // Insert new HOD
            $cols = ['username', 'password', 'department', 'department_id', 'email'];
            $vals = [$acc['username'], $acc['password'], $acc['dept_name'], $acc['dept_id'], $acc['email']];

            if ($hasFacultyName) {
                $cols[] = 'faculty_name';
                $vals[] = $acc['name'];
            }
            if ($hasName) {
                $cols[] = 'name';
                $vals[] = $acc['name'];
            }
            if ($hasRole) {
                $cols[] = 'role';
                $vals[] = 'HOD';
            }

            $phs = implode(', ', array_fill(0, count($cols), '?'));
            $sql = "INSERT INTO hod_login (" . implode(', ', $cols) . ") VALUES ($phs)";
            $pdo->prepare($sql)->execute($vals);
            $newId = $pdo->lastInsertId();

            $results[] = [
                'action'        => 'created',
                'id'            => $newId,
                'username'      => $acc['username'],
                'email'         => $acc['email'],
                'department'    => $acc['dept_name'],
                'department_id' => $acc['dept_id'],
            ];
        }
    }

    echo json_encode([
        'success'  => true,
        'message'  => 'All 5 HOD logins processed successfully',
        'accounts' => $results,
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error setting up HOD logins: ' . $e->getMessage()
    ]);
}
