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
        execute("INSERT INTO users (nama, email, password, role, created_at) VALUES (?, ?, ?, 'pending', ?)",
            [$form['nama'], $form['email'], password_hash($password, PASSWORD_DEFAULT), db_now()]);
        flash('success', 'Pengajuan akun terkirim. Anda bisa masuk setelah admin menyetujuinya.');
        redirect('login.php');
    }
}

$pageTitle = 'Ajukan Akun';
require '_auth_header.php';
?>
<body class="font-sans min-h-screen flex bg-[#0a7460]">
    <main class="w-full lg:w-1/2 flex items-center justify-center px-8 py-12 text-white">
        <div class="w-full max-w-sm">
            <h1 class="text-4xl font-extrabold mb-2">Ajukan Akun Pengelola</h1>
            <p class="text-white/80 text-sm mb-8">Akun aktif setelah disetujui oleh admin desa.</p>

            <?php if ($errors): ?>
                <div role="alert" class="bg-white/95 text-red-700 px-4 py-3 rounded-lg mb-5 text-sm"><?= implode('<br>', array_map('e', $errors)) ?></div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <?php foreach ([
                    ['nama', 'text', 'Nama lengkap', 'name', $form['nama']],
                    ['email', 'email', 'Email', 'email', $form['email']],
                    ['password', 'password', 'Password (min. 8, huruf & angka)', 'new-password', ''],
                    ['password_confirmation', 'password', 'Ulangi password', 'new-password', ''],
                ] as [$name, $type, $label, $autocomplete, $value]): ?>
                    <div>
                        <label for="<?= $name ?>" class="sr-only"><?= $label ?></label>
                        <input id="<?= $name ?>" name="<?= $name ?>" type="<?= $type ?>" required placeholder="<?= $label ?>" autocomplete="<?= $autocomplete ?>" value="<?= e($value) ?>"
                               class="w-full px-5 py-2.5 rounded-full bg-transparent border border-white/90 placeholder-white/85 focus:bg-white/10 outline-none">
                    </div>
                <?php endforeach; ?>
                <label class="flex items-start gap-2 text-sm cursor-pointer">
                    <input type="checkbox" name="agree" value="1" required class="w-4 h-4 mt-0.5 accent-white"> Saya akan menggunakan akun ini untuk mengelola konten Desa Wisata Tegalwaton dengan bertanggung jawab.
                </label>
                <button type="submit" class="w-full bg-[#06523f] font-bold text-sm tracking-wider py-2.5 rounded-full hover:bg-brand-deep transition">AJUKAN AKUN</button>
            </form>

            <p class="text-center text-sm mt-8">Sudah punya akun? <a href="login.php" class="font-semibold hover:underline">Masuk</a></p>
        </div>
    </main>
    <div class="hidden lg:block lg:w-1/2 bg-cover bg-center" style="background-image:url('<?= site_photo('foto_register') ?>')" role="img" aria-label="Arena pacuan kuda dari udara"></div>
</body>
</html>
