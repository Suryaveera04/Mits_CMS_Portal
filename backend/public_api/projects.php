<?php
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/db.php';

$key = strtolower(trim($_GET['dept'] ?? ''));
if (!$key) { echo json_encode(['success' => false, 'message' => 'dept param required']); exit; }

$cmsCode = cmsCodeFromKey($key, $pdo);
if (!$cmsCode) { echo json_encode(['success' => true, 'projects' => []]); exit; }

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
        echo json_encode(['success' => true, 'projects' => []]);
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
              AND s.type = 'Project'
              AND s.status IN ('Approved', 'Published')
          )
        )
    )";

    $whereSQL = 'WHERE ' . implode(' AND ', $where);

    $stmt = $pdo->prepare("
        SELECT p.id, p.title, p.academic_year, p.team, p.guide,
               p.stack, p.github, p.demo, p.abstract, p.department
        FROM projects p
        $whereSQL
        ORDER BY p.academic_year DESC, p.created_at DESC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$p) {
        $p['students']     = $p['team'];
        $p['description']  = $p['abstract'];
        $p['academicYear'] = $p['academic_year'];
        unset($p['team'], $p['abstract'], $p['academic_year']);
    }
    unset($p);

    echo json_encode(['success' => true, 'projects' => array_values($rows)]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage(), 'projects' => []]);
}
