<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/db.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { echo json_encode(['success' => false, 'message' => 'id param required']); exit; }

try {
    try {
        $stmt = $pdo->prepare("
            SELECT p.id, p.title, p.department, p.academic_year,
                   p.team, p.guide, p.stack, p.github, p.demo,
                   p.abstract, p.status, p.created_at
            FROM projects p WHERE p.id = ?
        ");
        $stmt->execute([$id]);
    } catch (PDOException $e) {
        $stmt = $pdo->prepare("SELECT id, title, department, academic_year, team, guide, stack, github, demo, abstract FROM projects WHERE id = ?");
        $stmt->execute([$id]);
    }
    $p = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$p) { echo json_encode(['success' => false, 'message' => 'Project not found']); exit; }

    $p['students']     = $p['team'] ?? null;
    $p['description']  = $p['abstract'] ?? null;
    $p['academicYear'] = $p['academic_year'] ?? null;
    $p['createdAt']    = $p['created_at'] ?? null;
    // Stack as array
    if ($p['stack']) {
        $p['stackList'] = array_map('trim', explode(',', $p['stack']));
    } else {
        $p['stackList'] = [];
    }
    unset($p['team'], $p['abstract'], $p['academic_year'], $p['created_at']);

    echo json_encode(['success' => true, 'project' => $p]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
