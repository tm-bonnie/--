<?php
/**
 * JSON списка избранных товаров (только id и данные для отображения). Не смешивается с корзиной.
 */
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

$fav = $_SESSION['favorites'] ?? [];
if (!is_array($fav)) {
    $fav = [];
}
$fav = array_values(array_unique(array_map('intval', $fav)));
$products = getProductsByIds($fav);

$items = [];
foreach ($fav as $id) {
    if (!isset($products[$id])) {
        continue;
    }
    $p = $products[$id];
    $items[] = [
        'id' => (int) $p['id'],
        'name' => $p['name'],
        'price' => (int) $p['price'],
        'image_path' => $p['image_path'] ?? '',
        'slug' => $p['slug'] ?? '',
    ];
}

echo json_encode(['items' => $items]);
