<?php
define('STATE_DIR', __DIR__ . '/bot_states');

if (!file_exists(STATE_DIR)) {
  mkdir(STATE_DIR, 0755, true);
}

function getStateFile($chat_id): string {
  return STATE_DIR . "/.bot_state_{$chat_id}.json";
}

function setState($chat_id, $data) {
  file_put_contents(getStateFile($chat_id), json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function getState($chat_id) {
  $file = getStateFile($chat_id);
  return file_exists($file) ? json_decode(file_get_contents($file), true) : null;
}

function deleteState($chat_id) {
  $file = getStateFile($chat_id);
  if (file_exists($file)) unlink($file);
}
