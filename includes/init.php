<?php

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

define('ROOT_DIR', dirname(__DIR__));
define('IS_ADMIN_AREA', basename(dirname($_SERVER['SCRIPT_FILENAME'])) === 'admin');
define('BASE', IS_ADMIN_AREA ? '../' : '');

require_once ROOT_DIR . '/config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/components.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
