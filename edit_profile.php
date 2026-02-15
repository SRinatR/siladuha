<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$db = require __DIR__ . '/config/db.php';
$pdo = new PDO(
  "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
  $db['user'], $db['pass'],
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$auth_token = $_COOKIE['auth_token'] ?? '';
if (!$auth_token) {
  header("Location: /login.php");
  exit;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE auth_token = ?");
$stmt->execute([$auth_token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
  header("Location: /login.php");
  exit;
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email'] ?? '');
  $phone = trim($_POST['phone'] ?? '');
  $education_level = trim($_POST['education_level'] ?? '');
  $institution = trim($_POST['institution'] ?? '');
  $course_class = trim($_POST['course_class'] ?? '');
  $new_password = $_POST['new_password'] ?? '';

  $changes = [];

  if (!$email || !$phone || !$education_level) {
    $error = "Пожалуйста, заполните все поля.";
  } else {
    if ($email !== $user['real_email']) $changes[] = "email";
    if ($phone !== $user['phone']) $changes[] = "телефон";
    if ($education_level !== $user['education_level']) $changes[] = "уровень образования";
    if ($institution !== $user['institution']) $changes[] = "учебное заведение";
    if ($course_class !== $user['course_class']) $changes[] = "курс/класс";

    $stmt = $pdo->prepare("UPDATE users 
      SET real_email = ?, phone = ?, education_level = ?, institution = ?, course_class = ?
      WHERE id = ?");
    $stmt->execute([
      $email, $phone, $education_level, $institution, $course_class, $user['id']
    ]);

    $user['real_email'] = $email;
    $user['phone'] = $phone;
    $user['education_level'] = $education_level;
    $user['institution'] = $institution;
    $user['course_class'] = $course_class;

    if (!empty($new_password) && strlen($new_password) >= 6) {
      $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
      $stmt->execute([password_hash($new_password, PASSWORD_DEFAULT), $user['id']]);
      $changes[] = "пароль";
    }

    if ($changes) {
      $msg = "Пользователь @{$user['telegram_username']} обновил: " . implode(', ', $changes);
      $pdo->prepare("INSERT INTO system_logs (event_type, message, related_user) VALUES (?, ?, ?)")
          ->execute(['Изменение профиля', $msg, '@' . $user['telegram_username']]);
    }

    if (!$error) {
      $success = "✅ Профиль обновлён.";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Редактирование профиля</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://unpkg.com/cropperjs/dist/cropper.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center px-2">
  <div class="bg-white w-full max-w-xl px-4 sm:px-8 py-6 sm:py-8 rounded-xl shadow-md">
    <h1 class="text-2xl font-bold mb-4 text-gray-800 text-center">✏️ Редактирование профиля</h1>

    <?php if ($success): ?>
      <div class="bg-green-100 text-green-800 p-3 rounded mb-4"><?= $success ?></div>
    <?php elseif ($error): ?>
      <div class="bg-red-100 text-red-700 p-3 rounded mb-4"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" class="space-y-5">
      <?php foreach ([
        'email' => '📧 Email',
        'phone' => '📞 Телефон',
        'education_level' => '🎓 Уровень образования',
        'institution' => '🏫 Учебное заведение',
        'course_class' => '📘 Курс / Класс'
      ] as $name => $label): ?>
      <div>
        <label class="block text-sm font-medium text-gray-700"><?= $label ?></label>
        <input type="<?= $name === 'email' ? 'email' : 'text' ?>" name="<?= $name ?>" required
               value="<?= htmlspecialchars($user[$name] ?? '') ?>"
               class="w-full border rounded px-3 py-2 focus:outline-none focus:ring focus:ring-blue-400" />
      </div>
      <?php endforeach; ?>

      <div>
        <label class="block text-sm font-medium text-gray-700">🔐 Новый пароль (необязательно)</label>
        <input type="password" name="new_password" placeholder="Не заполняйте, если не хотите менять"
               class="w-full border rounded px-3 py-2 focus:outline-none focus:ring focus:ring-blue-400" />
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">🖼 Загрузить аватар</label>
        <input type="file" id="avatarInput" accept="image/*"
               class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4
                      file:rounded file:border-0 file:text-sm file:font-semibold
                      file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" />
      </div>

      <div id="avatarCropContainer" class="hidden mt-4">
        <p class="text-sm text-gray-600 mb-1">📐 Обрезка изображения:</p>
        <div class="w-full max-h-[300px] border rounded overflow-hidden">
          <img id="avatarCropPreview" src="" class="max-w-full" />
        </div>

        <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-3">
          <progress id="uploadProgress" value="0" max="100" class="w-full sm:w-4/5 h-2 rounded-full bg-gray-200"></progress>
          <button type="button" id="uploadAvatarBtn"
                  class="w-full sm:w-auto bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition">
            💾 Сохранить аватар
          </button>
        </div>
      </div>

      <?php if (!empty($user['avatar_path']) && file_exists(__DIR__ . '/' . $user['avatar_path'])): ?>
      <div class="mt-4">
        <p class="text-sm text-gray-600 mb-1">Текущий аватар:</p>
        <img src="/<?= $user['avatar_path'] ?>" class="w-24 h-24 rounded-full border shadow-md" />
      </div>
      <?php endif; ?>

      <div class="flex flex-col sm:flex-row justify-between items-center pt-4 border-t mt-6 gap-4">
        <a href="/dashboard.php" class="text-blue-600 hover:underline text-sm">← Назад в кабинет</a>
        <button type="submit" class="bg-blue-600 text-white px-5 py-2 rounded hover:bg-blue-700 transition w-full sm:w-auto">
          💾 Сохранить
        </button>
      </div>
    </form>
  </div>

  <script src="https://unpkg.com/cropperjs"></script>
  <script>
    let cropper;
    const avatarInput = document.getElementById('avatarInput');
    const cropContainer = document.getElementById('avatarCropContainer');
    const cropPreview = document.getElementById('avatarCropPreview');
    const uploadBtn = document.getElementById('uploadAvatarBtn');
    const progress = document.getElementById('uploadProgress');

    avatarInput.addEventListener('change', function (e) {
      const file = e.target.files[0];
      if (!file || !file.type.startsWith('image/')) return;

      const reader = new FileReader();
      reader.onload = function (evt) {
        cropPreview.src = evt.target.result;
        cropContainer.classList.remove('hidden');
        if (cropper) cropper.destroy();
        cropper = new Cropper(cropPreview, {
          aspectRatio: 1,
          viewMode: 1,
          autoCropArea: 1
        });
      };
      reader.readAsDataURL(file);
    });

    uploadBtn.addEventListener('click', function () {
      if (!cropper) return;
      cropper.getCroppedCanvas({ width: 300, height: 300 }).toBlob(blob => {
        const formData = new FormData();
        formData.append('avatar', blob, 'avatar.jpg');
        const xhr = new XMLHttpRequest();
        xhr.open('POST', '/upload_avatar.php', true);
        xhr.upload.onprogress = function (e) {
          if (e.lengthComputable) {
            const percent = (e.loaded / e.total) * 100;
            progress.value = percent;
          }
        };
        xhr.onload = function () {
          if (xhr.status === 200) {
            alert('✅ Аватар обновлён!');
            location.reload();
          } else {
            alert('❌ Ошибка при загрузке.');
          }
        };
        xhr.send(formData);
      }, 'image/jpeg', 0.9);
    });
  </script>
</body>
</html>
