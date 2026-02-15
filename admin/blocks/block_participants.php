<div class="tab-content" id="tab-participants">
  <h2>Управление участниками</h2>
  <div style="display: flex; gap: 10px; margin-bottom: 10px;">
    <input type="text" id="searchInput" class="input" placeholder="🔍 Поиск по ФИО или Telegram" style="flex:1;">
    <select id="teamFilter" class="input">
      <option value="">Все команды</option>
      <?php foreach (array_unique(array_column($participants, 'team_name')) as $teamName): ?>
        <option value="<?= htmlspecialchars($teamName) ?>"><?= htmlspecialchars($teamName) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <table>
    <thead><tr><th>ID</th><th>ФИО</th><th>Telegram</th><th>Команда</th><th>Роль</th><th>Действия</th></tr></thead>
    <tbody>
      <?php foreach ($participants as $p):
        $rowColor = '#' . substr(md5($p['team_name']), 0, 6);
        $isCaptain = ($p['team_role'] === 'Капитан');
      ?>
      <tr style="background: <?= $rowColor ?>10;">
        <form method="POST" action="/admin/admin_actions.php">
          <input type="hidden" name="edit_participant" value="1">
          <input type="hidden" name="participant_id" value="<?= $p['id'] ?>">
          <td><?= $p['id'] ?></td>
          <td><input type="text" name="fio" value="<?= htmlspecialchars($p['fio']) ?>" class="input" required></td>
          <td><input type="text" name="telegram_nick" value="<?= htmlspecialchars($p['telegram_nick']) ?>" class="input"></td>
          <td><strong><?= htmlspecialchars($p['team_name']) ?></strong></td>
          <td>
            <?php if ($p['team_name'] === 'Админская команда'): ?>
              <input type="text" class="input" value="<?= htmlspecialchars($p['team_role'] ?? '') ?>" readonly>
            <?php else: ?>
              <select name="team_role" class="input <?= $isCaptain ? 'captain' : '' ?>">
                <option value="">—</option>
                <option value="Капитан" <?= $isCaptain ? 'selected' : '' ?>>🧢 Капитан</option>
                <option value="Участник" <?= $p['team_role'] === 'Участник' ? 'selected' : '' ?>>Участник</option>
              </select>
            <?php endif; ?>
          </td>
          <td>
            <button class="btn btn-primary">💾</button>
        </form>
            <form method="POST" action="/admin/admin_actions.php" class="inline" style="margin-top: 4px;">
              <input type="hidden" name="delete_participant" value="1">
              <input type="hidden" name="participant_id" value="<?= $p['id'] ?>">
              <button class="btn btn-danger" onclick="return confirm('Удалить участника?')">🗑</button>
            </form>
          </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
