<?php
require_once 'config.php';
define('SKIP_JSON_HEADER', true);

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="mits_cms_full_dump_' . date('Ymd_His') . '.sql"');

$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

echo "-- MITS CMS Full Database Dump\n";
echo "-- Generated: " . date('Y-m-d H:i:s') . "\n";
echo "-- Tables: " . count($tables) . "\n\n";
echo "SET FOREIGN_KEY_CHECKS=0;\n\n";

foreach ($tables as $table) {
    // DROP + CREATE
    echo "-- --------------------------------------------------------\n";
    echo "-- Table: `$table`\n";
    echo "-- --------------------------------------------------------\n\n";

    echo "DROP TABLE IF EXISTS `$table`;\n";

    $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
    echo $create[1] . ";\n\n";

    // Data
    $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
    if (empty($rows)) {
        echo "-- (no data in $table)\n\n";
        continue;
    }

    $cols = '`' . implode('`, `', array_keys($rows[0])) . '`';
    echo "INSERT INTO `$table` ($cols) VALUES\n";

    $lines = [];
    foreach ($rows as $row) {
        $vals = array_map(function($v) use ($pdo) {
            if ($v === null) return 'NULL';
            if (is_numeric($v) && !preg_match('/^0\d/', $v)) return $v;
            return "'" . addslashes($v) . "'";
        }, array_values($row));
        $lines[] = '(' . implode(', ', $vals) . ')';
    }
    echo implode(",\n", $lines) . ";\n\n";
}

echo "SET FOREIGN_KEY_CHECKS=1;\n";
?>
