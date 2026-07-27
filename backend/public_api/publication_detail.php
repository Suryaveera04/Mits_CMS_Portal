<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/db.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { echo json_encode(['success' => false, 'message' => 'id param required']); exit; }

try {
    try {
        $stmt = $pdo->prepare("
            SELECT p.id, p.title, p.authors, p.venue, p.publisher,
                   p.doi, p.issn, p.year, p.indexing, p.citation_count,
                   p.abstract, p.external_link, p.tags, p.department, p.created_at
            FROM publications p WHERE p.id = ?
        ");
        $stmt->execute([$id]);
    } catch (PDOException $e) {
        $stmt = $pdo->prepare("SELECT id, title, authors, venue, year, doi, abstract, external_link, department FROM publications WHERE id = ?");
        $stmt->execute([$id]);
    }
    $p = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$p) { echo json_encode(['success' => false, 'message' => 'Publication not found']); exit; }

    $venue = strtolower($p['venue'] ?? '');
    $idx   = strtolower($p['indexing'] ?? '');
    $p['type']          = (str_contains($venue, 'conf') || str_contains($venue, 'proc') || str_contains($idx, 'conf'))
                          ? 'conference' : 'journal';
    $p['citationCount'] = (int)($p['citation_count'] ?? 0);
    $p['createdAt']     = $p['created_at'] ?? null;
    $tags = $p['tags'] ?? null;
    if (is_string($tags)) {
        $decoded = json_decode($tags, true);
        $p['tags'] = is_array($decoded) ? $decoded : ($tags ? explode(',', $tags) : []);
    } else {
        $p['tags'] = [];
    }
    unset($p['citation_count'], $p['created_at']);

    echo json_encode(['success' => true, 'publication' => $p]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
