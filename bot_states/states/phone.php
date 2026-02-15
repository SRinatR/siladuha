<?php
require_once __DIR__ . '/../bot_helpers.php';

$state = getState($chat_id);

// ✅ Если контакт получен
if (isset($message['contact']) && isset($message['contact']['phone_number'])) {
    $phone = $message['contact']['phone_number'];
    $state['phone'] = $phone;
    $state['step'] = 'dob';
    setState($chat_id, $state);

    file_put_contents(__DIR__ . '/../log/debug_phone.log',
        date("Y-m-d H:i:s") . " | chat_id: $chat_id | ✅ Получен номер: $phone\n",
        FILE_APPEND
    );

    // Убираем клавиатуру
    sendMessage($chat_id, "Спасибо. Теперь введите вашу дату рождения в формате <b>ДД.ММ.ГГГГ (например: 10.05.2005)</b>:", [
        'parse_mode' => 'HTML',
        'reply_markup' => json_encode(['remove_keyboard' => true])
    ]);
    return;
}

// ❗ Если номер не получен — сразу показываем кнопку
sendMessage($chat_id, "Пожалуйста, нажмите кнопку <b>«📞 Отправить номер»</b>, чтобы поделиться своим номером телефона:", [
    'parse_mode' => 'HTML',
    'reply_markup' => json_encode([
        'keyboard' => [[[
            'text' => '📞 Отправить номер',
            'request_contact' => true
        ]]],
        'resize_keyboard' => true,
        'one_time_keyboard' => true
    ])
]);

file_put_contents(__DIR__ . '/../log/debug_phone.log',
    date("Y-m-d H:i:s") . " | chat_id: $chat_id | ⏳ Ждём номер через кнопку\n",
    FILE_APPEND
);
