<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/db.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { echo json_encode(['success' => false, 'message' => 'id param required']); exit; }

try {
    try {
        $stmt = $pdo->prepare("
            SELECT a.id, a.title, a.achievement_type, a.name, a.department,
                   a.date, a.short_description, a.external_link, a.status, a.created_at
            FROM achievements a WHERE a.id = ?
        ");
        $stmt->execute([$id]);
    } catch (PDOException $e) {
        $stmt = $pdo->prepare("SELECT id, title, achievement_type, name, department, date, short_description, external_link FROM achievements WHERE id = ?");
        $stmt->execute([$id]);
    }
    $a = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$a) { echo json_encode(['success' => false, 'message' => 'Achievement not found']); exit; }

    $typeRaw      = strtolower($a['achievement_type'] ?? '');
    $a['type']        = str_contains($typeRaw, 'student') ? 'student' : 'faculty';
    $a['description'] = $a['short_description'] ?? null;
    $a['createdAt']   = $a['created_at'] ?? null;
    unset($a['short_description'], $a['created_at']);

    echo json_encode(['success' => true, 'achievement' => $a]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
