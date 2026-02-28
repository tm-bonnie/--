<?php
/**
 * API корзины и избранного (POST).
 * Действия: add_cart, remove_cart, update_cart, toggle_favorite.
 * Обязательна проверка CSRF.
 */
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if ($token === '' || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid CSRF']);
    exit;
}

$action = trim((string) ($_POST['action'] ?? ''));
$productId = isset($_POST['product_id']) ? (int) $_POST['product_id'] : (isset($_POST['id']) ? (int) $_POST['id'] : 0);
$qty = isset($_POST['qty']) ? (int) $_POST['qty'] : 1;
$color = trim((string) ($_POST['color'] ?? ''));
$size = trim((string) ($_POST['size'] ?? ''));
$fabricId = isset($_POST['fabric_id']) ? (int) $_POST['fabric_id'] : 0;
$cartIndex = isset($_POST['cart_index']) ? (int) $_POST['cart_index'] : -1;

$cart = &$_SESSION['cart'];
if (!is_array($cart)) {
    $cart = [];
}

$defaultColor = 'Не указан';
$defaultSize = 'Не указан';
$fabrics = getFabrics();
$firstFabricId = !empty($fabrics) ? (int) $fabrics[0]['id'] : 0;

/** Отправка успешного ответа с счётчиками корзины и избранного */
$sendOk = function () {
    echo json_encode([
        'ok' => true,
        'cart_count' => cartCount(),
        'favorites_count' => favoritesCount(),
    ]);
};

// Добавление в корзину
if ($action === 'add_cart' && $productId > 0) {
    $product = getProductById($productId);
    if (!$product) {
        echo json_encode(['ok' => false, 'error' => 'Товар не найден']);
        exit;
    }
    $color = $color === '' ? $defaultColor : $color;
    $size = $size === '' ? $defaultSize : $size;
    if ($fabricId <= 0) {
        $fabricId = $firstFabricId;
    }
    $fabric = getFabricById($fabricId);
    $surcharge = $fabric ? (float) $fabric['surcharge_pct'] : 0;
    $unitPrice = calcUnitPrice((int) $product['price'], $surcharge);
    $qty = max(1, min(99, $qty));
    $cart[] = [
        'product_id' => $productId,
        'qty' => $qty,
        'color' => $color,
        'size' => $size,
        'fabric_id' => $fabricId,
        'unit_price' => $unitPrice,
    ];
    $sendOk();
    exit;
}

// Удаление позиции из корзины
if ($action === 'remove_cart' && $cartIndex >= 0 && isset($cart[$cartIndex])) {
    array_splice($cart, $cartIndex, 1);
    $sendOk();
    exit;
}

// Изменение количества
if ($action === 'update_cart' && $cartIndex >= 0 && isset($cart[$cartIndex])) {
    $qty = max(0, min(99, $qty));
    if ($qty < 1) {
        array_splice($cart, $cartIndex, 1);
    } else {
        $cart[$cartIndex]['qty'] = $qty;
    }
    $sendOk();
    exit;
}

// Переключение избранного
if ($action === 'toggle_favorite' && $productId > 0) {
    $fav = &$_SESSION['favorites'];
    if (!is_array($fav)) {
        $fav = [];
    }
    $key = array_search($productId, $fav);
    if ($key !== false) {
        array_splice($fav, $key, 1);
    } else {
        $fav[] = $productId;
    }
    echo json_encode([
        'ok' => true,
        'cart_count' => cartCount(),
        'favorites_count' => favoritesCount(),
        'in_favorites' => in_array($productId, $_SESSION['favorites']),
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Bad request']);
