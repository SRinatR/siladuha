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

$id = (int)($_POST['id'] ?? 0);
$fio = trim($_POST['fio'] ?? '');
$telegram_nick = trim($_POST['telegram_nick'] ?? '');
$team_role = trim($_POST['team_role'] ?? '');

if (!$id || $fio === '' || $telegram_nick === '') {
  exit('Обязательные поля не заполнены');
}

$stmt = $pdo->prepare("UPDATE participants_invites SET fio = ?, telegram_nick = ? WHERE id = ?");
$stmt->execute([$fio, $telegram_nick, $id]);

$stmt2 = $pdo->prepare("UPDATE users SET team_role = ? WHERE invite_id = ?");
$stmt2->execute([$team_role, $id]);

$admin = $_COOKIE['auth_token'] ?? 'unknown';
$log = $pdo->prepare("INSERT INTO system_logs (event_type, related_user, message) VALUES (?, ?, ?)");
$log->execute(['update', $admin, "Изменён участник #$id → '$fio' (@$telegram_nick)"]);

header('Location: /admin.php');
exit;