<?php
// bot_states/states/reset_password.php

/**
 * Шаг FSM: сброс пароля
 */

// --- Отладочное логирование входа в шаг ---
file_put_contents(
    __DIR__ . '/../log/trace.log',
    date("Y-m-d H:i:s") . " | reset_password ENTRY, STATE = " . print_r($state, true) . "\n",
    FILE_APPEND
);

// --- Шаг 1: отправка приветствия ---
if (empty($state['reset_started'])) {
    // Попытка получить ФИО из БД
    $displayName = '';
    try {
        $pdo = getPdo();
        $stmt = $pdo->prepare("SELECT fio FROM users WHERE id = ?");
        $stmt->execute([$state['reset_user_id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!empty($row['fio'])) {
            $displayName = $row['fio'];
        }
    } catch (\Throwable $e) {
        file_put_contents(
            __DIR__ . '/../log/errors.log',
            date("Y-m-d H:i:s") . " | reset_password greeting error: " . $e->getMessage() . "\n",
            FILE_APPEND
        );
    }

    // Фallback на Telegram-ник
    if (empty($displayName)) {
        $tgUser = $state['telegram_username'] ?? '';
        $displayName = $tgUser ? "@{$tgUser}" : 'участник';
    }

    // Отправляем приветствие и инструкцию
    sendMessage(
        $chat_id,
        "Здравствуйте, {$displayName}!\n✍ Пожалуйста, введите новый пароль (не менее 6 символов):"
    );

    // Метим, что приглашение отправлено
    $state['reset_started'] = true;
    setState($chat_id, $state);
    return;
}

// --- Шаг 2: лог полученного пароля ---
file_put_contents(
    __DIR__ . '/../log/trace.log',
    date("Y-m-d H:i:s") . " | reset_password: received [{$text}]\n",
    FILE_APPEND
);

// --- Шаг 3: проверка длины пароля ---
if (mb_strlen($text) < 6) {
    sendMessage(
        $chat_id,
        "❌ Пароль слишком короткий. Введите ещё раз (минимум 6 символов):"
    );
    return;
}

// --- Шаг 4: обновление хеша в БД ---
$userId = $state['reset_user_id'] ?? null;
if (!$userId) {
    sendMessage(
        $chat_id,
        "❌ Ошибка: не найден пользователь для сброса. Обратитесь к организатору."
    );
    return;
}

try {
    $pdo = getPdo();
    $newHash = password_hash($text, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $stmt->execute([$newHash, $userId]);

    // --- Шаг 5: подтверждение успеха ---
    sendMessage(
        $chat_id,
        "✅ Пароль успешно обновлён! Теперь вы можете войти в личный кабинет."
    );

    // --- Шаг 6: очистка состояния FSM ---
    setState($chat_id, []);
} catch (\Throwable $e) {
    file_put_contents(
        __DIR__ . '/../log/errors.log',
        date("Y-m-d H:i:s") . " | reset_password error: " . $e->getMessage() . "\n",
        FILE_APPEND
    );
    sendMessage(
        $chat_id,
        "❌ Не удалось обновить пароль. Попробуйте позже."
    );
}
