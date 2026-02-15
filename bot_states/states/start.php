<?php
// bot_states/states/start.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../bot_helpers.php';
$db    = require __DIR__ . '/../../config/db.php';
$state = getState($chat_id);

// 1) Берём «сырое» значение токена из state
$raw = $state['token'] ?? '';
if (empty($raw)) {
    sendMessage($chat_id, "❌ Ошибка: токен не передан. Обратитесь к организатору.");
    return;
}

// 2) Убираем префикс "team_" если он есть
if (mb_strpos($raw, 'team_') === 0) {
    $token = mb_substr($raw, 5);
} else {
    $token = $raw;
}

// 3) Подключаемся к БД и получаем invite
try {
    $pdo = new PDO(
        "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
        $db['user'], $db['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    file_put_contents(__DIR__ . '/../log/errors.log',
        date("Y-m-d H:i:s") . " | ❌ Ошибка подключения к БД: " . $e->getMessage() . "\n",
        FILE_APPEND
    );
    sendMessage($chat_id, "❌ Внутренняя ошибка. Попробуйте позже.");
    return;
}

$stmt = $pdo->prepare("
    SELECT 
        pi.id    AS invite_id,
        pi.team_id,
        pi.used,
        t.name   AS team_name
    FROM participants_invites pi
    JOIN teams t ON pi.team_id = t.id
    WHERE pi.token = ?
");
$stmt->execute([$token]);
$invite = $stmt->fetch(PDO::FETCH_ASSOC);

// 4) Проверяем результат
if (!$invite) {
    sendMessage($chat_id, "❌ Неверный токен. Обратитесь к организатору.");
    return;
}
if ((int)$invite['used'] === 1) {
    sendMessage($chat_id, "❌ Этот токен уже использован. Обратитесь к организатору.");
    return;
}

// 5) Сохраняем invite_id и team_id в state
$state['invite_id'] = (int)$invite['invite_id'];
$state['team_id']   = (int)$invite['team_id'];
setState($chat_id, $state);

// 6) Динамический вопрос по ФИО
$teamName = $invite['team_name'];
if (!empty($state['team_role']) && mb_strtolower($state['team_role']) === 'капитан') {
    $prompt = "Вы создали команду «{$teamName}».\nПодтвердите ваше полное ФИО:";
} else {
    $prompt = "Вы приглашены в команду «{$teamName}».\nПожалуйста, введите своё полное ФИО:";
}

// 7) Отправляем сообщение и меняем шаг FSM
sendMessage($chat_id, $prompt);
$state['step'] = 'fio';
setState($chat_id, $state);
return;
