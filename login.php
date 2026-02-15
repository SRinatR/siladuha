<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $telegram = ltrim(trim($_POST['telegram']), '@');
  $password = $_POST['password'];

  // 🔐 1. Проверка статичных админов
  $static_admins = ['rinat_05', 'SergeyEzhkov'];
  $admin_password = 'admin123';

  if (in_array($telegram, $static_admins) && $password === $admin_password) {
    $token = hash('sha256', $telegram . '_admin');

    setcookie('auth_token', $token, [
      'expires' => time() + 86400 * 30,
      'path' => '/',
      'secure' => false,
      'httponly' => true,
      'samesite' => 'Lax'
    ]);

    header('Location: /admin.php');
    exit;
  }

  // 🔄 2. Проверка обычного пользователя
  $db = require __DIR__ . '/config/db.php';
  $pdo = new PDO(
    "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
    $db['user'], $db['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
  );

  $stmt = $pdo->prepare("SELECT * FROM users WHERE telegram_username = ?");
  $stmt->execute([$telegram]);
  $user = $stmt->fetch(PDO::FETCH_ASSOC);

  if ($user && password_verify($password, $user['password_hash'])) {
    // ✅ Берём существующий токен, или генерируем новый
    $token = $user['auth_token'];
    if (!$token) {
      $token = bin2hex(random_bytes(32));
      $pdo->prepare("UPDATE users SET auth_token = ? WHERE id = ?")
          ->execute([$token, $user['id']]);
    }

    // Установка куки
    setcookie('auth_token', $token, [
      'expires' => time() + 86400 * 30,
      'path' => '/',
      'secure' => false,
      'httponly' => true,
      'samesite' => 'Lax'
    ]);

    header("Location: /dashboard.php");
    exit;
  }

  $error = "❌ Неверный Telegram-ник или пароль.";
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <title>Вход — Сила Духа</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="stylesheet" href="/css/style.css" />
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans">
  <div class="max-w-md mx-auto mt-20 bg-white shadow-xl rounded-xl p-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-4">Вход в личный кабинет</h1>

    <?php if ($error): ?>
      <div class="bg-red-100 border border-red-400 text-red-700 p-3 rounded mb-4">
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
      <div>
        <label for="telegram" class="block text-gray-700 font-semibold mb-1">Telegram-ник</label>
        <input type="text" name="telegram" required
               placeholder="без @"
               class="w-full px-4 py-2 border rounded focus:outline-none focus:ring focus:border-blue-500" />
      </div>
      <div>
        <label for="password" class="block text-gray-700 font-semibold mb-1">Пароль</label>
        <input type="password" name="password" required
               class="w-full px-4 py-2 border rounded focus:outline-none focus:ring focus:border-blue-500" />
      </div>

      <button type="submit"
              class="w-full bg-blue-600 text-white py-2 px-4 rounded hover:bg-blue-700 transition">
        Войти
      </button>

      <div class="text-center mt-4">
        <a href="https://t.me/SiladuhaUz_bot?start=restore" target="_blank"
           class="text-sm text-blue-600 hover:underline">
          🔐 Забыли пароль?
        </a>
      </div>
    </form>
  </div>
</body>
</html>
