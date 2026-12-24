<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/db.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { echo json_encode(['success' => false, 'message' => 'id param required']); exit; }

try {
    try {
        $stmt = $pdo->prepare("
            SELECT p.id, p.subtype, p.department, p.student_name, p.roll_number,
                   p.company_name, p.package, p.role, p.placement_type,
                   p.year, p.offer_letter_url, p.student_photo_url,
                   p.program_title, p.training_type, p.conducted_by,
                   p.start_date, p.end_date, p.number_of_students,
                   p.description, p.certificate_url, p.status, p.created_at
            FROM placements p WHERE p.id = ?
        ");
        $stmt->execute([$id]);
    } catch (PDOException $e) {
        $stmt = $pdo->prepare("SELECT id, subtype, department, student_name, company_name, package, role, year, description FROM placements WHERE id = ?");
        $stmt->execute([$id]);
    }
    $p = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$p) { echo json_encode(['success' => false, 'message' => 'Placement not found']); exit; }

    $p['studentName']     = $p['student_name'] ?? null;
    $p['rollNumber']      = $p['roll_number'] ?? null;
    $p['companyName']     = $p['company_name'] ?? null;
    $p['placementType']   = $p['placement_type'] ?? null;
    $p['offerLetterUrl']  = $p['offer_letter_url'] ?? null;
    $p['studentPhotoUrl'] = $p['student_photo_url'] ?? null;
    $p['programTitle']    = $p['program_title'] ?? null;
    $p['trainingType']    = $p['training_type'] ?? null;
    $p['conductedBy']     = $p['conducted_by'] ?? null;
    $p['startDate']       = $p['start_date'] ?? null;
    $p['endDate']         = $p['end_date'] ?? null;
    $p['numberOfStudents']= (int)($p['number_of_students'] ?? 0);
    $p['certificateUrl']  = $p['certificate_url'] ?? null;
    $p['createdAt']       = $p['created_at'] ?? null;
    unset($p['student_name'], $p['roll_number'], $p['company_name'], $p['placement_type'],
          $p['offer_letter_url'], $p['student_photo_url'],
          $p['program_title'], $p['training_type'], $p['conducted_by'],
          $p['start_date'], $p['end_date'], $p['number_of_students'],
          $p['certificate_url'], $p['created_at']);

    echo json_encode(['success' => true, 'placement' => $p]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
