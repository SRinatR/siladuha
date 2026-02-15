<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Подключение к БД
$db = require __DIR__ . '/../config/db.php';

// Функции
function sanitize(string $v): string {
    return trim(strip_tags($v));
}

function generateToken(): string {
    return bin2hex(random_bytes(16));
}

// Получение и проверка данных формы
$team_name    = sanitize($_POST['team_name'] ?? '');
$last         = sanitize($_POST['captain_lastname'] ?? '');
$first        = sanitize($_POST['captain_firstname'] ?? '');
$middle       = sanitize($_POST['captain_middlename'] ?? '');
$telegram_raw = sanitize($_POST['captain_telegram'] ?? '');

if ($team_name === '' || $last === '' || $first === '' || $middle === '' || $telegram_raw === '') {
    die("Ошибка: не все обязательные поля заполнены.");
}

$captain_fio  = "$last $first $middle";
$captain_nick = ltrim($telegram_raw, '@');

// Подключение к БД
try {
    $pdo = new PDO(
        "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
        $db['user'], $db['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // Вставка команды
    $teamStmt = $pdo->prepare("
        INSERT INTO teams (name, captain_fio, captain_telegram, created_at)
        VALUES (:name, :captain_fio, :captain_telegram, NOW())
    ");
    $teamStmt->execute([
        'name'             => $team_name,
        'captain_fio'      => $captain_fio,
        'captain_telegram' => $captain_nick
    ]);
    $team_id = $pdo->lastInsertId();

    // Вставка капитана
    $captain_token = generateToken();
    $inviteStmt = $pdo->prepare("
        INSERT INTO participants_invites (team_id, fio, telegram_nick, token, used, created_at)
        VALUES (:team_id, :fio, :telegram_nick, :token, 0, NOW())
    ");
    $inviteStmt->execute([
        'team_id'       => $team_id,
        'fio'           => $captain_fio,
        'telegram_nick' => $captain_nick,
        'token'         => $captain_token
    ]);

    // Обработка участников (новая структура)
    $participants = $_POST['participants'] ?? [];

    $log_dir = __DIR__ . '/log';
    if (!is_dir($log_dir)) mkdir($log_dir, 0777, true);

    file_put_contents($log_dir . '/participants_debug.log',
        date("Y-m-d H:i:s") . " | Участников: " . count($participants) . "\n" .
        print_r($participants, true),
        FILE_APPEND
    );

    $inviteStmt = $pdo->prepare("
        INSERT INTO participants_invites (team_id, fio, telegram_nick, token, used, created_at)
        VALUES (:team_id, :fio, :telegram_nick, :token, 0, NOW())
    ");

    foreach ($participants as $p) {
        $last     = sanitize($p['lastname'] ?? '');
        $first    = sanitize($p['firstname'] ?? '');
        $middle   = sanitize($p['middlename'] ?? '');
        $tg       = ltrim(sanitize($p['telegram'] ?? ''), '@');

        if ($last && $first && $tg) {
            $full_name = "$last $first $middle";
            $token = generateToken();
            try {
                $inviteStmt->execute([
                    'team_id'       => $team_id,
                    'fio'           => $full_name,
                    'telegram_nick' => $tg,
                    'token'         => $token
                ]);
            } catch (PDOException $e) {
                file_put_contents($log_dir . '/participants_errors.log',
                    date("Y-m-d H:i:s") . " | ❌ Ошибка участника: $full_name @$tg — " . $e->getMessage() . "\n",
                    FILE_APPEND
                );
            }
        } else {
            file_put_contents($log_dir . '/participants_debug.log',
                date("Y-m-d H:i:s") . " | ⚠️ Пропущен участник: [$last $first $middle] [$tg]\n",
                FILE_APPEND
            );
        }
    }

    // Редирект в бота
    header("Location: https://t.me/SiladuhaUz_bot?start=team_" . $captain_token);
    exit;

} catch (PDOException $e) {
    file_put_contents(__DIR__ . '/log/registration_errors.log',
        date("Y-m-d H:i:s") . " | ❌ Ошибка БД: " . $e->getMessage() . "\n",
        FILE_APPEND
    );
    die("Ошибка при регистрации. Пожалуйста, попробуйте позже.");
}
