<?php
// public_html/admin/volunteer/bot.php

declare(strict_types=1);
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 🔸 Логирование всех PHP ошибок
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    file_put_contents(__DIR__ . '/log/trace.log', date('c') . " | [PHP ERROR] $errstr in $errfile:$errline\n", FILE_APPEND);
});
set_exception_handler(function ($e) {
    file_put_contents(__DIR__ . '/log/trace.log', date('c') . " | [EXCEPTION] " . $e->getMessage() . "\n", FILE_APPEND);
});

// 🔸 Тестовый вывод в браузере
if (php_sapi_name() !== 'cli') {
    header('Content-Type: text/plain');
    echo "BOT PHP OK\n";
}

// 🔸 Лог: бот вызван
file_put_contents(__DIR__ . '/log/test.log', date('c') . " | bot.php запущен\n", FILE_APPEND);

// 🔸 Подключаем зависимости
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers/bot_helpers.php';
require_once __DIR__ . '/state/volunteer.php';
require_once __DIR__ . '/helpers/avatar.php';

// 🔸 Получаем токен
$config   = require __DIR__ . '/config.php';
$botToken = $config['bot_token'] ?? null;

if (!$botToken) {
    file_put_contents(__DIR__ . '/log/trace.log', date('c') . " | ❌ botToken не найден\n", FILE_APPEND);
    exit;
}

// 🔸 Получаем update от Telegram
$content = file_get_contents('php://input');
file_put_contents(__DIR__ . '/log/trace.log', date('c') . " | RAW: $content\n", FILE_APPEND);

$update = json_decode($content, true);
if (!$update) {
    file_put_contents(__DIR__ . '/log/trace.log', date('c') . " | ⚠️ Невалидный JSON\n", FILE_APPEND);
    exit;
}

// 🔸 Инициализируем переменные
$chat_id     = null;
$text        = '';
$from        = [];
$contact     = null;
$callback_id = null;

if (isset($update['message'])) {
    $chat_id = $update['message']['chat']['id'];
    $text    = trim($update['message']['text'] ?? '');
    $from    = $update['message']['from'];
    $contact = $update['message']['contact'] ?? null;
} elseif (isset($update['callback_query'])) {
    $chat_id     = $update['callback_query']['message']['chat']['id'];
    $text        = $update['callback_query']['data'] ?? '';
    $from        = $update['callback_query']['from'];
    $callback_id = $update['callback_query']['id'];
}

if (!$chat_id) {
    file_put_contents(__DIR__ . '/log/trace.log', date('c') . " | ⚠️ chat_id не определён\n", FILE_APPEND);
    exit;
}

// 🔸 FSM-состояние
$state_file = __DIR__ . "/state/state_{$chat_id}.json";
$state = 'start';
$data  = [];
if (file_exists($state_file)) {
    $j = json_decode(file_get_contents($state_file), true);
    $state = $j['state'] ?? 'start';
    $data  = $j['data']  ?? [];
}

// 🔸 FSM запуск
file_put_contents(__DIR__ . '/log/trace.log', date('c') . " | FSM вызван: state=$state, text=$text\n", FILE_APPEND);

handleVolunteerFSM(
    (int)$chat_id,
    (string)$text,
    $state,
    $data,
    $from,
    $contact,
    $botToken
);

// 🔸 FSM завершен
if ($state === 'done') {
    file_put_contents(__DIR__ . '/log/trace.log', date('c') . " | ✅ FSM завершён для chat_id=$chat_id\n", FILE_APPEND);
    $state = 'start';
    $data = [];
}

// 🔸 Сохраняем состояние
file_put_contents(
    $state_file,
    json_encode(['state' => $state, 'data' => $data], JSON_UNESCAPED_UNICODE)
);

// 🔸 Убираем часики после callback
if ($callback_id !== null) {
    tgRequest('answerCallbackQuery', ['callback_query_id' => $callback_id]);
}
