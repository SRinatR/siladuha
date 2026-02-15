<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 🔌 Подключение к БД
$db = require __DIR__ . '/config/db.php';

try {
  $pdo = new PDO(
    "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
    $db['user'], $db['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
  );

  $auth_token = $_COOKIE['auth_token'] ?? '';

  if ($auth_token) {
    // 💬 Логика выхода обычного пользователя
    $stmt = $pdo->prepare("SELECT * FROM users WHERE auth_token = ?");
    $stmt->execute([$auth_token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
      $pdo->prepare("
        INSERT INTO system_logs (event_type, message, related_user, ip_address, user_agent, user_id, team_id)
        VALUES (?, ?, ?, ?, ?, ?, ?)
      ")->execute([
        'Выход',
        'Пользователь вышел из личного кабинета',
        '@' . $user['telegram_username'],
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null,
        $user['id'],
        $user['team_id'] ?? null
      ]);
    }

    // 💬 Логика выхода администратора
    $allowed_tokens = [
      hash('sha256', 'rinat_05_admin') => 'rinat_05',
      hash('sha256', 'SergeyEzhkov_admin') => 'SergeyEzhkov',
    ];
    if (isset($allowed_tokens[$auth_token])) {
      $admin_username = $allowed_tokens[$auth_token];
      $pdo->prepare("
        INSERT INTO system_logs (event_type, message, related_user, ip_address, user_agent)
        VALUES (?, ?, ?, ?, ?)
      ")->execute([
        'Выход (админ)',
        "Админ @$admin_username вышел из админ-панели",
        $admin_username,
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null
      ]);
    }

    // 🔐 Очистка токена из users
    $stmt = $pdo->prepare("UPDATE users SET auth_token = NULL WHERE auth_token = ?");
    $stmt->execute([$auth_token]);
  }

  // 🍪 Очистка cookie
  setcookie('auth_token', '', time() - 3600, '/');

} catch (PDOException $e) {
  // 🚨 Логирование ошибок
  file_put_contents(__DIR__ . '/log/logout_errors.log',
    date("Y-m-d H:i:s") . " | Ошибка: " . $e->getMessage() . "\n",
    FILE_APPEND
  );
}

// 🔁 Редирект
header("Location: /login.php");
exit;
