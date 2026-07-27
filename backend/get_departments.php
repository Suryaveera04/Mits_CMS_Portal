<?php
require_once 'config.php';

$stmt = $pdo->query("SELECT id, code, name, created_at FROM departments ORDER BY name ASC");
echo json_encode(['success' => true, 'departments' => $stmt->fetchAll()]);
