<?php
// public_html/admin/volunteer/volunteer_dashboard.php

declare(strict_types=1);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Устанавливаем часовой пояс Ташкента
date_default_timezone_set('Asia/Tashkent');

// Подключаем Telegram-хелперы и БД
require_once __DIR__ . '/helpers/bot_helpers.php';
require_once __DIR__ . '/helpers/database.php';

// Инициализируем PDO
$dbConfig = require __DIR__ . '/db.php';
$pdo      = initDb($dbConfig);

// Получаем токен из GET или cookie
$token = trim((string)($_GET['token'] ?? $_COOKIE['volunteer_token'] ?? ''));

// Проверяем формат
if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
    http_response_code(403);
    echo '⛔ Недействительный токен.';
    exit;
}

// Загружаем данные волонтёра
$stmt = $pdo->prepare("SELECT * FROM volunteers WHERE auth_token = ?");
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(403);
    echo '⛔ Волонтёр не найден или не авторизован.';
    exit;
}

// Ставим cookie на месяц
setcookie('volunteer_token', $token, [
    'expires'  => time() + 60*60*24*30,
    'path'     => '/admin/volunteer/',
    'httponly' => true,
    'secure'   => true,
    'samesite' => 'Lax',
]);

// Простейшая HTML-экранировка
function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES);
}

// Получаем URL фото из Telegram, если загружено
$photo_url = '';
if (!empty($user['photo_file_id'])) {
    $res = tgRequest('getFile', ['file_id' => $user['photo_file_id']]);
    if (!empty($res['result']['file_path'])) {
        // Убираем ошибочный global — $bot_token уже доступен из bot_helpers
        $path      = $res['result']['file_path'];
        $photo_url = "https://api.telegram.org/file/bot{$bot_token}/{$path}";
    }
}
// Заглушка, если нет фото
if ($photo_url === '') {
    $photo_url = 'https://via.placeholder.com/150?text=No+Photo';
}

// Формируем строку «Образование»
if (!empty($user['school'])) {
    $education = 'Школа ' . h($user['school']);
} elseif (!empty($user['lyceum'])) {
    $education = 'Лицей ' . h($user['lyceum']);
} elseif (!empty($user['university'])) {
    $education = 'ВУЗ ' . h($user['university']);
} else {
    $education = '-';
}

// Форматируем дату рождения
$dob = $user['date_of_birth']
    ? date('d.m.Y', strtotime($user['date_of_birth']))
    : '-';

// Форматируем дату регистрации и добавляем +2 часа
if (!empty($user['created_at'])) {
    $registeredTs = strtotime($user['created_at'] . ' +2 hours');
    $registered   = date('d.m.Y H:i', $registeredTs);
} else {
    $registered = '-';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Личный кабинет волонтёра</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen p-4">
  <div class="max-w-3xl mx-auto bg-white shadow-lg rounded-2xl p-6 mt-10 animate-fadeIn">

    <!-- Аватарка -->
    <div class="flex justify-center mb-6">
      <img src="<?= h($photo_url) ?>"
           alt="Фото волонтёра"
           class="w-32 h-32 rounded-full object-cover border-2 border-gray-300">
    </div>

    <h1 class="text-3xl font-bold text-center mb-4">Добро пожаловать, <?= h($user['name']) ?>!</h1>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-gray-700">
      <div><span class="font-semibold">ФИО:</span> <?= h("{$user['surname']} {$user['name']} {$user['patronymic']}") ?></div>
      <div><span class="font-semibold">Telegram:</span> @<?= h($user['telegram_username']) ?></div>
      <div><span class="font-semibold">Дата рождения:</span> <?= h($dob) ?></div>
      <div><span class="font-semibold">Телефон:</span> <?= h($user['phone'] ?? '-') ?></div>
      <div><span class="font-semibold">Email:</span> <?= h($user['email'] ?? '-') ?></div>
      <div><span class="font-semibold">Образование:</span> <?= $education ?></div>
      <div><span class="font-semibold">Класс/Курс:</span> <?= h($user['grade'] ?? '-') ?></div>
      <div><span class="font-semibold">Район:</span> <?= h($user['district'] ?? '-') ?></div>
      <div><span class="font-semibold">Зарегистрирован:</span> <?= h($registered) ?></div>
    </div>

    <div class="mt-6 flex justify-between items-center">
      <a href="edit_volunteer_profile.php" class="px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white rounded-lg">
        Редактировать профиль
      </a>
      <a href="logout.php" class="text-sm text-red-500 hover:underline">🚪 Выйти</a>
    </div>

  </div>

  <style>
    @keyframes fadeIn { from { opacity: 0; transform: translateY(20px);} to { opacity: 1; transform: translateY(0);} }
    .animate-fadeIn { animation: fadeIn 0.5s ease-out; }
  </style>
</body>
</html>
