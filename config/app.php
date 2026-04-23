<?php
/**
 * PgsqlMyAdmin - Application Configuration
 */

// Application Info
define('APP_NAME', 'PgsqlMyAdmin');
define('APP_VERSION', '1.2.0');
if (!defined('APP_ROOT')) define('APP_ROOT', dirname(__DIR__));

// Session Configuration
define('SESSION_TIMEOUT', 1800);       // 30 minutes in seconds
define('SESSION_NAME', 'PGSQLADMIN_SESSID');
define('SESSION_SECURE', false);       // Set true if using HTTPS
define('SESSION_HTTPONLY', true);

// Display Settings
define('ROWS_PER_PAGE', 25);
define('MAX_TEXT_LENGTH', 200);        // Truncate text columns in browse view

// Security Headers
define('ENABLE_SECURITY_HEADERS', true);

// Debug mode (disable in production)
define('DEBUG_MODE', false);

// Timezone
date_default_timezone_set('UTC');

// Error reporting
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
