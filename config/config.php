<?php
// Общая конфигурация сайта
session_start();

// Настройки сайта
define('SITE_NAME', 'ООО ПНК');
define('SITE_EMAIL', 'info@it-pnk.ru');
define('SITE_PHONE_SALES', '+7 (351) 729-81-89');
define('SITE_PHONE_SUPPORT', '+7 (351) 220-81-19');
define('SITE_ADDRESS', 'г. Челябинск, ул. Либкнехта, д. 2, офис 523');
define('SITE_VK', 'https://vk.com/pnk74');
define('SITE_TELEGRAM', 'https://t.me/pnk74_bot');

// Подключение к БД
require_once __DIR__ . '/database.php';

// Функция проверки авторизации
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Функция проверки админ прав
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Функция получения пользователя
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $db = getDBConnection();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Защита от XSS
function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}