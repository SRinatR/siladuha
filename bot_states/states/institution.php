<?php
require_once __DIR__ . '/../bot_helpers.php';

$chat_id = $message['chat']['id'];
$text = trim($message['text'] ?? '');
$state = getState($chat_id);

// 🧾 Проверка состояния
if (!$state || ($state['step'] ?? '') !== 'institution') {
  sendMessage($chat_id, "⚠️ Что-то пошло не так. Отправьте /start сначала.");
  logEvent("[$chat_id] ❌ Ошибка шага: ожидался institution");
  exit;
}

// ✅ Сохраняем учебное заведение
$state['institution'] = $text;
$state['step'] = 'course';
setState($chat_id, $state);

logEvent("[$chat_id] ✅ Учебное заведение: $text");

// ⏭ Переход к следующему шагу
sendMessage($chat_id, "📘 Укажите ваш курс или класс (например: 2 курс, 11 класс):");
