<?php
require_once '../config/config.php';

@header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Требуется авторизация']);
    exit;
}

$userId = (int)($_GET['user_id'] ?? 0);

if ($userId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Неверный ID пользователя']);
    exit;
}

// Проверяем доступ (только сам пользователь или админ)
if (!isAdmin() && $_SESSION['user_id'] != $userId) {
    echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
    exit;
}

$db = getDBConnection();

// Получаем сообщения
if (isAdmin()) {
    $stmt = $db->prepare("
        SELECT cm.*, u.email as user_email, u.first_name, u.last_name
        FROM chat_messages cm
        LEFT JOIN users u ON cm.user_id = u.id
        WHERE cm.user_id = ?
        ORDER BY cm.created_at ASC
    ");
    $stmt->execute([$userId]);
} else {
    $stmt = $db->prepare("
        SELECT * FROM chat_messages
        WHERE user_id = ?
        ORDER BY created_at ASC
    ");
    $stmt->execute([$userId]);
}

$messages = $stmt->fetchAll();

$html = '';
$messageIds = [];
foreach ($messages as $msg) {
    $messageClass = $msg['is_from_admin'] ? 'admin' : 'user';
    $senderName = $msg['is_from_admin'] ? 'Администратор' : ($msg['first_name'] ?? 'Вы');
    
    $html .= '<div class="message ' . $messageClass . '" data-message-id="' . $msg['id'] . '">';
    $html .= '<strong>' . escape($senderName) . ':</strong><br>';
    $html .= escape($msg['message']);
    $html .= '<small class="d-block mt-2">' . date('d.m.Y H:i', strtotime($msg['created_at'])) . '</small>';
    $html .= '</div>';
    
    $messageIds[] = $msg['id'];
}

echo json_encode(['success' => true, 'messages' => $html, 'message_ids' => $messageIds]);
?>

