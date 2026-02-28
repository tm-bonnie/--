<?php
/**
 * Диагностика подключения к MySQL и автосоздание БД/таблицы.
 * Откройте в браузере: http://ваш-сайт/install.php
 * После успешной настройки этот файл можно удалить.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Проверка БД</title></head><body><pre>';

require_once __DIR__ . '/config.php';

$options = DB_OPTIONS;
$user = DB_USER;
$pass = DB_PASS;
$dbName = DB_NAME;
$lastError = '';

foreach ($options as $opt) {
    $host = $opt['host'];
    $port = (int) $opt['port'];
    echo "Проверка {$host}:{$port} ... ";
    try {
        $c = @new mysqli($host, $user, $pass, '', $port);
    } catch (Throwable $e) {
        $lastError = $e->getMessage();
        echo "ошибка: {$lastError}\n";
        continue;
    }
    if ($c->connect_error) {
        $lastError = $c->connect_error;
        echo "ошибка: {$c->connect_error}\n";
        continue;
    }
    echo "подключение к серверу OK.\n";
    $c->set_charset(DB_CHARSET);
    $c->query("CREATE DATABASE IF NOT EXISTS `" . $c->real_escape_string($dbName) . "` DEFAULT CHARACTER SET " . DB_CHARSET);
    $c->select_db($dbName);
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        login VARCHAR(100) NOT NULL UNIQUE,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_login (login),
        INDEX idx_email (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . DB_CHARSET . " COLLATE=" . DB_CHARSET . "_unicode_ci";
    $c->query($sql);
    $c->close();
    echo "\nВсё готово. База «{$dbName}» и таблица users созданы.\n";
    echo "Перейдите на <a href='index.php'>главную</a>.\n";
    echo '</pre></body></html>';
    exit;
}

echo "\nИтог: ни один вариант не подошёл. Последняя ошибка: " . $lastError . "\n";
echo "\nЧто проверить:\n";
echo "1. В OSPanel нажмите «Запустить» и убедитесь, что модуль MySQL зелёный.\n";
echo "2. В настройках MySQL (Конфигурация → MySQL) посмотрите порт (часто 3306 или 3307).\n";
echo "3. Если порт другой — добавьте его в config.php в массив DB_OPTIONS.\n";
echo '</pre></body></html>';
