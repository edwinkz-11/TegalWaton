<?php
require_once '../includes/init.php';

if (current_user()) {
    redirect('dashboard.php');
}

$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = mb_strtolower(input('email', 150));
    $password = (string) ($_POST['password'] ?? '');

    if (login_locked()) {
        $error = 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . LOGIN_LOCK_MINUTES . ' menit.';
    } else {
        $account = query_row('SELECT * FROM users WHERE email = ?', [$email]);
        // Hash tiruan menjaga waktu respons tetap sama untuk email yang tidak terdaftar.
        $dummyHash = '$2y$10$jpXZNwISO7ZFA84DcCnOfOni7.OKLQOQ6OE/m7OOBPNHJuyyBf4s.';
        $passwordOk = password_verify($password, $account['password'] ?? $dummyHash);
        if (!$account || !$passwordOk) {
            record_login_failure($email);
            $error = 'Email atau password salah.';
        } elseif ($account['role'] !== 'admin') {
            $error = 'Akun Anda belum disetujui admin. Hubungi pengelola desa wisata.';
        } else {
            clear_login_failures();
            if (password_needs_rehash($account['password'], PASSWORD_DEFAULT)) {
                execute('UPDATE users SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $account['id']]);
            }
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => $account['id'], 'nama' => $account['nama'], 'email' => $account['email'], 'role' => $account['role']];
            $_SESSION['last_activity'] = time();
            $_SESSION['remember'] = !empty($_POST['remember']);
            $_SESSION['must_change_password'] = hash_equals(DEFAULT_ADMIN_PASSWORD, $password);
            if ($_SESSION['remember']) {
                $params = session_get_cookie_params();
                setcookie(session_name(), session_id(), ['expires' => time() + SESSION_REMEMBER_LIMIT, 'path' => $params['path'], 'httponly' => true, 'secure' => IS_HTTPS, 'samesite' => 'Lax']);
            }
            redirect('dashboard.php');
        }
    }
}

$resetLink = wa_link('Halo admin, saya lupa password akun panel Desa Wisata Tegalwaton.');
$pageTitle = 'Masuk';
require '_auth_header.php';
?>
<body class="font-sans min-h-screen flex bg-white">
    <main class="w-full lg:w-[48%] flex items-center justify-center px-8 py-12">
        <div class="w-full max-w-sm">
            <p class="text-sm font-semibold text-brand mb-2">Desa Wisata Tegalwaton</p>
            <h1 class="font-serif text-3xl font-semibold text-gray-900 mb-1">Masuk panel admin</h1>
            <p class="text-gray-600 mb-8">Gunakan akun pengelola yang sudah disetujui.</p>

            <?= flash_html() ?>
            <?php if ($error): ?>
                <div role="alert" class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded mb-6 text-sm"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">
                <?= csrf_field() ?>
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" required autofocus autocomplete="username" value="<?= e($email) ?>" class="inp">
                </div>
                <div>
                    <div class="flex justify-between items-center mb-1.5">
                        <label for="password" class="font-semibold">Password</label>
                        <?php if ($resetLink): ?>
                            <a href="<?= e($resetLink) ?>" target="_blank" rel="noopener" class="text-xs font-semibold text-brand-dark underline underline-offset-2">Lupa password</a>
                        <?php else: ?>
                            <span class="text-xs text-gray-500">Lupa password? Hubungi admin desa.</span>
                        <?php endif; ?>
                    </div>
                    <input id="password" name="password" type="password" required autocomplete="current-password" class="inp">
                </div>
                <label class="flex items-center gap-2 text-gray-800 cursor-pointer">
                    <input type="checkbox" name="remember" value="1" class="w-4 h-4 accent-brand-dark"> Ingat saya selama 30 hari
                </label>
                <button type="submit" class="btn btn-primary w-full">Masuk</button>
            </form>

            <p class="text-sm text-gray-700 mt-8">Pengelola baru? <a href="register.php" class="text-brand-dark font-semibold underline underline-offset-2">Ajukan akun</a></p>
            <p class="text-sm mt-3"><a href="../index.php" class="text-gray-600 underline underline-offset-2">Kembali ke website</a></p>
        </div>
    </main>
    <div class="hidden lg:block lg:w-[52%] bg-cover bg-center" style="background-image:url('<?= site_photo('foto_login') ?>')" role="img" aria-label="Pacuan kuda Tegalwaton"></div>
</body>
</html>
