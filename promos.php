<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/layout.php';
database_required();
$promos = all('SELECT p.*, s.active AS service_active FROM promos p LEFT JOIN services s ON s.id=p.service_id WHERE p.active=1 ORDER BY p.id');
page_start('Акции и абонементы', 'promos');
intro('ПРЕДЛОЖЕНИЯ', 'Больше времени для себя', 'Первый визит, регулярные сеансы и подарочные сертификаты. Условия каждого предложения собраны на этой странице.', 'ritual.webp');
?>
<section class="wrap section"><div class="section-head"><div><p class="eyebrow"><span></span> СПЕЦИАЛЬНЫЕ УСЛОВИЯ</p><h2>Акции и абонементы</h2></div></div>
<div class="offers"><?php foreach ($promos as $offer): ?>
<article id="offer-<?= e($offer['id']) ?>" class="offer-row"><img loading="lazy" src="<?= e(asset($offer['image'])) ?>" alt="" width="540" height="360">
    <div><span class="tag static"><?= e($offer['badge']) ?></span><h3><?= e($offer['name']) ?></h3><p class="lead"><?= e($offer['summary']) ?></p><p><?= e($offer['description']) ?></p><div class="offer-foot"><strong><?= e($offer['price_label']) ?></strong><?php if (!$offer['service_id'] || $offer['service_active']): ?><?= button($offer['service_id'] ? 'Выбрать время' : 'Как оформить', $offer['service_id'] ? booking_link(['service' => $offer['service_id'], 'promo' => $offer['id']]) : 'contacts.php') ?><?php else: ?><span class="muted">Запись временно недоступна</span><?php endif; ?></div></div></article>
<?php endforeach; ?><?php if (!$promos): ?><p class="panel">Новые предложения появятся здесь.</p><?php endif; ?></div>
</section>
<section class="tint"><div class="wrap section split"><div><p class="eyebrow"><span></span> УСЛОВИЯ</p><h2>Вопросы об абонементах</h2></div><div class="faq"><?php faq([
    'Нужно ли платить на сайте?' => 'Оплата проходит в студии. На сайте можно отправить заявку на первый визит.',
    'Как записаться по акции?' => 'Нажмите «Выбрать время» у нужного предложения. Название акции будет видно в форме и заявке.',
    'Можно ли подарить массаж?' => 'В студии можно оформить подарочный сертификат. Получатель самостоятельно выберет услугу и время.',
]); ?></div></div></section>
<?php cta(); page_end(); ?>
