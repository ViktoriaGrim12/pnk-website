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

$name = trim($_POST['name'] ?? '');
$categoryId = (int)($_POST['category_id'] ?? 0);
$description = trim($_POST['description'] ?? '');
$price = floatval($_POST['price'] ?? 0);
$isActive = (int)($_POST['is_active'] ?? 1);

if (empty($name) || empty($description) || $price < 0 || $categoryId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Заполните все поля корректно']);
    exit;
}

$db = getDBConnection();

// Проверяем существование категории
$stmt = $db->prepare("SELECT id FROM category WHERE id = ?");
$stmt->execute([$categoryId]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Категория не найдена']);
    exit;
}

// Добавляем услугу
$stmt = $db->prepare("INSERT INTO services (name, CategoryID, description, price, is_active) VALUES (?, ?, ?, ?, ?)");

if ($stmt->execute([$name, $categoryId, $description, $price, $isActive])) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Ошибка при добавлении услуги']);
}
?>

