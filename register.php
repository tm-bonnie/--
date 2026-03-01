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
        $phone = preg_replace('/[^\d+]/', '', trim((string) ($_POST['phone'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $repeat = (string) ($_POST['repeat'] ?? '');
        if ($login === '' || !preg_match('/^[a-zA-Z0-9_\-]+$/', $login)) {
            $errors[] = 'Некорректный логин.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Некорректный email.';
        }
        if (strlen($phone) < 10 || strlen($phone) > 15) {
            $errors[] = 'Введите корректный номер телефона (10–15 цифр).';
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
            $stmt = $conn->prepare("INSERT INTO users (login, email, password, phone) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssss', $login, $email, $hash, $phone);
            try {
                if (!$stmt->execute()) {
                    $stmt->close();
                    $errors[] = 'Логин или email уже заняты.';
                } else {
                    $stmt->close();
                    $_SESSION['user_id'] = (int) $conn->insert_id;
                    $_SESSION['user_login'] = $login;
                    header('Location: profile.php');
                    exit;
                }
            } catch (mysqli_sql_exception $e) {
                $stmt->close();
                // Код 1062 — нарушение уникальности (дубликат логина или email)
                if ($e->getCode() === 1062) {
                    $msg = $e->getMessage();
                    if (stripos($msg, 'users.login') !== false) {
                        $errors[] = 'Такой логин уже зарегистрирован.';
                    } elseif (stripos($msg, 'users.email') !== false) {
                        $errors[] = 'Такой email уже зарегистрирован.';
                    } else {
                        $errors[] = 'Логин или email уже заняты.';
                    }
                } else {
                    if (defined('DEBUG') && DEBUG) {
                        throw $e;
                    }
                    $errors[] = 'Ошибка при регистрации. Попробуйте позже.';
                }
            }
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
                <label>Номер телефона</label>
                <input type="tel" name="phone" required placeholder="+7 999 123 45 67" autocomplete="tel" maxlength="20">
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
