<?php
function log_admin_action($admin, $action) {
  $logFile = __DIR__ . '/../admin_actions.log';
  if (!is_writable(dirname($logFile))) {
    error_log("Папка логов не доступна для записи");
    return;
  }
  $entry = date('Y-m-d H:i:s') . " [$admin] $action\n";
  file_put_contents($logFile, $entry, FILE_APPEND);
}
