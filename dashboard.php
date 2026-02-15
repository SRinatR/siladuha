<?php
// dashboard.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$db  = require __DIR__ . '/config/db.php';
$pdo = new PDO(
    "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
    $db['user'], $db['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Ссылка на группу в Telegram
$botConfig  = require __DIR__ . '/bot_states/config.php';
$group_link = $botConfig['group_link'] ?? '#';

// 1️⃣ Вход по invite-токену
if (isset($_GET['token']) && preg_match('/^[a-f0-9]{32}$/', $_GET['token'])) {
    $raw = $_GET['token'];
    $stmt = $pdo->prepare("
        SELECT u.id
        FROM users u
        JOIN participants_invites pi ON u.invite_id = pi.id
        WHERE pi.token = ?
    ");
    $stmt->execute([$raw]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $auth = bin2hex(random_bytes(16));
        setcookie('auth_token', $auth, [
            'expires'  => time() + 60*60*24*30,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $pdo->prepare("UPDATE users SET auth_token = ? WHERE id = ?")
            ->execute([$auth, $row['id']]);
        logLogin($pdo, ['id' => $row['id'], 'telegram_username' => '', 'team_id' => null]);
        header('Location: /dashboard.php');
        exit;
    }
    header('Location: /login.php');
    exit;
}

// 2️⃣ Авторизация по куке
$token = $_COOKIE['auth_token'] ?? '';
if (!$token) {
    header('Location: /login.php');
    exit;
}
$stmt = $pdo->prepare("
    SELECT
      u.id,
      u.full_name,
      u.fio,
      u.real_email,
      u.phone,
      u.dob,
      u.telegram_username,
      u.team_role,
      pi.team_id,
      t.name AS team_name
    FROM users u
    JOIN participants_invites pi ON u.invite_id = pi.id
    JOIN teams t               ON pi.team_id = t.id
    WHERE u.auth_token = ?
");
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    setcookie('auth_token', '', time() - 3600, '/');
    header('Location: /login.php');
    exit;
}

/**
 * Логирует вход пользователя (не чаще, чем раз в 10 минут)
 */
function logLogin(PDO $pdo, array $user): void {
    $stmt = $pdo->prepare("
        SELECT created_at
        FROM system_logs
        WHERE event_type = 'Вход' AND user_id = ?
        ORDER BY created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$user['id']]);
    $last = $stmt->fetchColumn();
    if ($last && strtotime($last) > time() - 600) {
        return;
    }
    $pdo->prepare("
        INSERT INTO system_logs
          (event_type, message, related_user, ip_address, user_agent, user_id, team_id)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ")->execute([
        'Вход',
        'Пользователь вошёл в ЛК',
        '@' . ($user['telegram_username'] ?? ''),
        $_SERVER['REMOTE_ADDR']    ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null,
        $user['id'],
        $user['team_id']           ?? null
    ]);
}

// Логируем факт входа
logLogin($pdo, $user);

$isCaptain = mb_strtolower($user['team_role']) === 'капитан';
$teamId    = $user['team_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['media']['name'][0])) {
  $uploadDir = __DIR__ . '/photo-contest/assets/media/participants/';
  $metaFile  = $uploadDir . 'metadata.json';
  $allowed   = ['jpg','jpeg','png','gif','mp4','webm','ogg'];

  foreach ($_FILES['media']['tmp_name'] as $idx => $tmp) {
    $name  = $_FILES['media']['name'][$idx];
    $error = $_FILES['media']['error'][$idx];
    if ($error !== UPLOAD_ERR_OK) continue;

    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) continue;

    $newName = uniqid('p_') . '.' . $ext;
    move_uploaded_file($tmp, $uploadDir . $newName);

    $url      = '/photo-contest/assets/media/participants/' . rawurlencode($newName);
    $type     = in_array($ext, ['mp4','webm','ogg']) ? 'video' : 'image';
    $fullName = $user['full_name'] ?: $user['fio'];

    if ($isCaptain) {
      $caption = "Капитан команды {$user['team_name']} — {$fullName}";
    } else {
      $caption = "Команда {$user['team_name']}, участник {$fullName}";
    }

    $entry = [
      'url'     => $url,
      'type'    => $type,
      'name'    => pathinfo($name, PATHINFO_FILENAME),
      'caption' => $caption
    ];

    $entries = file_exists($metaFile)
      ? (json_decode(file_get_contents($metaFile), true) ?: [])
      : [];
    array_unshift($entries, $entry);
    file_put_contents($metaFile,
      json_encode($entries, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)
    );
  }

  header('Location: /dashboard.php');
  exit;

        }
    

?>

<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Личный кабинет — Сила Духа</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans min-h-screen">
  <div class="max-w-4xl mx-auto p-6 sm:px-6 lg:px-8">

    <!-- Карточка пользователя -->
    <div class="bg-white shadow-xl rounded-xl p-6 mb-8">
      <h1 class="text-2xl font-bold text-gray-800 mb-2">
        Добро пожаловать, <?= htmlspecialchars($user['full_name'] ?: $user['fio']) ?>!
      </h1>
      <p class="text-gray-600 mb-4">
        Команда: <strong><?= htmlspecialchars($user['team_name']) ?></strong>
      </p>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-gray-700">
        <div><strong>Дата рождения:</strong> <?= $user['dob'] ?: '—' ?></div>
        <div><strong>Email:</strong> <?= htmlspecialchars($user['real_email'] ?: '—') ?></div>
        <div><strong>Телефон:</strong> <?= htmlspecialchars($user['phone'] ?: '—') ?></div>
        <div><strong>Telegram:</strong> @<?= htmlspecialchars($user['telegram_username'] ?: '—') ?></div>
        <div><strong>Роль:</strong> <?= htmlspecialchars($user['team_role']) ?></div>
      </div>
      <div class="mt-4">
        <a href="/edit_profile.php"
           class="inline-flex items-center text-blue-600 hover:underline">
          ✏️ Редактировать профиль
        </a>
      </div>
    </div>

    <!-- Присоединиться в Telegram -->
    <div class="bg-white shadow-xl rounded-2xl p-6 mb-8 text-center">
      <h2 class="flex items-center justify-center text-xl font-bold text-gray-800 mb-4">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 mr-2 text-blue-500" fill="currentColor" viewBox="0 0 240 240">
          <path d="M120 0C53.73 0 0 53.73 0 120s53.73 120 120 120 120-53.73 120-120S186.27 0 120 0zm56.93 86.63l-17.9 84.48c-1.35 6.18-4.88 7.7-9.9 4.79l-27.36-20.19-13.18 12.7c-1.45 1.45-2.67 2.67-5.47 2.67l1.96-27.55 50.14-45.31c2.18-1.96-.48-3.05-3.37-1.09l-61.94 39.04-26.65-8.32c-5.77-1.8-5.88-5.77 1.2-8.54l104.2-40.17c4.81-1.8 9.02 1.2 7.5 8.54z"/>
        </svg>
        Присоединиться в Telegram
      </h2>
      <a href="<?= htmlspecialchars($group_link) ?>"
         target="_blank" rel="noopener"
         class="inline-flex items-center px-4 py-2 bg-blue-50 hover:bg-blue-100 rounded-lg">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 mr-2 text-blue-500" fill="currentColor" viewBox="0 0 24 24">
          <path d="M21.428 2.572a1.5 1.5 0 0 0-1.68-.198L2.256 11.616a1.5 1.5 0 0 0 .267 2.82l4.48 1.488 1.792 5.568a1.5 1.5 0 0 0 2.82.267l11.484-17.492a1.5 1.5 0 0 0-.17-1.687z"/>
        </svg>
        Открыть в Telegram
      </a>
    </div>
<!-- Секция загрузки медиа -->
<section class="bg-white p-6 rounded-lg shadow mb-8">
  <h2 class="text-xl font-semibold mb-4">Загрузить фото или видео</h2>
  <form method="POST" enctype="multipart/form-data" class="space-y-4">
    <div>
      <label class="block text-gray-700">
        Выберите файл (jpg, png, mp4 и т.д.):
      </label>
      <input
  type="file"
  name="media[]"
  accept="image/*,video/*"
  multiple
  required
  class="mt-1"
/>

    </div>
    <button type="submit"
            class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">
      Загрузить
    </button>
  </form>
  <div id="uploadProgress" class="space-y-2 mt-4"></div>

</section>

    <!-- Список участников -->
    <?php if ($isCaptain): ?>
  <?php
    // 1) Загружаем всех участников
    $mStmt = $pdo->prepare("
      SELECT
        pi.id           AS invite_id,
        pi.fio,
        pi.lastname,
        pi.firstname,
        pi.middlename,
        pi.token,
        u.telegram_username
      FROM participants_invites pi
      LEFT JOIN users u ON u.invite_id = pi.id
      WHERE pi.team_id = :tid
      ORDER BY pi.created_at
    ");
    $mStmt->execute(['tid' => $teamId]);
    $members = $mStmt->fetchAll(PDO::FETCH_ASSOC);

    // 2) Фоллбэк для старых записей из поля fio
    foreach ($members as &$m) {
      if (empty($m['lastname']) && !empty($m['fio'])) {
        $parts = preg_split('/\s+/', trim($m['fio']), 3);
        $m['lastname']   = $parts[0] ?? '';
        $m['firstname']  = $parts[1] ?? '';
        $m['middlename'] = $parts[2] ?? '';
      }
    }
    unset($m);
  ?>

  <div class="bg-white shadow rounded-xl p-6 mb-8">
    <h2 class="text-xl font-semibold mb-4">Участники команды</h2>
    <div class="grid gap-4">
      <?php foreach ($members as $i => $m): 
        $registered = !empty($m['telegram_username']);
        $bg = $registered ? 'bg-green-50' : 'bg-yellow-50';
      ?>
        <div class="<?= $bg ?> flex flex-col sm:flex-row justify-between items-start sm:items-center p-4 rounded-lg shadow transition hover:shadow-lg hover:scale-105">
          
          <!-- Левая часть: № и ФИО -->
          <div class="flex-1 mb-3 sm:mb-0">
            <p class="text-lg font-medium text-gray-800 mb-1">
              <?= $i+1 ?>. <?= htmlspecialchars($m['lastname'].' '.$m['firstname']) ?>
              <?php if (!empty($m['middlename'])): ?>
                <?= ' '.htmlspecialchars($m['middlename']) ?>
              <?php endif; ?>
              <?php if ($m['telegram_username'] === $user['telegram_username']): ?>
                <span class="text-blue-600 text-sm ml-2">(Вы)</span>
              <?php endif; ?>
            </p>
            <p class="text-sm flex items-center <?= $registered ? 'text-green-700' : 'text-yellow-800' ?>">
              <?php if ($registered): ?>
                <!-- иконка ✔ -->
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 inline-block mr-1" fill="currentColor" viewBox="0 0 24 24">
                  <path d="M9 16.17l-3.88-3.88L4 13.414l5 5 12-12L19.586 5z"/>
                </svg>
                Зарегистрирован
              <?php else: ?>
                <!-- иконка ⏳ -->
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 inline-block mr-1" fill="currentColor" viewBox="0 0 24 24">
                  <path d="M12 22c5.421 0 10-4.579 10-10S17.421 2 12 2 2 6.579 2 12s4.579 10 10 10zm0-18c4.411 0 8 3.589 8 8s-3.589 8-8 8-8-3.589-8-8 3.589-8 8-8z"/>
                  <path d="M11 11h2v5h-2zm0-4h2v2h-2z"/>
                </svg>
                Ожидает регистрации
              <?php endif; ?>
            </p>
          </div>

          <!-- Правая часть: кнопка копирования -->
          <?php if (! $registered): ?>
            <?php
              $inviteToken = 'team_' . $m['token'];
              $inviteLink  = "https://t.me/SiladuhaUz_bot?start=" . urlencode($inviteToken);
            ?>
            <button
              type="button"
              class="invite-btn inline-flex items-center text-blue-600 hover:bg-blue-100 px-3 py-2 rounded transition"
              data-link="<?= $inviteLink ?>"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="currentColor" viewBox="0 0 24 24">
                <path d="M11 17h2v-4h3l-4-4-4 4h3z"/>
              </svg>
              Скопировать ссылку
            </button>
          <?php endif; ?>

        </div>
      <?php endforeach; ?>
    </div>

    <?php if (count($members) < 6): ?>
      <div class="mt-6 text-center">
        <a href="/add_participant.php"
           class="inline-flex items-center bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="currentColor" viewBox="0 0 24 24">
            <path d="M12 5v14m-7-7h14"/>
          </svg>
          Добавить участника
        </a>
      </div>
    <?php else: ?>
      <p class="text-gray-500 mt-4 text-center">Максимум участников достигнут (6 из 6).</p>
    <?php endif; ?>
  </div>
<?php endif; ?>
<!-- Выход -->
      <div class="mt-8 text-center">
        <a href="/logout.php" class="inline-flex items-center text-red-600 hover:underline">
          🚪 Выйти
        </a>
      </div>
    </div> <!-- закрываем max-w-4xl -->
<!-- СКРИПТ для копирования -->
<script>
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.invite-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const link = btn.dataset.link;
      navigator.clipboard.writeText(link).then(() => {
        btn.textContent = '✅ Скопировано';
        btn.classList.add('bg-green-100','text-green-800');
        btn.disabled = true;
        setTimeout(() => {
          btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="currentColor" viewBox="0 0 24 24"><path d="M11 17h2v-4h3l-4-4-4 4h3z"/></svg> Скопировать ссылку';
          btn.classList.remove('bg-green-100','text-green-800');
          btn.disabled = false;
        }, 2000);
      }).catch(() => {
        alert('Не удалось скопировать ссылку:\n' + link);
      });
    });
  });
});
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const form = document.querySelector('form[enctype="multipart/form-data"]');
  const progressContainer = document.getElementById('uploadProgress');

  form.addEventListener('submit', e => {
    e.preventDefault();
    progressContainer.innerHTML = '';

    const files = form.elements['media[]'].files;
    if (!files.length) return;

    Array.from(files).forEach(file => {
      const wrapper = document.createElement('div');
      wrapper.className = 'w-full bg-gray-200 rounded overflow-hidden';
      const bar = document.createElement('div');
      bar.className = 'h-2 bg-indigo-600 w-0';
      wrapper.appendChild(bar);
      progressContainer.appendChild(wrapper);

      const fd = new FormData();
      fd.append('media[]', file);

      const xhr = new XMLHttpRequest();
      xhr.open('POST', window.location.pathname, true);

      xhr.upload.addEventListener('progress', ev => {
        if (ev.lengthComputable) {
          bar.style.width = Math.round(ev.loaded/ev.total*100)+'%';
        }
      });
      xhr.addEventListener('load', () => {
        bar.classList.replace('bg-indigo-600', xhr.status===200 ? 'bg-green-500' : 'bg-red-500');
      });
      xhr.send(fd);
    });
  });
});
</script>



</body>
</html>
