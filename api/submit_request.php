<?php
require_once '../config/config.php';

@header('Content-Type: application/json');

if (!isLoggedIn() || isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Неверный метод запроса']);
    exit;
}

$userId = $_SESSION['user_id'];
$serviceId = (int)($_POST['service_id'] ?? 0);
$message = trim($_POST['message'] ?? '');

if (empty($message) || $serviceId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Заполните все поля']);
    exit;
}

$db = getDBConnection();

// Получаем email пользователя из БД
$stmt = $db->prepare("SELECT email FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Пользователь не найден']);
    exit;
}

// Проверяем существование услуги
$stmt = $db->prepare("SELECT id FROM services WHERE id = ?");
$stmt->execute([$serviceId]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Услуга не найдена']);
    exit;
}

// Сохраняем запрос (email пользователя будет получен из таблицы users)
$stmt = $db->prepare("INSERT INTO info_requests (user_id, service_id, user_message) VALUES (?, ?, ?)");
if ($stmt->execute([$userId, $serviceId, $message])) {
    echo json_encode(['success' => true, 'message' => 'Запрос успешно отправлен']);
} else {
    echo json_encode(['success' => false, 'message' => 'Ошибка при сохранении запроса']);
}
?>

