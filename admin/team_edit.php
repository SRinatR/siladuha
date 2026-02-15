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
$name = trim($_POST['name'] ?? '');
$captain_telegram = trim($_POST['captain_telegram'] ?? '');

if (!$team_id || $name === '' || $captain_telegram === '') {
  exit('Некорректные данные');
}

$stmt = $pdo->prepare("UPDATE teams SET name = ?, captain_telegram = ? WHERE id = ?");
$stmt->execute([$name, $captain_telegram, $team_id]);

$admin = $_COOKIE['auth_token'] ?? 'unknown';
$log = $pdo->prepare("INSERT INTO system_logs (event_type, related_user, message) VALUES (?, ?, ?)");
$log->execute(['update', $admin, "Изменена команда #$team_id → '$name' (@$captain_telegram)"]);

header('Location: /admin.php');
exit;
