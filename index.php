<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/layout.php';
database_required();
$services = all('SELECT * FROM services WHERE active=1 ORDER BY id LIMIT 3');
$masters = all('SELECT * FROM masters WHERE active=1 ORDER BY id LIMIT 3');
$reviews = all('SELECT * FROM reviews WHERE published=1 ORDER BY id DESC LIMIT 3');
$offer = one('SELECT * FROM promos WHERE active=1 ORDER BY id LIMIT 1');
page_start('Массаж и восстановление', 'home');
?>
<section class="hero"><div class="wrap hero-inner">
    <div class="hero-copy">
        <p class="eyebrow"><span></span> СТУДИЯ МАССАЖА И ВОССТАНОВЛЕНИЯ</p>
        <h1>Почувствуйте<br>лёгкость <em>в теле.</em></h1>
        <p class="lead">Восстановитесь после тренировки, снимите напряжение в плечах или просто выделите час для себя.</p>
        <div class="actions"><?= button('Записаться на массаж', booking_link()) ?><?= button('Смотреть услуги', 'services.php', 'btn-outline') ?></div>
        <div class="hero-note"><?= icon('pin') ?> Мытищи <span></span> Будни с 10:00 до 21:00</div>
    </div>
    <div class="hero-visual">
        <picture><source media="(max-width: 620px)" srcset="assets/hero-small.webp"><img src="assets/hero.webp" alt="Ручной массаж плеч в тёплом кабинете студии" width="900" height="600" fetchpriority="high"></picture>
        <div class="hero-caption"><span>MOVE STUDIO</span><strong>Ручной массаж</strong></div>
    </div>
</div></section>
<section class="benefits"><div class="wrap benefit-grid">
    <div><?= icon('hand') ?><span><strong>Массаж под вашу задачу</strong><small>От мягкого до интенсивного</small></span></div>
    <div><?= icon('clock') ?><span><strong>Сеансы от 30 минут</strong><small>Удобно даже в плотный день</small></span></div>
    <div><?= icon('spark') ?><span><strong>Простая онлайн-запись</strong><small>Выберите мастера и время</small></span></div>
</div></section>
<section class="wrap section">
    <div class="section-head"><div><p class="eyebrow"><span></span> МЕНЮ СТУДИИ</p><h2>Массаж под ваш ритм</h2><p>Сравните техники, длительность и цены.</p></div><?= button('Все услуги', 'services.php', 'btn-outline') ?></div>
    <div class="grid three"><?php foreach ($services as $service) { service_card($service); } ?></div>
    <?php if (!$services): ?><p class="panel">Каталог скоро обновится.</p><?php endif; ?>
</section>
<?php if ($offer): ?>
<section class="wrap"><div class="feature">
    <img loading="lazy" src="<?= e(asset($offer['image'] === 'hero.webp' ? 'ritual.webp' : $offer['image'])) ?>" alt="" width="720" height="470">
    <div class="feature-body"><p class="eyebrow"><span></span> ПРЕДЛОЖЕНИЕ СТУДИИ</p><span class="offer-badge"><?= e($offer['badge']) ?></span><h2><?= e($offer['name']) ?></h2><p><?= e($offer['summary']) ?> · <?= e($offer['price_label']) ?></p><?= button('Смотреть условия', 'promos.php#offer-' . $offer['id'], 'btn-cream') ?></div>
</div></section>
<?php endif; ?>
<section class="wrap section">
    <div class="section-head"><div><p class="eyebrow"><span></span> КОМАНДА</p><h2>Руки, которым доверяют</h2><p>Познакомьтесь с мастерами и их подходом к сеансу.</p></div><?= button('Все мастера', 'masters.php', 'btn-outline') ?></div>
    <div class="grid three"><?php foreach ($masters as $master) { master_card($master); } ?></div>
    <?php if (!$masters): ?><p class="panel">Состав команды скоро обновится.</p><?php endif; ?>
</section>
<?php if ($reviews): ?><section class="tint"><div class="wrap section"><div class="section-head"><div><p class="eyebrow"><span></span> ПОСЛЕ ВИЗИТА</p><h2>Гости о студии</h2></div><?= button('Все отзывы', 'reviews.php', 'btn-outline') ?></div><div class="grid three"><?php foreach ($reviews as $review) { review_card($review); } ?></div></div></section><?php endif; ?>
<section class="wrap section split"><div><p class="eyebrow"><span></span> ПЕРВЫЙ ВИЗИТ</p><h2>Перед сеансом</h2><p class="lead">Пара деталей, чтобы провести время в студии спокойно.</p></div><div class="faq"><?php faq([
    'Как выбрать массаж?' => 'В каталоге есть фильтры по задачам. Сравните длительность и интенсивность. Если сомневаетесь, укажите это в комментарии к записи.',
    'Когда приходить?' => 'Удобно прийти за 10 минут до сеанса. Будет время переодеться и обсудить пожелания с мастером.',
    'Что будет после записи?' => 'Сайт покажет номер заявки. Администратор свяжется по телефону и подтвердит визит.',
]); ?></div></section>
<?php cta(); page_end(); ?>
