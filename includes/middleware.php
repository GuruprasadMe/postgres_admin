<?php
/**
 * Middleware: Authentication, session timeout, CSRF, security headers.
 * Include this at the top of every protected page.
 */

require_once APP_ROOT . '/config/app.php';
require_once APP_ROOT . '/classes/Auth.php';
require_once APP_ROOT . '/classes/PgConnection.php';
require_once APP_ROOT . '/includes/functions.php';

// Security Headers
if (ENABLE_SECURITY_HEADERS) {
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; img-src 'self' data:;");
}

// Initialize Auth
$auth = new Auth();
$auth->startSession();

// Check authentication (skip for login page)
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$publicPages = ['login.php'];

if (!in_array($currentPage, $publicPages)) {
    $auth->requireAuth();
}

// CSRF validation on POST requests
if (isPost() && !in_array($currentPage, ['login.php'])) {
    if (!validateCsrf()) {
        http_response_code(403);
        die('Invalid CSRF token. Please refresh and try again.');
    }
}
