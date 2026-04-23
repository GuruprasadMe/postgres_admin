<?php
// Server management is no longer needed in direct-auth mode.
// Users log in with PostgreSQL credentials directly.
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/config/app.php';
require_once APP_ROOT . '/classes/Auth.php';
require_once APP_ROOT . '/includes/functions.php';

$auth = new Auth();
$auth->startSession();

redirect('/phppgadmin/pages/dashboard.php');
