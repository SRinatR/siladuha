<?php
date_default_timezone_set('Asia/Tashkent');

$logfile = __DIR__ . '/cron_codes.log';
file_put_contents($logfile, "[" . date('Y-m-d H:i:s') . "] START\n", FILE_APPEND);

try {
    $dbPath = __DIR__ . '/../config/db.php';
    if (!file_exists($dbPath)) {
        file_put_contents($logfile, "❌ db.php not found at $dbPath\n", FILE_APPEND);
        exit(1);
    }

    $db = require $dbPath;
    if (!$db || !isset($db['host'], $db['dbname'], $db['user'], $db['pass'], $db['charset'])) {
        file_put_contents($logfile, "❌ db config invalid or incomplete\n", FILE_APPEND);
        exit(1);
    }

    $pdo = new PDO(
        "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
        $db['user'],
        $db['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    file_put_contents($logfile, "✅ DB connected\n", FILE_APPEND);

    $teams = $pdo->query("SELECT id FROM teams")->fetchAll(PDO::FETCH_ASSOC);
    file_put_contents($logfile, "🔄 Teams found: " . count($teams) . "\n", FILE_APPEND);

    foreach ($teams as $team) {
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare("
            UPDATE teams SET
              access_code = ?,
              access_code_updated_at = NOW()
            WHERE id = ?
        ");

        if (!$stmt) {
            file_put_contents($logfile, "❌ Prepare failed for ID {$team['id']}\n", FILE_APPEND);
            continue;
        }

        file_put_contents($logfile, "⏳ Trying to execute for ID {$team['id']} → $code\n", FILE_APPEND);

        $success = $stmt->execute([$code, $team['id']]);
        if ($success) {
            file_put_contents($logfile, "✔ ID {$team['id']} → $code\n", FILE_APPEND);
        } else {
            $err = $stmt->errorInfo();
            $msg = isset($err[2]) ? $err[2] : 'Unknown error';
            file_put_contents($logfile, "❌ Execute failed for ID {$team['id']}: $msg\n", FILE_APPEND);
        }
    }

    file_put_contents($logfile, "[" . date('Y-m-d H:i:s') . "] DONE\n\n", FILE_APPEND);

} catch (Throwable $e) {
    file_put_contents($logfile, "❌ EXCEPTION: " . $e->getMessage() . "\n", FILE_APPEND);
    exit(1);
}
