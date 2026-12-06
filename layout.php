<?php
function icon(string $name): string
{
    $paths = [
        'mark' => '<path d="M2 13c4 0 4-7 8-7s4 7 8 7c2 0 3-2 4-3M2 19c4 0 4-7 8-7s4 7 8 7c2 0 3-2 4-3"/>',
        'arrow' => '<path d="M4 12h15m-6-6 6 6-6 6"/>',
        'out' => '<path d="M6 18 18 6M8 6h10v10"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'pin' => '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
        'spark' => '<path d="M12 2c0 6 4 10 10 10-6 0-10 4-10 10 0-6-4-10-10-10 6 0 10-4 10-10Z"/>',
        'hand' => '<path d="M3 14l4 4h8l6-6c-1-2-3-2-5 0l-2 2h-4m-7 0 4-4h5a2 2 0 0 1 0 4m0-8 2 2 4-4"/>',
        'menu' => '<path d="M3 7h18M3 12h18M3 17h18"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
    ];
    return '<svg class="icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' . $paths[$name] . '</svg>';
}
function logo(): string
{
    return '<a class="brand" href="index.php" aria-label="MOVE STUDIO — главная"><svg class="brand-emblem" aria-hidden="true" viewBox="0 0 48 48" fill="none"><rect x="1" y="1" width="46" height="46" rx="24" stroke="currentColor"/><path d="M12 32V16l12 13 12-13v16" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg><span class="brand-wordmark">MOVE<span class="brand-small">MASSAGE &amp; RECOVERY</span></span></a>';
}
function button(string $label, string $url, string $class = ''): string
{
    return '<a class="btn ' . e($class) . '" href="' . e($url) . '">' . e($label) . icon('arrow') . '</a>';
}
function page_start(string $title, string $page = '', string $description = 'Студия массажа и восстановления. Выберите технику, мастера и удобное время для визита.'): void
{
    $navigation = ['services' => 'Услуги', 'masters' => 'Мастера', 'promos' => 'Акции', 'reviews' => 'Отзывы', 'contacts' => 'Контакты'];
    ?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="<?= e($description) ?>">
<?php if (in_array($page, ['admin', 'booking', 'setup', 'account'], true)): ?><meta name="robots" content="noindex"><?php endif; ?>
<title><?= e($title) ?> | MOVE STUDIO</title>
<link rel="icon" href="assets/favicon.svg?v=2" type="image/svg+xml">
<link rel="stylesheet" href="styles.css?v=2">
<script src="app.js" defer></script>
</head>
<body>
<a class="skip" href="#main">К содержанию</a>
<header class="site-header">
    <div class="wrap header-inner">
        <?= logo() ?>
        <nav id="site-nav" class="site-nav" aria-label="Разделы сайта">
            <?php foreach ($navigation as $slug => $label): ?>
                <a href="<?= e($slug) ?>.php" <?= $page === $slug ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="header-actions"><a class="btn btn-outline btn-small header-login" href="account.php" <?= $page === 'account' ? 'aria-current="page"' : '' ?>><?= admin_signed_in() ? 'Панель' : (!empty($_SESSION['user_id']) ? 'Аккаунт' : 'Войти') ?></a><?= button('Записаться', booking_link(), 'btn-small') ?><button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Меню"><?= icon('menu') ?></button></div>
    </div>
</header>
<main id="main">
<?php
}
function page_end(): void
{
    ?>
</main>
<footer class="site-footer">
    <div class="wrap">
        <div class="footer-grid">
            <div><?= logo() ?><p>Студия массажа и восстановления.<br>Время, которое можно оставить себе.</p></div>
            <div><strong>Студия</strong><a href="services.php">Услуги</a><a href="masters.php">Мастера</a><a href="promos.php">Акции и абонементы</a></div>
            <div><strong>Визит</strong><a href="booking.php">Онлайн-запись</a><a href="contacts.php">Контакты и режим работы</a><a href="reviews.php">Отзывы гостей</a></div>
            <div><strong>Часы работы</strong><span>Будни 10:00–21:00</span><span>Выходные 10:00–18:00</span></div>
        </div>
        <div class="footer-bottom"><span>© <?= date('Y') ?> MOVE STUDIO</span><span>Учебный проект · демонстрационные данные</span><a href="privacy.php">Данные в формах</a></div>
    </div>
</footer>
</body>
</html>
<?php
}
function intro(string $label, string $title, string $description, string $image = ''): void
{
    ?>
<section class="intro <?= $image ? 'intro-photo' : '' ?>"><div class="wrap intro-inner">
    <div><a class="crumb" href="index.php">Главная</a><span class="crumb-divider"> / </span><span class="crumb"><?= e($label) ?></span>
    <p class="eyebrow"><span></span><?= e($label) ?></p>
    <h1><?= e($title) ?></h1><p class="lead"><?= e($description) ?></p></div>
    <?php if ($image): ?><img src="<?= e(asset($image)) ?>" alt="" width="720" height="470" fetchpriority="high"><?php endif; ?>
</div></section>
<?php
}
function service_card(array $item): void
{
    $url = 'service.php?slug=' . rawurlencode($item['slug']);
    ?>
<article class="card">
    <a href="<?= e($url) ?>" class="card-image" aria-label="<?= e($item['name']) ?>"><img loading="lazy" src="<?= e(asset($item['image'])) ?>" alt="" width="640" height="420"><span class="tag"><?= e($item['category']) ?></span></a>
    <div class="card-body"><div class="meta"><?= icon('clock') ?> <?= e($item['minutes']) ?> мин</div>
        <h3><a href="<?= e($url) ?>"><?= e($item['name']) ?></a></h3><p><?= e($item['summary']) ?></p>
        <div class="card-foot"><strong><?= money($item['price']) ?></strong><a class="round" href="<?= e($url) ?>" aria-label="Подробнее: <?= e($item['name']) ?>"><?= icon('out') ?></a></div>
    </div>
</article>
<?php
}
function master_card(array $item): void
{
    $url = 'master.php?slug=' . rawurlencode($item['slug']);
    ?>
<article class="card master-card">
    <a href="<?= e($url) ?>" class="card-image" aria-label="<?= e($item['name']) ?>"><img loading="lazy" src="<?= e(asset($item['image'])) ?>" alt="" width="420" height="510"><span class="tag">В профессии · <?= e($item['experience']) ?> <?= $item['experience'] === 1 ? 'год' : ($item['experience'] >= 2 && $item['experience'] <= 4 ? 'года' : 'лет') ?></span></a>
    <div class="card-body"><div class="meta"><?= e($item['specialty']) ?></div><h3><a href="<?= e($url) ?>"><?= e($item['name']) ?></a></h3><p><?= e($item['summary']) ?></p>
    <div class="card-foot"><a class="text-link" href="<?= e($url) ?>">О мастере <?= icon('arrow') ?></a></div></div>
</article>
<?php
}
function review_card(array $review): void
{
    ?>
<article class="review"><div class="stars" aria-label="<?= e($review['rating']) ?> из 5"><?= str_repeat('★', (int) $review['rating']) ?><?= str_repeat('☆', 5 - (int) $review['rating']) ?></div>
<blockquote>«<?= e($review['body']) ?>»</blockquote><div class="review-person"><strong><?= e($review['name']) ?></strong><span><?= e($review['service_label']) ?></span></div></article>
<?php
}
function cta(): void
{
    ?>
<section class="wrap section"><div class="cta"><div><p class="eyebrow"><span></span>ВРЕМЯ ДЛЯ СЕБЯ</p><h2>Увидимся в студии?</h2><p>Выберите сеанс и время. Администратор подтвердит заявку по телефону.</p></div><?= button('Записаться на массаж', booking_link(), 'btn-cream') ?></div></section>
<?php
}
function faq(array $items): void
{
    foreach ($items as $question => $answer) {
        echo '<details><summary>' . e($question) . '<span aria-hidden="true">+</span></summary><p>' . e($answer) . '</p></details>';
    }
}
function missing(): never
{
    http_response_code(404);
    page_start('Страница не найдена');
    intro('404', 'Такой страницы нет', 'Вернитесь в каталог или выберите другой раздел.');
    echo '<div class="wrap section">' . button('На главную', 'index.php') . '</div>';
    page_end();
    exit;
}
