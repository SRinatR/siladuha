<?php
$allowed_tokens = [
  hash('sha256', 'rinat_05_admin') => 'rinat_05',
  hash('sha256', 'SergeyEzhkov_admin') => 'SergeyEzhkov',
];
$token = $_COOKIE['auth_token'] ?? '';
if (!isset($allowed_tokens[$token])) {
  header('Location: /login.php');
  exit;
}
$admin_username = $allowed_tokens[$token];
