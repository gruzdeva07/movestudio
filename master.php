<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/layout.php';
database_required();
$master = one('SELECT * FROM masters WHERE slug=? AND active=1', [get('slug')]);
if (!$master) { missing(); }
page_start($master['name'], 'masters', $master['summary']);
?>
<section class="wrap section profile">
    <img src="<?= e(asset($master['image'])) ?>" alt="<?= e($master['name']) ?>" width="420" height="510" fetchpriority="high">
    <div class="prose"><a class="text-link" href="masters.php">← Все мастера</a><p class="eyebrow"><span></span> МАСТЕР СТУДИИ</p><h1><?= e($master['name']) ?></h1><p class="lead"><?= e($master['specialty']) ?></p><div class="chips"><span>Стаж · <?= e($master['experience']) ?></span></div><p><?= e($master['summary']) ?></p><h2>Как работает мастер</h2><p><?= e($master['description']) ?></p><?= button('Выбрать сеанс', booking_link(['master' => $master['id']])) ?></div>
</section>
<section class="tint"><div class="wrap section narrow"><p class="eyebrow"><span></span> ПЕРВЫЙ ВИЗИТ</p><h2>Что обсудить перед началом</h2><p class="lead">Скажите, где вам хочется больше внимания, какие прикосновения комфортны и есть ли ограничения. Это поможет мастеру подобрать темп и интенсивность.</p></div></section>
<?php page_end(); ?>
