<?php
require_once __DIR__ . '/../bot_helpers.php';

$text = trim($text ?? '');
$state = getState($chat_id);

// 🛑 Проверка ФИО
if ($text === '' || mb_strlen($text) < 5 || mb_substr_count($text, ' ') < 1) {
  sendMessage($chat_id, "Пожалуйста, введите полное ФИО (например: Иванов Иван Иванович).");
  file_put_contents(__DIR__ . '/../log/debug_fio.log',
    date("Y-m-d H:i:s") . " | chat_id: $chat_id | ❌ Некорректное ФИО: $text\n",
    FILE_APPEND
  );
  return;
}

// ✅ Сохраняем ФИО и обновляем шаг
$state['fio'] = $text;
$state['step'] = 'phone';
setState($chat_id, $state);

// 📒 Лог
file_put_contents(__DIR__ . '/../log/debug_fio.log',
  date("Y-m-d H:i:s") . " | chat_id: $chat_id | ✅ Принято ФИО: $text\n",
  FILE_APPEND
);

// ✅ Сразу отправляем кнопку для номера
sendMessage($chat_id, "📞 Спасибо. Теперь отправьте свой номер телефона, используя кнопку ниже:", [
  'parse_mode' => 'HTML',
  'reply_markup' => json_encode([
    'keyboard' => [[[
      'text' => '📞 Отправить номер',
      'request_contact' => true
    ]]],
    'resize_keyboard' => true,
    'one_time_keyboard' => true
  ])
]);
