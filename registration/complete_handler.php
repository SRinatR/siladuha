<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../config/db.php';

$pdo = new PDO(
  "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
  $db['user'], $db['pass'],
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Получение токена
$token = $_POST['token'] ?? '';
if (!$token) {
  die("Ошибка: токен не передан.");
}

// Получение участника по токену
$stmt = $pdo->prepare("SELECT * FROM participants_invites WHERE token = :token LIMIT 1");
$stmt->execute(['token' => $token]);
$invite = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$invite || $invite['used']) {
  die("Токен не найден или уже использован.");
}

// Сбор и проверка данных формы
$lastname = trim($_POST['lastname'] ?? '');
$firstname = trim($_POST['firstname'] ?? '');
$middlename = trim($_POST['middlename'] ?? '');
$telegram_input = trim($_POST['telegram'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$dob = $_POST['dob'] ?? '';
$password = $_POST['password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

if (!$lastname || !$firstname || !$telegram_input || !$dob || !$password || !$confirm) {
  die("Пожалуйста, заполните все обязательные поля.");
}

if ($password !== $confirm) {
  die("Пароли не совпадают.");
}

// Хеширование пароля
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Определение роли (капитан — первый участник в команде)
$is_captain = false;
$check = $pdo->prepare("SELECT id FROM users WHERE invite_id = :invite_id");
$check->execute(['invite_id' => $invite['id']]);
$existing_user = $check->fetch();
if ($existing_user) {
  die("Вы уже зарегистрированы.");
}

$role = 'Участник';

// Проверка на капитана (если Telegram совпадает с тем, что указал капитан)
if (strtolower($telegram_input) === strtolower($invite['email'])) {
  $role = 'Капитан';
}

// Проверка Telegram-ника на несовпадение
$expected_telegram = $invite['email'] ?? '';
$telegram_conflict = $expected_telegram && (strtolower($telegram_input) !== strtolower($expected_telegram));

// Запись пользователя
$stmt = $pdo->prepare("
  INSERT INTO users (
    invite_id, full_name, email, telegram, telegram_username,
    dob, phone, password_hash, team_role, created_at
  ) VALUES (
    :invite_id, :full_name, :email, :telegram, :username,
    :dob, :phone, :password_hash, :role, NOW()
  )
");

$stmt->execute([
  'invite_id' => $invite['id'],
  'full_name' => "$lastname $firstname $middlename",
  'email' => $telegram_input,
  'telegram' => $telegram_input,
  'username' => ltrim($telegram_input, '@'),
  'dob' => $dob,
  'phone' => $phone,
  'password_hash' => $password_hash,
  'role' => $role
]);

// Обновление токена
$pdo->prepare("UPDATE participants_invites SET used = 1 WHERE id = :id")
    ->execute(['id' => $invite['id']]);

// Логирование несовпадения Telegram (если нужно)
if ($telegram_conflict) {
  $log_stmt = $pdo->prepare("
    INSERT INTO system_logs (event_type, details, created_at)
    VALUES ('telegram_mismatch', :details, NOW())
  ");
  $log_stmt->execute([
    'details' => "Ожидалось: {$expected_telegram}, получено: {$telegram_input}, ID приглашения: {$invite['id']}"
  ]);
}

// Редирект
header("Location: /dashboard.php");
exit;
