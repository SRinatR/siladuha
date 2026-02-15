<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Проверка токена авторизации (только капитан)
$auth_token = $_COOKIE['auth_token'] ?? '';
if (!$auth_token) {
  header('Location: /login.php');
  exit;
}

$db = require __DIR__ . '/../config/db.php';
$pdo = new PDO(
  "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
  $db['user'], $db['pass'],
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Получаем капитана
$stmt = $pdo->prepare("
  SELECT u.*, pi.team_id
  FROM users u
  JOIN participants_invites pi ON u.invite_id = pi.id
  WHERE u.auth_token = ?
");
$stmt->execute([$auth_token]);
$captain = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$captain || strtolower($captain['team_role']) !== 'капитан') {
  echo "Доступ запрещён.";
  exit;
}

// Проверяем количество уже приглашённых
$stmt = $pdo->prepare("SELECT COUNT(*) FROM participants_invites WHERE team_id = ?");
$stmt->execute([$captain['team_id']]);
$count = $stmt->fetchColumn();

if ($count >= 6) {
  echo "Максимум участников достигнут.";
  exit;
}

// Добавляем нового участника (пустой профиль с токеном)
$token = md5(uniqid('', true));
$pdo->prepare("
  INSERT INTO participants_invites (team_id, token)
  VALUES (?, ?)
")->execute([$captain['team_id'], $token]);

// Логируем добавление участника
$log_message = "Капитан {$captain['telegram']} добавил участника в команду {$captain['team_name']} с токеном: {$token}.";
$pdo->prepare("INSERT INTO system_logs (event_type, message, related_user) VALUES (?, ?, ?)")
    ->execute(['Добавление участника', $log_message, $captain['telegram']]);

// Telegram-ссылка
$link = "https://t.me/SiladuhaUz_bot?start=team_" . $token;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Добавлен участник</title>
  <link rel="stylesheet" href="/css/style.css">
</head>
<body>
  <div class="wrapper animate">
    <h2>✅ Участник добавлен</h2>
    <p>Передай участнику эту ссылку:</p>
    <code><?= htmlspecialchars($link) ?></code>
    <p><a class="btn btn-primary" href="/dashboard.php">⬅ Вернуться в кабинет</a></p>
  </div>
</body>
</html>
