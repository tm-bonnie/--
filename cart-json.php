<?php
/**
 * JSON-выдача содержимого корзины для боковой панели.
 * Возвращает: items (позиции с названием, ценой, количеством), subtotal, vat, total.
 */
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

$cart = is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : [];

// Собираем id товаров и загружаем данные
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

$items = [];
$subtotal = 0;
$index = 0;

foreach ($cart as $line) {
    if (!is_array($line) || empty($line['product_id'])) {
        continue;
    }
    $pid = (int) $line['product_id'];
    if (!isset($products[$pid])) {
        continue;
    }
    $p = $products[$pid];
    $qty = max(1, (int) ($line['qty'] ?? 1));
    $fabricId = (int) ($line['fabric_id'] ?? 0);
    $surcharge = 0;
    $fabricName = '';
    if ($fabricId && isset($fabricsCache[$fabricId])) {
        $surcharge = (float) $fabricsCache[$fabricId]['surcharge_pct'];
        $fabricName = $fabricsCache[$fabricId]['name'];
    }
    $unitPrice = isset($line['unit_price']) ? (int) $line['unit_price'] : calcUnitPrice((int) $p['price'], $surcharge);
    $lineTotal = $unitPrice * $qty;
    $subtotal += $lineTotal;
    $items[] = [
        'cart_index' => $index,
        'id' => $pid,
        'name' => $p['name'],
        'image_path' => $p['image_path'] ?? '',
        'color' => $line['color'] ?? '—',
        'size' => $line['size'] ?? '—',
        'fabric' => $fabricName ?: '—',
        'qty' => $qty,
        'unit_price' => $unitPrice,
        'sum' => $lineTotal,
    ];
    $index++;
}

$vatRate = defined('VAT_RATE') ? (float) VAT_RATE : 20;
$vat = (int) round($subtotal * $vatRate / 100, 0);
$total = $subtotal + $vat;

echo json_encode([
    'items' => $items,
    'subtotal' => $subtotal,
    'vat' => $vat,
    'total' => $total,
    'vat_rate' => $vatRate,
]);
