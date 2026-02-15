<?php
// bot_states/states/confirm.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../bot_helpers.php';
$db    = require __DIR__ . '/../../config/db.php';
$state = getState($chat_id);

// 1) Убедимся, что все данные есть
$required = [
    'fio','phone','dob','team_role',
    'telegram_username','email',
    'password_hash','invite_id','team_id'
];
foreach ($required as $f) {
    if (empty($state[$f])) {
        sendMessage(
            $chat_id,
            "❌ Ошибка: отсутствует поле <b>$f</b>. Обратитесь к организатору.",
            ['parse_mode'=>'HTML']
        );
        return;
    }
}

// 2) Генерируем 32‑символьный токен для автологина
$token = bin2hex(random_bytes(16));

try {
    // 3) Подключаемся к БД
    $pdo = new PDO(
        "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
        $db['user'], $db['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // 4) Вставляем пользователя в таблицу users
    $sql = "
        INSERT INTO users (
            invite_id, team_id, fio, phone, dob, team_role,
            telegram_username, telegram_id, real_email,
            password_hash, auth_token, created_at
        ) VALUES (
            :invite_id, :team_id, :fio, :phone, :dob, :team_role,
            :telegram_username, :telegram_id, :real_email,
            :password_hash, :auth_token, NOW()
        )
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'invite_id'         => $state['invite_id'],
        'team_id'           => $state['team_id'],
        'fio'               => $state['fio'],
        'phone'             => $state['phone'],
        'dob'               => date('Y-m-d', strtotime(str_replace('.', '-', $state['dob']))),
        'team_role'         => $state['team_role'],
        'telegram_username' => $state['telegram_username'],
        'telegram_id'       => $chat_id,
        'real_email'        => $state['email'],
        'password_hash'     => $state['password_hash'],
        'auth_token'        => $token,
    ]);

    // 5) Помечаем invite как использованный
    $pdo->prepare("UPDATE participants_invites SET used = 1 WHERE id = ?")
        ->execute([$state['invite_id']]);

    // 6) Отправляем ссылку на автологин
    $link = "https://siladuha.uz/auth.php?token=" . urlencode($token);
    sendMessage(
        $chat_id,
        "✅ Регистрация завершена.\n\n" .
        "<b>Перейдите в личный кабинет:</b>\n" .
        "<a href=\"$link\">$link</a>",
        ['parse_mode'=>'HTML']
    );

    // 7) Очищаем FSM и логируем
    setState($chat_id, []);
    file_put_contents(
        __DIR__ . '/../log/debug_confirm.log',
        date("Y-m-d H:i:s") .
        " | chat_id:$chat_id | ✅ user_id={$pdo->lastInsertId()}, token=$token\n",
        FILE_APPEND
    );

} catch (PDOException $e) {
    sendMessage($chat_id, "❌ Ошибка на сервере. Попробуйте позже.");
    file_put_contents(
        __DIR__ . '/../log/debug_confirm.log',
        date("Y-m-d H:i:s") .
        " | chat_id:$chat_id | ❌ PDO Error: " . $e->getMessage() . "\n",
        FILE_APPEND
    );
}
