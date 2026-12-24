<?php
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/db.php';

$key = strtolower(trim($_GET['dept'] ?? ''));
if (!$key) { echo json_encode(['success' => false, 'message' => 'dept param required']); exit; }

$cmsCode = cmsCodeFromKey($key, $pdo);
if (!$cmsCode) { echo json_encode(['success' => true, 'publications' => []]); exit; }

$deptId = getDeptId($pdo, $cmsCode);

try {
    $where = [];
    $params = [];

    if ($deptId && $cmsCode) {
        $where[] = "(p.department_id = ? OR p.department = ? OR p.department = ?)";
        $params[] = $deptId;
        $params[] = $cmsCode;
        $params[] = $key;
    } elseif ($deptId) {
        $where[] = "p.department_id = ?";
        $params[] = $deptId;
    } elseif ($cmsCode) {
        $where[] = "(p.department = ? OR p.department = ?)";
        $params[] = $cmsCode;
        $params[] = $key;
    } else {
        echo json_encode(['success' => true, 'publications' => []]);
        exit;
    }

    $where[] = "(
        p.status IN ('Published','Approved')
        OR (
          p.status = 'Pending'
          AND EXISTS (
            SELECT 1 FROM submissions s
            WHERE s.title = p.title
              AND s.submitted_by = p.submitted_by
              AND s.type = 'Publication'
              AND s.status IN ('Approved', 'Published')
          )
        )
    )";

    $whereSQL = 'WHERE ' . implode(' AND ', $where);

    $stmt = $pdo->prepare("
        SELECT p.id, p.title, p.authors, p.venue, p.publisher,
               p.doi, p.issn, p.year, p.indexing,
               p.citation_count, p.abstract, p.external_link, p.department
        FROM publications p
        $whereSQL
        ORDER BY p.year DESC, p.created_at DESC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$p) {
        $venue = strtolower($p['venue'] ?? '');
        $idx   = strtolower($p['indexing'] ?? '');
        $p['type']         = (str_contains($venue, 'conf') || str_contains($venue, 'proc') || str_contains($idx, 'conf'))
                             ? 'conference' : 'journal';
        $p['citationCount'] = (int)$p['citation_count'];
        unset($p['citation_count']);
    }
    unset($p);

    echo json_encode(['success' => true, 'publications' => array_values($rows)]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage(), 'publications' => []]);
}
