<?php
/**
 * Профиль пользователя: аватар, логин, email, редактирование телефона, история заказов.
 */
require_once __DIR__ . '/db.php';

$user = getCurrentUser();
if (!$user) {
    $_SESSION['redirect_after_login'] = 'profile.php';
    header('Location: login.php');
    exit;
}

$errors = [];
$success = false;
$phoneLocked = !empty(trim((string) ($user['phone'] ?? '')));
$phoneEditMode = isset($_POST['phone_edit']) || isset($_GET['edit_phone']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate()) {
        $errors[] = 'Ошибка безопасности. Обновите страницу.';
    } elseif (isset($_POST['phone_edit'])) {
        header('Location: profile.php?edit_phone=1');
        exit;
    } elseif (isset($_POST['phone_save'])) {
        $phoneLockedBefore = !empty(trim((string) ($user['phone'] ?? '')));
        if ($phoneLockedBefore) {
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $stored = preg_replace('/[^\d+]/', '', (string) ($user['phone'] ?? ''));
            $submitted = preg_replace('/[^\d+]/', '', $phone);
            if ($stored !== $submitted) {
                $errors[] = 'Номер нельзя изменить без нажатия «Изменить номер».';
            }
        }
        if (empty($errors)) {
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $phone = preg_replace('/[^\d+]/', '', $phone);
            if (strlen($phone) < 10 || strlen($phone) > 15) {
                $errors[] = 'Введите корректный номер (10–15 цифр).';
            } else {
                $conn = getDbConnection();
                $stmt = $conn->prepare("UPDATE users SET phone = ? WHERE id = ?");
                $stmt->bind_param('si', $phone, $user['id']);
                if ($stmt->execute()) {
                    $stmt->close();
                    $user['phone'] = $phone;
                    $phoneLocked = true;
                    $success = true;
                } else {
                    $errors[] = 'Не удалось сохранить.';
                    $stmt->close();
                }
            }
        }
    }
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
            <h1><?= htmlspecialchars($user['login']) ?></h1>
            <p class="profile-email"><?= htmlspecialchars($user['email']) ?></p>
            <p><a href="logout.php" class="btn btn-outline btn-inline">Выйти</a></p>
        </div>
        <div class="profile-card glass">
            <h2>Номер телефона</h2>
            <?php if ($success): ?>
                <p class="alert alert-success">Номер сохранён.</p>
            <?php endif; ?>
            <?php foreach ($errors as $e): ?>
                <p class="alert alert-error"><?= htmlspecialchars($e) ?></p>
            <?php endforeach; ?>
            <form method="post" action="profile.php" class="profile-phone-form">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="phone">Телефон</label>
                    <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                           <?= ($phoneLocked && !$phoneEditMode) ? 'readonly' : '' ?>
                           maxlength="20" placeholder="+7 999 123 45 67" autocomplete="tel">
                    <input type="hidden" name="phone_locked" value="<?= $phoneLocked ? '1' : '0' ?>">
                </div>
                <?php if ($phoneLocked && !$phoneEditMode): ?>
                    <button type="submit" name="phone_edit" value="1" class="btn btn-outline btn-inline">Изменить номер</button>
                <?php else: ?>
                    <button type="submit" name="phone_save" value="1" class="btn btn-inline">Сохранить</button>
                <?php endif; ?>
                <?php if ($phoneEditMode && $phoneLocked): ?>
                    <a href="profile.php" class="btn btn-outline btn-inline">Отмена</a>
                <?php endif; ?>
            </form>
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
