<?php
$username = ltrim(trim($text), '@');
$pdo = getPdo();

$stmt = $pdo->prepare("SELECT * FROM users WHERE telegram_username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user) {
  send($chat_id, "❌ Пользователь с таким Telegram-ником не найден. Попробуйте снова:");
  exit;
}

// Успешно найден — переходим к вводу нового пароля
$state['reset_user_id'] = $user['id'];
$state['step'] = 'reset_password';
setState($chat_id, $state);

send($chat_id, "🔐 Введите новый пароль (не менее 6 символов):");
