<?php
require_once __DIR__ . '/../bot_helpers.php';

$text = trim($text ?? '');
$state = getState($chat_id);

// Удалим случайный @ в начале
if (str_starts_with($text, '@')) {
  $text = substr($text, 1);
}

// Валидация Telegram ника (латиница, цифры, нижнее подчёркивание)
if (!preg_match('/^[a-zA-Z0-9_]{5,32}$/', $text)) {
  sendMessage($chat_id, "Неверный Telegram username. Введите ник без @, только латинские буквы, цифры и подчёркивания (от 5 до 32 символов).");
  file_put_contents(__DIR__ . '/../log/debug_telegram_username.log', date("Y-m-d H:i:s") . " | chat_id: $chat_id | Некорректный ник: $text\n", FILE_APPEND);
  return;
}

$state['telegram_username'] = $text;
$state['step'] = 'email';
setState($chat_id, $state);

sendMessage($chat_id, "Укажите ваш Email:");
file_put_contents(__DIR__ . '/../log/debug_telegram_username.log', date("Y-m-d H:i:s") . " | chat_id: $chat_id | Ник сохранён: $text\n", FILE_APPEND);
