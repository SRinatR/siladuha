<?php
require_once __DIR__ . '/../bot_helpers.php';
$pdo = getPdo();

$chat_id = $message['chat']['id'];
$from = $message['from'];
$text = trim($message['text'] ?? '');
$contact = $message['contact'] ?? null;

$state = getState($chat_id);
$token = $state['token'] ?? null;

if (!preg_match('/^team_[a-f0-9]{8,}$/', $token)) {
  sendMessage($chat_id, "⛔️ Неверный или просроченный токен.");
  exit;
}

// Получаем приглашение
$stmt = $pdo->prepare("SELECT * FROM participants_invites WHERE token = ? AND used = 0");
$stmt->execute([str_replace('team_', '', $token)]);
$invite = $stmt->fetch();

if (!$invite) {
  sendMessage($chat_id, "❌ Приглашение не найдено или уже использовано.");
  exit;
}

// FSM шаги
switch ($state['step'] ?? 1) {
  case 1:
    sendMessage($chat_id, "👤 Введите ваше ФИО (например: Иванов Иван Иванович):");
    setState($chat_id, ['token' => $token, 'step' => 2]);
    break;

  case 2:
    if (mb_strlen($text) < 5) {
      sendMessage($chat_id, "❗️ ФИО слишком короткое. Попробуйте снова.");
      return;
    }
    $state['fio'] = $text;
    $state['step'] = 3;
    setState($chat_id, $state);
    sendMessage($chat_id, "📛 Укажите ваш Telegram-ник (например: @username):");
    break;

  case 3:
    if (!preg_match('/^@?[a-zA-Z0-9_]{4,}$/', $text)) {
      sendMessage($chat_id, "❗️ Неверный формат Telegram ника.");
      return;
    }
    $state['telegram'] = ltrim($text, '@');
    $state['step'] = 4;
    setState($chat_id, $state);
    sendContactRequest($chat_id, "📱 Нажмите кнопку ниже, чтобы отправить ваш номер телефона:");
    break;

  case 4:
    if (!$contact || $contact['user_id'] != $from['id']) {
      sendMessage($chat_id, "📲 Пожалуйста, используйте кнопку отправки контакта.");
      return;
    }
    $state['phone'] = $contact['phone_number'];
    $state['step'] = 5;
    setState($chat_id, $state);
    sendMessage($chat_id, "🎂 Введите вашу дату рождения (в формате ДД.ММ.ГГГГ):");
    break;

  default:
    sendMessage($chat_id, "🤖 Ошибка FSM. Попробуйте /start сначала.");
    clearState($chat_id);
    break;
}
