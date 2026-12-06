<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/layout.php';
database_required();
$item = one('SELECT * FROM services WHERE slug=? AND active=1', [get('slug')]);
if (!$item) { missing(); }
$others = all('SELECT * FROM services WHERE active=1 AND id<>? ORDER BY id LIMIT 3', [$item['id']]);
page_start($item['name'], 'services', $item['summary']);
intro($item['category'], $item['name'], $item['summary'], $item['image']);
?>
<section class="wrap section split">
    <div class="prose"><a class="text-link" href="services.php">← Все услуги</a><h2>Как проходит сеанс</h2><p class="lead"><?= e($item['description']) ?></p><h3>Что рассказать мастеру</h3><p>Опишите, где чувствуете напряжение и какая интенсивность вам подходит. Ощущения можно обсуждать в любой момент сеанса.</p><h3>После сеанса</h3><p>В студии можно выпить воды и спокойно собраться. Если вы хотите продолжить курс, спросите администратора об абонементах.</p></div>
    <aside class="panel price-box"><p class="eyebrow"><span></span> ВАШ СЕАНС</p><strong><?= money($item['price']) ?></strong><p class="meta"><?= icon('clock') ?> <?= e($item['minutes']) ?> минут · разовое посещение</p><?= button('Выбрать время', booking_link(['service' => $item['id']])) ?><p class="muted">Оплата в студии после визита.</p></aside>
</section>
<?php if ($others): ?><section class="tint"><div class="wrap section"><div class="section-head"><h2>Другие форматы</h2></div><div class="grid three"><?php foreach ($others as $other) { service_card($other); } ?></div></div></section><?php endif; ?>
<?php page_end(); ?>
