<?php
/**
 * Application configuration.
 *
 * Database credentials can be overridden with environment variables
 * (DB_HOST, DB_NAME, DB_USER, DB_PASS) which is handy for deployment.
 */

define('APP_NAME', 'Tailor Management System');
define('CURRENCY', 'Rs');

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DB_NAME') ?: 'tailor_db');
define('DB_USER', getenv('DB_USER') ?: 'tailor_user');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'tailor_pass');
define('DB_CHARSET', 'utf8mb4');

// Base URL path (folder the app is served from). Empty for document root.
define('BASE_URL', getenv('BASE_URL') ?: '');

date_default_timezone_set('UTC');
