<?php
/**
 * Регистрация: проверка логина, email, пароля; создание пользователя в БД и автовход.
 */
require_once __DIR__ . '/db.php';

if (isLoggedIn()) {
    header('Location: profile.php');
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate()) {
        $errors[] = 'Ошибка безопасности.';
    } else {
        $login = trim((string) ($_POST['login'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $repeat = (string) ($_POST['repeat'] ?? '');
        if ($login === '' || !preg_match('/^[a-zA-Z0-9_\-]+$/', $login)) {
            $errors[] = 'Некорректный логин.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Некорректный email.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Пароль не менее 6 символов.';
        }
        if ($password !== $repeat) {
            $errors[] = 'Пароли не совпадают.';
        }
        if (empty($errors)) {
            $conn = getDbConnection();
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (login, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param('sss', $login, $email, $hash);
            if ($stmt->execute()) {
                $stmt->close();
                $_SESSION['user_id'] = (int) $conn->insert_id;
                $_SESSION['user_login'] = $login;
                header('Location: profile.php');
                exit;
            }
            $errors[] = 'Логин или email уже заняты.';
            $stmt->close();
        }
    }
}

$pageTitle = 'Регистрация';
require_once __DIR__ . '/header.php';
?>
<div class="auth-page">
    <div class="auth-card glass">
        <h1>Регистрация</h1>
        <?php foreach ($errors as $e): ?>
            <p class="alert alert-error"><?= htmlspecialchars($e) ?></p>
        <?php endforeach; ?>
        <form method="post" action="register.php">
            <?= csrf_field() ?>
            <div class="form-group">
                <label>Логин</label>
                <input type="text" name="login" required autocomplete="username">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required autocomplete="email">
            </div>
            <div class="form-group">
                <label>Пароль</label>
                <input type="password" name="password" required autocomplete="new-password">
            </div>
            <div class="form-group">
                <label>Повторите пароль</label>
                <input type="password" name="repeat" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn">Зарегистрироваться</button>
        </form>
        <p><a href="login.php">Вход</a></p>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
