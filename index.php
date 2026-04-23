<?php
/**
 * PgsqlMyAdmin - Entry Point
 * Redirects to login or dashboard based on session state.
 */

define('APP_ROOT', __DIR__);
require_once APP_ROOT . '/config/app.php';
require_once APP_ROOT . '/classes/Auth.php';
require_once APP_ROOT . '/includes/functions.php';

$auth = new Auth();
$auth->startSession();

if ($auth->isLoggedIn() && $auth->checkSessionTimeout()) {
    header('Location: /phppgadmin/pages/dashboard.php');
} else {
    header('Location: /phppgadmin/pages/login.php');
}
exit;
