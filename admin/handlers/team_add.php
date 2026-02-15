<?php
$team_name = trim($_POST['team_name'] ?? '');

if ($team_name === '') {
  log_event("Ошибка добавления команды: пустое название", 'warning');
  return;
}

$stmt = $pdo->prepare("INSERT INTO teams (name) VALUES (?)");
$stmt->execute([$team_name]);

$new_team_id = $pdo->lastInsertId();

log_event("Добавлена новая команда ID $new_team_id: $team_name", 'create');
