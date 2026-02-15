<?php
// Глушим ошибки
ob_start();
ini_set('display_errors', 0);
error_reporting(0);

// Авторизация по токену
$allowed_tokens = [
  hash('sha256', 'rinat_05_admin') => 'rinat_05',
  hash('sha256', 'SergeyEzhkov_admin') => 'SergeyEzhkov',
];
$token = $_COOKIE['auth_token'] ?? '';
if (!isset($allowed_tokens[$token])) {
  http_response_code(403);
  die("Доступ запрещён.");
}

// Подключение к БД
$db = require __DIR__ . '/db.php';
$pdo = new PDO(
  "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
  $db['user'], $db['pass'],
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Получаем логи
$stmt = $pdo->query("SELECT * FROM system_logs ORDER BY created_at DESC");
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Заголовки
$filename = "logs_export_" . date("Ymd_His") . ".csv";
header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Cache-Control: no-store, no-cache");

// Открываем поток
$output = fopen("php://output", "w");

// 👉 Добавляем BOM
fwrite($output, "\xEF\xBB\xBF");

// Заголовки таблицы
fputcsv($output, ['ID', 'Тип события', 'Сообщение', 'Пользователь', 'IP', 'User-Agent', 'Дата']);

// Данные
foreach ($logs as $log) {
  fputcsv($output, [
    $log['id'],
    $log['event_type'],
    $log['message'],
    $log['related_user'],
    $log['ip_address'],
    $log['user_agent'],
    $log['created_at']
  ]);
}

fclose($output);
exit;
