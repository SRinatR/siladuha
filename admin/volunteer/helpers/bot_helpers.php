<?php
// public_html/admin/volunteer/helpers/bot_helpers.php

declare(strict_types=1);

// ✅ Правильный путь к config.php
$config = require __DIR__ . '/../config.php';
$bot_token = $config['bot_token'];

/**
 * Выполняет HTTP-запрос к Telegram Bot API.
 *
 * @param string $method Метод API (sendMessage, sendPhoto и т.д.)
 * @param array  $data   Параметры запроса
 * @return array         Декодированный JSON-ответ от API
 */
function tgRequest(string $method, array $data): array {
    global $bot_token;
    $url = "https://api.telegram.org/bot{$bot_token}/{$method}";

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    $res = curl_exec($ch);

    // логируем весь ответ и параметры
    file_put_contents(__DIR__ . '/../log/trace.log',
        date('c') . " | tgRequest → {$method}\nURL: {$url}\nDATA: " . json_encode($data, JSON_UNESCAPED_UNICODE) . "\nRESPONSE: {$res}\n\n",
        FILE_APPEND
    );

    curl_close($ch);

    return json_decode((string)$res, true);
}

/**
 * Отправляет текстовое сообщение пользователю.
 *
 * @param int $chat_id
 * @param string $text
 * @param array|null $keyboard
 * @return array
 */
function sendMessage(int $chat_id, string $text, ?array $keyboard = null): array {
    $payload = [
        'chat_id'    => $chat_id,
        'text'       => $text,
        'parse_mode' => 'HTML',
    ];

    if ($keyboard !== null) {
        $payload['reply_markup'] = json_encode($keyboard, JSON_UNESCAPED_UNICODE);
    }

    return tgRequest('sendMessage', $payload);
}

/**
 * Отправляет пользователю кнопку для запроса номера телефона.
 *
 * @param int $chat_id
 * @return array
 */
function requestPhoneButton(int $chat_id): array {
    $keyboard = [
        'keyboard' => [[
            ['text' => '📞 Отправить номер', 'request_contact' => true]
        ]],
        'resize_keyboard'   => true,
        'one_time_keyboard' => true,
    ];

    return sendMessage($chat_id, "📲 Нажмите кнопку ниже, чтобы отправить номер", $keyboard);
}

/**
 * Отправляет фотографию в чат.
 *
 * @param int $chat_id
 * @param string $photo
 * @param string $caption
 * @return array
 */
function sendPhoto(int $chat_id, string $photo, string $caption = ''): array {
    $payload = [
        'chat_id'    => $chat_id,
        'photo'      => $photo,
        'parse_mode' => 'HTML',
    ];

    if ($caption !== '') {
        $payload['caption'] = $caption;
    }

    return tgRequest('sendPhoto', $payload);
}
