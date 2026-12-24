<?php
require_once 'config.php';
define('SKIP_JSON_HEADER', true);
header('Content-Type: text/html; charset=utf-8');
echo "<pre>";

// Tables that need AUTO_INCREMENT on their primary key
$tables = [
    'mous', 'events', 'news', 'patents', 'publications',
    'placements', 'projects', 'achievements', 'subjects',
    'submissions', 'trending', 'departments',
    'mou_images', 'mou_coordinators',
    'event_images', 'event_coordinators', 'event_resource_persons',
    'news_images', 'patent_images', 'placement_gallery',
    'project_images'
];

foreach ($tables as $table) {
    try {
        // Get current column definition for id
        $col = $pdo->query("SHOW COLUMNS FROM `$table` WHERE Field = 'id'")->fetch();
        if (!$col) { echo "⚠ $table: no 'id' column\n"; continue; }

        $type = $col['Type'];
        $null = $col['Null'] === 'YES' ? 'NULL' : 'NOT NULL';
        $extra = $col['Extra'];

        if (str_contains(strtolower($extra), 'auto_increment')) {
            echo "✓ $table: already AUTO_INCREMENT\n";
        } else {
            $pdo->exec("ALTER TABLE `$table` MODIFY `id` $type $null AUTO_INCREMENT");
            echo "✓ Fixed $table: added AUTO_INCREMENT\n";
        }
    } catch (Exception $e) {
        echo "✗ $table: " . $e->getMessage() . "\n";
    }
}

echo "\n✓ Done.\n";
echo "</pre>";
?>
