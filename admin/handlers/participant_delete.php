<?php
// /public_html/admin/handlers/participant_delete.php

ini_set('display_errors', 1);
error_reporting(E_ALL);

// 1) Проверка авторизации администратора
$token = $_COOKIE['auth_token'] ?? '';
$allowed = [
    hash('sha256', 'rinat_05_admin')     => 'rinat_05',
    hash('sha256', 'SergeyEzhkov_admin') => 'SergeyEzhkov',
];
if (!isset($allowed[$token])) {
    header('Location: /admin/login.php');
    exit;
}

// 2) Подключаем настройки БД и создаём PDO
$db = require __DIR__ . '/../db.php';
try {
    $pdo = new PDO(
        "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
        $db['user'],
        $db['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo 'Ошибка подключения к БД.';
    exit;
}

// 3) Получаем ID приглашения (invite_id) из POST и валидируем
$inviteId = filter_input(INPUT_POST, 'participant_id', FILTER_VALIDATE_INT);
if (!$inviteId) {
    header('Location: ../admin.php?error=invalid_id');
    exit;
}

// 4) Начинаем транзакцию (чтобы не осталось «половинчатых» данных)
$pdo->beginTransaction();

try {
    // 5) Удаляем запись пользователя, если она есть
    $stmtUser = $pdo->prepare("DELETE FROM users WHERE invite_id = ?");
    $stmtUser->execute([$inviteId]);

    // 6) Удаляем «приглашение»
    $stmtInvite = $pdo->prepare("DELETE FROM participants_invites WHERE id = ?");
    $stmtInvite->execute([$inviteId]);

    // 7) Логируем удаление
    $stmtLog = $pdo->prepare("
        INSERT INTO system_logs 
            (event_type, message, related_user, ip_address, user_agent, created_at) 
        VALUES 
            (?, ?, ?, ?, ?, NOW())
    ");
    $stmtLog->execute([
        'participant_deleted',
        "Удалено приглашение ID={$inviteId} и связанный пользователь",
        $allowed[$token],
        $_SERVER['REMOTE_ADDR'] ?? '',
        $_SERVER['HTTP_USER_AGENT'] ?? ''
    ]);

    $pdo->commit();

} catch (Exception $e) {
    $pdo->rollBack();
    // В реале можно вывести $e->getMessage(), но лучше скрыть подробности
    header('Location: ../admin.php?error=delete_failed');
    exit;
}

// 8) Перенаправляем обратно в админку с флагом успеха
header('Location: /admin.php?success=participant_deleted');
exit;
