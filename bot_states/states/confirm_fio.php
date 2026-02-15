<?php
// bot_states/states/confirm_fio.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../bot_helpers.php';
$config    = include __DIR__ . '/../config.php';
$bot_token = $config['token'];

// 1) Только для callback_query
if (!isset($update['callback_query'])) return;
$cb       = $update['callback_query'];
$chat_id  = $cb['message']['chat']['id'];
$msg_id   = $cb['message']['message_id'];
$data     = $cb['data'] ?? '';
$state    = getState($chat_id);

// 2) Убираем inline‑клавиатуру
file_get_contents(
  "https://api.telegram.org/bot{$bot_token}/editMessageReplyMarkup?" .
  http_build_query([
    'chat_id'    => $chat_id,
    'message_id' => $msg_id,
  ])
);

// 3) Обработка «Да/Нет»
if ($data === 'fio_yes') {
    // Если капитан — просто здороваемся
    if (mb_strtolower($state['team_role']) === 'капитан') {
        $teamName = htmlspecialchars($state['team_name'] ?? '', ENT_QUOTES, 'UTF-8');
        sendMessage($chat_id, "Здравствуйте, капитан команды «{$teamName}»!");
    }
    // Переводим FSM на следующий шаг — phone
    $state['step'] = 'phone';
    setState($chat_id, $state);

    // **Включаем старый phone.php**, чтобы сразу показать кнопку:
    include __DIR__ . '/phone.php';
    return;
}
elseif ($data === 'fio_no') {
    // Пользователь хочет редактировать ФИО
    sendMessage($chat_id, "Пожалуйста, введите ваше полное ФИО заново:");
    $state['step'] = 'fio';
    setState($chat_id, $state);
    return;
}

return;
