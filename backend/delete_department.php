<?php
require_once 'config.php';
require_once 'auth_middleware.php';

$auth = requireRole(['ADMIN']);

$data = json_decode(file_get_contents('php://input'), true);
$id   = (int)($data['id'] ?? 0);

if (!$id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Department id required']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Fetch department details first
    $stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ?");
    $stmt->execute([$id]);
    $dept = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$dept) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Department not found']);
        exit;
    }

    $deptName = $dept['name'] ?? '';
    $deptCode = $dept['code'] ?? '';

    // 2. Remove associated HOD logins (match by department_id, name, or code)
    $pdo->prepare("DELETE FROM hod_login WHERE department_id = ? OR department = ? OR department = ?")
        ->execute([$id, $deptName, $deptCode]);

    // 3. Clear/nullify department_id in tables that reference departments to avoid FK constraint violations
    $contentTables = ['events', 'mous', 'news', 'trending', 'achievements', 'patents', 'publications', 'placements', 'projects', 'subjects', 'faculty_login', 'submissions'];
    foreach ($contentTables as $table) {
        try {
            $pdo->prepare("UPDATE `$table` SET department_id = NULL WHERE department_id = ?")->execute([$id]);
        } catch (Exception $e) {
            // Ignore if table or column doesn't exist
        }
    }

    // 4. Remove department
    $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
    $stmt->execute([$id]);

    $pdo->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Delete failed: ' . $e->getMessage()]);
}
