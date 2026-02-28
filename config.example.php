<?php

/**
 * Пример конфигурации. Скопируйте в config.php и заполните своими значениями.
 * config.php добавлен в .gitignore и не попадает в репозиторий.
 */

define('DB_NAME', 'elegance');
define('DB_CHARSET', 'utf8mb4');

define('DB_OPTIONS', [
    ['host' => '127.0.0.1', 'port' => 3306],
]);
define('DB_USER', 'root');
define('DB_PASS', '');

define('SITE_NAME', 'Elegance');
define('ADMIN_LOGIN', 'admin');
define('ADMIN_PASSWORD_HASH', password_hash('your_password', PASSWORD_DEFAULT));
define('ADMIN_SESSION_KEY', 'elegance_admin_logged');
define('CSRF_SECRET', 'elegance_csrf_secret_change_in_production_' . __DIR__);

define('DEBUG', false);
define('DISPLAY_ERRORS', false);

define('PRODUCTS_PER_PAGE', 12);
define('VAT_RATE', 20);
define('YANDEX_MAPS_API_KEY', '');

if (!defined('BASE_URL')) {
    $baseDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php');
    define('BASE_URL', ($baseDir === '/' || $baseDir === '\\' || $baseDir === '.') ? '' : rtrim($baseDir, '/') . '/');
}
