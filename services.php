<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/layout.php';
database_required();
$categories = all('SELECT DISTINCT category FROM services WHERE active=1 ORDER BY category');
$category = get('category');
$selected = in_array($category, array_column($categories, 'category'), true) ? $category : '';
$services = $selected ? all('SELECT * FROM services WHERE active=1 AND category=? ORDER BY id', [$selected]) : all('SELECT * FROM services WHERE active=1 ORDER BY id');
page_start('Услуги и цены', 'services');
intro('КАТАЛОГ', 'Услуги и цены', 'От короткого сеанса для спины до полного ритуала. Найдите свой формат по цели, времени и стоимости.', 'sport.webp');
?>
<section class="wrap section">
    <div class="section-head"><div><p class="eyebrow"><span></span> НАЙДИТЕ СВОЙ ФОРМАТ</p><h2>Меню массажа</h2></div><span class="muted">Услуг в подборке · <?= count($services) ?></span></div>
    <nav class="chips" aria-label="Фильтр по цели"><a href="services.php" <?= !$selected ? 'aria-current="page"' : '' ?>>Все услуги</a><?php foreach ($categories as $item): ?><a href="?category=<?= rawurlencode($item['category']) ?>" <?= $selected === $item['category'] ? 'aria-current="page"' : '' ?>><?= e($item['category']) ?></a><?php endforeach; ?></nav>
    <div class="grid three"><?php foreach ($services as $service) { service_card($service); } ?></div>
    <?php if (!$services): ?><p class="panel">Каталог скоро обновится.</p><?php endif; ?>
</section>
<section class="tint"><div class="wrap section"><p class="eyebrow"><span></span> КАК ПРОХОДИТ СЕАНС</p><h2>От выбора до визита</h2><div class="grid three steps"><article><span>01</span><h3>Выберите технику</h3><p>Посмотрите длительность, стоимость и описание каждой услуги.</p></article><article><span>02</span><h3>Оставьте заявку</h3><p>Укажите мастера и свободное время. Запись появится в журнале студии.</p></article><article><span>03</span><h3>Обсудите пожелания</h3><p>Мастер уточнит комфортную интенсивность и зоны внимания в начале сеанса.</p></article></div></div></section>
<?php cta(); page_end(); ?>
