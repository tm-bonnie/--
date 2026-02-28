<?php
/**
 * Главная страница каталога: фильтр по категории, сортировка по цене, постраничный вывод товаров.
 * Внизу — блок карты и контактов (если $showMap = true).
 */
require_once __DIR__ . '/db.php';

$categorySlug = isset($_GET['category']) ? trim((string) $_GET['category']) : null;
$categoryId = ($categorySlug !== null && $categorySlug !== '') ? getCategoryIdBySlug($categorySlug) : null;
$categoriesList = getCategories();

$sort = isset($_GET['sort']) && $_GET['sort'] === 'price_desc' ? 'price_desc' : 'price_asc';
$page = max(1, (int) ($_GET['p'] ?? 1));

$all = getProducts($categoryId, $sort);
$total = count($all);
$perPage = defined('PRODUCTS_PER_PAGE') ? PRODUCTS_PER_PAGE : 12;
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$products = array_slice($all, $offset, $perPage);

$pageTitle = 'Каталог';
$metaDescription = 'Индивидуальный пошив: куртки, худи, футболки, брюки, пальто. Выбор ткани и размера.';
$showMap = true;
require_once __DIR__ . '/header.php';
?>

<section class="catalog-page">
    <!-- Фильтры по категории и сортировка -->
    <div class="catalog-toolbar">
        <div class="catalog-filters">
            <span class="filter-label">Категория</span>
            <a href="index.php?sort=<?= $sort === 'price_desc' ? 'price_desc' : 'price_asc' ?>" class="filter-btn <?= $categorySlug === null ? 'active' : '' ?>">Все</a>
            <?php foreach ($categoriesList as $c): ?>
                <a href="index.php?category=<?= urlencode($c['slug']) ?>&sort=<?= urlencode($sort) ?>" class="filter-btn <?= $categorySlug === $c['slug'] ? 'active' : '' ?>"><?= htmlspecialchars($c['name']) ?></a>
            <?php endforeach; ?>
        </div>
        <div class="catalog-sort">
            <span class="filter-label">Сортировка</span>
            <a href="index.php?<?= http_build_query(array_filter(['category' => $categorySlug, 'sort' => 'price_asc'])) ?>" class="filter-btn <?= $sort === 'price_asc' ? 'active' : '' ?>">По возрастанию цены</a>
            <a href="index.php?<?= http_build_query(array_filter(['category' => $categorySlug, 'sort' => 'price_desc'])) ?>" class="filter-btn <?= $sort === 'price_desc' ? 'active' : '' ?>">По убыванию цены</a>
        </div>
    </div>

    <!-- Сетка карточек товаров -->
    <div class="catalog-grid" id="catalog-grid">
        <?php foreach ($products as $p): ?>
            <?php
            $inFav = in_array((int) $p['id'], $_SESSION['favorites']);
            $priceFormatted = number_format((int) $p['price'], 0, '', ' ') . ' ₽';
            ?>
            <article class="product-card" data-id="<?= (int) $p['id'] ?>">
                <a href="product.php?id=<?= (int) $p['id'] ?>" class="product-card-image-link">
                    <div class="product-card-image">
                        <img src="<?= htmlspecialchars($p['image_path']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy" onerror="this.style.display='none';this.nextElementSibling?.classList.add('visible');">
                        <span class="product-card-placeholder">Фото</span>
                    </div>
                </a>
                <div class="product-card-body">
                    <h2 class="product-card-title"><a href="product.php?id=<?= (int) $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></a></h2>
                    <p class="product-card-price">от <?= $priceFormatted ?></p>
                    <div class="product-card-actions">
                        <button type="button" class="btn-fav <?= $inFav ? 'active' : '' ?>" data-id="<?= (int) $p['id'] ?>" aria-label="В избранное" title="В избранное">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="<?= $inFav ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                        </button>
                        <a href="product.php?id=<?= (int) $p['id'] ?>" class="btn btn-card-link">Выбрать параметры</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
    <nav class="pagination" aria-label="Навигация по страницам">
        <?php if ($page > 1): ?>
            <a href="index.php?<?= http_build_query(array_filter(['category' => $categorySlug, 'sort' => $sort, 'p' => $page - 1])) ?>" class="pagination-prev">Назад</a>
        <?php endif; ?>
        <span class="pagination-info">Страница <?= $page ?> из <?= $totalPages ?></span>
        <?php if ($page < $totalPages): ?>
            <a href="index.php?<?= http_build_query(array_filter(['category' => $categorySlug, 'sort' => $sort, 'p' => $page + 1])) ?>" class="pagination-next">Вперёд</a>
        <?php endif; ?>
    </nav>
    <?php endif; ?>
</section>

<!-- Блок карты и контактов -->
<section class="map-section" id="contacts">
    <h2>Как нас найти</h2>
    <div class="map-wrap" id="map-atelier" aria-label="Карта: г. Уфа, ул. Российская, д. 100/3"></div>
    <p class="map-address" style="margin-top: var(--space-m); text-align: center; font-size: var(--text-sm); color: var(--color-text-muted);">г. Уфа, ул. Российская, д. 100/3</p>
    <p style="text-align: center; margin-top: var(--space-xxs);"><a href="tel:+79968823100" style="color: var(--color-text);">+7 996 882 31 00</a></p>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
