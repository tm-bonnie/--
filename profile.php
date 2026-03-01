<?php
/**
 * Профиль пользователя: аватар, номер телефона (слева), логин, email, история заказов. Телефон не редактируется.
 */
require_once __DIR__ . '/db.php';

$user = getCurrentUser();
if (!$user) {
    $_SESSION['redirect_after_login'] = 'profile.php';
    header('Location: login.php');
    exit;
}

// Виртуальный админ из config (user_id=0) перенаправляется в админку
if (getCurrentUserId() === 0) {
    header('Location: admin.php');
    exit;
}

$pageTitle = 'Профиль';
require_once __DIR__ . '/header.php';

$userOrders = getOrdersByUserId((int) $user['id']);
$paymentMethodLabels = ['card' => 'Банковская карта', 'transfer' => 'Онлайн-перевод', 'cash' => 'Оплата при получении'];
$paymentStatusLabels = ['pending' => 'Ожидает оплаты', 'paid' => 'Оплачено'];
?>
<div class="profile-page">
    <div class="profile-cards">
        <div class="profile-card glass">
            <div class="profile-avatar" aria-hidden="true"><?= mb_substr($user['login'], 0, 1, 'UTF-8') ?></div>
            <div class="profile-login-row">
                <?php if (!empty(trim((string) ($user['phone'] ?? '')))): ?>
                    <span class="profile-phone"><?= htmlspecialchars($user['phone']) ?></span>
                <?php endif; ?>
                <h1 class="profile-login"><?= htmlspecialchars($user['login']) ?></h1>
            </div>
            <p class="profile-email"><?= htmlspecialchars($user['email']) ?></p>
            <p><a href="logout.php" class="btn btn-outline btn-inline">Выйти</a></p>
        </div>
        <div class="profile-card glass order-history">
            <h2>История заказов</h2>
            <?php if (empty($userOrders)): ?>
                <p class="profile-email">Пока нет заказов.</p>
            <?php else: ?>
                <ul class="order-list">
                    <?php foreach ($userOrders as $ord): ?>
                        <?php
                        $progress = getOrderProgressStatus($ord['created_at']);
                        $pm = $ord['payment_method'] ?? 'cash';
                        $ps = $ord['payment_status'] ?? 'pending';
                        ?>
                        <li>
                            <div class="order-meta">Заказ #<?= (int) $ord['id'] ?> · <?= date('d.m.Y H:i', strtotime($ord['created_at'])) ?></div>
                            <div class="order-total"><?= number_format((int) $ord['total_price'], 0, '', ' ') ?> ₽</div>
                            <div class="order-payment-method"><?= htmlspecialchars($paymentMethodLabels[$pm] ?? $pm) ?></div>
                            <div class="order-payment-status"><?= htmlspecialchars($paymentStatusLabels[$ps] ?? $ps) ?></div>
                            <span class="order-status-badge <?= htmlspecialchars($progress['color']) ?>"><?= htmlspecialchars($progress['label']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
