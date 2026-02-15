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
if (!$id) {
  exit('ID не передан');
}

// Получим имя участника для лога
$fetch = $pdo->prepare("SELECT fio FROM participants_invites WHERE id = ?");
$fetch->execute([$id]);
$fio = $fetch->fetchColumn();

// Удалим пользователя, если есть
$pdo->prepare("DELETE FROM users WHERE invite_id = ?")->execute([$id]);

// Удалим из participants_invites
$pdo->prepare("DELETE FROM participants_invites WHERE id = ?")->execute([$id]);

$admin = $_COOKIE['auth_token'] ?? 'unknown';
$log = $pdo->prepare("INSERT INTO system_logs (event_type, related_user, message) VALUES (?, ?, ?)");
$log->execute(['delete', $admin, "Удалён участник '$fio' (ID $id)"]);

header('Location: /admin.php');
exit;