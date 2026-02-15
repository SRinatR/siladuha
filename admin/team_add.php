<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Проверка метода
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  exit('Method Not Allowed');
}

// Подключение к базе данных
$db = require __DIR__ . '/../config/db.php';
$pdo = new PDO(
  "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
  $db['user'], $db['pass'],
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Получение данных из формы
$name = trim($_POST['name'] ?? '');
$captain_telegram = trim($_POST['captain_telegram'] ?? '');

// Валидация
if ($name === '' || $captain_telegram === '') {
  exit('Все поля обязательны');
}

// Вставка команды
$stmt = $pdo->prepare("INSERT INTO teams (name, captain_telegram) VALUES (?, ?)");
$stmt->execute([$name, $captain_telegram]);

// Получаем ID команды
$team_id = $pdo->lastInsertId();

// Логирование
$admin = $_COOKIE['auth_token'] ?? 'unknown';
$log = $pdo->prepare("INSERT INTO system_logs (event_type, related_user, message) VALUES (?, ?, ?)");
$log->execute(['create', $admin, "Добавлена команда '$name' с капитаном @$captain_telegram"]);

// Редирект обратно
header('Location: /admin.php');
exit;