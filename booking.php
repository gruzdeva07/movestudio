<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/layout.php';
database_required();
$services = all('SELECT * FROM services WHERE active=1 ORDER BY id');
$masters = all('SELECT * FROM masters WHERE active=1 ORDER BY id');
$promo = active('promos', (int) (post('promo') ?: get('promo')));
$serviceId = (int) ($promo['service_id'] ?? (post('service') ?: get('service')));
$masterId = (int) (post('master') ?: get('master'));
$serviceIds = array_map('intval', array_column($services, 'id'));
$masterIds = array_map('intval', array_column($masters, 'id'));
$date = post('date') ?: (new DateTimeImmutable('tomorrow'))->format('Y-m-d');
$time = post('time') ?: post('manual_time');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = post('name');
    $phone = preg_replace('/[^0-9]/', '', post('phone'));
    $note = post('note');
    $day = appointment_day(post('date'));
    if (!valid_text($name, 2, 80) || !preg_match('/^\+?[0-9 ()-]{10,24}$/D', post('phone')) || strlen($phone) < 10 || strlen($phone) > 15 || !valid_text($note, 0, 500)) {
        $error = 'Проверьте имя, номер телефона и длину комментария.';
    } elseif (!$day || !$time || !in_array($serviceId, $serviceIds, true) || !in_array($masterId, $masterIds, true)) {
        $error = 'Выберите услугу, мастера, дату и время сеанса.';
    } elseif (post('consent') !== '1') {
        $error = 'Подтвердите согласие на сохранение данных заявки.';
    } else {
        try {
            if (post('promo') && !$promo) {
                throw new DomainException('Предложение уже недоступно. Выберите обычную запись или другую акцию.');
            }
            $reference = reserve(['service' => $serviceId, 'master' => $masterId, 'promo' => (int) ($promo['id'] ?? 0),
                'name' => $name, 'phone' => (str_starts_with(post('phone'), '+') ? '+' : '') . $phone,
                'note' => $note, 'day' => $day, 'time' => $time]);
            flash('booking', $reference . ' · ' . $day->format('d.m.Y') . ' в ' . $time);
            go('booking.php');
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $error = 'Не удалось сохранить заявку. Пожалуйста, попробуйте ещё раз.';
        }
    }
}
$success = flash('booking');
page_start('Онлайн-запись', 'booking');
intro('ОНЛАЙН-ЗАПИСЬ', 'Найдите время для себя', 'Выберите услугу, мастера и свободное время. После отправки заявки покажем её номер.');
?>
<section class="wrap section booking-grid">
    <div class="panel form-panel">
    <?php if ($success): ?>
        <div class="success-mark"><?= icon('check') ?></div><h2>Заявка принята</h2><p class="lead"><?= e($success) ?></p><p>Сохраните номер. Статус заявки — «Новая». Администратор подтвердит визит по телефону.</p><?= button('На главную', 'index.php', 'btn-outline') ?>
    <?php elseif (!$services || !$masters): ?>
        <h2>Запись временно закрыта</h2><p>Попробуйте зайти позже, когда каталог и расписание будут обновлены.</p><?= button('На главную', 'index.php', 'btn-outline') ?>
    <?php else: ?>
        <h2>Детали визита</h2>
        <?php if ($promo): ?><p class="notice">Предложение: <strong><?= e($promo['name']) ?></strong> · <?= e($promo['price_label']) ?>. <a class="text-link" href="booking.php">Убрать</a></p><?php endif; ?>
        <?php if ($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
        <form method="post" action="booking.php" class="form" id="booking-form" data-selected-time="<?= e($time) ?>">
            <?= csrf() ?><input type="hidden" name="promo" value="<?= e($promo['id'] ?? '') ?>">
            <div class="form-row">
            <label>Услуга<select name="service" required <?= !empty($promo['service_id']) ? 'disabled' : '' ?>><option value="">Выберите услугу</option><?php foreach ($services as $item): ?><option value="<?= e($item['id']) ?>" <?= $serviceId === (int) $item['id'] ? 'selected' : '' ?>><?= e($item['name']) ?> · <?= e($item['minutes']) ?> мин</option><?php endforeach; ?></select></label>
            <label>Мастер<select name="master" required><option value="">Выберите мастера</option><?php foreach ($masters as $item): ?><option value="<?= e($item['id']) ?>" <?= $masterId === (int) $item['id'] ? 'selected' : '' ?>><?= e($item['name']) ?></option><?php endforeach; ?></select></label>
            </div>
            <div class="form-row">
            <label>Дата<input name="date" type="date" value="<?= e($date) ?>" min="<?= date('Y-m-d') ?>" max="<?= (new DateTimeImmutable('+30 days'))->format('Y-m-d') ?>" required></label>
            <label id="slot-field" hidden>Свободное время<select name="time" disabled><option value="">Выберите дату и мастера</option></select></label>
            <noscript><label>Желаемое время<input type="time" name="manual_time" min="10:00" max="20:30" step="900" value="<?= e($time) ?>" required></label></noscript>
            </div>
            <p id="slot-message" class="muted" aria-live="polite" hidden></p>
            <div class="form-row">
            <label>Ваше имя<input name="name" value="<?= e(post('name')) ?>" autocomplete="name" minlength="2" maxlength="80" required placeholder="Как к вам обращаться"></label>
            <label>Телефон<input type="tel" name="phone" value="<?= e(post('phone')) ?>" autocomplete="tel" maxlength="24" required placeholder="+7 (___) ___-__-__"></label>
            </div>
            <label>Пожелания <small>необязательно</small><textarea name="note" rows="3" maxlength="500" placeholder="Например, предпочитаю мягкое давление"><?= e(post('note')) ?></textarea></label>
            <label class="checkbox"><input type="checkbox" name="consent" value="1" <?= post('consent') === '1' ? 'checked' : '' ?> required><span>Согласен на сохранение данных заявки. <a class="text-link" href="privacy.php">Как используются данные</a>.</span></label>
            <button class="btn" type="submit">Отправить заявку <?= icon('arrow') ?></button>
        </form>
    <?php endif; ?>
    </div>
    <aside class="booking-aside"><img src="assets/studio.webp" loading="lazy" alt="Кабинет массажа" width="640" height="420"><div class="panel"><p class="eyebrow"><span></span> ПЕРЕД ВИЗИТОМ</p><h3>Что будет дальше</h3><ol><li>Сайт сохранит заявку и покажет её номер.</li><li>Администратор подтвердит время визита по телефону.</li><li>Оплата пройдёт в студии после сеанса.</li></ol><p class="muted">Все слоты указаны по московскому времени.</p></div></aside>
</section>
<?php page_end(); ?>
