<?php
// admin_logs_compact.php

// $pdo должен быть подключён заранее

$stmt = $pdo->prepare("
  SELECT sl.*, u.id AS user_id, u.fio AS user_fio, t.name AS team_name
  FROM system_logs sl
  LEFT JOIN users u ON u.telegram_username = sl.related_user
  LEFT JOIN participants_invites pi ON u.invite_id = pi.id
  LEFT JOIN teams t ON pi.team_id = t.id
  WHERE 
  sl.event_type NOT LIKE '%админ%' AND
  sl.related_user NOT IN ('rinat_05', 'SergeyEzhkov')

  ORDER BY sl.created_at DESC
  LIMIT 200
");
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h2 class="text-xl font-semibold mb-3">История действий (только важные)</h2>

<table class="w-full border border-collapse text-sm">
  <thead>
    <tr class="bg-gray-80">
      <th class="p-2 border text-left w-32">🕒 Время</th>
      <th class="p-2 border text-left w-22">👤 Пользователь</th>
      <th class="p-2 border text-left w-48">🧭 Команда</th>
      <th class="p-2 border text-left w-40">⚙️ Событие</th>
      <th class="p-2 border text-left">📝 Детали</th>
      <th class="p-2 border text-left w-72">🌐 IP / Agent</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($logs as $log): ?>
    <tr>
      <td class="p-2 border">
        <?= (new DateTime($log['created_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Tashkent'))->format('Y-m-d H:i:s') ?>
      </td>
      <td class="p-2 border">
        <strong><?= htmlspecialchars($log['user_fio'] ?: '—') ?></strong><br>
        <span style="color: gray;">@<?= htmlspecialchars($log['related_user']) ?></span>
      </td>
      <td class="p-2 border"><?= htmlspecialchars($log['team_name'] ?? '—') ?></td>
      <td class="p-2 border font-semibold"><?= htmlspecialchars($log['event_type']) ?></td>
      <td class="p-2 border"><?= htmlspecialchars($log['message']) ?></td>
      <td class="p-2 border text-xs">
        <div><?= $log['ip_address'] !== null ? htmlspecialchars($log['ip_address']) : '-' ?></div>
        <div class="text-gray-500">
          <?= $log['user_agent'] !== null ? htmlspecialchars(mb_strimwidth($log['user_agent'], 0, 80, '…')) : '-' ?>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>
