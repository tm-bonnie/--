</main>

<!-- Подвал: ссылки по разделам и правовая информация -->
<footer class="site-footer">
    <div class="footer-grid">
        <div class="footer-col">
            <h4>Магазин</h4>
            <ul>
                <li><a href="index.php">Каталог</a></li>
                <li><a href="index.php?category=kurtki">Куртки</a></li>
                <li><a href="index.php?category=hudi">Худи</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Категории</h4>
            <ul>
                <li><a href="index.php?category=futbolki">Футболки</a></li>
                <li><a href="index.php?category=bryuki">Брюки</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Информация</h4>
            <ul>
                <li><a href="about.php">О нас</a></li>
                <li><a href="index.php#contacts">Контакты</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Аккаунт</h4>
            <ul>
                <li><a href="profile.php">Профиль</a></li>
                <li><a href="login.php">Вход</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Правовая информация</h4>
            <ul>
                <li><a href="privacy.php">Политика конфиденциальности</a></li>
                <li><a href="terms.php">Условия использования</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-divider"></div>
    <div class="footer-bottom">
        <p class="footer-copy">&copy; <?= date('Y') ?> <?= htmlspecialchars(SITE_NAME) ?>. Все права защищены.</p>
    </div>
</footer>

<!-- Боковая панель корзины -->
<div class="cart-panel" id="cart-panel" aria-hidden="true">
    <div class="cart-panel-backdrop" id="cart-panel-backdrop"></div>
    <div class="cart-panel-drawer">
        <div class="cart-panel-header">
            <h2>Корзина</h2>
            <button type="button" class="cart-panel-close" id="cart-panel-close" aria-label="Закрыть">&times;</button>
        </div>
        <div class="cart-panel-body" id="cart-panel-body">
            <div class="cart-skeleton" id="cart-skeleton"></div>
            <div class="cart-content" id="cart-content"></div>
            <div class="cart-empty" id="cart-empty">Корзина пуста</div>
        </div>
        <div class="cart-panel-footer" id="cart-panel-footer">
            <div class="cart-summary">
                <span>Подытог:</span> <span id="cart-subtotal">0 ₽</span>
            </div>
            <div class="cart-summary">
                <span>НДС <?= defined('VAT_RATE') ? (int) VAT_RATE : 20 ?>%:</span> <span id="cart-vat">0 ₽</span>
            </div>
            <div class="cart-summary cart-total">
                <span>Итого:</span> <span id="cart-total">0 ₽</span>
            </div>
            <a href="checkout.php" class="btn btn-checkout" id="cart-checkout-btn">Оформить заказ</a>
        </div>
    </div>
</div>

<!-- Боковая панель избранного -->
<div class="favorites-panel" id="favorites-panel" aria-hidden="true">
    <div class="favorites-panel-backdrop" id="favorites-panel-backdrop"></div>
    <div class="favorites-panel-drawer">
        <div class="favorites-panel-header">
            <h2>Избранное</h2>
            <button type="button" class="favorites-panel-close" id="favorites-panel-close" aria-label="Закрыть">&times;</button>
        </div>
        <div class="favorites-panel-body" id="favorites-panel-body">
            <div class="favorites-skeleton" id="favorites-skeleton"></div>
            <div class="favorites-content" id="favorites-content"></div>
            <div class="favorites-empty" id="favorites-empty">В избранном пока ничего нет</div>
        </div>
    </div>
</div>

<div id="toast-container" class="toast-container" aria-live="polite"></div>

<?php if (!empty($showMap)): ?>
<script src="https://api-maps.yandex.ru/2.1/?lang=ru_RU<?= (defined('YANDEX_MAPS_API_KEY') && YANDEX_MAPS_API_KEY !== '') ? '&apikey=' . urlencode(YANDEX_MAPS_API_KEY) : '' ?>"></script>
<?php endif; ?>
<script>window.BASE_URL = <?= json_encode(defined('BASE_URL') ? BASE_URL : '') ?>;</script>
<script src="<?= htmlspecialchars(defined('BASE_URL') ? BASE_URL : '') ?>app.js"></script>
</body>
</html>
