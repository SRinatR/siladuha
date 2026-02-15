<?php
$team_id = (int) ($_POST['team_id'] ?? 0);
$fio = trim($_POST['fio'] ?? '');
$telegram_nick = trim($_POST['telegram_nick'] ?? '');

if ($team_id <= 0 || $fio === '' || $telegram_nick === '') {
  log_event("Ошибка добавления участника: неполные данные", 'warning');
  return;
}

// Генерация уникального токена
$token = bin2hex(random_bytes(16));

// Добавление в participants_invites
$stmt = $pdo->prepare("INSERT INTO participants_invites (team_id, fio, telegram_nick, token) VALUES (?, ?, ?, ?)");
$stmt->execute([$team_id, $fio, $telegram_nick, $token]);

$new_id = $pdo->lastInsertId();

log_event("Добавлен участник ID $new_id ($fio, TG: $telegram_nick)", 'create');
