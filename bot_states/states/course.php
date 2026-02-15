<?php
require_once __DIR__ . '/../bot_helpers.php';

$chat_id = $message['chat']['id'];
$text = trim($message['text'] ?? '');
$state = getState($chat_id);

// 🧾 Проверка состояния
if (!$state || ($state['step'] ?? '') !== 'course') {
  sendMessage($chat_id, "⚠️ Что-то пошло не так. Отправьте /start сначала.");
  logEvent("[$chat_id] ❌ Ошибка шага: ожидался course");
  exit;
}

// ✅ Сохраняем курс/класс
$state['course'] = $text;
$state['step'] = 'vk';
setState($chat_id, $state);

logEvent("[$chat_id] ✅ Курс/класс: $text");

// ⏭ Переход к последнему шагу
sendMessage($chat_id, "🌐 Введите ссылку на ваш VK или Instagram:");
