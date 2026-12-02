<?php

const SESSION_IDLE_LIMIT = 7200;
const SESSION_REMEMBER_LIMIT = 2592000;
const DEFAULT_ADMIN_PASSWORD = 'admin123';
const REGISTER_MAX_PER_HOUR = 5;
const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCK_MINUTES = 15;
const CONTACT_COOLDOWN   = 30;

const KATEGORI_WISATA = ['alam', 'budaya', 'olahraga', 'kuliner', 'edukasi'];
const SUBJEK_PESAN    = ['wisata', 'tiket', 'rombongan', 'lainnya'];
const KATEGORI_EVENT  = ['sports', 'cultural'];
const STATUS_EVENT    = ['active' => 'Aktif', 'draft' => 'Draf'];
const STATUS_TIKET    = ['open' => 'Dibuka', 'soon' => 'Segera', 'sold' => 'Habis'];

const FOTO_SLOTS = [
    'foto_logo'     => ['Logo desa (navbar)',             'assets/images/logo-desa.png'],
    'foto_hero'     => ['Background Home',                'assets/images/tikungan-lintasan.jpg'],
    'foto_gunung'   => ['Foto Visi & Misi (Tentang)',     'assets/images/latihan-kuda-gunung.jpg'],
    'foto_peta'     => ['Peta letak geografis (Tentang)', 'assets/images/peta-tegalwaton.jpg'],
    'foto_event'    => ['Foto samping halaman Event',     'assets/images/parade-kuda-tribun.jpg'],
    'foto_kontak'   => ['Background halaman Kontak',      'assets/images/tribun-vip-bendera.jpg'],
    'foto_login'    => ['Foto halaman Login',             'assets/images/pacuan-start-gate.jpg'],
    'foto_register' => ['Foto halaman Register',          'assets/images/arena-udara.jpg'],
];

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function asset(string $path): string
{
    if (preg_match('~^(https?:|data:)~', $path)) {
        return $path;
    }
    return BASE . str_replace(' ', '%20', ltrim($path, '/'));
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function db_now(): string
{
    return date('Y-m-d H:i:s');
}

function query_value(string $sql, array $params = [])
{
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

function query_all(string $sql, array $params = []): array
{
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function query_row(string $sql, array $params = []): ?array
{
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch() ?: null;
}

function execute(string $sql, array $params = []): int
{
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_verify(): void
{
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('error', 'Data yang dikirim terlalu besar. Kecilkan ukuran file lalu coba lagi.');
        redirect($_SERVER['REQUEST_URI']);
    }
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_html(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    ['type' => $type, 'message' => $message] = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $class = $type === 'error' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-800';
    return '<div role="alert" class="border ' . $class . ' px-4 py-3 rounded-xl mb-6 text-sm font-medium">' . e($message) . '</div>';
}

function input(string $key, int $maxLength = 255): string
{
    return mb_substr(trim((string) ($_POST[$key] ?? '')), 0, $maxLength);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_admin(): void
{
    $user = current_user();
    if (!$user) {
        redirect('login.php');
    }
    $idleLimit = empty($_SESSION['remember']) ? SESSION_IDLE_LIMIT : SESSION_REMEMBER_LIMIT;
    if (time() - ($_SESSION['last_activity'] ?? time()) > $idleLimit) {
        unset($_SESSION['user']);
        flash('error', 'Sesi berakhir karena tidak ada aktivitas. Silakan login kembali.');
        redirect('login.php');
    }
    $fresh = query_row('SELECT id, nama, email, role FROM users WHERE id = ?', [$user['id']]);
    if (!$fresh || $fresh['role'] !== 'admin') {
        unset($_SESSION['user']);
        flash('error', 'Akun Anda tidak lagi memiliki akses admin.');
        redirect('login.php');
    }
    $_SESSION['user'] = $fresh;
    $_SESSION['last_activity'] = time();

    // Akun yang masih memakai password bawaan hanya boleh membuka halaman Pengaturan dan keluar.
    $current = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (!empty($_SESSION['must_change_password']) && !in_array($current, ['pengaturan.php', 'logout.php'], true)) {
        flash('error', 'Ganti password bawaan terlebih dahulu sebelum memakai panel admin.');
        redirect('pengaturan.php');
    }
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function login_locked(): bool
{
    $since = date('Y-m-d H:i:s', time() - LOGIN_LOCK_MINUTES * 60);
    return (int) query_value('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at >= ?', [client_ip(), $since]) >= LOGIN_MAX_ATTEMPTS;
}

function record_login_failure(string $email): void
{
    execute('INSERT INTO login_attempts (ip, email, created_at) VALUES (?, ?, ?)', [client_ip(), mb_substr($email, 0, 150), db_now()]);
    execute('DELETE FROM login_attempts WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
}

function register_throttled(): bool
{
    $since = date('Y-m-d H:i:s', time() - 3600);
    return (int) query_value("SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND email = 'register' AND created_at >= ?", [client_ip(), $since]) >= REGISTER_MAX_PER_HOUR;
}

function record_register_attempt(): void
{
    execute("INSERT INTO login_attempts (ip, email, created_at) VALUES (?, 'register', ?)", [client_ip(), db_now()]);
}

function like_pattern(string $term): string
{
    return '%' . addcslashes($term, '%_\\') . '%';
}

function clear_login_failures(): void
{
    execute('DELETE FROM login_attempts WHERE ip = ?', [client_ip()]);
}

function setting(string $key, string $default = ''): string
{
    global $pdo;
    static $cache = null;
    if ($cache === null) {
        $cache = $pdo->query('SELECT kunci, nilai FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $cache[$key] ?? $default;
}

function save_setting(string $key, string $value): void
{
    if (query_value('SELECT COUNT(*) FROM settings WHERE kunci = ?', [$key])) {
        execute('UPDATE settings SET nilai = ? WHERE kunci = ?', [$value, $key]);
    } else {
        execute('INSERT INTO settings (kunci, nilai) VALUES (?, ?)', [$key, $value]);
    }
}

function count_visitor(): void
{
    if (!empty($_SESSION['visited']) || preg_match('/bot|crawl|spider|slurp|preview|monitor|curl|wget/i', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''))) {
        return;
    }
    $_SESSION['visited'] = true;
    if (!execute("UPDATE settings SET nilai = CAST(nilai AS UNSIGNED) + 1 WHERE kunci = 'total_visitor'")) {
        save_setting('total_visitor', '1');
    }
}

function short_number(int $n): string
{
    if ($n >= 1000000) {
        return rtrim(rtrim(number_format($n / 1000000, 1), '0'), '.') . 'M';
    }
    if ($n >= 1000) {
        return rtrim(rtrim(number_format($n / 1000, 1), '0'), '.') . 'k';
    }
    return (string) $n;
}

function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    return match (true) {
        $diff < 60     => 'baru saja',
        $diff < 3600   => floor($diff / 60) . ' mnt lalu',
        $diff < 86400  => floor($diff / 3600) . ' jam lalu',
        $diff < 604800 => floor($diff / 86400) . ' hari lalu',
        default        => format_date($datetime),
    };
}

function is_valid_url(string $url): bool
{
    return (bool) preg_match('~^https?://[^\s<>"]+$~i', $url) && filter_var($url, FILTER_VALIDATE_URL);
}

function is_strong_password(string $password): bool
{
    return strlen($password) >= 8 && preg_match('/[A-Za-z]/', $password) && preg_match('/\d/', $password);
}

function is_valid_phone(string $value): bool
{
    return (bool) preg_match('/^\+?[0-9][0-9\s-]{8,15}$/', $value);
}

function whatsapp_number(string $value): string
{
    $digits = preg_replace('/\D/', '', $value);
    return str_starts_with($digits, '0') ? '62' . substr($digits, 1) : $digits;
}

function wa_link(string $message = ''): string
{
    $number = whatsapp_number(setting('no_whatsapp'));
    if ($number === '') {
        return '';
    }
    return 'https://wa.me/' . $number . ($message !== '' ? '?text=' . rawurlencode($message) : '');
}

function youtube_id(?string $url): ?string
{
    if ($url && preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([\w-]{11})~', $url, $match)) {
        return $match[1];
    }
    return null;
}

function maps_embed_url(string $query): string
{
    return 'https://maps.google.com/maps?q=' . rawurlencode($query) . '&z=15&output=embed';
}

function slugify(string $text): string
{
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $text), '-'));
    return $slug !== '' ? $slug : 'wisata';
}

function unique_slug(string $name, int $ignoreId = 0): string
{
    $base = slugify($name);
    $slug = $base;
    for ($n = 2; query_value('SELECT COUNT(*) FROM wisata WHERE slug = ? AND id <> ?', [$slug, $ignoreId]); $n++) {
        $slug = $base . '-' . $n;
    }
    return $slug;
}

function csv_cell($value): string
{
    $value = (string) $value;
    return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
}

function send_csv(string $filename, array $header, iterable $rows): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $header, ';');
    foreach ($rows as $row) {
        fputcsv($out, array_map('csv_cell', $row), ';');
    }
    fclose($out);
    exit;
}

function upload_file(string $field, bool $allowVideo = false): string
{
    if (empty($_FILES[$field]) || is_array($_FILES[$field]['error'])) {
        return '';
    }
    return store_upload($_FILES[$field], $allowVideo);
}

function upload_files(string $field, bool $allowVideo = false): array
{
    if (empty($_FILES[$field]['name']) || !is_array($_FILES[$field]['name'])) {
        return [];
    }
    $stored = [];
    try {
        foreach (array_keys($_FILES[$field]['name']) as $i) {
            $file = [];
            foreach (['name', 'type', 'tmp_name', 'error', 'size'] as $key) {
                $file[$key] = $_FILES[$field][$key][$i];
            }
            if ($file['error'] !== UPLOAD_ERR_NO_FILE) {
                $stored[] = store_upload($file, $allowVideo);
            }
        }
    } catch (RuntimeException $e) {
        array_walk($stored, 'delete_upload');
        throw $e;
    }
    return $stored;
}

function store_upload(array $file, bool $allowVideo = false): string
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        throw new RuntimeException('Ukuran file "' . $file['name'] . '" melebihi batas server.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Upload "' . $file['name'] . '" gagal. Coba lagi.');
    }

    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if ($allowVideo) {
        $types += ['video/mp4' => 'mp4', 'video/webm' => 'webm'];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($types[$mime])) {
        throw new RuntimeException('Format "' . $file['name'] . '" tidak didukung. Gunakan JPG, PNG, WEBP' . ($allowVideo ? ', atau MP4' : '') . '.');
    }
    $isVideo = str_starts_with($mime, 'video/');
    $limitMb = $isVideo ? 50 : 5;
    if ($file['size'] > $limitMb * 1024 * 1024) {
        throw new RuntimeException('Ukuran "' . $file['name'] . '" maksimal ' . $limitMb . ' MB.');
    }
    if (!$isVideo && !@getimagesize($file['tmp_name'])) {
        throw new RuntimeException('File "' . $file['name'] . '" bukan gambar yang valid.');
    }

    $dir = ROOT_DIR . '/assets/uploads';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('Folder upload tidak dapat dibuat.');
    }
    $name = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('File gagal disimpan. Periksa izin folder assets/uploads.');
    }
    return 'assets/uploads/' . $name;
}

function is_video_file(string $path): bool
{
    return (bool) preg_match('/\.(mp4|webm)$/i', $path);
}

function delete_upload(?string $path): void
{
    if ($path && str_starts_with($path, 'assets/uploads/') && !str_contains($path, '..') && is_file(ROOT_DIR . '/' . $path)) {
        unlink(ROOT_DIR . '/' . $path);
    }
}

function placeholder(string $text, ?string $subtitle = null, bool $raise = false): string
{
    $subtitle ??= t('common.no_photo');
    $offset = $raise ? -140 : 0;
    $title = htmlspecialchars(mb_strimwidth($text, 0, 32, '…'), ENT_XML1);
    $sub = htmlspecialchars($subtitle, ENT_XML1);
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 520" preserveAspectRatio="xMidYMid slice">'
         . '<rect width="800" height="520" fill="#e6f3f0"/>'
         . '<rect x="16" y="16" width="768" height="488" rx="18" fill="none" stroke="#9fd3c6" stroke-width="3" stroke-dasharray="14 10"/>'
         . '<g transform="translate(352 ' . (150 + $offset) . ')" fill="none" stroke="#2a947d" stroke-width="7" stroke-linejoin="round" stroke-linecap="round">'
         . '<rect width="96" height="76" rx="10"/><circle cx="30" cy="26" r="9"/><path d="M6 68l28-28 18 18 14-14 24 24"/></g>'
         . '<text x="400" y="' . (290 + $offset) . '" font-family="Arial,sans-serif" font-size="34" font-weight="700" fill="#05473a" text-anchor="middle">' . $title . '</text>'
         . '<text x="400" y="' . (330 + $offset) . '" font-family="Arial,sans-serif" font-size="20" fill="#4b7d72" text-anchor="middle">' . $sub . '</text></svg>';
    return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
}

function media_url(?string $path, string $label = 'Tegalwaton'): string
{
    if ($path && (preg_match('~^https?://~', $path) || is_file(ROOT_DIR . '/' . $path))) {
        return asset($path);
    }
    return placeholder($label);
}

function video_poster(?string $file, string $label = 'Video'): string
{
    $poster = $file ? preg_replace('/\.(mp4|webm)$/i', '.jpg', $file) : '';
    if ($poster && $poster !== $file && is_file(ROOT_DIR . '/' . $poster)) {
        return asset($poster);
    }
    return placeholder($label ?: 'Video', t('common.play_video'));
}

function image_size(?string $path, array $fallback = [4, 3]): array
{
    static $cache = [];
    if (!$path || preg_match('~^(https?:|data:)~', $path)) {
        return $fallback;
    }
    if (!isset($cache[$path])) {
        $info = is_file(ROOT_DIR . '/' . $path) ? @getimagesize(ROOT_DIR . '/' . $path) : false;
        $cache[$path] = $info ? [$info[0], $info[1]] : $fallback;
    }
    return $cache[$path];
}

function site_photo_path(string $key): string
{
    foreach ([setting($key), FOTO_SLOTS[$key][1] ?? ''] as $path) {
        if ($path && is_file(ROOT_DIR . '/' . $path)) {
            return $path;
        }
    }
    return '';
}

function site_photo(string $key, bool $raisePlaceholder = false): string
{
    $path = site_photo_path($key);
    return $path ? asset($path) : placeholder(FOTO_SLOTS[$key][0] ?? 'Foto', null, $raisePlaceholder);
}

function mission_items(string $raw): array
{
    $items = [];
    foreach (preg_split('/\R/', $raw) as $line) {
        if (trim($line) === '') {
            continue;
        }
        $parts = array_map('trim', explode('|', $line, 2));
        $items[] = count($parts) === 2 ? $parts : ['', $parts[0]];
    }
    return $items;
}

function paginate(int $total, int $perPage, int $requested): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($pages, max(1, $requested));
    return [$page, $pages, ($page - 1) * $perPage];
}

function missions_from_input(string $prefix): string
{
    $lines = [];
    foreach ((array) ($_POST[$prefix . '_bidang'] ?? []) as $i => $field) {
        $field = mb_substr(trim(str_replace(['|', "\r", "\n"], ['/', ' ', ' '], (string) $field)), 0, 60);
        $text = mb_substr(trim(str_replace(["\r", "\n"], ' ', (string) ($_POST[$prefix . '_isi'][$i] ?? ''))), 0, 500);
        if ($text !== '') {
            $lines[] = $field . '|' . $text;
        }
    }
    return implode("\n", $lines);
}
