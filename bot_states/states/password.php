<?php
// bot_states/states/password.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../bot_helpers.php';
$db    = require __DIR__ . '/../../config/db.php';
$state = getState($chat_id);
$text  = trim($message['text'] ?? '');

// 1) Валидация пароля
if (mb_strlen($text) < 6) {
    sendMessage($chat_id, "Пароль должен содержать не менее 6 символов. Введите заново:");
    file_put_contents(__DIR__ . '/../log/debug_password.log',
        date("Y-m-d H:i:s") . " | chat_id:$chat_id | ❗ Короткий пароль: $text\n",
        FILE_APPEND
    );
    return;
}

// 2) Хешируем пароль во временном состоянии
$state['password_hash'] = password_hash($text, PASSWORD_DEFAULT);

// 3) Проверяем обязательные поля
$required = ['fio','phone','dob','team_role','telegram_username','email','invite_id','team_id'];
foreach ($required as $f) {
    if (empty($state[$f])) {
        sendMessage($chat_id, "❌ Ошибка: отсутствует поле $f. Обратитесь к организатору.");
        file_put_contents(__DIR__ . '/../log/debug_password.log',
            date("Y-m-d H:i:s") . " | chat_id:$chat_id | ❌ Отсутствует: $f\n",
            FILE_APPEND
        );
        return;
    }
}

// 4) Сохраняем, что следующий шаг — confirm
$state['step'] = 'confirm';
setState($chat_id, $state);

// 5) Сразу выполняем confirm.php, чтобы один раз вывести:
//    ✅ Регистрация завершена… и ссылку
include __DIR__ . '/confirm.php';

return;
