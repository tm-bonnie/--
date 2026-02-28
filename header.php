<?php
/**
 * Общий шапка страницы: подключение конфига, мета-теги, логотип, навигация (контакты, профиль, корзина, избранное).
 * Ожидает: $pageTitle, $metaDescription (опционально). Подключает style.css.
 */
if (!defined('SITE_NAME')) {
    require_once __DIR__ . '/config.php';
}
if (!defined('BASE_URL')) {
    $d = dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php');
    define('BASE_URL', ($d === '/' || $d === '\\' || $d === '.') ? '' : rtrim($d, '/') . '/');
}

$pageTitle = $pageTitle ?? SITE_NAME;
$cartCount = function_exists('cartCount') ? cartCount() : 0;
$favCount = function_exists('favoritesCount') ? favoritesCount() : 0;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($metaDescription ?? 'Ателье индивидуального пошива. Каталог: куртки, худи, футболки, брюки. Выбор ткани и размера.') ?>">
    <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
    <title><?= htmlspecialchars($pageTitle) ?> — <?= htmlspecialchars(SITE_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><text y='24' font-size='24'>E</text></svg>">
    <link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL) ?>style.css">
</head>
<body>
<div class="preloader" id="preloader" aria-hidden="true"><div class="preloader-spinner"></div></div>
<header class="dock-bar" id="dock-bar">
    <div class="dock-bar-inner">
        <div class="dock-left"></div>
        <a href="index.php" class="dock-logo"><?= htmlspecialchars(SITE_NAME) ?></a>
        <nav class="dock-right">
            <a href="index.php#contacts" class="dock-icon" aria-label="Контакты" title="Контакты">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            </a>
            <a href="profile.php" class="dock-icon" aria-label="Профиль" title="Профиль">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </a>
            <a href="#" class="dock-icon dock-cart-trigger" aria-label="Корзина" title="Корзина" id="cart-trigger">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                <?php if ($cartCount > 0): ?><span class="dock-badge" id="cart-badge"><?= $cartCount > 99 ? '99+' : $cartCount ?></span><?php endif; ?>
            </a>
            <a href="#" class="dock-icon dock-fav-trigger" aria-label="Избранное" title="Избранное" id="fav-trigger">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                <?php if ($favCount > 0): ?><span class="dock-badge" id="fav-badge"><?= $favCount > 99 ? '99+' : $favCount ?></span><?php endif; ?>
            </a>
        </nav>
    </div>
</header>
<main class="main-wrap">
