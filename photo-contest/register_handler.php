<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Подключение к БД
$db = require __DIR__ . '/../config/db.php';
$pdo = new PDO(
  "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
  $db['user'],
  $db['pass'],
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Обработка POST-запроса
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name'] ?? '');
  $telegram = trim($_POST['telegram'] ?? '');
  $agree = isset($_POST['agree']);

  if (!$name || !$telegram || !$agree) {
    echo "❌ Пожалуйста, заполните все поля и согласитесь с условиями.";
    exit;
  }

  // Проверка на дубликаты
  $check = $pdo->prepare("SELECT COUNT(*) FROM photo_contest_participants WHERE telegram_username = ?");
  $check->execute([$telegram]);
  if ($check->fetchColumn() > 0) {
    echo "❌ Вы уже зарегистрированы.";
    exit;
  }

  // Вставка участника
  $stmt = $pdo->prepare("INSERT INTO photo_contest_participants (name, telegram_username) VALUES (?, ?)");
  $stmt->execute([$name, $telegram]);

  echo "✅ Регистрация прошла успешно!";
  // Тут можно сделать редирект:
  // header("Location: dashboard.php");
  // exit;
}
?>
