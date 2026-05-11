<?php
require_once __DIR__ . '/../php/config.php';
$_SESSION = [];
session_destroy();
// Delete remember-me cookie
setcookie('admin_remember', '', time() - 3600, '/');
header('Location: login.php');
exit;
?>
