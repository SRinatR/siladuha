<?php
// bot_states/bot.php

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/bot_helpers.php';
$config    = include __DIR__ . '/config.php';
$bot_token = $config['token'];

// Лог входа
file_put_contents(
    __DIR__ . '/log/trace.log',
    date("Y-m-d H:i:s") . " | 🔔 bot.php called\n",
    FILE_APPEND
);

// Читаем update
$content = file_get_contents("php://input");
$update  = json_decode($content, true);
if (!$update) exit;

// Обработка callback_query (только для регистрации: выбор роли и прочее)
if (isset($update['callback_query'])) {
    $cb      = $update['callback_query'];
    $chat_id = $cb['message']['chat']['id'];
    $msg_id  = $cb['message']['message_id'];
    $data    = $cb['data'] ?? '';
    $from    = $cb['from'] ?? [];
    $tg_user = $from['username'] ?? '';

    file_put_contents(
        __DIR__ . '/log/trace.log',
        date("Y-m-d H:i:s") . " | callback from {$chat_id} (@{$tg_user}): {$data}\n",
        FILE_APPEND
    );

    // Если это кнопка роли (role_), запускаем start.php
    if (strpos($data, 'role_') === 0) {
        $role = substr($data, 5);
        $state = getState($chat_id);
        $state['team_role']         = $role;
        $state['telegram_username'] = $tg_user;
        $state['step']              = 'start';
        setState($chat_id, $state);

        // Убираем inline-кнопки
        file_get_contents(
            "https://api.telegram.org/bot{$bot_token}/editMessageReplyMarkup?" .
            http_build_query(['chat_id'=>$chat_id,'message_id'=>$msg_id])
        );

        include __DIR__ . '/states/start.php';
        return;
    }

    // Остальные callback → FSM
    $state = getState($chat_id);
    $step  = $state['step'] ?? 'start';
    $fsm   = __DIR__ . "/states/{$step}.php";
    if (file_exists($fsm)) {
        include $fsm;
    }
    return;
}

// Обработка текстовых сообщений
if (!isset($update['message'])) exit;

$message = $update['message'];
$chat_id = $message['chat']['id'];
$text    = trim($message['text'] ?? '');
$from    = $message['from'] ?? [];
$tg_user = $from['username'] ?? '';

// Лог текстовых
file_put_contents(
    __DIR__ . '/log/trace.log',
    date("Y-m-d H:i:s") . " | message from {$chat_id} (@{$tg_user}): [{$text}]\n",
    FILE_APPEND
);

// Обработка /start
if (mb_strpos($text, '/start') === 0) {
    $entities = $message['entities'] ?? [];
    foreach ($entities as $ent) {
        if ($ent['type'] === 'bot_command' && $ent['offset'] === 0) {
            // Получаем всё, что идёт после /start
            $param = trim(mb_substr($text, $ent['length']));
            // Убираем ведущий пробел, если есть
            if (mb_substr($param, 0, 1) === ' ') {
                $param = trim(mb_substr($param, 1));
            }

            // 1) Сброс пароля
            if ($param === 'restore') {
                // находим user_id по $tg_user и запускаем reset_password.php
                $pdo  = getPdo();
                $stmt = $pdo->prepare("SELECT id FROM users WHERE telegram_username = ?");
                $stmt->execute([$tg_user]);
                $user = $stmt->fetch();
                if (!$user) {
                    sendMessage($chat_id, "❌ Пользователь @{$tg_user} не найден.");
                    return;
                }
                $state = getState($chat_id);
                $state['reset_user_id'] = $user['id'];
                $state['step']          = 'reset_password';
                unset($state['reset_started']);
                setState($chat_id, $state);
                include __DIR__ . '/states/reset_password.php';
                return;
            }

            // 2) Регистрация по токену (team_… или volunteer_…)
            if (preg_match('/^(?:team|volunteer)_[a-f0-9]{32}$/', $param)) {
                $state = getState($chat_id);
                $state['token']             = $param;
                $state['telegram_username'] = $tg_user;
                $state['step']              = 'start';
                setState($chat_id, $state);
                // дальше FSM подхватит шаг 'start'
                break;
            }

            // 3) Некорректный параметр
            sendMessage(
                $chat_id,
                "❗ Для регистрации перейдите по ссылке вида:\n" .
                "<code>https://t.me/SiladuhaUz_bot?start=team_ВАШ_ТОКЕН</code>\n" .
                "или\n" .
                "<code>https://t.me/SiladuhaUz_bot?start=volunteer_ВАШ_ТОКЕН</code>",
                ['parse_mode'=>'HTML']
            );
            return;
        }
    }
}


// Основной FSM-лоадер (регистрация)
$state = getState($chat_id);
$step  = $state['step'] ?? 'start';

// Защита: без token не пускаем в start
if ($step === 'start' && empty($state['token'])) {
    sendMessage(
        $chat_id,
        "❗ Для регистрации перейдите по ссылке-токену. Если нет — обратитесь к организатору."
    );
    return;
}

file_put_contents(
    __DIR__ . '/log/trace.log',
    date("Y-m-d H:i:s") . " | FSM step = {$step}\n",
    FILE_APPEND
);

$fsmFile = __DIR__ . "/states/{$step}.php";
if (file_exists($fsmFile)) {
    include $fsmFile;
} else {
    sendMessage(
        $chat_id,
        "❌ Ошибка FSM: шаг <b>{$step}</b> не найден.",
        ['parse_mode'=>'HTML']
    );
}
