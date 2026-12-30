<?php
require_once '../config/config.php';

@header('Content-Type: application/json');

if (!isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
    exit;
}

$serviceId = (int)($_GET['id'] ?? 0);

if ($serviceId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Неверный ID услуги']);
    exit;
}

$db = getDBConnection();
$stmt = $db->prepare("SELECT * FROM services WHERE id = ?");
$stmt->execute([$serviceId]);
$service = $stmt->fetch();

if ($service) {
    echo json_encode(['success' => true, 'service' => $service]);
} else {
    echo json_encode(['success' => false, 'message' => 'Услуга не найдена']);
}
?>

