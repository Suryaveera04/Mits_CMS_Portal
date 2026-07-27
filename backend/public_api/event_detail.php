<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/db.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { echo json_encode(['success' => false, 'message' => 'id param required']); exit; }

try {
    // Try full column set first; fall back to core columns if schema differs
    try {
        $stmt = $pdo->prepare("
            SELECT e.id, e.title, e.event_type, e.venue, e.department,
                   e.from_date, e.to_date, e.from_time, e.to_time,
                   e.description, e.registration_link, e.registration_deadline,
                   e.contact_name, e.contact_email, e.contact_phone,
                   e.status, e.sponsor_org, e.sponsor_amount,
                   e.collaboration_dept, e.approved_budget,
                   e.total_registered, e.total_attended,
                   e.feedback_link, e.created_at
            FROM events e WHERE e.id = ?
        ");
        $stmt->execute([$id]);
    } catch (PDOException $e) {
        // Fallback: core columns only
        $stmt = $pdo->prepare("
            SELECT id, title, event_type, venue, department,
                   from_date, to_date, description, status, created_at
            FROM events WHERE id = ?
        ");
        $stmt->execute([$id]);
    }
    $ev = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ev) { echo json_encode(['success' => false, 'message' => 'Event not found']); exit; }

    // Coordinators (graceful if table missing)
    try {
        $s = $pdo->prepare("SELECT * FROM event_coordinators WHERE event_id = ?");
        $s->execute([$id]);
        $ev['coordinators'] = $s->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $ev['coordinators'] = [];
    }

    // Resource persons (graceful if table missing)
    try {
        $s = $pdo->prepare("SELECT * FROM event_resource_persons WHERE event_id = ?");
        $s->execute([$id]);
        $ev['resourcePersons'] = $s->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $ev['resourcePersons'] = [];
    }

    // Poster
    try {
        $s = $pdo->prepare("SELECT id FROM event_images WHERE event_id = ? AND image_type = 'poster' LIMIT 1");
        $s->execute([$id]);
        $imgId = $s->fetchColumn();
        $ev['posterDataUrl'] = null;
        $ev['poster'] = $imgId
            ? BASE_URL . "/get_content_image.php?table=event_images&id={$imgId}"
            : null;
    } catch (PDOException $e) {
        $ev['poster'] = null;
        $ev['posterDataUrl'] = null;
    }

    // Gallery photos
    try {
        $s = $pdo->prepare("SELECT id FROM event_images WHERE event_id = ? AND image_type = 'geo_photo'");
        $s->execute([$id]);
        $ev['gallery'] = array_values(array_map(function($r) {
            return BASE_URL . "/get_content_image.php?table=event_images&id={$r['id']}";
        }, $s->fetchAll(PDO::FETCH_ASSOC)));
    } catch (PDOException $e) {
        $ev['gallery'] = [];
    }

    // Camel-case aliases
    $ev['eventType']           = $ev['event_type'];
    $ev['fromDate']            = $ev['from_date'];
    $ev['toDate']              = $ev['to_date'];
    $ev['fromTime']            = $ev['from_time'] ?? null;
    $ev['toTime']              = $ev['to_time'] ?? null;
    $ev['registrationLink']    = $ev['registration_link'];
    $ev['registrationDeadline']= $ev['registration_deadline'] ?? null;
    $ev['contactName']         = $ev['contact_name'] ?? null;
    $ev['contactEmail']        = $ev['contact_email'] ?? null;
    $ev['contactPhone']        = $ev['contact_phone'] ?? null;
    $ev['collaborationDept']   = $ev['collaboration_dept'] ?? null;
    $ev['approvedBudget']      = $ev['approved_budget'] ?? null;
    $ev['totalRegistered']     = $ev['total_registered'] ?? null;
    $ev['totalAttended']       = $ev['total_attended'] ?? null;
    $ev['feedbackLink']        = $ev['feedback_link'] ?? null;
    $ev['sponsorOrg']          = $ev['sponsor_org'] ?? null;
    $ev['sponsorAmount']       = $ev['sponsor_amount'] ?? null;
    $ev['createdAt']           = $ev['created_at'];

    echo json_encode(['success' => true, 'event' => $ev]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
