<?php
declare(strict_types=1);

$config = require __DIR__ . '/config.php';
date_default_timezone_set($config['timezone']);
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
if (!defined('NO_SESSION')) {
    ini_set('session.use_strict_mode', '1');
    session_name('MOVESTUDIO');
    session_set_cookie_params([
        'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

function admin_signed_in(): bool
{
    return !empty($_SESSION['admin']) && (int) ($_SESSION['admin_seen'] ?? 0) >= time() - 7200;
}
function db(): PDO
{
    global $config;
    static $pdo;
    return $pdo ??= new PDO($config['dsn'], $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
function query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}
function all(string $sql, array $params = []): array
{
    return query($sql, $params)->fetchAll();
}
function one(string $sql, array $params = []): ?array
{
    return query($sql, $params)->fetch() ?: null;
}
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function input(string $field, array $source): string
{
    $value = $source[$field] ?? '';
    return is_string($value) ? trim($value) : '';
}
function post(string $field): string
{
    return input($field, $_POST);
}
function get(string $field): string
{
    return input($field, $_GET);
}
function valid_text(string $value, int $min, int $max): bool
{
    if (!mb_check_encoding($value, 'UTF-8')) {
        return false;
    }
    $length = mb_strlen($value, 'UTF-8');
    return $length >= $min && $length <= $max;
}
function csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}
function check_csrf(): void
{
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], post('csrf'))) {
        http_response_code(403);
        exit('Форма устарела. Откройте страницу заново и повторите отправку.');
    }
}
function go(string $target): never
{
    header('Location: ' . $target, true, 303);
    exit;
}
function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $previous = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $previous;
}
function money(int|string $amount): string
{
    return number_format((int) $amount, 0, '', ' ') . ' ₽';
}
function booking_link(array $params = []): string
{
    return 'booking.php' . ($params ? '?' . http_build_query($params) : '');
}
function assets(): array
{
    return ['hero.webp', 'sport.webp', 'ritual.webp', 'studio.webp', 'anna.webp', 'mikhail.webp', 'elena.webp'];
}
function asset(string $file): string
{
    return 'assets/' . (in_array($file, assets(), true) ? $file : 'studio.webp');
}
function active(string $table, int $id): ?array
{
    if (!in_array($table, ['services', 'masters', 'promos'], true)) {
        throw new LogicException('Invalid catalog table');
    }
    return one("SELECT * FROM $table WHERE id=? AND active=1", [$id]);
}
function status_labels(): array
{
    return ['new' => 'Новая', 'confirmed' => 'Подтверждена', 'completed' => 'Завершена', 'cancelled' => 'Отменена'];
}
function appointment_day(string $value): ?DateTimeImmutable
{
    if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value)) {
        return null;
    }
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $today = new DateTimeImmutable('today');
    return $day && $day->format('Y-m-d') === $value && $day >= $today && $day <= $today->modify('+30 days') ? $day : null;
}
function overlaps(int $master, string $start, string $end, int $skip = 0): bool
{
    return one(
        "SELECT id FROM bookings WHERE master_id=? AND starts_at < ? AND ends_at > ? AND status <> 'cancelled' AND id <> ? LIMIT 1",
        [$master, $end, $start, $skip]
    ) !== null;
}
function slots(DateTimeImmutable $day, int $minutes, int $master): array
{
    $opens = $day->setTime(10, 0);
    $closes = $day->setTime((int) $day->format('N') >= 6 ? 18 : 21, 0);
    $reserved = all(
        "SELECT starts_at, ends_at FROM bookings WHERE master_id=? AND starts_at < ? AND ends_at > ? AND status <> 'cancelled'",
        [$master, $closes->format('Y-m-d H:i:s'), $opens->format('Y-m-d H:i:s')]
    );
    $result = [];
    $earliest = new DateTimeImmutable('+30 minutes');
    for ($start = $opens; $start < $closes; $start = $start->modify('+15 minutes')) {
        $end = $start->modify("+$minutes minutes");
        if ($start < $earliest || $end > $closes) {
            continue;
        }
        $startKey = $start->format('Y-m-d H:i:s');
        $endKey = $end->format('Y-m-d H:i:s');
        foreach ($reserved as $item) {
            if ($item['starts_at'] < $endKey && $item['ends_at'] > $startKey) {
                continue 2;
            }
        }
        $result[] = $start->format('H:i');
    }
    return $result;
}
function reserve(array $data): string
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $master = one('SELECT * FROM masters WHERE id=? AND active=1 FOR UPDATE', [$data['master']]);
        $service = active('services', $data['service']);
        $promo = $data['promo'] ? active('promos', $data['promo']) : null;
        if (!$service || !$master || ($data['promo'] && (!$promo || ($promo['service_id'] && (int) $promo['service_id'] !== (int) $service['id'])))) {
            throw new DomainException('Услуга, мастер или предложение больше недоступны. Обновите выбор.');
        }
        if (!in_array($data['time'], slots($data['day'], (int) $service['minutes'], (int) $master['id']), true)) {
            throw new DomainException('Это время уже недоступно. Пожалуйста, выберите другое.');
        }
        $start = new DateTimeImmutable($data['day']->format('Y-m-d') . ' ' . $data['time']);
        $end = $start->modify('+' . (int) $service['minutes'] . ' minutes');
        $reference = strtoupper(bin2hex(random_bytes(5)));
        query(
            'INSERT INTO bookings
                (reference,service_id,master_id,promo_id,user_id,service_name,master_name,promo_name,name,phone,note,starts_at,ends_at)
             VALUES (?,?,?,?,(SELECT id FROM users WHERE id=?),?,?,?,?,?,?,?,?)',
            [$reference, $service['id'], $master['id'], $promo['id'] ?? null, $_SESSION['user_id'] ?? null,
                $service['name'], $master['name'], $promo['name'] ?? null, $data['name'], $data['phone'],
                $data['note'], $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')]
        );
        $pdo->commit();
        return $reference;
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}
function change_status(int $id, string $status, int $adminId): void
{
    if (!isset(status_labels()[$status])) {
        throw new DomainException('Выберите допустимый статус.');
    }
    $booking = one('SELECT master_id FROM bookings WHERE id=?', [$id]);
    if (!$booking) {
        throw new DomainException('Запись не найдена.');
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        one('SELECT id FROM masters WHERE id=? FOR UPDATE', [$booking['master_id']]);
        $booking = one('SELECT * FROM bookings WHERE id=? FOR UPDATE', [$id]);
        if ($status !== 'cancelled' && overlaps((int) $booking['master_id'], $booking['starts_at'], $booking['ends_at'], $id)) {
            throw new DomainException('Это время уже занято другой записью.');
        }
        query('UPDATE bookings SET status=?,status_changed_by_admin_id=? WHERE id=?', [$status, $adminId, $id]);
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}
function database_required(): void
{
    try {
        db();
        query('SELECT id FROM services LIMIT 1');
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        http_response_code(503);
        page_start('Подключение к базе');
        echo '<section class="wrap section narrow"><p class="eyebrow">НАСТРОЙКА ПРОЕКТА</p><h1>Подключите базу данных</h1><p>Запустите MySQL или MariaDB в Open Server, импортируйте <code>database.sql</code> и проверьте параметры в <code>config.php</code>. Пошаговая инструкция находится в README.md.</p></section>';
        page_end();
        exit;
    }
}
