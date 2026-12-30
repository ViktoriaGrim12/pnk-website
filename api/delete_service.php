<?php
require_once '../config/config.php';

@header('Content-Type: application/json');

if (!isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Неверный метод запроса']);
    exit;
}

$serviceId = (int)($_POST['id'] ?? 0);

if ($serviceId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Неверный ID услуги']);
    exit;
}

$db = getDBConnection();

// Проверяем существование услуги
$stmt = $db->prepare("SELECT id FROM services WHERE id = ?");
$stmt->execute([$serviceId]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Услуга не найдена']);
    exit;
}

// Проверяем, есть ли запросы по этой услуге
$stmt = $db->prepare("SELECT COUNT(*) as count FROM info_requests WHERE service_id = ?");
$stmt->execute([$serviceId]);
$requestsCount = $stmt->fetch()['count'];

if ($requestsCount > 0) {
    // Если есть запросы, не удаляем, а деактивируем
    $stmt = $db->prepare("UPDATE services SET is_active = 0 WHERE id = ?");
    if ($stmt->execute([$serviceId])) {
        echo json_encode(['success' => true, 'message' => 'Услуга деактивирована (есть связанные запросы)']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ошибка при деактивации услуги']);
    }
} else {
    // Если запросов нет, удаляем услугу
    $stmt = $db->prepare("DELETE FROM services WHERE id = ?");
    if ($stmt->execute([$serviceId])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ошибка при удалении услуги']);
    }
}
?>

