<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/layout.php';
header('Cache-Control: no-store');
database_required();

$tabs = ['bookings' => 'Заявки', 'services' => 'Услуги', 'masters' => 'Мастера', 'promos' => 'Акции', 'reviews' => 'Отзывы'];
$tab = array_key_exists(get('tab'), $tabs) ? get('tab') : 'bookings';
$url = 'admin.php?tab=' . $tab;
if (!admin_signed_in()) {
    unset($_SESSION['admin'], $_SESSION['admin_seen']);
    go('account.php');
}
$adminId = (int) $_SESSION['admin'];
$_SESSION['admin_seen'] = time();
$error = '';

$fields = [
    'services' => ['name' => ['Название', 'text', 120], 'slug' => ['Адрес страницы латиницей', 'slug', 80],
        'category' => ['Категория', 'text', 60], 'minutes' => ['Минуты', 'number', 180, 15],
        'price' => ['Цена в рублях', 'number', 1000000, 0], 'summary' => ['Краткое описание', 'area', 400],
        'description' => ['Описание сеанса', 'area', 3000], 'image' => ['Иллюстрация', 'asset']],
    'masters' => ['name' => ['Имя', 'text', 120], 'slug' => ['Адрес страницы латиницей', 'slug', 80],
        'specialty' => ['Специализация', 'text', 120], 'experience' => ['Стаж в годах', 'number', 60, 1],
        'summary' => ['Краткое описание', 'area', 400], 'description' => ['О мастере', 'area', 3000],
        'image' => ['Портрет', 'asset']],
    'promos' => ['name' => ['Название', 'text', 120], 'badge' => ['Метка', 'text', 40],
        'summary' => ['Краткое описание', 'area', 400], 'price_label' => ['Цена или подпись', 'text', 60],
        'description' => ['Условия', 'area', 3000], 'service_id' => ['Услуга', 'service'], 'image' => ['Иллюстрация', 'asset']],
];
$serviceOptions = $tab === 'promos' ? all('SELECT id,name FROM services ORDER BY id') : [];
$editId = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = post('action');
    $editId = (int) post('id');
    try {
        if ($action === 'logout') {
            $_SESSION = [];
            session_regenerate_id(true);
            go('account.php');
        }
        if ($action === 'status' && $tab === 'bookings') {
            change_status($editId, post('status'), $adminId);
            flash('admin', 'Статус заявки сохранён.');
        } elseif ($action === 'moderate' && $tab === 'reviews' && in_array(post('published'), ['0', '1'], true)) {
            query('UPDATE reviews SET published=?,moderated_by_admin_id=? WHERE id=?',
                [(int) post('published'), $adminId, $editId]);
            flash('admin', 'Видимость отзыва сохранена.');
        } elseif ($action === 'save' && isset($fields[$tab])) {
            $data = [];
            foreach ($fields[$tab] as $key => $field) {
                [$label, $type] = $field;
                $value = post($key);
                if ($type === 'asset') {
                    $valid = in_array($value, assets(), true);
                } elseif ($type === 'service') {
                    $valid = $value === '' || in_array((int) $value, array_map('intval', array_column($serviceOptions, 'id')), true);
                    $value = $value === '' ? null : (int) $value;
                } elseif ($type === 'number') {
                    $valid = ctype_digit($value) && (int) $value >= $field[3] && (int) $value <= $field[2];
                    $value = (int) $value;
                } elseif ($type === 'slug') {
                    $valid = strlen($value) <= $field[2] && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $value);
                } else {
                    $valid = valid_text($value, 1, $field[2]);
                }
                if (!$valid) {
                    throw new DomainException('Проверьте поле «' . $label . '».');
                }
                $data[$key] = $value;
            }
            $data['active'] = post('active') === '1' ? 1 : 0;
            if ($editId > 0) {
                $assignments = implode('=?, ', array_keys($data)) . '=?';
                query("UPDATE $tab SET $assignments WHERE id=?", [...array_values($data), $editId]);
            } else {
                $columns = implode(',', array_keys($data));
                $params = implode(',', array_fill(0, count($data), '?'));
                query("INSERT INTO $tab ($columns) VALUES ($params)", array_values($data));
            }
            flash('admin', 'Карточка сохранена.');
        } else {
            throw new DomainException('Действие недоступно.');
        }
        go($url);
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        $error = $exception->getCode() === '23000' ? 'Проверьте, что адрес страницы уникален и выбранная услуга существует.' : 'Изменения не удалось сохранить.';
    }
}

function editor(array $fields, array $row, array $services, string $url, bool $retry): void
{
    ?>
<form class="form" method="post" action="<?= e($url) ?>"><?= csrf() ?>
<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= e($row['id'] ?? 0) ?>">
<?php foreach ($fields as $key => $field):
    [$label, $type] = $field;
    $value = $retry ? post($key) : (string) ($row[$key] ?? ''); ?>
    <label><?= e($label) ?>
    <?php if ($type === 'area'): ?><textarea name="<?= e($key) ?>" required maxlength="<?= e($field[2]) ?>" rows="3"><?= e($value) ?></textarea>
    <?php elseif ($type === 'asset'): ?><select name="image" required><?php foreach (assets() as $asset): ?><option value="<?= e($asset) ?>" <?= $value === $asset ? 'selected' : '' ?>><?= e($asset) ?></option><?php endforeach; ?></select>
    <?php elseif ($type === 'service'): ?><select name="service_id"><option value="">Без привязки к услуге</option><?php foreach ($services as $service): ?><option value="<?= e($service['id']) ?>" <?= $value === (string) $service['id'] ? 'selected' : '' ?>><?= e($service['name']) ?></option><?php endforeach; ?></select>
    <?php elseif ($type === 'number'): ?><input name="<?= e($key) ?>" type="number" min="<?= e($field[3]) ?>" max="<?= e($field[2]) ?>" required value="<?= e($value) ?>">
    <?php else: ?><input name="<?= e($key) ?>" required maxlength="<?= e($field[2]) ?>" value="<?= e($value) ?>" <?= $type === 'slug' ? 'pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="massage-example"' : '' ?>>
    <?php endif; ?></label>
<?php endforeach; ?>
<label class="checkbox"><input type="checkbox" name="active" value="1" <?= ($retry ? post('active') === '1' : (bool) ($row['active'] ?? true)) ? 'checked' : '' ?>> Показывать на сайте</label>
<button class="btn btn-small" type="submit">Сохранить <?= icon('check') ?></button>
</form>
<?php
}

$statuses = status_labels();
$filter = isset($statuses[get('status')]) ? get('status') : '';
$params = [];
$where = '';
if ($tab === 'bookings' && $filter) {
    $where = ' WHERE status=?';
    $params[] = $filter;
}
$pages = max(1, (int) ceil((int) query("SELECT COUNT(*) FROM $tab$where", $params)->fetchColumn() / 20));
$page = max(1, min($pages, (int) get('page')));
$offset = ($page - 1) * 20;
$rows = all("SELECT * FROM $tab$where ORDER BY id DESC LIMIT 20 OFFSET $offset", $params);
$success = flash('admin');
page_start('Управление студией', 'admin');
intro('РАБОЧЕЕ ПРОСТРАНСТВО', 'Управление студией', 'Заявки, каталог, команда и публикации.');
?>
<section class="wrap section admin">
<div class="admin-top"><h2><?= e($tabs[$tab]) ?></h2><form method="post" action="admin.php"><?= csrf() ?><input type="hidden" name="action" value="logout"><button class="btn btn-outline btn-small" type="submit">Выйти</button></form></div>
<nav class="chips" aria-label="Разделы управления"><?php foreach ($tabs as $key => $label): ?><a href="admin.php?tab=<?= e($key) ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach; ?></nav>
<?php if ($success): ?><p class="notice" role="status"><?= e($success) ?></p><?php endif; ?>
<?php if ($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>

<?php if ($tab === 'bookings'):
$counts = array_column(all('SELECT status, COUNT(*) AS total FROM bookings GROUP BY status'), 'total', 'status');
?>
<div class="admin-stats"><?php foreach (['new' => 'Новые заявки', 'confirmed' => 'Подтверждены', 'completed' => 'Завершены'] as $key => $label): ?><div class="panel"><?= e($label) ?><strong><?= e($counts[$key] ?? 0) ?></strong></div><?php endforeach; ?></div>
<nav class="chips" aria-label="Статус записи"><a href="<?= e($url) ?>" <?= !$filter ? 'aria-current="page"' : '' ?>>Все статусы</a><?php foreach ($statuses as $key => $label): ?><a href="<?= e($url . '&status=' . $key) ?>" <?= $filter === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach; ?></nav>
<?php if ($rows): ?><div class="table-wrap" role="region" aria-label="Журнал заявок" tabindex="0"><table><thead><tr><th>Заявка</th><th>Визит</th><th>Гость</th><th>Сеанс</th><th>Статус</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr>
<td><strong><?= e($row['reference']) ?></strong></td><td><?= e(date('d.m.Y H:i', strtotime($row['starts_at']))) ?>–<?= e(substr($row['ends_at'], 11, 5)) ?></td>
<td><?= e($row['name']) ?><br><a class="text-link" href="tel:<?= e($row['phone']) ?>"><?= e($row['phone']) ?></a><?php if ($row['note']): ?><br><small class="admin-note"><?= e($row['note']) ?></small><?php endif; ?></td>
<td><?= e($row['service_name']) ?><br><small><?= e($row['master_name']) ?><?= $row['promo_name'] ? ' · ' . e($row['promo_name']) : '' ?></small></td>
<td><form class="compact" method="post" action="<?= e($url . '&page=' . $page . ($filter ? '&status=' . $filter : '')) ?>"><?= csrf() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= e($row['id']) ?>"><select name="status" aria-label="Статус заявки <?= e($row['reference']) ?>"><?php foreach ($statuses as $key => $label): ?><option value="<?= e($key) ?>" <?= $row['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select><button class="btn btn-small" type="submit">Сохранить</button></form></td>
</tr><?php endforeach; ?></tbody></table></div><?php else: ?><p class="panel">В этой подборке заявок пока нет.</p><?php endif; ?>

<?php elseif ($tab === 'reviews'): ?>
<div class="admin-list"><?php foreach ($rows as $row): ?><article class="panel admin-item"><div class="admin-top"><div><strong><?= e($row['name']) ?></strong><br><small><?= e($row['service_label']) ?> · <?= e($row['rating']) ?>/5 · <?= $row['published'] ? 'На сайте' : 'Скрыт' ?></small></div>
<form class="compact" method="post" action="<?= e($url) ?>"><?= csrf() ?><input type="hidden" name="action" value="moderate"><input type="hidden" name="id" value="<?= e($row['id']) ?>"><input type="hidden" name="published" value="<?= $row['published'] ? '0' : '1' ?>"><button class="btn btn-small <?= $row['published'] ? 'btn-outline' : '' ?>" type="submit"><?= $row['published'] ? 'Скрыть' : 'Опубликовать' ?></button></form></div>
<blockquote><?= e($row['body']) ?></blockquote></article><?php endforeach; ?><?php if (!$rows): ?><p class="panel">Отзывов пока нет.</p><?php endif; ?></div>

<?php else: ?>
<div class="admin-list">
<details class="panel admin-item" <?= $error && !$editId ? 'open' : '' ?>><summary>＋ Добавить карточку</summary><?php editor($fields[$tab], [], $serviceOptions, $url, $error && !$editId); ?></details>
<?php foreach ($rows as $row): ?><details class="panel admin-item" <?= $error && $editId === (int) $row['id'] ? 'open' : '' ?>><summary><?= e($row['name']) ?> · <?= $row['active'] ? 'на сайте' : 'скрыто' ?></summary><?php editor($fields[$tab], $row, $serviceOptions, $url . '&page=' . $page, $error && $editId === (int) $row['id']); ?></details><?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ($pages > 1): $paging = $url . ($filter ? '&status=' . $filter : '') . '&page='; ?><nav class="chips pagination" aria-label="Страницы панели"><?php if ($page > 1): ?><a href="<?= e($paging . ($page - 1)) ?>">← Назад</a><?php endif; ?><span><?= $page ?> / <?= $pages ?></span><?php if ($page < $pages): ?><a href="<?= e($paging . ($page + 1)) ?>">Дальше →</a><?php endif; ?></nav><?php endif; ?>
</section>
<?php page_end(); ?>
