<?php
ob_clean();
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');


require_once __DIR__ . '/../db.php';
$db = require __DIR__ . '/../db.php';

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

// Лог в файл
file_put_contents(__DIR__ . '/../log/delete_debug.log', date("Y-m-d H:i:s") . " — Удаление команды ID={$team_id}\n", FILE_APPEND);

try {
  // Получаем имя команды перед удалением
  $stmt = $pdo->prepare("SELECT name FROM teams WHERE id = ?");
  $stmt->execute([$team_id]);
  $team = $stmt->fetch();
  $team_name = $team ? $team['name'] : '—';

  // Удаляем участников
  $stmt = $pdo->prepare("DELETE FROM users WHERE team_id = ?");
  $stmt->execute([$team_id]);

  // Удаляем инвайты
  $stmt = $pdo->prepare("DELETE FROM participants_invites WHERE team_id = ?");
  $stmt->execute([$team_id]);

  // Удаляем саму команду
  $stmt = $pdo->prepare("DELETE FROM teams WHERE id = ?");
  $stmt->execute([$team_id]);

  // Логируем в system_logs
  $log = $pdo->prepare("INSERT INTO system_logs (event_type, message, related_user) VALUES (?, ?, ?)");
  $log->execute([
    'Удаление',
    "Админ удалил команду ID={$team_id} ({$team_name})",
    $admin
  ]);

  echo json_encode(['success' => true]);
} catch (Exception $e) {
  file_put_contents(__DIR__ . '/../log/delete_debug.log', date("Y-m-d H:i:s") . " — Ошибка: " . $e->getMessage() . "\n", FILE_APPEND);
  echo json_encode(['success' => false, 'message' => 'Ошибка при удалении']);
}
