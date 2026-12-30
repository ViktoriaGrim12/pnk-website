<?php
// Конфигурация базы данных
define('DB_HOST', 'fdb1032.awardspace.net');
define('DB_NAME', '4714374_moreinfopnk');
define('DB_USER', '4714374_moreinfopnk');
define('DB_PASS', 'your_db_password');
define('DB_CHARSET', 'utf8mb4');

// Подключение к базе данных
function getDBConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // В продакшене лучше логировать ошибку, а не показывать её пользователю
        die("Ошибка подключения к базе данных.");
    }
}
