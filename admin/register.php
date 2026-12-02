<?php
require_once '../includes/init.php';

if (current_user()) {
    redirect('dashboard.php');
}

$form = ['nama' => '', 'email' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $form = ['nama' => input('nama', 100), 'email' => mb_strtolower(input('email', 150))];
    $password = (string) ($_POST['password'] ?? '');

    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        redirect('login.php');
    }
    if (register_throttled()) {
        $errors[] = 'Terlalu banyak pengajuan dari jaringan ini. Coba lagi dalam satu jam.';
    }
    if ($form['nama'] === '') {
        $errors[] = 'Nama wajib diisi.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    } elseif (query_value('SELECT COUNT(*) FROM users WHERE email = ?', [$form['email']])) {
        $errors[] = 'Email sudah terdaftar.';
    }
    if (!is_strong_password($password)) {
        $errors[] = 'Password minimal 8 karakter dan mengandung huruf serta angka.';
    }
    if ($password !== (string) ($_POST['password_confirmation'] ?? '')) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }
    if (empty($_POST['agree'])) {
        $errors[] = 'Anda harus menyetujui syarat penggunaan.';
    }

    if (!$errors) {
        record_register_attempt();
        execute("INSERT INTO users (nama, email, password, role, created_at) VALUES (?, ?, ?, 'pending', ?)",
            [$form['nama'], $form['email'], password_hash($password, PASSWORD_DEFAULT), db_now()]);
        flash('success', 'Pengajuan akun terkirim. Anda bisa masuk setelah admin menyetujuinya.');
        redirect('login.php');
    }
}

$pageTitle = 'Ajukan Akun';
require '_auth_header.php';
?>
<body class="font-sans min-h-screen flex bg-white">
    <main class="w-full lg:w-1/2 flex items-center justify-center px-8 py-12">
        <div class="w-full max-w-sm">
            <p class="text-sm font-semibold text-brand mb-2">Desa Wisata Tegalwaton</p>
            <h1 class="font-serif text-3xl font-semibold text-gray-900 mb-1">Ajukan akun pengelola</h1>
            <p class="text-gray-600 mb-8">Akun aktif setelah disetujui oleh admin desa.</p>

            <?php if ($errors): ?>
                <div role="alert" class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded mb-5 text-sm"><?= implode('<br>', array_map('e', $errors)) ?></div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <?php foreach ([
                    ['nama', 'text', 'Nama lengkap', 'name', $form['nama']],
                    ['email', 'email', 'Email', 'email', $form['email']],
                    ['password', 'password', 'Password (minimal 8 karakter, huruf dan angka)', 'new-password', ''],
                    ['password_confirmation', 'password', 'Ulangi password', 'new-password', ''],
                ] as [$name, $type, $label, $autocomplete, $value]): ?>
                    <div>
                        <label for="<?= $name ?>" class="label"><?= $label ?></label>
                        <input id="<?= $name ?>" name="<?= $name ?>" type="<?= $type ?>" required autocomplete="<?= $autocomplete ?>" value="<?= e($value) ?>" class="inp">
                    </div>
                <?php endforeach; ?>
                <label class="flex items-start gap-2 cursor-pointer">
                    <input type="checkbox" name="agree" value="1" required class="w-4 h-4 mt-0.5 accent-brand-dark"> Saya akan menggunakan akun ini untuk mengelola konten Desa Wisata Tegalwaton dengan bertanggung jawab.
                </label>
                <button type="submit" class="btn btn-primary w-full">Ajukan akun</button>
            </form>

            <p class="text-sm text-gray-700 mt-8">Sudah punya akun? <a href="login.php" class="text-brand-dark font-semibold underline underline-offset-2">Masuk</a></p>
        </div>
    </main>
    <div class="hidden lg:block lg:w-1/2 bg-cover bg-center" style="background-image:url('<?= site_photo('foto_register') ?>')" role="img" aria-label="Arena pacuan kuda dari udara"></div>
</body>
</html>
