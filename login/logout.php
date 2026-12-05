<?php
require __DIR__ . '/../lib/bootstrap.php';
$target = has_role('staff') ? 'admin/login.php' : 'index.php';
$_SESSION = [];
$c = session_get_cookie_params();
setcookie(session_name(), '', time() - 42000, $c['path'], $c['domain'], $c['secure'], $c['httponly']);
session_destroy();
redirect($target);
