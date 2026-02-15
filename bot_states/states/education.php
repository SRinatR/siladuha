<?php
require_once __DIR__ . '/../bot_helpers.php';

$chat_id = $message['chat']['id'];
$text = trim($message['text'] ?? '');
$state = getState($chat_id);

// 🧾 Проверка состояния
if (!$state || ($state['step'] ?? '') !== 'education') {
  sendMessage($chat_id, "⚠️ Что-то пошло не так. Отправьте /start сначала.");
  logEvent("[$chat_id] ❌ Ошибка шага: ожидался education");
  exit;
}

// ✅ Сохраняем уровень образования
$state['education'] = $text;
$state['step'] = 'institution';
setState($chat_id, $state);

logEvent("[$chat_id] ✅ Образование: $text");

// ⏭ Переход к следующему шагу
sendMessage($chat_id, "🏫 Введите название учебного заведения:");
