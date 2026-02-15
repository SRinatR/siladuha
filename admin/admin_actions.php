<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Авторизация
$allowed_tokens = [
  hash('sha256', 'rinat_05_admin') => 'rinat_05',
  hash('sha256', 'SergeyEzhkov_admin') => 'SergeyEzhkov',
];
$token = $_COOKIE['auth_token'] ?? '';
if (!isset($allowed_tokens[$token])) {
  die('Нет доступа');
}
$admin_username = $allowed_tokens[$token];

// Подключение к БД и логированию
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/log.php';

// Роутинг
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    if (isset($_POST['edit_team'])) {
      require __DIR__ . '/handlers/team_edit.php';
    } elseif (isset($_POST['delete_team'])) {
      require __DIR__ . '/handlers/team_delete.php';
    } elseif (isset($_POST['add_team'])) {
      require __DIR__ . '/handlers/team_add.php';
    } elseif (isset($_POST['edit_participant'])) {
      require __DIR__ . '/handlers/participant_edit.php';
    } elseif (isset($_POST['delete_participant'])) {
      require __DIR__ . '/handlers/participant_delete.php';
    } elseif (isset($_POST['add_participant'])) {
      require __DIR__ . '/handlers/participant_add.php';
    } else {
      throw new Exception('Неизвестное действие');
    }

    header("Location: /admin.php");
    exit;
  } catch (Exception $e) {
    echo "Ошибка: " . $e->getMessage();
    http_response_code(500);
    exit;
  }
}
