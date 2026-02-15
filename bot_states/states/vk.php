<?php
require_once __DIR__ . '/../bot_helpers.php';

$chat_id = $message['chat']['id'];
$text = trim($message['text'] ?? '');
$state = getState($chat_id);

// 🧾 Проверка состояния
if (!$state || ($state['step'] ?? '') !== 'vk') {
  sendMessage($chat_id, "⚠️ Что-то пошло не так. Отправьте /start сначала.");
  logEvent("[$chat_id] ❌ Ошибка шага: ожидался vk");
  exit;
}

$pdo = getPdo();

// ✅ Сохраняем доп. информацию в users
$pdo->prepare("
  UPDATE users SET
    education_level = ?,
    institution = ?,
    course_class = ?,
    vk_instagram = ?
  WHERE auth_token = ?
")->execute([
  $state['education'],
  $state['institution'],
  $state['course'],
  $text,
  $state['auth_token']
]);

logEvent("[$chat_id] ✅ Доп. профиль завершён. VK/Instagram: $text");

// ✅ Завершаем
deleteState($chat_id);

$url = "https://siladuha.uz/auth.php?token=" . $state['auth_token'];
sendMessage($chat_id, "✅ Спасибо! Профиль дополнен.\n\n🔗 Вход в личный кабинет:\n{$url}\n\n👥 Группа: https://t.me/+gkbT8IasxP4xMWIy");
