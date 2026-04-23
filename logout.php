<?php
define('APP_ROOT', __DIR__);
require_once APP_ROOT . '/config/app.php';
require_once APP_ROOT . '/classes/Auth.php';

$auth = new Auth();
$auth->startSession();
$auth->logout();

header('Location: /phppgadmin/pages/login.php');
exit;
