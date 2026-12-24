<?php
require 'vendor/autoload.php';

use App\Auth;
use App\Database;

session_start();

$auth = new Auth(Database::connect());
$user = $auth->user();
$error = null;
if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

// Значение поля формы только в виде строки
$post = function (string $key): string {
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
};
$e = function (string $value): string {
    return htmlspecialchars($value);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $post('csrf'))) {
        http_response_code(403);
        exit('Неверный токен формы');
    }

    $action = $post('action');
    if ($action === 'register') {
        $error = $auth->register($post('login'), $post('password'), $post('bg_color'), $post('font_color'));
    } elseif ($action === 'login') {
        $error = $auth->login($post('login'), $post('password'));
    } elseif ($user && $action === 'settings') {
        $auth->saveSettings($user['id'], $post('bg_color'), $post('font_color'));
    } elseif ($user && $action === 'logout') {
        $auth->logout($user['id']);
    }

    if ($error === null) {
        header('Location: index.php');
        exit;
    }
}

// Оформление берётся из cookie, значения проверяются перед выводом
$color = function (string $name, string $default): string {
    $value = $_COOKIE[$name] ?? '';
    return is_string($value) && preg_match('/^#[0-9a-f]{6}$/i', $value) ? $value : $default;
};
$bg = $color('bg_color', '#ffffff');
$font = $color('font_color', '#000000');
$register = isset($_GET['register']);
$csrf = '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Лабораторная работа №3</title>
    <style>
        body { background: <?= $bg ?>; color: <?= $font ?>; font-family: sans-serif; max-width: 360px; margin: 40px auto; }
        input, button { display: block; margin: 6px 0 14px; padding: 6px; }
        .error { color: #c00; }
    </style>
</head>
<body>
<?php if ($error): ?>
    <p class="error"><?= $e($error) ?></p>
<?php endif ?>

<?php if ($user): ?>
    <h2>Здравствуйте, <?= $e($user['login']) ?>!</h2>
    <form method="post">
        <?= $csrf ?>
        <label>Цвет фона <input type="color" name="bg_color" value="<?= $bg ?>"></label>
        <label>Цвет шрифта <input type="color" name="font_color" value="<?= $font ?>"></label>
        <button name="action" value="settings">Сохранить</button>
        <button name="action" value="logout">Выйти</button>
    </form>
<?php else: ?>
    <h2><?= $register ? 'Регистрация' : 'Авторизация' ?></h2>
    <form method="post">
        <?= $csrf ?>
        <label>Логин <input name="login" required></label>
        <label>Пароль <input type="password" name="password" required></label>
        <?php if ($register): ?>
            <label>Цвет фона <input type="color" name="bg_color" value="#ffffff"></label>
            <label>Цвет шрифта <input type="color" name="font_color" value="#000000"></label>
        <?php endif ?>
        <button name="action" value="<?= $register ? 'register' : 'login' ?>">
            <?= $register ? 'Зарегистрироваться' : 'Войти' ?>
        </button>
    </form>
    <a href="<?= $register ? 'index.php' : '?register' ?>"><?= $register ? 'Уже есть аккаунт' : 'Регистрация' ?></a>
<?php endif ?>
</body>
</html>
