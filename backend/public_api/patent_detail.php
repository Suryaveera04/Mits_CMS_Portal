<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/db.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { echo json_encode(['success' => false, 'message' => 'id param required']); exit; }

try {
    try {
        $stmt = $pdo->prepare("
            SELECT p.patent_id AS id, p.title, p.patent_type, p.inventors,
                   p.department, p.patent_number, p.application_number,
                   p.filing_date, p.published_date, p.office,
                   p.abstract, p.external_link, p.status, p.created_at
            FROM patents p WHERE p.patent_id = ?
        ");
        $stmt->execute([$id]);
    } catch (PDOException $e) {
        $stmt = $pdo->prepare("SELECT patent_id AS id, title, patent_type, inventors, department, patent_number, filing_date, abstract, external_link FROM patents WHERE patent_id = ?");
        $stmt->execute([$id]);
    }
    $p = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$p) { echo json_encode(['success' => false, 'message' => 'Patent not found']); exit; }

    $typeMap = ['granted' => 'Granted', 'published' => 'Published', 'filed' => 'Filed'];
    $t = strtolower($p['patent_type'] ?? '');
    $p['patentStatus']     = $typeMap[$t] ?? (ucfirst($t) ?: 'Filed');
    $p['patentNumber']     = $p['patent_number'] ?? null;
    $p['applicationNumber']= $p['application_number'] ?? null;
    $p['filingDate']       = $p['filing_date'] ?? null;
    $p['publishedDate']    = $p['published_date'] ?? null;
    $p['createdAt']        = $p['created_at'] ?? null;
    $p['year']             = $p['filing_date'] ? substr($p['filing_date'], 0, 4)
                           : ($p['published_date'] ? substr($p['published_date'], 0, 4) : '');
    unset($p['patent_type'], $p['patent_number'], $p['application_number'],
          $p['filing_date'], $p['published_date'], $p['created_at']);

    echo json_encode(['success' => true, 'patent' => $p]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
