<?php
// bot_states/states/email.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../bot_helpers.php';
$state = getState($chat_id);
$text  = trim($message['text'] ?? '');

// 1) Валидация формата email
if (!filter_var($text, FILTER_VALIDATE_EMAIL)) {
    sendMessage($chat_id, "❌ Неверный формат email. Введите ещё раз:");
    file_put_contents(__DIR__ . '/../log/debug_email.log',
        date("Y-m-d H:i:s") . " | chat_id: $chat_id | ❗ Неверный email: $text\n",
        FILE_APPEND
    );
    return;
}

// 2) Сохраняем email в состоянии
$state['email'] = $text;

// 3) Устанавливаем следующий шаг — ввод пароля
$state['step'] = 'password';
setState($chat_id, $state);

// 4) Спрашиваем пароль
sendMessage($chat_id, "Введите пароль (минимум 6 символов):");

return;
