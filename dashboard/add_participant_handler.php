<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../config/db.php';

session_start();
$telegram = $_SESSION['telegram_username'] ?? '';
if (!$telegram) {
  header("Location: /login.php");
  exit;
}

$pdo = new PDO(
  "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
  $db['user'], $db['pass'],
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Получение капитана
$stmt = $pdo->prepare("
  SELECT u.*, pi.team_id
  FROM users u
  JOIN participants_invites pi ON u.invite_id = pi.id
  WHERE u.telegram_username = :telegram
  LIMIT 1
");
$stmt->execute(['telegram' => $telegram]);
$captain = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$captain || strtolower($captain['team_role']) !== 'капитан') {
  die("Доступ запрещён.");
}

// Получение POST-данных
$lastname = trim($_POST['lastname'] ?? '');
$firstname = trim($_POST['firstname'] ?? '');
$middlename = trim($_POST['middlename'] ?? '');
$telegram_nick = trim($_POST['telegram'] ?? '');
$team_id = $captain['team_id'];

// Проверка данных
if (!$lastname || !$firstname || !$telegram_nick) {
  die("Пожалуйста, заполните все обязательные поля.");
}

// Проверка лимита
$stmt = $pdo->prepare("SELECT COUNT(*) FROM participants_invites WHERE team_id = :team_id");
$stmt->execute(['team_id' => $team_id]);
$count = $stmt->fetchColumn();
if ($count >= 6) {
  die("Нельзя добавить более 6 человек в команду.");
}

// Генерация токена
function generateToken(): string {
  return bin2hex(random_bytes(16));
}
$token = generateToken();

// Добавление участника
$stmt = $pdo->prepare("
  INSERT INTO participants_invites (team_id, fio, email, telegram_nick, token)
  VALUES (:team_id, :fio, :email, :telegram_nick, :token)
");
$stmt->execute([
  'team_id' => $team_id,
  'fio' => "$lastname $firstname $middlename",
  'email' => $telegram_nick,
  'telegram_nick' => $telegram_nick,
  'token' => $token
]);

// TODO: отправка ссылки через Telegram-бота (если подключён)

header("Location: /dashboard.php");
exit;
