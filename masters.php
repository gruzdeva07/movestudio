<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/layout.php';
database_required();
$masters = all('SELECT * FROM masters WHERE active=1 ORDER BY id');
page_start('Мастера студии', 'masters');
intro('КОМАНДА', 'Познакомьтесь с мастерами', 'У каждого мастера свой подход. В профиле можно узнать о специализации и сразу выбрать время.', 'studio.webp');
?>
<section class="wrap section"><div class="section-head"><div><p class="eyebrow"><span></span> ЛЮДИ СТУДИИ</p><h2>Команда MOVE STUDIO</h2></div></div><div class="grid three"><?php foreach ($masters as $master) { master_card($master); } ?></div><?php if (!$masters): ?><p class="panel">Состав команды скоро обновится.</p><?php endif; ?></section>
<section class="tint"><div class="wrap section split"><div><p class="eyebrow"><span></span> ВАШ ВЫБОР</p><h2>Найдите свой подход</h2></div><div class="faq"><?php faq([
    'К кому записаться впервые?' => 'Откройте профили и сравните подходы. Если хочется спокойного темпа, обратите внимание на тех, кто работает с мягкими техниками.',
    'Можно ли выбрать конкретного мастера?' => 'Да. Нажмите кнопку записи в профиле, и мастер уже будет выбран в форме.',
    'Как обсудить интенсивность?' => 'Расскажите мастеру о предпочтениях до начала и давайте обратную связь по ходу сеанса.',
]); ?></div></div></section>
<?php cta(); page_end(); ?>
