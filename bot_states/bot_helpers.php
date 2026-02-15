<?php
/**
 * bot_states/bot_helpers.php
 * Общие хелперы для Telegram-бота проекта «Сила Духа»
 */

/**
 * Отправка сообщения
 *
 * @param int $chat_id
 * @param string $text
 * @param array $params
 * @return string
 */
function sendMessage(int $chat_id, string $text, array $params = []): string {
    $config = include __DIR__ . '/config.php';
    $url = "https://api.telegram.org/bot{$config['token']}/sendMessage";

    $data = [
        'chat_id'    => $chat_id,
        'text'       => $text,
        'parse_mode' => 'HTML',
    ];
    if (!empty($params['reply_markup'])) {
        $data['reply_markup'] = $params['reply_markup'];
    }
    if (!empty($params['parse_mode'])) {
        $data['parse_mode'] = $params['parse_mode'];
    }

    $response = file_get_contents($url . '?' . http_build_query($data));

    file_put_contents(
        __DIR__ . '/log/send_message.log',
        date("Y-m-d H:i:s") . " | sendMessage to {$chat_id}: {$text}\n",
        FILE_APPEND
    );

    return $response;
}

/**
 * Удаление сообщения
 *
 * @param int $chat_id
 * @param int $message_id
 */
function deleteMessage(int $chat_id, int $message_id): void {
    $config = include __DIR__ . '/config.php';
    $url = "https://api.telegram.org/bot{$config['token']}/deleteMessage";
    $params = [
        'chat_id'    => $chat_id,
        'message_id' => $message_id,
    ];
    file_get_contents($url . '?' . http_build_query($params));

    file_put_contents(
        __DIR__ . '/log/delete_message.log',
        date("Y-m-d H:i:s") . " | deleteMessage chat_id={$chat_id}, message_id={$message_id}\n",
        FILE_APPEND
    );
}

/**
 * Получить текущее состояние пользователя
 *
 * @param int $chat_id
 * @return array
 */
function getState(int $chat_id): array {
    $file = __DIR__ . '/user_states/.bot_state_' . $chat_id . '.json';
    if (file_exists($file)) {
        $json = file_get_contents($file);
        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }
    return [];
}

/**
 * Сохранить состояние пользователя
 *
 * @param int $chat_id
 * @param array $state
 */
function setState(int $chat_id, array $state): void {
    $file = __DIR__ . '/user_states/.bot_state_' . $chat_id . '.json';
    file_put_contents(
        $file,
        json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
    );
}

/**
 * Получить подключение к базе данных
 *
 * @return PDO
 */
function getPdo(): PDO {
    $dbConfig = require __DIR__ . '/../config/db.php';
    return new PDO(
        "mysql:host={$dbConfig['host']};dbname={$dbConfig['dbname']};charset={$dbConfig['charset']}",
        $dbConfig['user'],
        $dbConfig['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
}
