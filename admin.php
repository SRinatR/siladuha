<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Авторизация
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

// Подключение к БД
$db = require __DIR__ . '/admin/db.php';
$pdo = new PDO(
  "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
  $db['user'],
  $db['pass'],
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Лог входа
$pdo->prepare("
  INSERT INTO system_logs (event_type, message, related_user, ip_address, user_agent)
  VALUES (?, ?, ?, ?, ?)
")->execute([
  'Вход (админ)',
  "Админ @$admin_username вошёл в админ-панель",
  $admin_username,
  $_SERVER['REMOTE_ADDR'] ?? null,
  $_SERVER['HTTP_USER_AGENT'] ?? null
]);

// Данные из БД
$teams = $pdo->query("SELECT * FROM teams ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$participants = $pdo->query("
  SELECT pi.*, t.name AS team_name, u.team_role
  FROM participants_invites pi
  LEFT JOIN teams t ON pi.team_id = t.id
  LEFT JOIN users u ON u.invite_id = pi.id
  ORDER BY pi.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
$logs = $pdo->query("SELECT * FROM system_logs ORDER BY created_at DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
// Волонтёры

// $volunteers = $pdo->query("SELECT * FROM volunteers ORDER BY created_at DESC")
//                   ->fetchAll(PDO::FETCH_ASSOC);


$volunteers = $pdo->query("
  SELECT
    surname,
    name,
    patronymic,
    telegram_username,
    date_of_birth,
    phone,
    email,
    photo_local
  FROM volunteers
  ORDER BY created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <title>Админ-панель — Сила Духа</title>
  <link rel="stylesheet" href="/css/style.css" />
  <script src="https://cdn.tailwindcss.com"></script>

  <style>
    body {
      font-family: sans-serif;
      transition: background 0.3s, color 0.3s;
    }
    body.light { background: #f5f5f5; color: #000; }
    body.dark { background: #121212; color: #eee; }

    .wrapper { max-width: 1200px; margin: 20px auto; padding: 20px; background: var(--bg, white); border-radius: 12px; box-shadow: 0 0 10px rgba(0,0,0,0.05); }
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
    .dark table, .dark th, .dark td { border-color: #555; }
    .dark th { background: #333; }
    .dark .wrapper { background: #1e1e1e; }
    .theme-switcher { margin-left: auto; margin-right: 15px; font-size: 14px; }
    #searchInput, #teamFilter { min-width: 250px; margin-top: 10px; }
    select.input.captain { background: #4361ee; color: white; font-weight: bold; }
    .editable-field .input { width: 100%; margin-top: 4px; }
    .editable-field .edit-btn { font-size: 12px; padding: 4px 8px; background: #999; color: #fff; border-radius: 4px; margin-top: 5px; }
  </style>
</head>
<body class="light">
  <div class="wrapper">
    <h1>Админ-панель «Сила Духа»</h1>
    <p>Добро пожаловать, <strong>@<?= htmlspecialchars($admin_username) ?></strong></p>

    <div class="tabs">
      <button class="tab-btn" id="btn-teams" onclick="showTab('teams')">🧭 Команды</button>
      <button class="tab-btn" id="btn-participants" onclick="showTab('participants')">👥 Участники</button>
      <button class="tab-btn" id="btn-volunteers" onclick="showTab('volunteers')">🤝 Волонтёры</button>

      <button class="tab-btn" id="btn-logs" onclick="showTab('logs')">📋 Логи</button>
      <a href="/admin/admin_logs.php" class="btn btn-primary">📋 Логи (подробно)</a> 

      <a href="/admin/export_excel.php" class="btn btn-primary">📦 Excel</a>
      <!-- <a href="/admin/export_logs_excel.php" class="btn btn-primary">📊 Excel (логи)</a> -->

      <a href="/admin/export_logs_csv.php" class="btn btn-primary">🧾 CSV</a>
      <button class="btn btn-secondary theme-switcher" onclick="toggleTheme()">🌓 Тема</button>
      <a href="/logout.php" class="btn btn-secondary">🚪 Выйти</a>
    </div>
    <!-- Команды -->
    <div class="tab-content" id="tab-teams">
      <h2>Управление командами</h2>
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Название и Капитан</th>
            <th>Создано</th>
            <th>Действия</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($teams as $team): ?>
          <tr>
            <td><?= $team['id'] ?></td>
            <td>
              <div class="editable-field" data-id="<?= $team['id'] ?>">
                <div class="static-view">
                  <strong><?= htmlspecialchars($team['name']) ?></strong><br>
                  @<?= htmlspecialchars($team['captain_telegram']) ?>
                  <button class="btn btn-secondary edit-btn">✏</button>
                </div>
                <form method="POST" action="/admin/admin_actions.php" class="edit-view" style="display:none;">
                  <input type="hidden" name="edit_team" value="1">
                  <input type="hidden" name="team_id" value="<?= $team['id'] ?>">
                  <input type="text" name="team_name" value="<?= htmlspecialchars($team['name']) ?>" class="input" required><br>
                  <input type="text" name="captain_telegram" value="<?= htmlspecialchars($team['captain_telegram']) ?>" class="input" required><br>
                  <button class="btn btn-primary" style="margin-top:5px;">💾 Сохранить</button>
                </form>
              </div>
            </td>
            <td><?= $team['created_at'] ?></td>
            <td>
              <form method="POST" action="/admin/team_delete.php" class="delete-team-form">
                <input type="hidden" name="team_id" value="<?= $team['id'] ?>">
                <button class="btn btn-danger" type="submit">🗑</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Участники -->
    <div class="tab-content" id="tab-participants">
      <h2>Управление участниками</h2>
      <div style="display: flex; gap: 10px; margin-bottom: 10px;">
        <input type="text" id="searchInput" class="input" placeholder="🔍 Поиск по ФИО или Telegram" style="flex:1;">
        <select id="teamFilter" class="input">
          <option value="">Все команды</option>
          <?php foreach (array_unique(array_column($participants, 'team_name')) as $teamName): ?>
            <option value="<?= htmlspecialchars($teamName) ?>"><?= htmlspecialchars($teamName) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>ФИО</th>
            <th>Telegram</th>
            <th>Команда</th>
            <th>Роль</th>
            <th>Действия</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($participants as $p): ?>
          <tr>
            <td><?= $p['id'] ?></td>
            <td><input type="text" name="fio" value="<?= htmlspecialchars($p['fio']) ?>" class="input" required></td>
            <td><input type="text" name="telegram_nick" value="<?= htmlspecialchars($p['telegram_nick']) ?>" class="input"></td>
            <td><strong><?= htmlspecialchars($p['team_name']) ?></strong></td>
            <td>
              <select name="team_role" class="input <?= $p['team_role'] === 'Капитан' ? 'captain' : '' ?>">
                <option value="">—</option>
                <option value="Капитан" <?= $p['team_role'] === 'Капитан' ? 'selected' : '' ?>>🧢 Капитан</option>
                <option value="Участник" <?= $p['team_role'] === 'Участник' ? 'selected' : '' ?>>Участник</option>
              </select>
            </td>
            <td>
              <form method="POST" action="/admin/admin_actions.php" class="inline">
                <input type="hidden" name="edit_participant" value="1">
                <input type="hidden" name="participant_id" value="<?= $p['id'] ?>">
                <button class="btn btn-primary">💾</button>
              </form>
              <form 
  method="post" 
  action="admin/handlers/participant_delete.php" 
  class="inline"
  onsubmit="return confirm('Удалить участника?');"
>
  <input type="hidden" name="participant_id" value="<?= $p['id'] ?>">
  <button class="btn btn-danger">🗑</button>
</form>

            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<!-- Волонтёры -->
<!-- Волонтёры -->
<div class="tab-content p-6" id="tab-volunteers">
  <h2 class="text-2xl font-semibold mb-6">Управление волонтёрами</h2>
  <div class="overflow-x-auto bg-white shadow rounded-lg">
    <table class="min-w-full divide-y divide-gray-200">
      <thead class="bg-gray-100">
        <tr>
          <th class="px-6 py-3 text-left text-sm font-medium text-gray-700">№</th>
          <th class="px-6 py-3 text-left text-sm font-medium text-gray-700">Фото</th>
          <th class="px-6 py-3 text-left text-sm font-medium text-gray-700">ФИО</th>
          <th class="px-6 py-3 text-left text-sm font-medium text-gray-700">Telegram</th>
          <th class="px-6 py-3 text-left text-sm font-medium text-gray-700">Дата рожд.</th>
          <th class="px-6 py-3 text-left text-sm font-medium text-gray-700">Телефон</th>
          <th class="px-6 py-3 text-left text-sm font-medium text-gray-700">E-mail</th>
        </tr>
      </thead>
      <tbody class="bg-white divide-y divide-gray-200">
        <?php if (empty($volunteers)): ?>
          <tr>
            <td colspan="7" class="px-6 py-8 text-center text-gray-500">
              Волонтёров пока нет.
            </td>
          </tr>
        <?php else: ?>
          <?php $i = 1; foreach ($volunteers as $v): ?>
            <tr class="hover:bg-gray-50">
              <!-- № -->
              <td class="px-6 py-4 text-sm text-gray-900"><?= $i++ ?></td>

              <!-- Фото -->
              <td class="px-6 py-4">
                <?php if (!empty($v['photo_local'])): ?>
                  <img
                    src="/admin/volunteer/assets/avatars/<?= htmlspecialchars($v['photo_local'], ENT_QUOTES) ?>"
                    alt="Аватар"
                    class="h-12 w-12 md:h-16 md:w-16 lg:h-20 lg:w-20 rounded-full object-cover"
                  >
                <?php else: ?>
                  <div class="h-12 w-12 md:h-16 md:w-16 lg:h-20 lg:w-20 bg-gray-200 rounded-full"></div>
                <?php endif; ?>
              </td>

              <!-- ФИО -->
              <td class="px-6 py-4 text-sm text-gray-900">
                <?= htmlspecialchars(trim("{$v['surname']} {$v['name']} {$v['patronymic']}"), ENT_QUOTES) ?>
              </td>

              <!-- Telegram -->
              <td class="px-6 py-4 text-sm text-blue-600">
                @<?= htmlspecialchars($v['telegram_username'] ?? '', ENT_QUOTES) ?>
              </td>

              <!-- Дата рождения -->
              <td class="px-6 py-4 text-sm text-gray-900">
                <?= htmlspecialchars($v['date_of_birth'] ?? '', ENT_QUOTES) ?>
              </td>

              <!-- Телефон -->
              <td class="px-6 py-4 text-sm text-gray-900">
                <?= htmlspecialchars($v['phone'] ?? '', ENT_QUOTES) ?>
              </td>

              <!-- E-mail -->
              <td class="px-6 py-4 text-sm text-gray-900">
                <?= htmlspecialchars($v['email'] ?? '', ENT_QUOTES) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>



    <!-- Логи -->
    <div class="tab-content" id="tab-logs">
      <?php include __DIR__ . '/admin/admin_logs_compact.php'; ?>



    </div>

    <div id="deleteModal" style="display:none; background:#dff0d8; padding:12px; margin-top:15px; border-radius:8px; font-weight:bold;">
      ✅ Команда успешно удалена
    </div>
  <script>
    function showTab(tab) {
      document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
      document.querySelectorAll('.tab-content').forEach(tabContent => tabContent.classList.remove('active'));
      document.getElementById('tab-' + tab).classList.add('active');
      document.getElementById('btn-' + tab).classList.add('active');
    }

    function toggleTheme() {
      const body = document.body;
      body.classList.toggle('dark');
      body.classList.toggle('light');
      localStorage.setItem('theme', body.classList.contains('dark') ? 'dark' : 'light');
    }

    function filterParticipants() {
      const search = document.getElementById("searchInput").value.toLowerCase();
      const selectedTeam = document.getElementById("teamFilter").value.toLowerCase();
      const rows = document.querySelectorAll("#tab-participants table tbody tr");

      rows.forEach(row => {
        const cells = row.querySelectorAll("td");
        const textMatch = row.innerText.toLowerCase().includes(search);
        const teamCell = cells[3]?.textContent.toLowerCase() || '';
        const teamMatch = !selectedTeam || teamCell.includes(selectedTeam);
        row.style.display = (textMatch && teamMatch) ? "" : "none";
      });
    }

    document.addEventListener('DOMContentLoaded', () => {
      showTab('participants');

      if (localStorage.getItem('theme') === 'dark') toggleTheme();

      document.getElementById("searchInput")?.addEventListener("input", filterParticipants);
      document.getElementById("teamFilter")?.addEventListener("change", filterParticipants);

      document.querySelectorAll('.editable-field .edit-btn').forEach(btn => {
        btn.addEventListener('click', () => {
          const parent = btn.closest('.editable-field');
          parent.querySelector('.static-view').style.display = 'none';
          parent.querySelector('.edit-view').style.display = 'block';
        });
      });

      document.querySelectorAll('.delete-team-form').forEach(form => {
        form.addEventListener('submit', async (e) => {
          e.preventDefault();

          if (!confirm('Удалить команду?')) return;

          const formData = new FormData(form);
          const response = await fetch(form.action, {
            method: 'POST',
            body: formData
          });

          const data = await response.json();
          if (data.success) {
            form.closest('tr').remove();
            const modal = document.getElementById('deleteModal');
            modal.style.display = 'block';
            setTimeout(() => modal.style.display = 'none', 3000);
          } else {
            alert('Ошибка удаления: ' + (data.message ?? 'Неизвестно'));
          }
        });
      });
    });
  </script>
</body>
</html>
