<?php
// public_html/admin/volunteer/logout.php

// Снимаем куку и возвращаем на страницу входа
setcookie('volunteer_token', '', time() - 3600, '/admin/volunteer/');
header('Location: login_volunteer.php');
exit;
