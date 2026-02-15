<?php
// public_html/admin/scores_realtime.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// — АВТОРИЗАЦИЯ АДМИНА (скопировать из admin.php) —
$allowed = [
  hash('sha256','rinat_05_admin')     => 'rinat_05',
  hash('sha256','SergeyEzhkov_admin') => 'SergeyEzhkov',
];
$token = $_COOKIE['auth_token'] ?? '';
if (!isset($allowed[$token])) {
    header('Location: /admin/login.php');
    exit;
}

// — Подключение БД —
$config = require __DIR__ . '/../../config/db.php';
$pdo = new PDO(
    "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}",
    $config['user'], $config['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// 1) Получаем список блоков
$blocks = $pdo->query("SELECT id, name FROM blocks ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

// 2) Получаем список команд
$teams = $pdo->query("SELECT id, name FROM teams ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// 3) Собираем все очки: team_id, block_id, SUM(points)
$sql = "
  SELECT team_id, block_id, SUM(points) AS pts
    FROM scores
   GROUP BY team_id, block_id
";
$stmt = $pdo->query($sql);
$raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 4) Организуем данные в массив [team_id][block_id] = pts
$scores = [];
foreach ($raw as $r) {
    $scores[$r['team_id']][$r['block_id']] = $r['pts'];
}

// — Хелпер для экранирования —
function esc($s){ return htmlspecialchars($s, ENT_QUOTES); }
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Результаты в реальном времени</title>
  <!-- Авто-обновление каждые 10 секунд -->
  <meta http-equiv="refresh" content="10">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="/css/output.css">
</head>
<body class="min-h-screen bg-gray-50 p-6">
  <div class="max-w-6xl mx-auto">
    <h1 class="text-3xl font-semibold mb-6 text-center">Сводная таблица баллов</h1>
    <div class="overflow-x-auto bg-white rounded-xl shadow">
      <table class="w-full border-collapse text-left">
        <thead>
          <tr class="bg-gray-100">
            <th class="p-3">Команда</th>
            <?php foreach($blocks as $b): ?>
              <th class="p-3"><?= esc($b['name']) ?></th>
            <?php endforeach; ?>
            <th class="p-3">Итого</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach($teams as $team): 
          $total = 0;
        ?>
          <tr class="border-b hover:bg-gray-50">
            <td class="p-3"><?= esc($team['name']) ?></td>
            <?php foreach($blocks as $b): 
              $pts = $scores[$team['id']][$b['id']] ?? 0;
              $total += $pts;
            ?>
              <td class="p-3"><?= esc($pts) ?></td>
            <?php endforeach; ?>
            <td class="p-3 font-medium"><?= esc($total) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="mt-4 text-gray-600 text-sm text-center">
      Таблица обновляется каждые <strong>10 секунд</strong>.
    </p>
    <div class="mt-6 text-center">
      <a href="/admin/volunteers.php" class="text-blue-600 hover:underline">← Назад к списку волонтёров</a>
    </div>
  </div>
</body>
</html>
