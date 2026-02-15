<div class="tab-content" id="tab-logs">
  <h2>История действий</h2>
  <table>
    <thead>
      <tr>
        <th>Время</th>
        <th>Пользователь</th>
        <th>Событие</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($logs as $log): ?>
        <tr>
          <td><?= htmlspecialchars($log['created_at']) ?></td>
          <td>
            <?= strpos($log['related_user'], '@') === 0
              ? htmlspecialchars($log['related_user'])
              : '@' . htmlspecialchars($log['related_user']) ?>
          </td>
          <td>
            <strong><?= htmlspecialchars($log['event_type']) ?></strong>: <?= htmlspecialchars($log['message']) ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
