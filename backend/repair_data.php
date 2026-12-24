<?php
/**
 * Database Auto-Repair Script
 * Ensures departments table exists, has all standard departments (including MCA, MBA),
 * and repairs any orphan or unlinked records across all content tables.
 */

if (!isset($pdo) || !($pdo instanceof PDO)) {
    if (file_exists(__DIR__ . '/config.php')) {
        require_once __DIR__ . '/config.php';
    }
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    return;
}

try {
    // 1. Ensure departments table exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `departments` (
            `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `code`       VARCHAR(20)  NOT NULL,
            `name`       VARCHAR(255) NOT NULL,
            `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_dept_code` (`code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // 2. Ensure all standard departments are seeded
    $seedDepts = [
        ['AIML',  'Computer Science & Engineering (AIML)'],
        ['AI',    'Computer Science & Engineering (AI)'],
        ['CSE',   'Computer Science & Engineering'],
        ['DS',    'Computer Science & Engineering (Data Science)'],
        ['CS',    'Computer Science & Engineering (Cyber Security)'],
        ['CIVIL', 'Civil Engineering'],
        ['EEE',   'Electrical & Electronics Engineering'],
        ['ECE',   'Electronics & Communication Engineering'],
        ['MECH',  'Mechanical Engineering'],
        ['MCA',   'Master of Computer Applications'],
        ['MBA',   'Master of Business Administration'],
        ['BSH',   'Basic Sciences & Humanities'],
        ['CST',   'Computer Science & Technology'],
    ];

    $seedStmt = $pdo->prepare("INSERT IGNORE INTO `departments` (`code`, `name`) VALUES (?, ?)");
    foreach ($seedDepts as $d) {
        $seedStmt->execute([$d[0], $d[1]]);
    }

    // 3. Repair hod_login columns and department associations
    $hodCols = $pdo->query("SHOW COLUMNS FROM `hod_login`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('department_id', $hodCols)) {
        @$pdo->exec("ALTER TABLE `hod_login` ADD COLUMN `department_id` INT UNSIGNED NULL");
    }
    if (!in_array('email', $hodCols)) {
        @$pdo->exec("ALTER TABLE `hod_login` ADD COLUMN `email` VARCHAR(255) NULL");
    }

    // Update hod_login rows where department_id is missing or department is name
    $pdo->exec("
        UPDATE `hod_login` h
        JOIN `departments` d ON (
            h.department = d.code
            OR h.department = d.name
            OR LOWER(h.department) = LOWER(d.code)
            OR LOWER(h.department) = LOWER(d.name)
        )
        SET h.department_id = d.id,
            h.department = d.code
        WHERE h.department_id IS NULL OR h.department_id = 0 OR h.department != d.code
    ");

    // 4. Repair content tables: backfill department_id from department, and vice versa
    $contentTables = [
        'events', 'mous', 'news', 'achievements', 'patents',
        'placements', 'projects', 'publications', 'subjects', 'trending', 'submissions'
    ];

    foreach ($contentTables as $tbl) {
        // Check if table exists
        $tblCheck = $pdo->prepare("SHOW TABLES LIKE ?");
        $tblCheck->execute([$tbl]);
        if (!$tblCheck->fetchColumn()) continue;

        $cols = $pdo->query("SHOW COLUMNS FROM `$tbl`")->fetchAll(PDO::FETCH_COLUMN);
        $hasDept   = in_array('department', $cols);
        $hasDeptId = in_array('department_id', $cols);

        if ($hasDept && $hasDeptId) {
            // Update department_id where missing
            $pdo->exec("
                UPDATE `$tbl` t
                JOIN `departments` d ON (
                    t.department = d.code
                    OR t.department = d.name
                    OR LOWER(t.department) = LOWER(d.code)
                    OR LOWER(t.department) = LOWER(d.name)
                )
                SET t.department_id = d.id,
                    t.department = d.code
                WHERE t.department_id IS NULL OR t.department_id = 0
            ");

            // Update department code where missing
            $pdo->exec("
                UPDATE `$tbl` t
                JOIN `departments` d ON t.department_id = d.id
                SET t.department = d.code
                WHERE t.department IS NULL OR t.department = ''
            ");
        }
    }

} catch (\Exception $e) {
    // Suppress unhandled exceptions during background bootstrap
}

