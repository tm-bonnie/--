<?php
/**
 * Страница «Заказ оформлен» после оформления с оплатой при получении.
 */
require_once __DIR__ . '/db.php';

$orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
$pageTitle = 'Заказ оформлен';
require_once __DIR__ . '/header.php';
?>
<div class="success-page">
    <div class="success-card glass">
        <div class="success-icon" aria-hidden="true">✓</div>
        <h1>Спасибо за заказ!</h1>
        <p>Ваш заказ принят в обработку.<?= $orderId > 0 ? ' Номер заказа: #' . $orderId . '.' : '' ?> Мы свяжемся с вами в ближайшее время.</p>
        <a href="profile.php" class="btn btn-inline">В профиль</a>
        <a href="index.php" class="btn btn-outline btn-inline">В каталог</a>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
