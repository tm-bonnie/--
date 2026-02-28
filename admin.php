<?php
/**
 * Админ-панель: только для пользователей с is_admin/role=admin. CRUD товаров (добавление, редактирование, удаление).
 */
require_once __DIR__ . '/db.php';

$currentUser = getCurrentUser();
if (!$currentUser) {
    $_SESSION['redirect_after_login'] = 'admin.php';
    header('Location: login.php');
    exit;
}
if (empty($currentUser['is_admin'])) {
    http_response_code(403);
    $pageTitle = 'Доступ запрещён';
    require_once __DIR__ . '/header.php';
    ?>
    <div class="auth-page">
        <div class="auth-card glass">
            <h1>Доступ запрещён</h1>
            <p class="alert alert-error">У вас нет прав администратора.</p>
            <p><a href="index.php" class="btn btn-inline">На главную</a></p>
        </div>
    </div>
    <?php
    require_once __DIR__ . '/footer.php';
    exit;
}

$conn = getDbConnection();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_validate()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $name = normalizeProductName($name);
        $price = (int) ($_POST['price'] ?? 0);
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $imagePath = trim((string) ($_POST['image_path'] ?? ''));
        if ($name !== '' && $price >= 8990 && $price <= 100000 && $categoryId > 0) {
            $slug = slugify($name);
            $stmt = $conn->prepare("INSERT INTO products (name, slug, base_price, category_id, image_path) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('ssiis', $name, $slug, $price, $categoryId, $imagePath);
            if ($stmt->execute()) {
                $message = 'Товар добавлен.';
            } else {
                $message = 'Ошибка добавления.';
            }
            $stmt->close();
        }
    } elseif ($action === 'edit' && isset($_POST['id'])) {
        $id = (int) $_POST['id'];
        $name = trim((string) ($_POST['name'] ?? ''));
        $name = normalizeProductName($name);
        $price = (int) ($_POST['price'] ?? 0);
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $imagePath = trim((string) ($_POST['image_path'] ?? ''));
        if ($id > 0 && $name !== '' && $categoryId > 0) {
            $stmt = $conn->prepare("UPDATE products SET name = ?, base_price = ?, category_id = ?, image_path = ? WHERE id = ?");
            $stmt->bind_param('siisi', $name, $price, $categoryId, $imagePath, $id);
            if ($stmt->execute()) {
                $message = 'Товар обновлён.';
            }
            $stmt->close();
        }
    } elseif ($action === 'delete' && isset($_POST['id'])) {
        $id = (int) $_POST['id'];
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
            $stmt->bind_param('i', $id);
            if ($stmt->execute()) {
                $message = 'Товар удалён.';
            }
            $stmt->close();
        }
    }
}

$products = getProducts(null, 'price_asc');
$categoriesList = getCategories();
$pageTitle = 'Админ-панель';
require_once __DIR__ . '/header.php';
?>
<div class="admin-page">
    <h1>Управление товарами</h1>
    <?php if ($message): ?>
        <p class="alert alert-success"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>
    <div class="admin-add glass">
        <h2>Добавить товар</h2>
        <form method="post" class="admin-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Название (без цвета)</label>
                <input type="text" name="name" required placeholder="Например: Футболка базовая">
            </div>
            <div class="form-group">
                <label>Цена (₽)</label>
                <input type="number" name="price" min="8990" max="100000" value="8990" required>
            </div>
            <div class="form-group">
                <label>Категория</label>
                <select name="category_id" required>
                    <?php foreach ($categoriesList as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Путь к изображению</label>
                <input type="text" name="image_path" placeholder="images/products/1.jpg">
            </div>
            <button type="submit" class="btn">Добавить</button>
        </form>
    </div>
    <div class="admin-list glass">
        <h2>Список товаров</h2>
        <table class="admin-table">
            <thead>
                <tr><th>ID</th><th>Название</th><th>Цена</th><th>Категория</th><th>Действия</th></tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><?= (int) $p['id'] ?></td>
                        <td><?= htmlspecialchars($p['name']) ?></td>
                        <td><?= number_format((int) $p['price'], 0, '', ' ') ?> ₽</td>
                        <td><?= htmlspecialchars($p['category_name'] ?? '') ?></td>
                        <td>
                            <form method="post" class="admin-inline" onsubmit="return confirm('Удалить товар?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                <button type="submit" class="btn-small btn-danger">Удалить</button>
                            </form>
                            <a href="admin.php?edit=<?= (int) $p['id'] ?>" class="btn-small btn-outline">Изменить</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
    $editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
    $editProduct = $editId ? getProductById($editId) : null;
    if ($editProduct):
    ?>
    <div class="admin-edit glass">
        <h2>Редактировать</h2>
        <form method="post" class="admin-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= (int) $editProduct['id'] ?>">
            <div class="form-group">
                <label>Название</label>
                <input type="text" name="name" value="<?= htmlspecialchars($editProduct['name']) ?>" required>
            </div>
            <div class="form-group">
                <label>Цена (₽)</label>
                <input type="number" name="price" value="<?= (int) $editProduct['price'] ?>" min="8990" max="100000" required>
            </div>
            <div class="form-group">
                <label>Категория</label>
                <select name="category_id" required>
                    <?php foreach ($categoriesList as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (int) $editProduct['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Путь к изображению</label>
                <input type="text" name="image_path" value="<?= htmlspecialchars($editProduct['image_path'] ?? '') ?>">
            </div>
            <button type="submit" class="btn">Сохранить</button>
        </form>
    </div>
    <?php endif; ?>
    <p><a href="logout.php?admin=1" class="btn btn-outline btn-inline">Выйти из админки</a></p>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
