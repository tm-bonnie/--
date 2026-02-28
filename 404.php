<?php
/** Страница 404: ответ 404 и ссылка на главную. */
http_response_code(404);
require_once __DIR__ . '/db.php';
$pageTitle = 'Страница не найдена';
require_once __DIR__ . '/header.php';
?>
<div class="error-page">
    <div class="error-card glass">
        <h1>404</h1>
        <p>Страница не найдена.</p>
        <a href="index.php" class="btn btn-inline">На главную</a>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
