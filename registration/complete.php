<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../config/db.php';

$pdo = new PDO(
  "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
  $db['user'], $db['pass'],
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$token = $_GET['token'] ?? '';
if (!$token) {
  die("Ошибка: отсутствует токен.");
}

// Проверка токена
$stmt = $pdo->prepare("SELECT * FROM participants_invites WHERE token = :token LIMIT 1");
$stmt->execute(['token' => $token]);
$invite = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$invite) {
  die("Неверный токен.");
}
if ($invite['used']) {
  die("Этот токен уже использован. Повторная регистрация невозможна.");
}

// Распарсить ФИО
$fio_parts = explode(' ', $invite['fio']);
$lastname = $fio_parts[0] ?? '';
$firstname = $fio_parts[1] ?? '';
$middlename = $fio_parts[2] ?? '';
$telegram = $invite['telegram_nick'] ?? '';
$readonly = $telegram ? 'readonly' : '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Завершение регистрации</title>
  <link rel="stylesheet" href="/css/style.css">
</head>
<body>
  <div class="wrapper animate">
    <div class="title">
      <h1>Завершение регистрации</h1>
      <p>Пожалуйста, заполните необходимые данные</p>
    </div>

    <form action="complete_handler.php" method="POST" class="form">
      <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

      <div class="form-section">
        <label>Фамилия</label>
        <input type="text" name="lastname" class="input" value="<?= htmlspecialchars($lastname) ?>" required>

        <label>Имя</label>
        <input type="text" name="firstname" class="input" value="<?= htmlspecialchars($firstname) ?>" required>

        <label>Отчество</label>
        <input type="text" name="middlename" class="input" value="<?= htmlspecialchars($middlename) ?>">

        <label>Telegram (с @)</label>
        <input type="text" name="telegram" class="input" value="<?= htmlspecialchars($telegram) ?>" <?= $readonly ?> required>

        <label>Номер телефона</label>
        <input type="text" name="phone" class="input" placeholder="+998901234567" required>

        <label>Дата рождения</label>
        <input type="date" name="dob" class="input" required>

        <label>Придумайте пароль</label>
        <input type="password" name="password" class="input" required>

        <label>Повторите пароль</label>
        <input type="password" name="confirm_password" class="input" required>
      </div>

      <div class="form-section btns">
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-check-circle"></i> Завершить регистрацию
        </button>
      </div>
    </form>
  </div>
</body>
</html>
