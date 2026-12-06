<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/layout.php';
header('Cache-Control: no-store');
database_required();
define('MOVE_AUTH_INIT', true);
require __DIR__ . '/auth_init.php';
try {
    initialize_accounts();
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(503);
    page_start('Вход временно недоступен', 'account');
    intro('АККАУНТ', 'Не удалось подготовить вход', 'Проверьте подключение к базе данных и импортируйте database.sql в базу сайта.');
    page_end();
    exit;
}
$mode = get('mode') === 'register' ? 'register' : 'login';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = post('action');
    if ($action === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        go('account.php');
    }
    if (admin_signed_in() || !empty($_SESSION['user_id'])) {
        go('account.php');
    }
    $password = $_POST['password'] ?? '';
    $validPassword = is_string($password) && strlen($password) >= 1 && strlen($password) <= 72 && !str_contains($password, "\0");
    if (in_array($action, ['login', 'register'], true)) {
        $mode = $action;
        if (time() < (int) ($_SESSION['login_wait'] ?? 0)) {
            $error = 'Подождите минуту перед новой попыткой.';
        } else {
            try {
                if ($action === 'register') {
                    $email = strtolower(post('email'));
                    $name = post('name');
                    $confirmation = $_POST['password_confirm'] ?? '';
                    if (!valid_text($name, 2, 80) || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $error = 'Укажите имя от 2 до 80 символов и корректный email.';
                    } elseif (!$validPassword || strlen($password) < 10) {
                        $error = 'Пароль должен содержать от 10 до 72 байт.';
                    } elseif (!is_string($confirmation) || $password !== $confirmation) {
                        $error = 'Пароли не совпадают.';
                    } elseif (one('SELECT id FROM admins WHERE username=?', [$email])) {
                        $error = 'Этот email нельзя использовать для регистрации.';
                    } else {
                        // Public registration can only create a regular user.
                        query('INSERT INTO users (name,email,password_hash) VALUES (?,?,?)', [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                        flash('login', 'Регистрация завершена. Войдите с вашим email и паролем.');
                        go('account.php');
                    }
                } else {
                    $identifier = post('identifier');
                    $identity = null;
                    $isAdmin = false;
                    if ($validPassword && strlen($identifier) <= 190) {
                        $identity = one('SELECT * FROM admins WHERE username=?', [$identifier]);
                        $isAdmin = $identity !== null;
                        if (!$identity) {
                            $identity = one('SELECT * FROM users WHERE email=?', [strtolower($identifier)]);
                        }
                    }
                    if ($identity && $validPassword && password_verify($password, $identity['password_hash'])) {
                        session_regenerate_id(true);
                        unset($_SESSION['csrf'], $_SESSION['admin'], $_SESSION['admin_seen'], $_SESSION['user_id'], $_SESSION['login_fails'], $_SESSION['login_wait']);
                        if ($isAdmin) {
                            $_SESSION['admin'] = (int) $identity['id'];
                            $_SESSION['admin_seen'] = time();
                            go('admin.php');
                        }
                        $_SESSION['user_id'] = (int) $identity['id'];
                        go('account.php');
                    }
                    $error = 'Проверьте логин или email и пароль.';
                }
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $error = $exception->getCode() === '23000'
                    ? 'Этот email уже зарегистрирован. Войдите в аккаунт.'
                    : 'Не удалось выполнить действие. Обратитесь к администратору.';
            }
            if ($error !== '') {
                $_SESSION['login_fails'] = (int) ($_SESSION['login_fails'] ?? 0) + 1;
                if ($_SESSION['login_fails'] >= 5) {
                    $_SESSION['login_wait'] = time() + 60;
                    $_SESSION['login_fails'] = 0;
                }
            }
        }
    }
}
if (admin_signed_in()) {
    go('admin.php');
}
unset($_SESSION['admin'], $_SESSION['admin_seen']);
$user = null;
if (!empty($_SESSION['user_id'])) {
    try {
        $user = one('SELECT id,name,email FROM users WHERE id=?', [(int) $_SESSION['user_id']]);
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
    }
    if (!$user) unset($_SESSION['user_id']);
}
$message = flash('login');
page_start($user ? 'Мой аккаунт' : ($mode === 'register' ? 'Регистрация' : 'Вход'), 'account');
intro('ВАШЕ ПРОСТРАНСТВО', $user ? 'Рады вас видеть' : ($mode === 'register' ? 'Знакомство со студией' : 'С возвращением'), $user ? 'Вы вошли в аккаунт MOVE STUDIO.' : 'Войдите в аккаунт или зарегистрируйтесь, если вы у нас впервые.');
?>
<section class="wrap narrow section"><div class="panel form-panel account-panel">
<?php if ($user): ?>
    <h2 class="account-title"><?= e($user['name']) ?></h2><p><?= e($user['email']) ?></p>
    <div class="account-actions"><?= button('Записаться на массаж', booking_link()) ?>
    <form method="post" action="account.php"><?= csrf() ?><input type="hidden" name="action" value="logout"><button class="btn btn-outline" type="submit">Выйти</button></form></div>
<?php else: ?>
    <nav class="account-tabs" aria-label="Доступ к аккаунту"><a href="account.php" <?= $mode === 'login' ? 'aria-current="page"' : '' ?>>Вход</a><a href="account.php?mode=register" <?= $mode === 'register' ? 'aria-current="page"' : '' ?>>Регистрация</a></nav>
    <?php if ($message): ?><p class="notice" role="status"><?= e($message) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="account.php<?= $mode === 'register' ? '?mode=register' : '' ?>" class="form">
    <?= csrf() ?><input type="hidden" name="action" value="<?= e($mode) ?>">
    <?php if ($mode === 'register'): ?>
        <label>Ваше имя<input name="name" required minlength="2" maxlength="80" autocomplete="name" value="<?= e(post('name')) ?>"></label>
        <label>Email<input name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e(post('email')) ?>"></label>
    <?php else: ?>
        <label>Логин или email<input name="identifier" required maxlength="190" autocomplete="username" value="<?= e(post('identifier')) ?>"></label>
    <?php endif; ?>
        <label>Пароль<input name="password" type="password" required <?= $mode === 'register' ? 'minlength="10"' : '' ?> maxlength="72" autocomplete="<?= $mode === 'register' ? 'new-password' : 'current-password' ?>"></label>
    <?php if ($mode === 'register'): ?>
        <p class="account-hint">Не менее 10 символов. Для пароля из кириллицы ограничение в 72 байта может наступить раньше 72 символов.</p>
        <label>Повторите пароль<input name="password_confirm" type="password" required minlength="10" maxlength="72" autocomplete="new-password"></label>
    <?php endif; ?>
        <button class="btn" type="submit"><?= $mode === 'register' ? 'Зарегистрироваться' : 'Войти' ?> <?= icon('arrow') ?></button>
    </form>
    <p class="account-hint"><?= $mode === 'login' ? 'Сотрудники входят здесь же по своему логину. Панель откроется после проверки учетной записи.' : 'Регистрируясь, вы создаёте аккаунт посетителя студии.' ?></p>
<?php endif; ?>
</div></section>
<?php page_end(); ?>
