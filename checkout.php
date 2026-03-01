<?php
/**
 * Оформление заказа: только для авторизованных; выбор способа оплаты, создание заказа из корзины.
 */
require_once __DIR__ . '/db.php';

if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'checkout.php';
    header('Location: login.php');
    exit;
}

// Виртуальный админ из config (user_id=0) не может оформлять заказы — в БД нет пользователя с id=0
if (getCurrentUserId() === 0) {
    header('Location: index.php');
    exit;
}

$cart = $_SESSION['cart'] ?? [];
if (!is_array($cart) || empty($cart)) {
    header('Location: index.php');
    exit;
}

$errors = [];
$paymentMethod = trim((string) ($_POST['payment_method'] ?? ''));
$allowedMethods = ['card' => 'Банковская карта', 'transfer' => 'Онлайн-перевод', 'cash' => 'Оплата при получении'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate()) {
        $errors[] = 'Ошибка безопасности. Обновите страницу.';
    } elseif (!isset($allowedMethods[$paymentMethod])) {
        $errors[] = 'Выберите способ оплаты.';
    } else {
        $userId = getCurrentUserId();
        $orderId = createOrderFromCart($userId, $paymentMethod);
        if ($orderId) {
            if ($paymentMethod === 'card' || $paymentMethod === 'transfer') {
                header('Location: payment-success.php?order_id=' . $orderId);
            } else {
                header('Location: order-success.php?order_id=' . $orderId);
            }
            exit;
        }
        $errors[] = 'Не удалось создать заказ. Попробуйте снова.';
    }
}

$pageTitle = 'Оформление заказа';
require_once __DIR__ . '/header.php';
?>
<div class="checkout-page">
    <div class="checkout-card glass">
        <h1>Оформление заказа</h1>
        <?php foreach ($errors as $e): ?>
            <p class="alert alert-error"><?= htmlspecialchars($e) ?></p>
        <?php endforeach; ?>
        <p class="checkout-summary">В корзине <?= cartCount() ?> <?= cartCount() === 1 ? 'позиция' : 'позиции' ?>.</p>
        <form method="post" action="checkout.php" class="checkout-form">
            <?= csrf_field() ?>
            <div class="form-group">
                <label>Способ оплаты</label>
                <select name="payment_method" required class="payment-select">
                    <option value="">— Выберите —</option>
                    <option value="card" <?= $paymentMethod === 'card' ? 'selected' : '' ?>>Банковская карта</option>
                    <option value="transfer" <?= $paymentMethod === 'transfer' ? 'selected' : '' ?>>Онлайн-перевод</option>
                    <option value="cash" <?= $paymentMethod === 'cash' ? 'selected' : '' ?>>Оплата при получении</option>
                </select>
            </div>
            <button type="submit" class="btn btn-checkout">Подтвердить заказ</button>
        </form>
        <p><a href="index.php" class="btn btn-outline btn-inline" style="margin-top: var(--space-m);">Вернуться в каталог</a></p>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
