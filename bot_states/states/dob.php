<?php
require_once __DIR__ . '/../bot_helpers.php';

$state = getState($chat_id);
$text = trim($text ?? '');

// Валидация даты рождения
if (!preg_match('/^(0[1-9]|[12][0-9]|3[01])\.(0[1-9]|1[012])\.(19|20)\d\d$/', $text)) {
  sendMessage($chat_id, "Пожалуйста, введите дату рождения в формате День.Месяц.Год (например: 10.05.2005):");
  file_put_contents(
    __DIR__ . '/../log/debug_dob.log',
    date("Y-m-d H:i:s") . " | chat_id: $chat_id | ❗ Неверный формат даты: $text\n",
    FILE_APPEND
  );
  return;
}

// Сохраняем и переходим
$state['dob'] = $text;
$state['step'] = 'role';
setState($chat_id, $state);

// Кнопки выбора роли
$keyboard = [
  'keyboard' => [
    [['text' => 'Капитан'], ['text' => 'Участник']]
  ],
  'resize_keyboard' => true,
  'one_time_keyboard' => true
];

sendMessage($chat_id, "Пожалуйста, выберите свою роль:", [
  'reply_markup' => json_encode($keyboard)
]);

file_put_contents(
  __DIR__ . '/../log/debug_dob.log',
  date("Y-m-d H:i:s") . " | chat_id: $chat_id | ✅ Принята дата рождения: $text\n",
  FILE_APPEND
);
