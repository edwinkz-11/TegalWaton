<?php

/**
 * Konfigurasi database.
 * Nilai dibaca dari config/.env (tidak ikut Git), lalu variabel lingkungan server,
 * lalu default XAMPP (root tanpa password).
 */
function env_value(string $key, string $default = ''): string
{
    static $file = null;
    if ($file === null) {
        $file = [];
        $path = __DIR__ . '/.env';
        if (is_readable($path)) {
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                if ($line[0] !== '#' && str_contains($line, '=')) {
                    [$name, $value] = explode('=', $line, 2);
                    $file[trim($name)] = trim($value, " \t\"'");
                }
            }
        }
    }
    $fromServer = getenv($key);
    return $file[$key] ?? ($fromServer !== false ? $fromServer : $default);
}

try {
    $pdo = new PDO(
        'mysql:host=' . env_value('DB_HOST', 'localhost') . ';dbname=' . env_value('DB_NAME', 'db_tegalwaton') . ';charset=utf8mb4',
        env_value('DB_USER', 'root'),
        env_value('DB_PASS', ''),
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL aktif, database/db_tegalwaton.sql sudah di-import, dan config/.env sudah benar.');
}
