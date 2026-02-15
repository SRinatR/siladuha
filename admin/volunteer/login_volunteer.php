<?php
// public_html/admin/volunteer/login_volunteer.php

declare(strict_types=1);
ini_set('display_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set('Asia/Tashkent');

require_once __DIR__ . '/helpers/database.php';
$dbConfig = require __DIR__ . '/db.php';

try {
    $pdo = initDb($dbConfig);
} catch (Throwable $e) {
    // Если не удалось подключиться к БД
    http_response_code(500);
    echo "⚠️ Ошибка подключения к базе данных: " . htmlspecialchars($e->getMessage());
    exit;
}

$error    = '';
$telegram = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Берём ник и убираем ведущий @
    $telegramRaw = trim((string)($_POST['telegram'] ?? ''));
    $telegram    = ltrim($telegramRaw, '@');
    $password    = $_POST['password'] ?? '';

    // Валидация формата ника
    if (!preg_match('/^[A-Za-z0-9_]{5,32}$/', $telegram)) {
        $error = 'Неверный формат Telegram-ника (5–32 символа, латиница, цифры, _)';
    } else {
        // Получаем запись из БД
        $stmt = $pdo->prepare("
            SELECT id, password_hash, auth_token 
            FROM volunteers 
            WHERE telegram_username = :tg
        ");
        $stmt->execute([':tg' => $telegram]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            // Нет такой строки в БД
            $error = "Пользователь @$telegram не найден. Проверьте ник.";
        } else {
            // Проверяем sha256-хэш
            if (hash('sha256', $password) === $user['password_hash']) {
                // Успешный вход — ставим cookie и редиректим
                setcookie('volunteer_token', $user['auth_token'], [
                    'expires'  => time() + 60*60*24*30,
                    'path'     => '/admin/volunteer/',
                    'httponly' => true,
                    'secure'   => true,
                    'samesite' => 'Lax',
                ]);
                header('Location: volunteer_dashboard.php');
                exit;
            } else {
                $error = 'Неверный пароль. Попробуйте ещё раз.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Вход волонтёра</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gray-50 flex items-center justify-center p-4">
  <div class="bg-white shadow-xl rounded-2xl p-8 w-full max-w-md animate-fadeIn">
    <!-- Логотип проекта -->
    <div class="flex justify-center mb-6">
      <img src="logo.png" alt="Логотип проекта" >
    </div>

    <h1 class="text-2xl font-bold text-center mb-6">Вход волонтёра</h1>

    <?php if ($error): ?>
      <p class="text-red-500 text-center mb-4"><?= htmlspecialchars($error, ENT_QUOTES) ?></p>
    <?php endif; ?>

    <form method="post" class="space-y-4">
      <div>
        <label class="block text-sm font-medium mb-1">Telegram-ник</label>
        <div class="flex">
          <span class="inline-flex items-center px-3 bg-gray-200 rounded-l-lg">@</span>
          <input
            name="telegram"
            type="text"
            value="<?= htmlspecialchars($telegram, ENT_QUOTES) ?>"
            class="w-full p-2 border-t border-b border-r rounded-r-lg border-gray-300"
            placeholder="например user_name"
            required
          >
        </div>
      </div>

      <div>
        <label class="block text-sm font-medium mb-1">Пароль</label>
        <input
          name="password"
          type="password"
          class="w-full p-2 border rounded-lg border-gray-300"
          required
        >
      </div>

      <button
        type="submit"
        class="w-full py-3 bg-blue-500 hover:bg-blue-600 text-white font-semibold rounded-lg"
      >
        Войти
      </button>
    </form>
  </div>

  <style>
    @keyframes fadeIn { from { opacity:0; transform: translateY(10px);} to { opacity:1; transform: translateY(0);} }
    .animate-fadeIn { animation: fadeIn 0.5s ease-out; }
  </style>
</body>
</html>
