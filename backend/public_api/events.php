<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/db.php';

$key = strtolower(trim($_GET['dept'] ?? ''));
if (!$key) { echo json_encode(['success' => false, 'message' => 'dept param required']); exit; }

$cmsCode = cmsCodeFromKey($key, $pdo);
if (!$cmsCode) { echo json_encode(['success' => true, 'events' => []]); exit; }

$deptId = getDeptId($pdo, $cmsCode);

try {
    $where = [];
    $params = [];

    if ($deptId && $cmsCode) {
        $where[] = "(e.department_id = ? OR e.department = ? OR e.department = ?)";
        $params[] = $deptId;
        $params[] = $cmsCode;
        $params[] = $key;
    } elseif ($deptId) {
        $where[] = "e.department_id = ?";
        $params[] = $deptId;
    } elseif ($cmsCode) {
        $where[] = "(e.department = ? OR e.department = ?)";
        $params[] = $cmsCode;
        $params[] = $key;
    } else {
        echo json_encode(['success' => true, 'events' => []]);
        exit;
    }

    $where[] = "(
        e.status IN ('Approved', 'Published')
        OR e.status IS NULL
        OR (
          e.status = 'Pending'
          AND EXISTS (
            SELECT 1 FROM submissions s
            WHERE s.title = e.title
              AND s.submitted_by = e.submitted_by
              AND s.type = 'Event'
              AND s.status IN ('Approved', 'Published')
          )
        )
    )";

    $whereSQL = 'WHERE ' . implode(' AND ', $where);

    $stmt = $pdo->prepare("
        SELECT e.id, e.title, e.event_type, e.venue,
               e.from_date, e.to_date, e.description, e.department
        FROM events e
        $whereSQL
        ORDER BY e.from_date DESC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$ev) {
        // Poster — return URL path (fetched via proxy in dev, directly in prod)
        $s = $pdo->prepare("SELECT id FROM event_images WHERE event_id = ? AND image_type = 'poster' LIMIT 1");
        $s->execute([$ev['id']]);
        $imgId = $s->fetchColumn();
        $ev['poster'] = $imgId
            ? BASE_URL . "/get_content_image.php?table=event_images&id={$imgId}"
            : null;

        // Provide 'date' field for frontend compatibility
        $ev['date'] = $ev['from_date'];
        $ev['type'] = $ev['event_type'];
    }
    unset($ev);

    echo json_encode(['success' => true, 'events' => array_values($rows)]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage(), 'events' => []]);
}
