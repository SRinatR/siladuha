<?php
$telegram_username = trim($text);
if ($telegram_username === '') {
    sendMessage($chat_id, "❌ Введите корректный Telegram-ник.");
    return;
}

$pdo = getPdo();
$stmt = $pdo->prepare("SELECT * FROM users WHERE telegram_username = ?");
$stmt->execute([$telegram_username]);
$user = $stmt->fetch();

if (!$user) {
    sendMessage($chat_id, "❌ Пользователь с таким Telegram-ником не найден. Попробуйте ещё раз.");
    return;
}

// Пользователь найден
$state['step'] = 'reset_password';
$state['reset_user_id'] = $user['id'];
setState($chat_id, $state);

sendMessage($chat_id, "✍ Введите новый пароль (не менее 6 символов):");
