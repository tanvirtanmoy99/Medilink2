<?php
/**
 * Central configuration. Copy values here from environment in a real deployment;
 * kept as plain constants for a self-contained student/demo project.
 */

define('DB_HOST', getenv('MEDILINK_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('MEDILINK_DB_NAME') ?: 'medilink');
define('DB_USER', getenv('MEDILINK_DB_USER') ?: 'root');
define('DB_PASS', getenv('MEDILINK_DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'MediLink');
define('APP_URL', getenv('MEDILINK_APP_URL') ?: 'http://localhost:8000');

// Root filesystem path of the project (…/MediLink)
define('BASE_PATH', dirname(__DIR__));
