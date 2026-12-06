<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/layout.php';
database_required();
$services = all('SELECT id,name FROM services WHERE active=1 ORDER BY id');
$serviceNames = array_column($services, 'name', 'id');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $rating = (int) post('rating');
    $name = post('name');
    $body = post('body');
    $service = post('service');
    if ($rating < 1 || $rating > 5 || !valid_text($name, 2, 80) || !valid_text($body, 15, 1000) || ($service !== '' && !isset($serviceNames[$service])) || post('consent') !== '1') {
        $error = 'Укажите имя, оценку и текст от 15 до 1000 символов. Подтвердите согласие на публикацию.';
    } else {
        try {
            query(
                'INSERT INTO reviews (name,service_id,service_label,user_id,rating,body)
                 VALUES (?,?,?,(SELECT id FROM users WHERE id=?),?,?)',
                [$name, $service === '' ? null : (int) $service, $serviceNames[$service] ?? 'Визит в студию',
                    $_SESSION['user_id'] ?? null, $rating, $body]
            );
            flash('review', 'Спасибо! Отзыв появится после проверки администратором.');
            go('reviews.php#feedback');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $error = 'Не удалось сохранить отзыв. Проверьте выбранную услугу и попробуйте ещё раз.';
        }
    }
}
$success = flash('review');
$total = (int) query('SELECT COUNT(*) FROM reviews WHERE published=1')->fetchColumn();
$pages = max(1, (int) ceil($total / 9));
$page = max(1, min($pages, (int) get('page')));
$offset = ($page - 1) * 9;
$reviews = all("SELECT * FROM reviews WHERE published=1 ORDER BY id DESC LIMIT 9 OFFSET $offset");
page_start('Отзывы о студии', 'reviews');
intro('ОТЗЫВЫ', 'Впечатления после визита', 'Узнайте, что гости говорят о сеансах, работе мастеров и атмосфере студии.', 'hero.webp');
?>
<section class="wrap section"><div class="section-head"><div><p class="eyebrow"><span></span> ОПЫТ ГОСТЕЙ</p><h2>Отзывы о массаже</h2><p>В проекте представлены демонстрационные отзывы.</p></div><?= button('Оставить отзыв', '#feedback', 'btn-outline') ?></div>
<div class="grid three"><?php foreach ($reviews as $review) { review_card($review); } ?></div>
<?php if (!$reviews): ?><p class="panel">Пока нет опубликованных отзывов. Поделитесь первым впечатлением.</p><?php endif; ?>
<?php if ($pages > 1): ?><nav class="chips pagination" aria-label="Страницы отзывов"><?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>">← Назад</a><?php endif; ?><span><?= $page ?> / <?= $pages ?></span><?php if ($page < $pages): ?><a href="?page=<?= $page + 1 ?>">Дальше →</a><?php endif; ?></nav><?php endif; ?></section>
<section class="tint" id="feedback"><div class="wrap section split"><div><p class="eyebrow"><span></span> ОБРАТНАЯ СВЯЗЬ</p><h2>Расскажите о своём сеансе</h2><p class="lead">Ваш отзыв поможет другим гостям выбрать технику или мастера. Перед публикацией его прочитает администратор.</p></div>
    <div class="panel form-panel"><?php if ($success): ?><p role="status" class="notice"><?= e($success) ?></p><?php endif; ?><?php if ($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="reviews.php#feedback" class="form"><?= csrf() ?><div class="form-row">
        <label>Имя<input name="name" required minlength="2" maxlength="80" value="<?= e(post('name')) ?>"></label>
        <label>Оценка<select name="rating" required><option value="">Выберите</option><?php for ($rating = 5; $rating > 0; $rating--): ?><option value="<?= $rating ?>" <?= post('rating') === (string) $rating ? 'selected' : '' ?>><?= $rating ?> из 5</option><?php endfor; ?></select></label></div>
        <label>Услуга <small>необязательно</small><select name="service"><option value="">Выберите услугу</option><?php foreach ($serviceNames as $id => $serviceName): ?><option value="<?= e($id) ?>" <?= post('service') === (string) $id ? 'selected' : '' ?>><?= e($serviceName) ?></option><?php endforeach; ?></select></label>
        <label>Ваш отзыв<textarea name="body" required rows="4" minlength="15" maxlength="1000"><?= e(post('body')) ?></textarea></label>
        <label class="checkbox"><input type="checkbox" name="consent" value="1" <?= post('consent') === '1' ? 'checked' : '' ?> required><span>Согласен на публикацию имени и текста отзыва.</span></label>
        <button class="btn" type="submit">Отправить отзыв <?= icon('arrow') ?></button>
    </form></div></div></section>
<?php cta(); page_end(); ?>
