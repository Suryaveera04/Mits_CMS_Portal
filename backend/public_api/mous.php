<?php
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/db.php';

$key = strtolower(trim($_GET['dept'] ?? ''));
if (!$key) { echo json_encode(['success' => false, 'message' => 'dept param required']); exit; }

$cmsCode = cmsCodeFromKey($key, $pdo);
if (!$cmsCode) { echo json_encode(['success' => true, 'mous' => []]); exit; }

$deptId = getDeptId($pdo, $cmsCode);

try {
    $where = [];
    $params = [];

    if ($deptId && $cmsCode) {
        $where[] = "(m.department_id = ? OR m.department = ? OR m.department = ?)";
        $params[] = $deptId;
        $params[] = $cmsCode;
        $params[] = $key;
    } elseif ($deptId) {
        $where[] = "m.department_id = ?";
        $params[] = $deptId;
    } elseif ($cmsCode) {
        $where[] = "(m.department = ? OR m.department = ?)";
        $params[] = $cmsCode;
        $params[] = $key;
    } else {
        echo json_encode(['success' => true, 'mous' => []]);
        exit;
    }

    $where[] = "(
        m.approval_status IN ('Approved', 'Published')
        OR m.status IN ('Active', 'Approved', 'Published')
        OR (
          m.approval_status = 'Pending'
          AND EXISTS (
            SELECT 1 FROM submissions s
            WHERE s.title = m.title
              AND s.submitted_by = m.submitted_by
              AND s.type = 'MoU'
              AND s.status IN ('Approved', 'Published')
          )
        )
    )";

    $whereSQL = 'WHERE ' . implode(' AND ', $where);

    $stmt = $pdo->prepare("
        SELECT m.id, m.title, m.partner_org, m.org_type, m.country,
               m.mou_category, m.start_date, m.end_date, m.status,
               m.purpose, m.scope, m.collab_areas, m.department
        FROM mous m
        $whereSQL
        ORDER BY m.start_date DESC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$m) {
        $m['collabAreas']  = json_decode($m['collab_areas'] ?? '[]', true);
        unset($m['collab_areas']);
        $m['organization'] = $m['partner_org'];
        $m['year']         = $m['start_date'] ? substr($m['start_date'], 0, 4) : '';
    }
    unset($m);

    echo json_encode(['success' => true, 'mous' => array_values($rows)]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage(), 'mous' => []]);
}
