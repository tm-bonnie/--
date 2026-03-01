<?php
/**
 * Выход: при ?admin=1 сбрасывается только сессия админки; иначе — полное завершение сессии и редирект на вход.
 */
require_once __DIR__ . '/config.php';
if (!defined('ADMIN_SESSION_KEY')) {
    define('ADMIN_SESSION_KEY', 'elegance_admin_logged');
}
session_start();

if (isset($_GET['admin'])) {
    unset($_SESSION[ADMIN_SESSION_KEY]);
    unset($_SESSION['user_id'], $_SESSION['user_login']);
    header('Location: login.php');
    exit;
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
header('Location: login.php');
exit;
