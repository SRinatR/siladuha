<?php
// public_html/admin/volunteer/register.php
declare(strict_types=1);
ini_set('display_errors', 1);
error_reporting(E_ALL);

// включаем буферизацию, чтобы header() работал корректно
ob_start();

require_once __DIR__ . '/helpers/database.php';
$dbConfig = require __DIR__ . '/db.php';
$pdo      = initDb($dbConfig);

$errors = [];
$data   = [
    'surname'    => '',
    'name'       => '',
    'patronymic' => '',
    'telegram'   => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($data as $field => $_) {
        $data[$field] = trim((string)($_POST[$field] ?? ''));
    }

    // Валидация
    if ($data['surname'] === '') {
        $errors['surname'] = 'Укажите фамилию';
    }
    if ($data['name'] === '') {
        $errors['name'] = 'Укажите имя';
    }
    if ($data['patronymic'] === '') {
        $errors['patronymic'] = 'Укажите отчество';
    }
    if (!preg_match('/^[A-Za-z0-9_]{5,32}$/', $data['telegram'])) {
        $errors['telegram'] = 'Неверный формат Telegram-ника';
    }

    if (empty($errors)) {
        $verification_token = bin2hex(random_bytes(16));
        $stmt = $pdo->prepare("
            INSERT INTO volunteers
              (surname, name, patronymic, telegram_username, verification_token)
            VALUES
              (:s, :n, :p, :tg, :vt)
        ");
        $stmt->execute([
            ':s'  => $data['surname'],
            ':n'  => $data['name'],
            ':p'  => $data['patronymic'],
            ':tg' => $data['telegram'],
            ':vt' => $verification_token,
        ]);

        header('Location: https://t.me/Siladuha_volunteers_bot?start=volunteer_' . $verification_token);
        exit;
    }
}

ob_end_flush();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Регистрация волонтёра</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gray-50 flex items-center justify-center p-4">
  <div class="bg-white shadow-xl rounded-2xl p-8 w-full max-w-md animate-fadeIn">
    <!-- Логотип проекта -->
    <div class="flex justify-center mb-6">
      <img src="logo.png" alt="Логотип проекта" >
    </div>

    <h1 class="text-2xl font-bold text-center mb-6">Регистрация волонтёра</h1>
    <form method="post" class="space-y-4">

      <!-- Фамилия -->
      <div>
        <label class="block text-sm font-medium mb-1">Фамилия</label>
        <input name="surname" type="text"
               value="<?= htmlspecialchars($data['surname'], ENT_QUOTES) ?>"
               class="w-full p-2 border rounded-lg <?= isset($errors['surname']) ? 'border-red-500' : 'border-gray-300' ?>"
        >
        <?php if (!empty($errors['surname'])): ?>
          <p class="text-red-500 text-sm mt-1"><?= htmlspecialchars($errors['surname'], ENT_QUOTES) ?></p>
        <?php endif; ?>
      </div>

      <!-- Имя -->
      <div>
        <label class="block text-sm font-medium mb-1">Имя</label>
        <input name="name" type="text"
               value="<?= htmlspecialchars($data['name'], ENT_QUOTES) ?>"
               class="w-full p-2 border rounded-lg <?= isset($errors['name']) ? 'border-red-500' : 'border-gray-300' ?>"
        >
        <?php if (!empty($errors['name'])): ?>
          <p class="text-red-500 text-sm mt-1"><?= htmlspecialchars($errors['name'], ENT_QUOTES) ?></p>
        <?php endif; ?>
      </div>

      <!-- Отчество -->
      <div>
        <label class="block text-sm font-medium mb-1">Отчество</label>
        <input name="patronymic" type="text"
               value="<?= htmlspecialchars($data['patronymic'], ENT_QUOTES) ?>"
               class="w-full p-2 border rounded-lg <?= isset($errors['patronymic']) ? 'border-red-500' : 'border-gray-300' ?>"
        >
        <?php if (!empty($errors['patronymic'])): ?>
          <p class="text-red-500 text-sm mt-1"><?= htmlspecialchars($errors['patronymic'], ENT_QUOTES) ?></p>
        <?php endif; ?>
      </div>

      <!-- Telegram-ник -->
      <div>
        <label class="block text-sm font-medium mb-1">Telegram-ник</label>
        <div class="flex">
          <span class="inline-flex items-center px-3 bg-gray-200 rounded-l-lg">@</span>
          <input name="telegram" type="text"
                 value="<?= htmlspecialchars($data['telegram'], ENT_QUOTES) ?>"
                 class="w-full p-2 border-t border-b border-r rounded-r-lg <?= isset($errors['telegram']) ? 'border-red-500' : 'border-gray-300' ?>"
          >
        </div>
        <?php if (!empty($errors['telegram'])): ?>
          <p class="text-red-500 text-sm mt-1"><?= htmlspecialchars($errors['telegram'], ENT_QUOTES) ?></p>
        <?php endif; ?>
      </div>

      <!-- Кнопка отправки -->
      <button type="submit"
              class="w-full py-3 bg-blue-500 hover:bg-blue-600 text-white font-semibold rounded-lg">
        Перейти в Telegram
      </button>
    </form>
  </div>

  <style>
    @keyframes fadeIn { from { opacity:0; transform: translateY(10px);} to { opacity:1; transform: translateY(0);} }
    .animate-fadeIn { animation: fadeIn 0.5s ease-out; }
  </style>
</body>
</html>
