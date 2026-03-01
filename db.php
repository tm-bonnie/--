<?php
/**
 * БД: подключение, таблицы users, categories, fabrics, products, orders, order_items.
 * CSRF, сессия корзины (позиции с размером/тканью) и избранного.
 */
if (!defined('DB_NAME')) {
    require_once __DIR__ . '/config.php';
}

session_start();

$GLOBALS['conn'] = null;

function getDbConnection(): mysqli
{
    global $conn;
    if ($conn !== null) {
        return $conn;
    }
    $options = defined('DB_OPTIONS') ? DB_OPTIONS : [['host' => '127.0.0.1', 'port' => 3306]];
    $user = DB_USER;
    $pass = DB_PASS;
    $dbName = DB_NAME;
    $charset = DB_CHARSET;
    $lastError = '';
    foreach ($options as $opt) {
        $host = $opt['host'];
        $port = (int) $opt['port'];
        try {
            $c = @new mysqli($host, $user, $pass, '', $port);
        } catch (Throwable $e) {
            $lastError = $e->getMessage();
            continue;
        }
        if (isset($c->connect_error) && $c->connect_error) {
            $lastError = $c->connect_error;
            continue;
        }
        $c->set_charset($charset);
        if (!$c->query("CREATE DATABASE IF NOT EXISTS `" . $c->real_escape_string($dbName) . "` DEFAULT CHARACTER SET " . $charset)) {
            $lastError = $c->error;
            $c->close();
            continue;
        }
        if (!$c->select_db($dbName)) {
            $c->close();
            continue;
        }

        $c->query("CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            login VARCHAR(100) NOT NULL UNIQUE,
            email VARCHAR(255) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            phone VARCHAR(30) NULL DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_login (login)
        ) ENGINE=InnoDB DEFAULT CHARSET=" . $charset);
        $r = @$c->query("SHOW COLUMNS FROM users LIKE 'phone'");
        if ($r && $r->num_rows === 0) {
            @$c->query("ALTER TABLE users ADD COLUMN phone VARCHAR(30) NULL DEFAULT NULL AFTER password");
        }
        // Старый флаг is_admin (если уже был)
        $rAdmin = @$c->query("SHOW COLUMNS FROM users LIKE 'is_admin'");
        if ($rAdmin && $rAdmin->num_rows === 0) {
            @$c->query("ALTER TABLE users ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0 AFTER phone");
            @$c->query("UPDATE users SET is_admin = 1 WHERE login = 'admin'");
        }
        // Роль пользователя: если нет колонки role, добавляем и переносим is_admin в role='admin'
        $rRole = @$c->query("SHOW COLUMNS FROM users LIKE 'role'");
        if ($rRole && $rRole->num_rows === 0) {
            @$c->query("ALTER TABLE users ADD COLUMN role VARCHAR(50) NOT NULL DEFAULT 'user' AFTER phone");
            // если уже есть is_admin, помечаем их как role='admin'
            @$c->query("UPDATE users SET role = 'admin' WHERE is_admin = 1");
        }

        $c->query("CREATE TABLE IF NOT EXISTS categories (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(100) NOT NULL UNIQUE,
            INDEX idx_slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=" . $charset);

        $c->query("CREATE TABLE IF NOT EXISTS fabrics (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            surcharge_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00
        ) ENGINE=InnoDB DEFAULT CHARSET=" . $charset);

        $res = @$c->query("SHOW TABLES LIKE 'products'");
        $productsExists = $res && $res->num_rows > 0;
        $res = $productsExists ? @$c->query("SHOW COLUMNS FROM products LIKE 'category_id'") : null;
        $hasNewSchema = $res && $res->num_rows > 0;
        if (!$productsExists) {
            $c->query("CREATE TABLE products (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(200) NOT NULL,
                slug VARCHAR(220) NOT NULL UNIQUE,
                base_price INT UNSIGNED NOT NULL,
                category_id INT UNSIGNED NOT NULL,
                image_path VARCHAR(255) NOT NULL DEFAULT '',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_category_id (category_id),
                INDEX idx_slug (slug),
                CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=" . $charset);
        }
        if ($productsExists && !$hasNewSchema) {
            @$c->query("ALTER TABLE products ADD COLUMN category_id INT UNSIGNED NULL DEFAULT NULL AFTER image_path");
            @$c->query("ALTER TABLE products ADD COLUMN base_price INT UNSIGNED NULL DEFAULT NULL");
            @$c->query("UPDATE products SET base_price = COALESCE(price, 0) WHERE base_price IS NULL");
            $catRes = $c->query("SELECT id FROM categories WHERE slug = 'kurtki' LIMIT 1");
            $firstCatId = $catRes && ($row = $catRes->fetch_assoc()) ? (int)$row['id'] : 1;
            @$c->query("UPDATE products SET category_id = " . $firstCatId . " WHERE category_id IS NULL");
            @$c->query("ALTER TABLE products MODIFY category_id INT UNSIGNED NOT NULL");
        }

        $c->query("CREATE TABLE IF NOT EXISTS orders (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            total_price INT UNSIGNED NOT NULL,
            payment_method VARCHAR(50) NOT NULL DEFAULT 'cash',
            payment_status VARCHAR(20) NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=" . $charset);
        // Миграция orders: по одной колонке
        $hasCol = function ($link, $table, $col) {
            $r = @$link->query("SHOW COLUMNS FROM `" . $link->real_escape_string($table) . "` LIKE '" . $link->real_escape_string($col) . "'");
            return $r && $r->num_rows > 0;
        };
        if (!$hasCol($c, 'orders', 'total_price')) {
            if (!$c->query("ALTER TABLE orders ADD COLUMN total_price INT UNSIGNED NOT NULL DEFAULT 0")) {
                if (defined('DEBUG') && DEBUG) {
                    error_log('DB migration: ADD total_price failed: ' . $c->error);
                }
            }
        }
        if ($hasCol($c, 'orders', 'tailoring_type_id')) {
            if (!$c->query("ALTER TABLE orders MODIFY tailoring_type_id INT UNSIGNED NULL DEFAULT NULL")) {
                if (defined('DEBUG') && DEBUG) {
                    error_log('DB migration: MODIFY tailoring_type_id failed: ' . $c->error);
                }
            }
        }
        if (!$hasCol($c, 'orders', 'payment_method')) {
            if (!$c->query("ALTER TABLE orders ADD COLUMN payment_method VARCHAR(50) NOT NULL DEFAULT 'cash'")) {
                if (defined('DEBUG') && DEBUG) {
                    error_log('DB migration: ADD payment_method failed: ' . $c->error);
                }
            }
        }
        if (!$hasCol($c, 'orders', 'payment_status')) {
            if (!$c->query("ALTER TABLE orders ADD COLUMN payment_status VARCHAR(20) NOT NULL DEFAULT 'pending'")) {
                if (defined('DEBUG') && DEBUG) {
                    error_log('DB migration: ADD payment_status failed: ' . $c->error);
                }
            }
        }
        if ($hasCol($c, 'orders', 'status')) {
            if (!$c->query("ALTER TABLE orders DROP COLUMN status")) {
                if (defined('DEBUG') && DEBUG) {
                    error_log('DB migration: DROP status failed: ' . $c->error);
                }
            }
        }
        if ($hasCol($c, 'orders', 'color')) {
            if (!$c->query("ALTER TABLE orders MODIFY color VARCHAR(100) NULL DEFAULT NULL")) {
                if (defined('DEBUG') && DEBUG) {
                    error_log('DB migration: MODIFY orders.color failed: ' . $c->error);
                }
            }
        }
        if ($hasCol($c, 'orders', 'size')) {
            if (!$c->query("ALTER TABLE orders MODIFY size VARCHAR(50) NULL DEFAULT NULL")) {
                if (defined('DEBUG') && DEBUG) {
                    error_log('DB migration: MODIFY orders.size failed: ' . $c->error);
                }
            }
        }

        $c->query("CREATE TABLE IF NOT EXISTS order_items (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            order_id INT UNSIGNED NOT NULL,
            product_id INT UNSIGNED NOT NULL,
            fabric_id INT UNSIGNED NULL,
            color VARCHAR(100) NOT NULL DEFAULT '',
            size VARCHAR(50) NOT NULL DEFAULT '',
            quantity INT UNSIGNED NOT NULL DEFAULT 1,
            unit_price INT UNSIGNED NOT NULL,
            line_total INT UNSIGNED NOT NULL,
            CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_oi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT fk_oi_fabric FOREIGN KEY (fabric_id) REFERENCES fabrics(id) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=" . $charset);
        if ($hasCol($c, 'order_items', 'color')) {
            @$c->query("ALTER TABLE order_items MODIFY color VARCHAR(100) NOT NULL DEFAULT ''");
        }
        if ($hasCol($c, 'order_items', 'size')) {
            @$c->query("ALTER TABLE order_items MODIFY size VARCHAR(50) NOT NULL DEFAULT ''");
        }

        $catCount = @$c->query("SELECT COUNT(*) AS n FROM categories");
        $n = ($catCount && ($row = $catCount->fetch_assoc())) ? (int)$row['n'] : 0;
        if ($n === 0) {
            $categories = [
                ['Куртки', 'kurtki'],
                ['Худи', 'hudi'],
                ['Футболки', 'futbolki'],
                ['Брюки', 'bryuki'],
                ['Пальто', 'palto'],
                ['Костюм', 'kostyum'],
                ['Рубашка', 'rubashka'],
                ['Жакет', 'zhaket'],
            ];
            $stmt = $c->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
            foreach ($categories as $cat) {
                $stmt->bind_param('ss', $cat[0], $cat[1]);
                $stmt->execute();
            }
            $stmt->close();
        }

        $fabCount = @$c->query("SELECT COUNT(*) AS n FROM fabrics");
        $n = ($fabCount && ($row = $fabCount->fetch_assoc())) ? (int)$row['n'] : 0;
        if ($n === 0) {
            $fabrics = [
                ['Хлопок', 0],
                ['Шерсть', 10],
                ['Лён', 5],
                ['Шёлк', 15],
                ['Кашемир', 20],
            ];
            $stmt = $c->prepare("INSERT INTO fabrics (name, surcharge_pct) VALUES (?, ?)");
            foreach ($fabrics as $f) {
                $stmt->bind_param('sd', $f[0], $f[1]);
                $stmt->execute();
            }
            $stmt->close();
        }

        $prodCount = @$c->query("SELECT COUNT(*) AS n FROM products");
        $n = ($prodCount && ($row = $prodCount->fetch_assoc())) ? (int)$row['n'] : 0;
        if ($n === 0) {
            $catMap = [];
            $res = $c->query("SELECT id, slug FROM categories");
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $catMap[$row['slug']] = (int)$row['id'];
                }
            }
            $products = [
                ['Куртка кожаная', 'kurka-kozhanaya', 28990, 'kurtki', 'images/products/1.jpg'],
                ['Куртка утеплённая', 'kurka-uteplennaya', 24990, 'kurtki', 'images/products/2.jpg'],
                ['Парка', 'parka', 32990, 'kurtki', 'images/products/3.jpg'],
                ['Худи оверсайз', 'hudi-oversayz', 12990, 'hudi', 'images/products/4.jpg'],
                ['Худи с капюшоном', 'hudi-s-kapyushonom', 11990, 'hudi', 'images/products/5.jpg'],
                ['Худи олимпийка', 'hudi-olimpiyka', 14990, 'hudi', 'images/products/6.jpg'],
                ['Футболка базовая', 'futbolka-bazovaya', 8990, 'futbolki', 'images/products/7.jpg'],
                ['Футболка поло', 'futbolka-polo', 9990, 'futbolki', 'images/products/8.jpg'],
                ['Футболка оверсайз', 'futbolka-oversayz', 9490, 'futbolki', 'images/products/9.jpg'],
                ['Брюки чинос', 'bryuki-chinos', 13990, 'bryuki', 'images/products/10.jpg'],
                ['Брюки классические', 'bryuki-klassicheskie', 15990, 'bryuki', 'images/products/11.jpg'],
                ['Джинсы зауженные', 'dzhinsy-zauzhennye', 11990, 'bryuki', 'images/products/12.jpg'],
                ['Куртка бомбер', 'kurka-bomber', 18990, 'kurtki', 'images/products/13.jpg'],
                ['Футболка с принтом', 'futbolka-s-printom', 10490, 'futbolki', 'images/products/14.jpg'],
                ['Пальто прямого кроя', 'palto-pryamogo-kroya', 34990, 'palto', 'images/products/15.jpg'],
                ['Жакет', 'zhaket', 24990, 'zhaket', 'images/products/16.jpg'],
            ];
            $stmt = $c->prepare("INSERT INTO products (name, slug, base_price, category_id, image_path) VALUES (?, ?, ?, ?, ?)");
            foreach ($products as $p) {
                $cid = $catMap[$p[3]] ?? 1;
                $stmt->bind_param('ssiss', $p[0], $p[1], $p[2], $cid, $p[4]);
                $stmt->execute();
            }
            $stmt->close();
        }

        $conn = $c;
        return $conn;
    }
    if (defined('DEBUG') && DEBUG) {
        die('Ошибка подключения к БД: ' . htmlspecialchars($lastError));
    }
    error_log('DB: ' . $lastError);
    die('Сервис временно недоступен.');
}

getDbConnection();

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
if (!isset($_SESSION['favorites']) || !is_array($_SESSION['favorites'])) {
    $_SESSION['favorites'] = [];
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function csrf_validate(): bool
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return $token !== '' && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function normalizeProductName(string $name): string
{
    $name = preg_replace('/\s*["«][^"»]+["»]\s*$/u', '', $name);
    return trim($name);
}

function getCategories(): array
{
    $conn = getDbConnection();
    $res = $conn->query("SELECT id, name, slug FROM categories ORDER BY name");
    $out = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $out[] = $row;
        }
    }
    return $out;
}

function getFabrics(): array
{
    $conn = getDbConnection();
    $res = $conn->query("SELECT id, name, surcharge_pct FROM fabrics ORDER BY name");
    $out = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $out[] = $row;
        }
    }
    return $out;
}

function getProducts(?int $categoryId = null, string $sort = 'price_asc'): array
{
    $conn = getDbConnection();
    $sql = "SELECT p.id, p.name, p.slug, p.base_price AS price, p.image_path, c.name AS category_name, c.slug AS category_slug
            FROM products p
            INNER JOIN categories c ON p.category_id = c.id
            WHERE 1=1";
    $params = [];
    $types = '';
    if ($categoryId !== null && $categoryId > 0) {
        $sql .= " AND p.category_id = ?";
        $params[] = $categoryId;
        $types .= 'i';
    }
    $sql .= " ORDER BY ";
    if ($sort === 'price_desc') {
        $sql .= "p.base_price DESC";
    } else {
        $sql .= "p.base_price ASC";
    }
    if ($params) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        $stmt->close();
    } else {
        $res = $conn->query($sql);
    }
    $out = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            if (isset($row['name'])) {
                $row['name'] = normalizeProductName($row['name']);
            }
            $out[] = $row;
        }
    }
    return $out;
}

function getProductById(int $id): ?array
{
    $conn = getDbConnection();
    $stmt = $conn->prepare("SELECT p.id, p.name, p.slug, p.base_price AS price, p.image_path, p.category_id, c.name AS category_name, c.slug AS category_slug
                           FROM products p
                           INNER JOIN categories c ON p.category_id = c.id
                           WHERE p.id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    if ($row && isset($row['name'])) {
        $row['name'] = normalizeProductName($row['name']);
    }
    return $row ?: null;
}

function getProductsByIds(array $ids): array
{
    if (empty($ids)) {
        return [];
    }
    $conn = getDbConnection();
    $ids = array_map('intval', $ids);
    $ids = array_unique($ids);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare("SELECT p.id, p.name, p.slug, p.base_price AS price, p.image_path FROM products p WHERE p.id IN ($placeholders)");
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    $res = $stmt->get_result();
    $out = [];
    while ($row = $res->fetch_assoc()) {
        if (isset($row['name'])) {
            $row['name'] = normalizeProductName($row['name']);
        }
        $out[$row['id']] = $row;
    }
    $stmt->close();
    return $out;
}

function getFabricById(int $id): ?array
{
    $conn = getDbConnection();
    $stmt = $conn->prepare("SELECT id, name, surcharge_pct FROM fabrics WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function slugify(string $s): string
{
    $s = mb_strtolower($s, 'UTF-8');
    $trans = ['а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'e', 'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch', 'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya'];
    $s = strtr($s, $trans);
    $s = preg_replace('/[^a-z0-9\s\-]/u', '', $s);
    $s = preg_replace('/[\s\-]+/', '-', trim($s));
    return $s ?: 'product';
}

function isLoggedIn(): bool
{
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    if ((int) $_SESSION['user_id'] > 0) {
        return true;
    }
    // Виртуальный админ из config (user_id = 0); 0 — валидное значение, проверяем isset
    return defined('ADMIN_SESSION_KEY') && isset($_SESSION[ADMIN_SESSION_KEY]);
}

function getCurrentUserId(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function getCurrentUser(): ?array
{
    $id = getCurrentUserId();
    // Виртуальный админ из config.php (логин/пароль из ADMIN_LOGIN / ADMIN_PASSWORD_HASH)
    if ($id === 0 && defined('ADMIN_SESSION_KEY') && array_key_exists(ADMIN_SESSION_KEY, $_SESSION)) {
        return [
            'id' => 0,
            'login' => defined('ADMIN_LOGIN') ? ADMIN_LOGIN : 'admin',
            'email' => '',
            'phone' => '',
            'role' => 'admin',
            'is_admin' => 1,
        ];
    }
    if (!$id) {
        return null;
    }
    try {
        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT id, login, email, phone, COALESCE(role, '') AS role, COALESCE(is_admin, 0) AS is_admin FROM users WHERE id = ? LIMIT 1");
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) {
            $stmt->close();
            return null;
        }
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $stmt->close();
        if ($row) {
            $isAdmin = false;
            if (isset($row['role']) && $row['role'] === 'admin') {
                $isAdmin = true;
            } elseif (!empty($row['is_admin']) && (int) $row['is_admin'] === 1) {
                $isAdmin = true;
            }
            $row['is_admin'] = $isAdmin ? 1 : 0;
        }
        return $row ?: null;
    } catch (Throwable $e) {
        if (defined('DEBUG') && DEBUG) {
            error_log('getCurrentUser: ' . $e->getMessage());
        }
        return null;
    }
}

/** Количество позиций в корзине (сумма qty по всем строкам). Корзина: массив строк [product_id, qty, color, size, fabric_id]. */
function cartCount(): int
{
    $n = 0;
    foreach ($_SESSION['cart'] ?? [] as $line) {
        if (is_array($line) && isset($line['qty'])) {
            $n += (int) $line['qty'];
        }
    }
    return $n;
}

function favoritesCount(): int
{
    return count($_SESSION['favorites'] ?? []);
}

/** Расчёт цены за единицу с учётом надбавки ткани (в копейках/рублях). */
function calcUnitPrice(int $basePrice, float $surchargePct): int
{
    return (int) round($basePrice * (1 + $surchargePct / 100));
}

/** Прогрессия статуса заказа по времени: 0–5 мин = cut, 5–10 мин = sewing, 10+ = ready. */
function getOrderProgressStatus(string $createdAt): array
{
    $ts = strtotime($createdAt);
    $elapsed = time() - $ts;
    $min5 = 5 * 60;
    $min10 = 10 * 60;
    if ($elapsed >= $min10) {
        return ['key' => 'ready', 'label' => 'Готово', 'color' => 'status-ready'];
    }
    if ($elapsed >= $min5) {
        return ['key' => 'sewing', 'label' => 'На пошиве', 'color' => 'status-sewing'];
    }
    return ['key' => 'cut', 'label' => 'Готовится крой', 'color' => 'status-cut'];
}

function getOrdersByUserId(int $userId): array
{
    $conn = getDbConnection();
    $normalize = function (array $row): array {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'total_price' => (int) ($row['total_price'] ?? $row['total'] ?? 0),
            'payment_method' => (string) ($row['payment_method'] ?? 'cash'),
            'payment_status' => (string) ($row['payment_status'] ?? 'pending'),
            'created_at' => (string) ($row['created_at'] ?? ''),
        ];
    };
    try {
        $stmt = $conn->prepare("SELECT id, total_price, payment_method, payment_status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC");
        if ($stmt) {
            $stmt->bind_param('i', $userId);
            if ($stmt->execute()) {
                $res = $stmt->get_result();
                $out = [];
                while ($row = $res->fetch_assoc()) {
                    $out[] = $normalize($row);
                }
                $stmt->close();
                return $out;
            }
            $stmt->close();
        }
    } catch (Throwable $e) {
        if (defined('DEBUG') && DEBUG) {
            error_log('getOrdersByUserId: ' . $e->getMessage());
        }
    }
    // Запасной вариант: любая схема orders (SELECT * и нормализация)
    try {
        $stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param('i', $userId);
        if (!$stmt->execute()) {
            $stmt->close();
            return [];
        }
        $res = $stmt->get_result();
        $out = [];
        while ($row = $res->fetch_assoc()) {
            $out[] = $normalize($row);
        }
        $stmt->close();
        return $out;
    } catch (Throwable $e) {
        if (defined('DEBUG') && DEBUG) {
            error_log('getOrdersByUserId fallback: ' . $e->getMessage());
        }
        return [];
    }
}

function getOrderItems(int $orderId): array
{
    $conn = getDbConnection();
    $stmt = $conn->prepare("SELECT oi.id, oi.product_id, oi.color, oi.size, oi.quantity, oi.unit_price, oi.line_total, p.name AS product_name FROM order_items oi INNER JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ? ORDER BY oi.id");
    $stmt->bind_param('i', $orderId);
    $stmt->execute();
    $res = $stmt->get_result();
    $out = [];
    while ($row = $res->fetch_assoc()) {
        $out[] = $row;
    }
    $stmt->close();
    return $out;
}

function createOrderFromCart(int $userId, string $paymentMethod): ?int
{
    if ($userId <= 0) {
        return null;
    }
    $cart = $_SESSION['cart'] ?? [];
    if (!is_array($cart) || empty($cart)) {
        return null;
    }
    $conn = getDbConnection();
    $productIds = [];
    foreach ($cart as $line) {
        if (is_array($line) && !empty($line['product_id'])) {
            $productIds[(int) $line['product_id']] = true;
        }
    }
    $productIds = array_keys($productIds);
    $products = getProductsByIds($productIds);
    $fabricsCache = [];
    foreach (getFabrics() as $f) {
        $fabricsCache[(int) $f['id']] = $f;
    }
    $totalPrice = 0;
    foreach ($cart as $line) {
        if (!is_array($line) || empty($line['product_id']) || !isset($products[(int) $line['product_id']])) {
            continue;
        }
        $p = $products[(int) $line['product_id']];
        $qty = max(1, (int) ($line['qty'] ?? 1));
        $fabricId = (int) ($line['fabric_id'] ?? 0);
        $surcharge = isset($fabricsCache[$fabricId]) ? (float) $fabricsCache[$fabricId]['surcharge_pct'] : 0;
        $unitPrice = isset($line['unit_price']) ? (int) $line['unit_price'] : calcUnitPrice((int) $p['price'], $surcharge);
        $totalPrice += $unitPrice * $qty;
    }
    $vatRate = defined('VAT_RATE') ? (int) VAT_RATE : 20;
    $totalPrice += (int) round($totalPrice * $vatRate / 100, 0);
    $paymentMethod = in_array($paymentMethod, ['card', 'transfer', 'cash'], true) ? $paymentMethod : 'cash';
    $stmt = $conn->prepare("INSERT INTO orders (user_id, total_price, payment_method, payment_status) VALUES (?, ?, ?, 'pending')");
    $stmt->bind_param('iis', $userId, $totalPrice, $paymentMethod);
    if (!$stmt->execute()) {
        $stmt->close();
        return null;
    }
    $orderId = (int) $conn->insert_id;
    $stmt->close();
    $ins = $conn->prepare("INSERT INTO order_items (order_id, product_id, fabric_id, color, size, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($cart as $line) {
        if (!is_array($line) || empty($line['product_id']) || !isset($products[(int) $line['product_id']])) {
            continue;
        }
        $pid = (int) $line['product_id'];
        $p = $products[$pid];
        $qty = max(1, (int) ($line['qty'] ?? 1));
        $fabricId = !empty($line['fabric_id']) ? (int) $line['fabric_id'] : (isset($fabricsCache[0]) ? (int) array_values($fabricsCache)[0]['id'] : 0);
        if ($fabricId === 0 && !empty($fabricsCache)) {
            $firstF = array_values($fabricsCache)[0];
            $fabricId = (int) $firstF['id'];
        }
        $surcharge = $fabricId && isset($fabricsCache[$fabricId]) ? (float) $fabricsCache[$fabricId]['surcharge_pct'] : 0;
        $unitPrice = isset($line['unit_price']) ? (int) $line['unit_price'] : calcUnitPrice((int) $p['price'], $surcharge);
        $lineTotal = $unitPrice * $qty;
        $color = isset($line['color']) ? (string) $line['color'] : '—';
        $size = isset($line['size']) ? (string) $line['size'] : '—';
        $ins->bind_param('iiissiii', $orderId, $pid, $fabricId, $color, $size, $qty, $unitPrice, $lineTotal);
        $ins->execute();
    }
    $ins->close();
    $_SESSION['cart'] = [];
    return $orderId;
}
