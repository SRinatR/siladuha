<div class="tab-content" id="tab-teams">
  <h2>Управление командами</h2>
  <table>
    <thead><tr><th>ID</th><th>Название и Капитан</th><th>Создано</th><th>Действия</th></tr></thead>
    <tbody>
      <?php foreach ($teams as $team): ?>
      <tr>
        <td><?= $team['id'] ?></td>
        <td>
          <div class="editable-field" data-id="<?= $team['id'] ?>">
            <div class="static-view">
              <strong><?= htmlspecialchars($team['name']) ?></strong><br>
              @<?= htmlspecialchars($team['captain_telegram']) ?>
              <button class="btn btn-secondary edit-btn">✏</button>
            </div>
            <form method="POST" action="/admin/admin_actions.php" class="edit-view" style="display:none;">
              <input type="hidden" name="edit_team" value="1">
              <input type="hidden" name="team_id" value="<?= $team['id'] ?>">
              <input type="text" name="team_name" value="<?= htmlspecialchars($team['name']) ?>" class="input" required><br>
              <input type="text" name="captain_telegram" value="<?= htmlspecialchars($team['captain_telegram']) ?>" class="input" required><br>
              <button class="btn btn-primary" style="margin-top:5px;">💾 Сохранить</button>
            </form>
          </div>
        </td>
        <td><?= $team['created_at'] ?></td>
        <td>
          <form method="POST" action="/admin/handlers/team_delete.php" class="inline delete-team-form" data-id="<?= $team['id'] ?>">
            <input type="hidden" name="team_id" value="<?= $team['id'] ?>">
            <button class="btn btn-danger">🗑</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
