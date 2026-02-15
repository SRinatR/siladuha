<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$allowed_tokens = [
  hash('sha256', 'rinat_05_admin') => 'rinat_05',
  hash('sha256', 'SergeyEzhkov_admin') => 'SergeyEzhkov',
];
$token = $_COOKIE['auth_token'] ?? '';
if (!isset($allowed_tokens[$token])) {
  header('Location: /login.php');
  exit;
}
$admin_username = $allowed_tokens[$token];

require_once __DIR__ . '/../db.php';

$teams = $pdo->query("SELECT * FROM teams ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$participants = $pdo->query("
  SELECT pi.*, t.name AS team_name, u.team_role
  FROM participants_invites pi
  LEFT JOIN teams t ON pi.team_id = t.id
  LEFT JOIN users u ON u.invite_id = pi.id
  ORDER BY pi.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
$logs = $pdo->query("SELECT * FROM system_logs ORDER BY created_at DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <title>Админ-панель — Сила Духа</title>
  <link rel="stylesheet" href="/css/style.css" />
  <style>
    body { background: #f5f5f5; font-family: sans-serif; }
    .wrapper { max-width: 1200px; margin: 20px auto; padding: 20px; background: white; border-radius: 12px; box-shadow: 0 0 10px rgba(0,0,0,0.05); }
    .tabs { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
    .tab-btn { padding: 10px 16px; border: 1px solid #ccc; border-radius: 6px; cursor: pointer; background: #eee; }
    .tab-btn.active { background: #4361ee; color: white; font-weight: bold; }
    .tab-content { display: none; }
    .tab-content.active { display: block; }
    table { width: 100%; border-collapse: collapse; margin-top: 15px; }
    th, td { padding: 10px; border: 1px solid #ccc; vertical-align: top; }
    th { background: #f0f0f0; text-align: left; }
    .input { padding: 8px; border: 1px solid #ccc; border-radius: 4px; width: 100%; }
    .btn { padding: 6px 12px; border-radius: 4px; cursor: pointer; border: none; }
    .btn-primary { background: #4361ee; color: white; }
    .btn-danger { background: #f44336; color: white; }
    .btn-secondary { background: #999; color: white; }
    form.inline { display: inline; }
    #searchInput, #teamFilter { min-width: 250px; margin-top: 10px; }
    select.input.captain { background: #4361ee; color: white; font-weight: bold; }
    .editable-field .input { width: 100%; margin-top: 4px; }
    .editable-field .edit-btn { font-size: 12px; padding: 4px 8px; background: #999; color: #fff; border-radius: 4px; margin-top: 5px; }
  </style>
</head>
<body>
  <div class="wrapper">
    <h1>Админ-панель «Сила Духа»</h1>
    <p>Добро пожаловать, <strong>@<?= htmlspecialchars($admin_username) ?></strong></p>

    <div class="tabs">
      <button class="tab-btn" id="btn-teams" onclick="showTab('teams')">🧭 Команды</button>
      <button class="tab-btn" id="btn-participants" onclick="showTab('participants')">👥 Участники</button>
      <button class="tab-btn" id="btn-logs" onclick="showTab('logs')">📋 Логи</button>
      <a href="export_excel.php" class="btn btn-primary">📅 Экспорт</a>
      <a href="/logout.php" class="btn btn-secondary" style="margin-left:auto;">🚪 Выйти</a>
    </div>
