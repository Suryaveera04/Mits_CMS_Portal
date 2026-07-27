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

    // Remove associated HOD logins first (FK safety)
    $pdo->prepare("DELETE FROM hod_login WHERE department_id = ?")->execute([$id]);

    // Remove department
    $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Department not found']);
        exit;
    }

    $pdo->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Delete failed: ' . $e->getMessage()]);
}
