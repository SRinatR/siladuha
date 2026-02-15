<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
ob_start();

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/../vendor/autoload.php';

// 🔐 Авторизация
$allowed_tokens = [
  hash('sha256', 'rinat_05_admin') => 'rinat_05',
  hash('sha256', 'SergeyEzhkov_admin') => 'SergeyEzhkov',
];
$token = $_COOKIE['auth_token'] ?? '';
if (!isset($allowed_tokens[$token])) {
  http_response_code(403);
  die("Доступ запрещён.");
}

require_once __DIR__ . '/db.php';

try {
  $pdo = new PDO(
    "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
    $db['user'],
    $db['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
  );

  // Получаем все логи
  $logsAll = $pdo->query("SELECT * FROM system_logs ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

  // Логи админов
  $logsAdmin = $pdo->query("
    SELECT * FROM system_logs
    WHERE related_user IN ('rinat_05', 'SergeyEzhkov')
    ORDER BY created_at DESC
  ")->fetchAll(PDO::FETCH_ASSOC);

  // Excel-файл
  $spreadsheet = new Spreadsheet();

  // Лист 1 — Все логи
  $sheet1 = $spreadsheet->getActiveSheet();
  $sheet1->setTitle('Все логи');
  $headers = ['ID', 'Тип события', 'Сообщение', 'Пользователь', 'IP', 'User-Agent', 'Дата'];
  $sheet1->fromArray($headers, null, 'A1');

  $row = 2;
  foreach ($logsAll as $log) {
    $sheet1->fromArray([
      $log['id'],
      $log['event_type'],
      $log['message'],
      $log['related_user'],
      $log['ip_address'],
      $log['user_agent'],
      $log['created_at'],
    ], null, "A{$row}");
    $row++;
  }

  // Лист 2 — Только админы
  $sheet2 = $spreadsheet->createSheet();
  $sheet2->setTitle('Логи админов');
  $sheet2->fromArray($headers, null, 'A1');

  $row = 2;
  foreach ($logsAdmin as $log) {
    $sheet2->fromArray([
      $log['id'],
      $log['event_type'],
      $log['message'],
      $log['related_user'],
      $log['ip_address'],
      $log['user_agent'],
      $log['created_at'],
    ], null, "A{$row}");
    $row++;
  }

  // Отправка файла
  $filename = 'logs_export_' . date('Ymd_His') . '.xlsx';
  header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
  header("Content-Disposition: attachment; filename=\"$filename\"");
  header('Cache-Control: max-age=0');

  $writer = new Xlsx($spreadsheet);
  $writer->save('php://output');
  exit;

} catch (Throwable $e) {
  file_put_contents(__DIR__ . '/log_export_error.log', date('Y-m-d H:i:s') . " ❌ " . $e->getMessage() . "\n", FILE_APPEND);
  http_response_code(500);
  echo "Ошибка экспорта логов. Подробнее см. log_export_error.log";
}
