<?php
$participant_id = (int) ($_POST['participant_id'] ?? 0);
$fio = trim($_POST['fio'] ?? '');
$telegram_nick = trim($_POST['telegram_nick'] ?? '');

if ($participant_id <= 0 || $fio === '' || $telegram_nick === '') {
  log_event("Ошибка редактирования участника: пустое поле или ID", 'warning');
  return;
}

$pdo->prepare("UPDATE participants_invites SET fio = ?, telegram_nick = ? WHERE id = ?")
    ->execute([$fio, $telegram_nick, $participant_id]);

log_event("Изменён участник ID $participant_id (ФИО: $fio, TG: $telegram_nick)", 'edit');
