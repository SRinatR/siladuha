<?php
// public_html/api/teams.php
header('Content-Type: application/json; charset=utf-8');
$db   = require __DIR__ . '/../config/db.php';
$pdo  = new PDO(
  "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
  $db['user'], $db['pass'],
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$sql = "
  SELECT
    t.id            AS team_id,
    t.name          AS team_name,
    u.fio           AS participant_name,
    CASE WHEN u.fio IS NOT NULL THEN 1 ELSE 0 END AS is_registered
  FROM teams t
  LEFT JOIN participants_invites pi ON pi.team_id = t.id
  LEFT JOIN users u               ON u.invite_id = pi.id
  ORDER BY t.name, u.fio
";

$stmt = $pdo->query($sql);
$teams = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
  $id = $row['team_id'];
  if (!isset($teams[$id])) {
    $teams[$id] = [
      'team_name'    => $row['team_name'],
      'participants' => []
    ];
  }
  if ($row['participant_name']) {
    $teams[$id]['participants'][] = [
      'name'          => $row['participant_name'],
      'is_registered' => (bool)$row['is_registered']
    ];
  }
}

echo json_encode(array_values($teams), JSON_UNESCAPED_UNICODE);
