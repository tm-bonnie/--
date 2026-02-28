<?php
/**
 * Страница товара: галерея, выбор цвета/размера/ткани/количества, пересчёт цены, добавление в корзину и избранное.
 */
require_once __DIR__ . '/db.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$product = getProductById($id);
if (!$product) {
    header('Location: index.php');
    exit;
}

$categories = getCategories();
$fabrics = getFabrics();

// Справочники для селектов
$colors = ['Чёрный', 'Белый', 'Серый', 'Синий', 'Бордовый', 'Бежевый', 'Оливковый', 'Коричневый'];
$sizes = ['44', '46', '48', '50', '52', '54', 'S', 'M', 'L', 'XL'];

$pageTitle = $product['name'];
$metaDescription = 'Индивидуальный пошив: ' . $product['name'] . '. Выбор ткани, цвета и размера.';
require_once __DIR__ . '/header.php';

$basePrice = (int) $product['price'];
$firstFabric = $fabrics[0] ?? null;
$surchargePct = $firstFabric ? (float) $firstFabric['surcharge_pct'] : 0;
$initialUnitPrice = calcUnitPrice($basePrice, $surchargePct);
$baseUrl = defined('BASE_URL') ? BASE_URL : '';
$csrf = csrf_token();
?>

<section class="product-page">
    <div class="product-page-inner">
        <a href="index.php" class="product-back">← Каталог</a>
        <div class="product-layout">
            <div class="product-gallery">
                <div class="product-image-wrap">
                    <img src="<?= htmlspecialchars($product['image_path']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="product-image" loading="lazy" onerror="this.style.display='none';this.nextElementSibling?.classList.add('visible');">
                    <span class="product-placeholder visible">Фото</span>
                </div>
            </div>
            <div class="product-detail">
                <p class="product-category"><?= htmlspecialchars($product['category_name'] ?? '') ?></p>
                <h1 class="product-title"><?= htmlspecialchars($product['name']) ?></h1>
                <p class="product-base-price">Базовая цена: <span id="product-base-price"><?= number_format($basePrice, 0, '', ' ') ?></span> ₽</p>

                <div class="product-options">
                    <div class="form-group">
                        <label for="product-color">Цвет</label>
                        <select id="product-color" name="color" class="product-select">
                            <?php foreach ($colors as $c): ?>
                                <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="product-size">Размер</label>
                        <select id="product-size" name="size" class="product-select">
                            <?php foreach ($sizes as $s): ?>
                                <option value="<?= htmlspecialchars($s) ?>"><?= htmlspecialchars($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="product-fabric">Ткань</label>
                        <select id="product-fabric" name="fabric_id" class="product-select">
                            <?php foreach ($fabrics as $f): ?>
                                <option value="<?= (int) $f['id'] ?>" data-surcharge="<?= htmlspecialchars((string) $f['surcharge_pct']) ?>"><?= htmlspecialchars($f['name']) ?> (<?= (float) $f['surcharge_pct'] > 0 ? '+' . $f['surcharge_pct'] . '%' : 'без надбавки' ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="product-qty">Количество</label>
                        <input type="number" id="product-qty" name="qty" value="1" min="1" max="99" class="product-input">
                    </div>
                </div>

                <div class="product-price-block">
                    <span class="product-price-label">Цена за единицу:</span>
                    <span class="product-price-value" id="product-unit-price"><?= number_format($initialUnitPrice, 0, '', ' ') ?> ₽</span>
                </div>
                <div class="product-total-block">
                    <span class="product-total-label">Итого:</span>
                    <span class="product-total-value" id="product-line-total"><?= number_format($initialUnitPrice, 0, '', ' ') ?> ₽</span>
                </div>

                <button type="button" class="btn btn-add-cart" id="product-add-cart" data-id="<?= (int) $product['id'] ?>" data-name="<?= htmlspecialchars($product['name']) ?>">Добавить в корзину</button>
                <button type="button" class="btn btn-outline btn-fav-product <?= in_array($id, $_SESSION['favorites']) ? 'active' : '' ?>" id="product-fav" data-id="<?= (int) $product['id'] ?>" aria-label="В избранное">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="<?= in_array($id, $_SESSION['favorites']) ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    Избранное
                </button>
            </div>
        </div>
    </div>
</section>

<script>
(function() {
    var basePrice = <?= (int) $basePrice ?>;
    var baseUrl = <?= json_encode($baseUrl) ?>;
    var csrfToken = <?= json_encode($csrf) ?>;

    /** Форматирование числа как цена с пробелами и ₽ */
    function formatPrice(num) {
        return (num + '').replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' ₽';
    }

    function getSurcharge() {
        var sel = document.getElementById('product-fabric');
        if (!sel || !sel.options[sel.selectedIndex]) return 0;
        return parseFloat(sel.options[sel.selectedIndex].getAttribute('data-surcharge') || 0);
    }
    function getQty() {
        var inp = document.getElementById('product-qty');
        return Math.max(1, Math.min(99, parseInt(inp && inp.value ? inp.value : 1, 10) || 1));
    }
    function calcUnitPrice() {
        return Math.round(basePrice * (1 + getSurcharge() / 100));
    }
    function updatePrice() {
        var unit = calcUnitPrice();
        var qty = getQty();
        var total = unit * qty;
        var unitEl = document.getElementById('product-unit-price');
        var totalEl = document.getElementById('product-line-total');
        if (unitEl) unitEl.textContent = formatPrice(unit);
        if (totalEl) totalEl.textContent = formatPrice(total);
    }

    ['product-fabric', 'product-qty'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener('change', updatePrice);
        if (id === 'product-qty' && el) el.addEventListener('input', updatePrice);
    });
    updatePrice();

    var addBtn = document.getElementById('product-add-cart');
    if (addBtn) {
        addBtn.addEventListener('click', function() {
            var productId = parseInt(this.dataset.id, 10);
            var color = document.getElementById('product-color');
            var size = document.getElementById('product-size');
            var fabric = document.getElementById('product-fabric');
            var qty = document.getElementById('product-qty');
            var form = new FormData();
            form.append('csrf_token', csrfToken);
            form.append('action', 'add_cart');
            form.append('product_id', productId);
            form.append('color', color && color.value ? color.value : '');
            form.append('size', size && size.value ? size.value : '');
            form.append('fabric_id', fabric && fabric.value ? fabric.value : '');
            form.append('qty', qty && qty.value ? qty.value : '1');
            var xhr = new XMLHttpRequest();
            xhr.open('POST', baseUrl + 'cart-actions.php');
            xhr.onload = function() {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data.ok) {
                        var badge = document.getElementById('cart-badge');
                        if (badge) badge.textContent = data.cart_count > 99 ? '99+' : data.cart_count;
                        else if (data.cart_count > 0) {
                            var trigger = document.getElementById('cart-trigger');
                            if (trigger) {
                                var b = document.createElement('span');
                                b.className = 'dock-badge';
                                b.id = 'cart-badge';
                                b.textContent = data.cart_count > 99 ? '99+' : data.cart_count;
                                trigger.appendChild(b);
                            }
                        }
                        var toastEl = document.getElementById('toast-container');
                        if (toastEl) {
                            var t = document.createElement('div');
                            t.className = 'toast toast-success';
                            t.textContent = 'Добавлено в корзину';
                            toastEl.appendChild(t);
                            setTimeout(function() { t.remove(); }, 3000);
                        }
                        var panel = document.getElementById('cart-panel');
                        if (panel) { panel.classList.add('open'); panel.setAttribute('aria-hidden', 'false'); }
                        if (typeof loadCartPanel === 'function') loadCartPanel();
                    }
                } catch (e) {}
            };
            xhr.send(form);
        });
    }

    var favBtn = document.getElementById('product-fav');
    if (favBtn) {
        favBtn.addEventListener('click', function() {
            var productId = parseInt(this.dataset.id, 10);
            var form = new FormData();
            form.append('csrf_token', csrfToken);
            form.append('action', 'toggle_favorite');
            form.append('product_id', productId);
            var xhr = new XMLHttpRequest();
            xhr.open('POST', baseUrl + 'cart-actions.php');
            xhr.onload = function() {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data.ok) {
                        favBtn.classList.toggle('active', data.in_favorites);
                        var svg = favBtn.querySelector('svg');
                        if (svg) svg.setAttribute('fill', data.in_favorites ? 'currentColor' : 'none');
                    }
                } catch (e) {}
            };
            xhr.send(form);
        });
    }
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
