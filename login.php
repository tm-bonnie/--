<?php
/**
 * Страница входа: проверка логина/пароля, редирект в профиль или в админку для админов.
 */
require_once __DIR__ . '/db.php';

if (isLoggedIn()) {
    header('Location: ' . ($_SESSION['redirect_after_login'] ?? 'profile.php'));
    unset($_SESSION['redirect_after_login']);
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate()) {
        $errors[] = 'Ошибка безопасности.';
    } else {
        $login = trim((string) ($_POST['login'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if ($login === '' || $password === '') {
            $errors[] = 'Введите логин и пароль.';
        } else {
            // Вход по логину/паролю из config.php (админ без записи в БД)
            if (defined('ADMIN_LOGIN') && defined('ADMIN_PASSWORD_HASH') && defined('ADMIN_SESSION_KEY')
                && $login === ADMIN_LOGIN && password_verify($password, ADMIN_PASSWORD_HASH)) {
                $_SESSION['user_id'] = 0;
                $_SESSION['user_login'] = $login;
                $_SESSION[ADMIN_SESSION_KEY] = 0;
                header('Location: ' . ($_SESSION['redirect_after_login'] ?? 'admin.php'));
                unset($_SESSION['redirect_after_login']);
                exit;
            }
            // Проверка пользователя из БД
            $conn = getDbConnection();
            $stmt = $conn->prepare("SELECT id, login, password, COALESCE(role, '') AS role, COALESCE(is_admin, 0) AS is_admin FROM users WHERE login = ? LIMIT 1");
            $stmt->bind_param('s', $login);
            $stmt->execute();
            $res = $stmt->get_result();
            $user = $res->fetch_assoc();
            $stmt->close();
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['user_login'] = $user['login'];
                $isAdmin = (!empty($user['role']) && $user['role'] === 'admin') || (!empty($user['is_admin']) && (int) $user['is_admin'] === 1);
                if (defined('ADMIN_SESSION_KEY') && $isAdmin) {
                    $_SESSION[ADMIN_SESSION_KEY] = (int) $user['id'];
                }
                header('Location: ' . ($_SESSION['redirect_after_login'] ?? 'profile.php'));
                unset($_SESSION['redirect_after_login']);
                exit;
            }
            $errors[] = 'Неверный логин и пароль.';
        }
    }
}

$pageTitle = 'Вход';
require_once __DIR__ . '/header.php';
?>
<div class="auth-page">
    <div class="auth-card glass">
        <h1>Вход</h1>
        <?php foreach ($errors as $e): ?>
            <p class="alert alert-error"><?= htmlspecialchars($e) ?></p>
        <?php endforeach; ?>
        <form method="post" action="login.php">
            <?= csrf_field() ?>
            <div class="form-group">
                <label>Логин</label>
                <input type="text" name="login" required autocomplete="username">
            </div>
            <div class="form-group">
                <label>Пароль</label>
                <input type="password" name="password" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn">Войти</button>
        </form>
        <form method="post" action="login.php" style="margin-top: 1rem;">
            <?= csrf_field() ?>
            <input type="hidden" name="login" value="123">
            <input type="hidden" name="password" value="123123">
            <button type="submit" class="btn btn-outline">Войти как админ</button>
        </form>
        <p><a href="register.php">Регистрация</a></p>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
