<?php
// public_html/auth.php

// 1) Буферизация — чтобы избежать «headers already sent»
ob_start();

// 2) Логи ошибок, но без direct output
ini_set('display_errors', 0);
ini_set('log_errors',     1);
ini_set('error_log',      __DIR__ . '/log/php_errors.log');
error_reporting(E_ALL);

// 3) Стартуем сессию, только если ещё не запущено
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 4) Подключаем БД
$db  = require __DIR__ . '/config/db.php';
$pdo = new PDO(
    "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
    $db['user'], $db['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// 5) Если пришёл токен из GET — логинимся по нему
if (!empty($_GET['token']) && preg_match('/^[a-f0-9]{32}$/', $_GET['token'])) {
    $token = $_GET['token'];
    $stmt  = $pdo->prepare("SELECT id FROM users WHERE auth_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Авторизуем: сессия + кука
        $_SESSION['user_id'] = $user['id'];
        setcookie('auth_token', $token, [
            'expires'  => time() + 60*60*24*30,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        header('Location: /dashboard.php');
        exit;
    }
    // иначе упадёт далее на форму логина
}

// 6) Если есть кука auth_token — пытаемся по ней
if (!empty($_COOKIE['auth_token'])) {
    $token = $_COOKIE['auth_token'];
    $stmt  = $pdo->prepare("SELECT id FROM users WHERE auth_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        header('Location: /dashboard.php');
        exit;
    }
}

// 7) Ни токена в GET, ни в куках — показываем страницу логина
header('Location: /login.php');
exit;

// 8) Завершаем буфер
ob_end_flush();
