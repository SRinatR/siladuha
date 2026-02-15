<?php
// add_participant.php

ini_set('display_errors', 1);
error_reporting(E_ALL);

$db  = require __DIR__ . '/config/db.php';
$pdo = new PDO(
  "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
  $db['user'], $db['pass'],
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Авторизация по cookie
$token = $_COOKIE['auth_token'] ?? '';
if (!$token) {
    header('Location: /login.php');
    exit;
}
$stmt = $pdo->prepare("
  SELECT u.team_role, pi.team_id
  FROM users u
  JOIN participants_invites pi ON u.invite_id = pi.id
  WHERE u.auth_token = ?
");
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user || mb_strtolower($user['team_role']) !== 'капитан') {
    header('Location: /dashboard.php');
    exit;
}

$teamId = $user['team_id'];
$error  = '';
$lastname   = '';
$firstname  = '';
$middlename = '';
$tgNick     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lastname   = trim($_POST['lastname']   ?? '');
    $firstname  = trim($_POST['firstname']  ?? '');
    $middlename = trim($_POST['middlename'] ?? '');
    $tgNick     = trim($_POST['telegram_username'] ?? '');

    if ($lastname === '' || $firstname === '' || $tgNick === '') {
        $error = 'Заполните фамилию, имя и Telegram-ник.';
    } else {
        // генерируем токен
        $inviteToken = bin2hex(random_bytes(16));
        // сохраняем приглашение
        $ins = $pdo->prepare("
          INSERT INTO participants_invites
            (token, team_id, lastname, firstname, middlename, created_at)
          VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $ins->execute([
          $inviteToken, $teamId,
          $lastname, $firstname, $middlename
        ]);

        header('Location: /dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Добавить участника</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
  <div class="bg-white p-6 rounded-xl shadow-lg w-full max-w-md">
    <h1 class="text-2xl font-bold mb-4 text-center">Добавить участника</h1>

    <?php if ($error): ?>
      <div class="bg-red-100 text-red-700 px-4 py-2 rounded mb-4">
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <form method="post" class="space-y-4">
      <div>
        <label class="block mb-1 font-medium">Фамилия:</label>
        <input type="text" name="lastname" value="<?= htmlspecialchars($lastname) ?>"
               class="w-full border rounded px-3 py-2" required>
      </div>
      <div>
        <label class="block mb-1 font-medium">Имя:</label>
        <input type="text" name="firstname" value="<?= htmlspecialchars($firstname) ?>"
               class="w-full border rounded px-3 py-2" required>
      </div>
      <div>
        <label class="block mb-1 font-medium">Отчество:</label>
        <input type="text" name="middlename" value="<?= htmlspecialchars($middlename) ?>"
               class="w-full border rounded px-3 py-2">
      </div>
      <div>
        <label class="block mb-1 font-medium">Telegram-ник:</label>
        <input type="text" name="telegram_username" value="<?= htmlspecialchars($tgNick) ?>"
               class="w-full border rounded px-3 py-2" required>
      </div>
      <div class="flex justify-between items-center">
        <a href="/dashboard.php" class="text-gray-600 hover:underline text-sm">&larr; Назад</a>
        <button type="submit"
                class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
          Пригласить
        </button>
      </div>
    </form>
  </div>
</body>
</html>
