<?php
$logs = file_exists(__DIR__ . '/../admin_actions.log')
  ? file(__DIR__ . '/../admin_actions.log', FILE_IGNORE_NEW_LINES)
  : [];
