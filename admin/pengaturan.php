<?php
require_once '../includes/init.php';
require_admin();

$fields = [
    'no_whatsapp'    => ['Nomor WhatsApp admin', 'phone', 'mis. 081234567890. Dipakai untuk tombol WhatsApp di website dan tautan "Lupa password".'],
    'email_desa'     => ['Email desa', 'email', 'Tampil di halaman Kontak.'],
    'alamat_desa'    => ['Alamat kantor desa', 'text', 'Tampil di footer, halaman Kontak, dan kartu peta.'],
    'maps_query'     => ['Lokasi peta (kata kunci Google Maps)', 'text', 'Teks yang dicari di peta, mis. "Pacuan Kuda Tegalwaton, Tengaran".'],
    'link_maps'      => ['Link Google Maps', 'url', 'Tujuan tombol "Buka di Google Maps".'],
    'link_facebook'  => ['Link Facebook', 'url', ''],
    'link_instagram' => ['Link Instagram', 'url', ''],
    'link_youtube'   => ['Link YouTube', 'url', ''],
];
$passwordError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (($_POST['action'] ?? '') === 'contact') {
        $invalid = [];
        foreach ($fields as $key => [$label, $type]) {
            $value = input($key, 255);
            $valid = $value === '' || match ($type) {
                'url'   => is_valid_url($value),
                'email' => (bool) filter_var($value, FILTER_VALIDATE_EMAIL),
                'phone' => is_valid_phone($value),
                default => true,
            };
            if ($valid) {
                save_setting($key, $value);
            } else {
                $invalid[] = $label;
            }
        }
        $invalid
            ? flash('error', 'Kolom berikut tidak disimpan karena formatnya salah: ' . implode(', ', $invalid) . '.')
            : flash('success', 'Pengaturan disimpan.');
        redirect('pengaturan.php');
    }

    if (($_POST['action'] ?? '') === 'password') {
        $hash = (string) query_value('SELECT password FROM users WHERE id = ?', [current_user()['id']]);
        $new = (string) ($_POST['password_baru'] ?? '');
        if (!password_verify((string) ($_POST['password_lama'] ?? ''), $hash)) {
            $passwordError = 'Password lama salah.';
        } elseif (!is_strong_password($new)) {
            $passwordError = 'Password baru minimal 8 karakter dan mengandung huruf serta angka.';
        } elseif ($new !== (string) ($_POST['password_konfirmasi'] ?? '')) {
            $passwordError = 'Konfirmasi password tidak cocok.';
        } elseif (password_verify($new, $hash)) {
            $passwordError = 'Password baru tidak boleh sama dengan password lama.';
        } else {
            execute('UPDATE users SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), current_user()['id']]);
            session_regenerate_id(true);
            unset($_SESSION['must_change_password']);
            flash('success', 'Password berhasil diganti.');
            redirect('pengaturan.php');
        }
    }
}

$usingDefaultPassword = password_verify(DEFAULT_ADMIN_PASSWORD, (string) query_value('SELECT password FROM users WHERE id = ?', [current_user()['id']]));

$pageTitle = 'Pengaturan';
$adminMenu = 'pengaturan';
require '_header.php';
?>

<?php if ($usingDefaultPassword): ?>
    <div role="alert" class="bg-gray-50 border border-gray-300 text-gray-900 px-4 py-3 rounded mb-6 text-sm font-medium max-w-6xl">Akun ini masih memakai password bawaan. Segera ganti password di bawah.</div>
<?php endif; ?>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-6 max-w-6xl">
    <form method="POST" class="card p-6 space-y-5">
        <?= csrf_field() ?><input type="hidden" name="action" value="contact">
        <div><h2 class="font-bold text-gray-900 text-base">Kontak, peta &amp; media sosial</h2><p class="hint">Tampil di website. Kosongkan untuk menyembunyikan.</p></div>
        <?php foreach ($fields as $key => [$label, $type, $hint]): ?>
            <div>
                <label class="label" for="<?= $key ?>"><?= $label ?></label>
                <input id="<?= $key ?>" name="<?= $key ?>" type="<?= $type === 'phone' ? 'tel' : ($type === 'text' ? 'text' : $type) ?>" maxlength="255" value="<?= e(setting($key)) ?>" class="inp">
                <?php if ($hint): ?><p class="hint"><?= $hint ?></p><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <div class="flex justify-end"><button class="btn btn-primary">Simpan</button></div>
    </form>

    <form method="POST" class="card p-6 space-y-4 self-start">
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <div><h2 class="font-bold text-gray-900 text-base">Ganti password</h2><p class="hint">Akun: <?= e(current_user()['email']) ?></p></div>
        <?php if ($passwordError): ?><div role="alert" class="bg-red-50 border border-red-200 text-red-700 px-4 py-2 rounded-xl"><?= e($passwordError) ?></div><?php endif; ?>
        <div><label class="label" for="password_lama">Password lama</label><input id="password_lama" type="password" name="password_lama" required class="inp" autocomplete="current-password"></div>
        <div><label class="label" for="password_baru">Password baru</label><input id="password_baru" type="password" name="password_baru" required minlength="8" class="inp" autocomplete="new-password"><p class="hint">Minimal 8 karakter, mengandung huruf dan angka.</p></div>
        <div><label class="label" for="password_konfirmasi">Ulangi password baru</label><input id="password_konfirmasi" type="password" name="password_konfirmasi" required minlength="8" class="inp" autocomplete="new-password"></div>
        <div class="flex justify-end"><button class="btn bg-gray-900 text-white hover:bg-black">Ganti password</button></div>
    </form>
</div>

<?php require '_footer.php'; ?>
