<?php

date_default_timezone_set('Asia/Jakarta');

define('IS_HTTPS', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') === '443');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', (string) (30 * 86400));
    session_set_cookie_params(['httponly' => true, 'secure' => IS_HTTPS, 'samesite' => 'Lax']);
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
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; "
     . "img-src 'self' data: https://img.youtube.com; media-src 'self'; frame-src https://www.youtube.com https://maps.google.com https://www.google.com; "
     . "base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
if (IS_HTTPS) {
    header('Strict-Transport-Security: max-age=15552000');
}
