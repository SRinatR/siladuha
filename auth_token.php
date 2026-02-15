<?php
// auth.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 1. Подключаем БД
$db = require __DIR__ . '/config/db.php';
$pdo = new PDO(
  "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
  $db['user'], $db['pass'],
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// 2. Получаем токен из URL
$token = $_GET['token'] ?? '';
if (!$token) {
    echo "❌ Токен не передан.";
    exit;
}

// 3. Ищем пользователя
$stmt = $pdo->prepare("SELECT id, telegram_username, team_role FROM users WHERE auth_token = ?");
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "❌ Пользователь не найден или токен недействителен.";
    exit;
}

// 4. Ставим куку для дальнейшей авторизации
setcookie(
    'auth_token',
    $token,
    [
        'expires'  => time() + 60*60*24*30,  // 30 дней
        'path'     => '/',                   // на весь сайт
        'httponly' => true,
        'samesite' => 'Lax',
    ]
);

// 5. Редиректим в dashboard (автологин)
header('Location: /dashboard.php');
exit;
