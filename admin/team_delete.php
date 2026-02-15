<?php
ob_clean();
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

require_once __DIR__ . '/db.php';
$db = require __DIR__ . '/db.php';

try {
  $pdo = new PDO(
    "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
    $db['user'],
    $db['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
  );
} catch (PDOException $e) {
  echo json_encode(['success' => false, 'message' => 'Ошибка подключения к БД']);
  exit;
}

$team_id = $_POST['team_id'] ?? null;
$admin = $_COOKIE['auth_token'] ?? 'unknown';

if (!$team_id) {
  echo json_encode(['success' => false, 'message' => 'team_id not set']);
  exit;
}

// Удаляем
try {
  $stmt = $pdo->prepare("
  DELETE FROM users 
  WHERE invite_id IN (
    SELECT id FROM participants_invites WHERE team_id = ?
  )
");
$stmt->execute([$team_id]);


  $stmt = $pdo->prepare("DELETE FROM participants_invites WHERE team_id = ?");
  $stmt->execute([$team_id]);

  $stmt = $pdo->prepare("DELETE FROM teams WHERE id = ?");
  $stmt->execute([$team_id]);

  $log = $pdo->prepare("INSERT INTO system_logs (event_type, message, related_user) VALUES (?, ?, ?)");
  $log->execute(['Удаление', "Удалена команда ID {$team_id}", $admin]);

  echo json_encode(['success' => true]);
} catch (Exception $e) {
  echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
