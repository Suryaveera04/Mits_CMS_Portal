<?php
require_once 'config.php';
define('SKIP_JSON_HEADER', true);
header('Content-Type: text/html; charset=utf-8');
echo "<pre>";

foreach (['admin_login', 'hod_login', 'faculty_login'] as $table) {
    echo "\n=== $table ===\n";
    $cols = $pdo->query("SHOW COLUMNS FROM $table")->fetchAll(PDO::FETCH_COLUMN);
    echo "Columns: " . implode(', ', $cols) . "\n";
    $hasEmail = in_array('email', $cols);
    if ($hasEmail) {
        $rows = $pdo->query("SELECT id, username, email FROM $table LIMIT 5")->fetchAll();
        foreach ($rows as $r)
            echo "  id={$r['id']} | user={$r['username']} | email=" . ($r['email'] ?: 'NULL/EMPTY') . "\n";
    } else {
        echo "  NO email column!\n";
    }
}

echo "</pre>";
?>
