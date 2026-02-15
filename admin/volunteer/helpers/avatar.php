<?php
/**
 * Скачивает файл из Telegram и сохраняет в volunteer/assets/avatars/.
 * @param string $fileId   ID файла в Telegram.
 * @param string $botToken Токен бота.
 * @return string|null     Имя локального файла (fileId.ext) или null при ошибке.
 */
function downloadAndSaveAvatar(string $fileId, string $botToken): ?string {
    if (!$botToken) {
        error_log("❌ botToken is NULL в downloadAndSaveAvatar");
        return null;
    }
    // 1) получаем file_path
    $resp = file_get_contents("https://api.telegram.org/bot{$botToken}/getFile?file_id={$fileId}");
    $j    = json_decode($resp, true);
    if (empty($j['ok'])) {
        return null;
    }
    $filePath = $j['result']['file_path'];

    // 2) скачиваем файл
    $url = "https://api.telegram.org/file/bot{$botToken}/{$filePath}";
    $raw = @file_get_contents($url);
    if ($raw === false) {
        return null;
    }

    // 3) определяем расширение и локальное имя
    $ext       = pathinfo($filePath, PATHINFO_EXTENSION) ?: 'jpg';
    $localName = $fileId . '.' . $ext;

    // 4) сохраняем в папку volunteer/assets/avatars/
    $saveDir = __DIR__ . '/../assets/avatars/';
    if (!is_dir($saveDir)) {
        mkdir($saveDir, 0755, true);
    }
    file_put_contents($saveDir . $localName, $raw);

    return $localName;
}
