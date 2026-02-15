<?php
$team_id = (int) ($_POST['team_id'] ?? 0);
$team_name = trim($_POST['team_name'] ?? '');

if ($team_id <= 0 || $team_name === '') {
  log_event("Ошибка редактирования команды: пустое имя или некорректный ID", 'warning');
  return;
}

$pdo->prepare("UPDATE teams SET name = ? WHERE id = ?")->execute([$team_name, $team_id]);

log_event("Изменено имя команды ID $team_id на '$team_name'", 'edit');
