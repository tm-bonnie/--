<?php
/**
 * Страница «Оплата выполнена» после выбора карты или онлайн-перевода; помечает заказ как оплаченный.
 */
require_once __DIR__ . '/db.php';

$orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
$uid = getCurrentUserId();
if ($orderId > 0 && $uid > 0 && isLoggedIn()) {
    $conn = getDbConnection();
    $stmt = $conn->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ? AND user_id = ?");
    $stmt->bind_param('ii', $orderId, $uid);
    $stmt->execute();
    $stmt->close();
}

$pageTitle = 'Оплата выполнена';
require_once __DIR__ . '/header.php';
?>
<div class="success-page">
    <div class="success-card glass">
        <div class="success-icon" aria-hidden="true">✓</div>
        <h1>Оплата успешно выполнена</h1>
        <p>Средства списаны. Заказ принят в работу. Мы свяжемся с вами для уточнения деталей.</p>
        <a href="profile.php" class="btn btn-inline">В профиль</a>
        <a href="index.php" class="btn btn-outline btn-inline">В каталог</a>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
