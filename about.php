<?php
/**
 * Страница «О нас»: информация о бренде, материалах, производстве, доставке.
 */
require_once __DIR__ . '/db.php';

$pageTitle = 'О нас';
$metaDescription = 'О бренде Elegance — премиальная одежда.';
require_once __DIR__ . '/header.php';
?>
<div class="about-page">
    <section class="about-block about-left">
        <h2>О бренде</h2>
        <p>Elegance — это премиальная одежда с акцентом на качество материалов и крой. Мы создаём вещи, которые остаются в гардеробе на годы.</p>
    </section>
    <div class="about-divider"></div>
    <section class="about-block about-right">
        <h2>Материалы</h2>
        <p>Используем натуральные и смесовые ткани от проверенных поставщиков. Подкладка и фурнитура подбираются под каждое изделие.</p>
    </section>
    <div class="about-divider"></div>
    <section class="about-block about-left">
        <h2>Производство</h2>
        <p>Контроль качества на каждом этапе. Усиление швов в зонах нагрузки и соблюдение технологий пошива обеспечивают долговечность.</p>
    </section>
    <div class="about-divider"></div>
    <section class="about-block about-right">
        <h2>Доставка и возврат</h2>
        <p>Удобная доставка по России. Возврат в течение 14 дней при сохранении товарного вида и этикеток.</p>
    </section>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
