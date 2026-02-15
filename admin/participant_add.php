<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  exit('Method Not Allowed');
}

$db = require __DIR__ . '/../config/db.php';
$pdo = new PDO(
  "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
  $db['user'], $db['pass'],
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$team_id = (int)($_POST['team_id'] ?? 0);
$fio = trim($_POST['fio'] ?? '');
$telegram_nick = trim($_POST['telegram_nick'] ?? '');

if (!$team_id || $fio === '' || $telegram_nick === '') {
  exit('Все поля обязательны');
}

// Генерация токена
$token = bin2hex(random_bytes(16));

// Вставка участника
$stmt = $pdo->prepare("INSERT INTO participants_invites (team_id, fio, telegram_nick, token) VALUES (?, ?, ?, ?)");
$stmt->execute([$team_id, $fio, $telegram_nick, $token]);

// Лог
$admin = $_COOKIE['auth_token'] ?? 'unknown';
$log = $pdo->prepare("INSERT INTO system_logs (event_type, related_user, message) VALUES (?, ?, ?)");
$log->execute(['create', $admin, "Добавлен участник '$fio' (@$telegram_nick) в команду #$team_id"]);

header('Location: /admin.php');
exit;