<?php
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/db.php';

$key = strtolower(trim($_GET['dept'] ?? ''));
if (!$key) { echo json_encode(['success' => false, 'message' => 'dept param required']); exit; }

$cmsCode = cmsCodeFromKey($key, $pdo);
if (!$cmsCode) { echo json_encode(['success' => true, 'placements' => []]); exit; }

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
        echo json_encode(['success' => true, 'placements' => []]);
        exit;
    }

    $where[] = "(p.status IN ('Published','Approved') OR p.status IS NULL OR p.status = '')";
    $whereSQL = 'WHERE ' . implode(' AND ', $where);

    $stmt = $pdo->prepare("
        SELECT p.id, p.subtype, p.student_name, p.roll_number,
               p.company_name, p.package, p.role, p.placement_type,
               p.year, p.offer_letter_url, p.student_photo_url,
               p.program_title, p.training_type, p.conducted_by,
               p.start_date, p.end_date, p.number_of_students,
               p.description, p.certificate_url, p.department
        FROM placements p
        $whereSQL
        ORDER BY p.year DESC, p.created_at DESC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$p) {
        $p['studentName']      = $p['student_name'];
        $p['rollNumber']       = $p['roll_number'];
        $p['companyName']      = $p['company_name'];
        $p['placementType']    = $p['placement_type'];
        $p['offerLetterUrl']   = $p['offer_letter_url'];
        $p['studentPhotoUrl']  = $p['student_photo_url'];
        $p['programTitle']     = $p['program_title'];
        $p['trainingType']     = $p['training_type'];
        $p['conductedBy']      = $p['conducted_by'];
        $p['startDate']        = $p['start_date'];
        $p['endDate']          = $p['end_date'];
        $p['numberOfStudents'] = (int)$p['number_of_students'];
        $p['certificateUrl']   = $p['certificate_url'];
        unset($p['student_name'], $p['roll_number'], $p['company_name'],
              $p['placement_type'], $p['offer_letter_url'], $p['student_photo_url'],
              $p['program_title'], $p['training_type'],
              $p['conducted_by'], $p['start_date'], $p['end_date'],
              $p['number_of_students'], $p['certificate_url']);
    }
    unset($p);

    echo json_encode(['success' => true, 'placements' => array_values($rows)]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage(), 'placements' => []]);
}
