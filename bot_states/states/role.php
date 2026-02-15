<?php
require_once __DIR__ . '/../bot_helpers.php';

$state = getState($chat_id);
$text  = trim($text ?? '');

// ✅ Маппинг с эмодзи -> роль
$emoji_map = [
  '👑 Капитан' => 'Капитан',
  '👥 Участник' => 'Участник',
  'Капитан' => 'Капитан',
  'Участник' => 'Участник',
];

$clean_role = $emoji_map[$text] ?? null;

// ❗ Если ввели неправильное значение — не повторяем, просто просим снова
if (!$clean_role) {
  sendMessage($chat_id, "Пожалуйста, выберите роль: 👑 Капитан или 👥 Участник");
  return;
}

// ❗ Проверяем, можно ли выбрать Капитана
if ($clean_role === 'Капитан') {
  $invite_id = $state['invite_id'] ?? null;

  if (!$invite_id) {
    sendMessage($chat_id, "❌ Ошибка: не найдено приглашение. Попробуйте снова.");
    return;
  }

  $db  = require __DIR__ . '/../../config/db.php';
  $pdo = new PDO(
    "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
    $db['user'], $db['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
  );

  // Получаем ID команды по приглашению
  $stmt = $pdo->prepare("
    SELECT team_id FROM participants_invites WHERE id = ?
  ");
  $stmt->execute([$invite_id]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$row || !$row['team_id']) {
    sendMessage($chat_id, "❌ Ошибка: команда не найдена.");
    return;
  }

  $team_id = $row['team_id'];

  // Проверяем, есть ли уже капитан
  $capStmt = $pdo->prepare("
    SELECT u.id
    FROM users u
    JOIN participants_invites pi ON u.invite_id = pi.id
    WHERE pi.team_id = ? AND LOWER(u.team_role) = 'капитан'
  ");
  $capStmt->execute([$team_id]);
  $hasCaptain = $capStmt->fetch();

  if ($hasCaptain) {
    sendMessage($chat_id, "⚠️ В этой команде уже есть капитан.\nПожалуйста, выберите роль 👥 Участник.");
    return;
  }
}

// ✅ Сохраняем роль и переходим к Email
$state['team_role'] = $clean_role;
$state['step'] = 'email';
setState($chat_id, $state);

// ✅ Отправляем следующий шаг
sendMessage($chat_id, "Укажите ваш Email:");

// ✅ Лог
file_put_contents(__DIR__ . '/../log/debug_role.log',
  date("Y-m-d H:i:s") . " | chat_id: $chat_id | ✅ Роль выбрана: $clean_role\n",
  FILE_APPEND
);
