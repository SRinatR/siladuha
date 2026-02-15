<?php
require_once __DIR__ . '/../bot_helpers.php';

$chat_id = $message['chat']['id'];
$text = trim($message['text'] ?? '');
$state = getState($chat_id);

// 🧾 Проверка состояния
if (!$state || ($state['step'] ?? '') !== 'extra_choice') {
  sendMessage($chat_id, "⚠️ Что-то пошло не так. Попробуйте /start сначала.");
  logEvent("[$chat_id] ❌ Ошибка шага: ожидался extra_choice");
  exit;
}

if ($text === '⏭ Пропустить') {
  deleteState($chat_id);
  $url = "https://siladuha.uz/auth_token.php?token=" . $state['auth_token'];
  sendMessage($chat_id, "🔗 Всё готово! Перейдите в личный кабинет:\n$url\n\n👥 Группа: https://t.me/+gkbT8IasxP4xMWIy");
  logEvent("[$chat_id] ⏭ Пользователь перешёл в ЛК без дополнения профиля");
  exit;
}

if ($text === '✅ Да') {
  $state['step'] = 'education';
  setState($chat_id, $state);
  sendMessage($chat_id, "🎓 Введите уровень образования (например: Среднее / Студент / Бакалавриат):");
  logEvent("[$chat_id] ✅ Переход к доп. заполнению профиля");
  exit;
}

sendMessage($chat_id, "❓ Пожалуйста, выберите один из вариантов: «✅ Да» или «⏭ Пропустить».");
