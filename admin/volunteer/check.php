<?php
// public_html/admin/volunteer/check.php

require_once __DIR__ . '/helpers/database.php';
$dbConfig = require __DIR__ . '/db.php';
$pdo      = initDb($dbConfig);

// Выводим все записи
$stmt = $pdo->query("SELECT * FROM volunteers");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<pre>";
print_r($rows);
echo "</pre>";
