<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../config/db.php';

// Получение данных из формы
$team_name = trim($_POST['team_name'] ?? '');
$captain_nick = trim($_POST['captain_telegram'] ?? '');

// Проверка
if ($team_name === '' || $captain_nick === '') {
  die("Ошибка: не заполнены поля.");
}

try {
  $pdo = new PDO(
    "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
    $db['user'], $db['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
  );

  // 1. Создаём команду
  $stmt = $pdo->prepare("INSERT INTO teams (name, captain_telegram, created_at) VALUES (?, ?, NOW())");
  $stmt->execute([$team_name, $captain_nick]);
  $team_id = $pdo->lastInsertId();

  // 2. Генерация токена
  $token = bin2hex(random_bytes(16));

  // 3. Добавление капитана в приглашения
  $stmt = $pdo->prepare("INSERT INTO participants_invites (team_id, telegram_nick, token, used, created_at) VALUES (?, ?, ?, 0, NOW())");
  $stmt->execute([$team_id, $captain_nick, $token]);

  // 4. Редирект в Telegram-бота
  $tg_link = "https://t.me/SiladuhaUz_bot?start=team_" . $token;
  header("Location: $tg_link");
  exit;

} catch (PDOException $e) {
  file_put_contents(__DIR__ . '/../log/registration_errors.log', date("Y-m-d H:i:s") . " | Ошибка: " . $e->getMessage() . "\n", FILE_APPEND);
  die("Ошибка регистрации. Пожалуйста, попробуйте позже.");
}
