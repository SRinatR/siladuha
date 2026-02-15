<?php
// public_html/admin/volunteer/migrate_avatars.php

declare(strict_types=1);

// 1) Включаем вывод всех ошибок
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2) Пути
$baseDir     = __DIR__;                            // .../public_html/admin/volunteer
$helpersDir  = $baseDir . '/helpers';             // .../volunteer/helpers
$avatarsDir  = $baseDir . '/assets/avatars';      // .../volunteer/assets/avatars
$logDir      = $baseDir . '/log';                 // .../volunteer/log
$logFile     = $logDir . '/migrate_avatars.log';  // файл лога

// 3) Создаём папки, если нет
foreach ([$avatarsDir, $logDir] as $d) {
    if (!is_dir($d) && !mkdir($d, 0755, true)) {
        die("ERROR: Не удалось создать папку: $d\n");
    }
}

// 4) Функция логирования
function logMsg(string $msg): void {
    global $logFile;
    $time = date('c');
    file_put_contents($logFile, "[$time] $msg\n", FILE_APPEND);
}

// 5) Подключаем хелперы (обновите пути, если они у вас в другом месте)
require_once $helpersDir . '/avatar.php';     // downloadAndSaveAvatar()
require_once $helpersDir . '/database.php';   // initDb()

// 6) Подключаем БД
try {
    $dbConfig = require $baseDir . '/db.php';
    $pdo      = initDb($dbConfig);
} catch (Throwable $e) {
    logMsg("ERROR: подключение к БД: " . $e->getMessage());
    die("Ошибка подключения к БД. Смотрите лог.\n");
}

// 7) Читаем токен бота из config.php
$configFile = $baseDir . '/config.php';
if (!is_file($configFile)) {
    logMsg("ERROR: Файл config.php не найден по пути $configFile");
    die("Нет config.php. Смотрите лог.\n");
}
$config = include $configFile;
$botToken = $config['bot_token'] ?? null;
if (!$botToken) {
    logMsg("ERROR: В config.php отсутствует ключ 'bot_token'");
    die("В config.php нет 'bot_token'. Смотрите лог.\n");
}

// 8) Старт миграции
logMsg("=== Старт миграции аватаров ===");

try {
    $rows = $pdo
        ->query("SELECT id, photo_file_id FROM volunteers WHERE photo_file_id IS NOT NULL AND (photo_local IS NULL OR photo_local = '')")
        ->fetchAll(PDO::FETCH_ASSOC);
    logMsg("Найдено записей: " . count($rows));
} catch (Throwable $e) {
    logMsg("ERROR: SELECT volunteers: " . $e->getMessage());
    die("Ошибка выборки. Смотрите лог.\n");
}

// 9) Обработка
foreach ($rows as $r) {
    $id     = $r['id'];
    $fileId = $r['photo_file_id'];
    logMsg("-> ID={$id}, file_id={$fileId}");

    // 9.1) Скачиваем
    try {
        $localName = downloadAndSaveAvatar($fileId, $botToken);
        if (!$localName) {
            logMsg("   FAILED: downloadAndSaveAvatar вернул null");
            continue;
        }
        logMsg("   Сохранено как {$localName}");
    } catch (Throwable $e) {
        logMsg("   ERROR скачивание: " . $e->getMessage());
        continue;
    }

    // 9.2) Обновляем volunteers.photo_local
    try {
        $upd = $pdo->prepare("UPDATE volunteers SET photo_local = :pl WHERE id = :id");
        $upd->execute([':pl' => $localName, ':id' => $id]);
        logMsg("   OK: photo_local обновлён");
    } catch (Throwable $e) {
        logMsg("   ERROR UPDATE: " . $e->getMessage());
    }
}

logMsg("=== Конец миграции ===\n");
echo "Миграция завершена. Лог: {$logFile}\n";
