<?php
require_once '../config/config.php';

@header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Требуется авторизация']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Неверный метод запроса']);
    exit;
}

$userId = (int)($_POST['user_id'] ?? 0);
$message = trim($_POST['message'] ?? '');

if (empty($message) || $userId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Заполните все поля']);
    exit;
}

// Проверяем доступ (только сам пользователь может отправлять сообщения от своего имени)
if (!isAdmin() && $_SESSION['user_id'] != $userId) {
    echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
    exit;
}

$db = getDBConnection();

$isFromAdmin = isAdmin() ? 1 : 0;
$adminId = isAdmin() ? $_SESSION['user_id'] : null;

$stmt = $db->prepare("INSERT INTO chat_messages (user_id, admin_id, message, is_from_admin) VALUES (?, ?, ?, ?)");
if ($stmt->execute([$userId, $adminId, $message, $isFromAdmin])) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Ошибка при отправке сообщения']);
}
?>

