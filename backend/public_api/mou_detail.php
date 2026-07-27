<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/db.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { echo json_encode(['success' => false, 'message' => 'id param required']); exit; }

try {
    try {
        $stmt = $pdo->prepare("
            SELECT m.id, m.title, m.partner_org, m.org_type, m.country,
                   m.mou_category, m.start_date, m.end_date, m.duration,
                   m.status, m.renewal_option, m.purpose, m.scope,
                   m.objectives, m.collab_areas, m.student_benefits,
                   m.faculty_benefits, m.expected_outcomes,
                   m.activities_conducted, m.students_benefited,
                   m.internships_provided, m.joint_events,
                   m.approval_status, m.department
            FROM mous m WHERE m.id = ?
        ");
        $stmt->execute([$id]);
    } catch (PDOException $e) {
        $stmt = $pdo->prepare("SELECT id, title, partner_org, country, purpose, status, department, start_date, end_date FROM mous WHERE id = ?");
        $stmt->execute([$id]);
    }
    $m = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$m) { echo json_encode(['success' => false, 'message' => 'MoU not found']); exit; }

    // Coordinators
    try {
        $s = $pdo->prepare("SELECT * FROM mou_coordinators WHERE mou_id = ?");
        $s->execute([$id]);
        $m['coordinators'] = $s->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { $m['coordinators'] = []; }

    // Signing images as URLs
    try {
        $s = $pdo->prepare("SELECT id FROM mou_images WHERE mou_id = ?");
        $s->execute([$id]);
        $m['signingImages'] = array_map(function($r) {
            return BASE_URL . "/get_content_image.php?table=mou_images&id={$r['id']}";
        }, $s->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) { $m['signingImages'] = []; }

    // Normalize
    $m['collabAreas']          = json_decode($m['collab_areas'] ?? '[]', true) ?: [];
    $m['organization']         = $m['partner_org'] ?? '';
    $m['orgType']              = $m['org_type'] ?? null;
    $m['mouCategory']          = $m['mou_category'] ?? null;
    $m['startDate']            = $m['start_date'] ?? null;
    $m['endDate']              = $m['end_date'] ?? null;
    $m['renewalOption']        = $m['renewal_option'] ?? null;
    $m['studentBenefits']      = $m['student_benefits'] ?? null;
    $m['facultyBenefits']      = $m['faculty_benefits'] ?? null;
    $m['expectedOutcomes']     = $m['expected_outcomes'] ?? null;
    $m['activitiesConducted']  = intval($m['activities_conducted'] ?? 0);
    $m['studentsBenefited']    = intval($m['students_benefited'] ?? 0);
    $m['internshipsProvided']  = intval($m['internships_provided'] ?? 0);
    $m['jointEvents']          = intval($m['joint_events'] ?? 0);
    $m['year']                 = $m['start_date'] ? substr($m['start_date'], 0, 4) : '';
    unset($m['collab_areas'], $m['partner_org'], $m['org_type'], $m['mou_category'],
          $m['start_date'], $m['end_date'], $m['renewal_option'], $m['student_benefits'],
          $m['faculty_benefits'], $m['expected_outcomes'], $m['activities_conducted'],
          $m['students_benefited'], $m['internships_provided'], $m['joint_events']);

    echo json_encode(['success' => true, 'mou' => $m]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
