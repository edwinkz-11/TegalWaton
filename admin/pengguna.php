<?php
require_once '../includes/init.php';
require_admin();

$me = (int) current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $target = $action === 'create' ? null : query_row('SELECT * FROM users WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);

    if ($action !== 'create' && !$target) {
        flash('error', 'Akun tidak ditemukan.');
        redirect('pengguna.php');
    }
    if ($target && (int) $target['id'] === $me && in_array($action, ['approve', 'revoke', 'delete'], true)) {
        flash('error', 'Anda tidak dapat mengubah status atau menghapus akun sendiri.');
        redirect('pengguna.php');
    }

    switch ($action) {
        case 'create':
            $name = input('nama', 100);
            $email = mb_strtolower(input('email', 150));
            $password = (string) ($_POST['password'] ?? '');
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                flash('error', 'Isi nama dan email yang valid.');
            } elseif (query_value('SELECT COUNT(*) FROM users WHERE email = ?', [$email])) {
                flash('error', 'Email sudah terdaftar.');
            } elseif (!is_strong_password($password)) {
                flash('error', 'Password minimal 8 karakter dan mengandung huruf serta angka.');
            } else {
                execute("INSERT INTO users (nama, email, password, role, created_at) VALUES (?, ?, ?, 'admin', ?)", [$name, $email, password_hash($password, PASSWORD_DEFAULT), db_now()]);
                flash('success', 'Akun admin ' . $name . ' dibuat. Berikan password awal secara langsung, lalu minta ia menggantinya.');
            }
            break;
        case 'approve':
            execute("UPDATE users SET role = 'admin' WHERE id = ?", [$target['id']]);
            flash('success', $target['nama'] . ' sekarang dapat masuk ke panel admin.');
            break;
        case 'revoke':
            if ((int) query_value("SELECT COUNT(*) FROM users WHERE role = 'admin'") <= 1) {
                flash('error', 'Minimal harus ada satu admin aktif.');
                break;
            }
            execute("UPDATE users SET role = 'pending' WHERE id = ?", [$target['id']]);
            flash('success', 'Akses admin ' . $target['nama'] . ' dicabut. Ia akan keluar otomatis pada aksi berikutnya.');
            break;
        case 'reset-password':
            $password = (string) ($_POST['password'] ?? '');
            if (!is_strong_password($password)) {
                flash('error', 'Password baru minimal 8 karakter dan mengandung huruf serta angka.');
                break;
            }
            execute('UPDATE users SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $target['id']]);
            flash('success', 'Password ' . $target['nama'] . ' diganti.');
            break;
        case 'delete':
            execute('DELETE FROM users WHERE id = ?', [$target['id']]);
            flash('success', 'Akun ' . $target['nama'] . ' dihapus.');
            break;
    }
    redirect('pengguna.php');
}

$accounts = query_all("SELECT id, nama, email, role, created_at FROM users ORDER BY CASE WHEN role = 'pending' THEN 0 ELSE 1 END, nama");

$pageTitle = 'Pengguna';
$adminMenu = 'pengguna';
require '_header.php';
?>

<div class="grid grid-cols-1 xl:grid-cols-[1.6fr_1fr] gap-6 max-w-6xl">
    <section class="card overflow-hidden self-start">
        <div class="p-6 pb-3">
            <h2 class="font-bold text-gray-900 text-base">Daftar akun</h2>
            <p class="hint"><b>Admin</b> dapat membuka panel ini. <b>Menunggu</b> adalah pengajuan dari halaman "Ajukan Akun" yang belum disetujui.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-50"><tr><th class="th px-6 py-2.5">Nama</th><th class="th px-3 py-2.5">Status</th><th class="th px-3 py-2.5">Terdaftar</th><th class="th px-6 py-2.5 text-right">Aksi</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($accounts as $account): $isMe = (int) $account['id'] === $me; ?>
                        <tr class="align-top">
                            <td class="px-6 py-3"><p class="font-semibold"><?= e($account['nama']) ?><?= $isMe ? ' <span class="text-xs text-gray-400">(Anda)</span>' : '' ?></p><p class="text-xs text-gray-500"><?= e($account['email']) ?></p></td>
                            <td class="px-3 py-3"><span class="text-[11px] font-bold px-2.5 py-1 rounded-full <?= $account['role'] === 'admin' ? 'bg-brand-light text-brand-deep' : 'bg-amber-100 text-amber-800' ?>"><?= $account['role'] === 'admin' ? 'Admin' : 'Menunggu' ?></span></td>
                            <td class="px-3 py-3 text-gray-600 whitespace-nowrap"><?= format_date($account['created_at']) ?></td>
                            <td class="px-6 py-3">
                                <div class="flex flex-wrap justify-end gap-3 text-xs font-semibold">
                                    <?php if (!$isMe): ?>
                                        <?php if ($account['role'] === 'pending'): ?>
                                            <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?= $account['id'] ?>"><button class="text-brand-dark hover:underline">Setujui</button></form>
                                        <?php else: ?>
                                            <form method="POST" data-confirm="Cabut akses admin <?= e($account['nama']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="revoke"><input type="hidden" name="id" value="<?= $account['id'] ?>"><button class="text-gray-600 hover:underline">Cabut akses</button></form>
                                        <?php endif; ?>
                                        <form method="POST" data-confirm="Hapus akun <?= e($account['nama']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $account['id'] ?>"><button class="text-red-600 hover:underline"><?= $account['role'] === 'pending' ? 'Tolak' : 'Hapus' ?></button></form>
                                    <?php endif; ?>
                                </div>
                                <?php if (!$isMe && $account['role'] === 'admin'): ?>
                                    <details class="mt-2 text-right">
                                        <summary class="text-xs text-gray-500 cursor-pointer">Reset password</summary>
                                        <form method="POST" class="flex gap-1.5 mt-2 justify-end">
                                            <?= csrf_field() ?><input type="hidden" name="action" value="reset-password"><input type="hidden" name="id" value="<?= $account['id'] ?>">
                                            <input type="password" name="password" required minlength="8" placeholder="Password baru" class="inp !py-1.5 !w-40 text-xs" autocomplete="new-password" aria-label="Password baru">
                                            <button class="btn btn-ghost btn-sm">Simpan</button>
                                        </form>
                                    </details>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <form method="POST" class="card p-6 space-y-4 self-start">
        <?= csrf_field() ?><input type="hidden" name="action" value="create">
        <h2 class="font-bold text-gray-900 text-base">Tambah admin</h2>
        <div><label class="label" for="nama">Nama lengkap</label><input id="nama" name="nama" required maxlength="100" class="inp"></div>
        <div><label class="label" for="email">Email</label><input id="email" name="email" type="email" required maxlength="150" class="inp"></div>
        <div><label class="label" for="password">Password awal</label><input id="password" name="password" type="password" required minlength="8" class="inp" autocomplete="new-password"><p class="hint">Minimal 8 karakter, mengandung huruf dan angka.</p></div>
        <button class="btn btn-primary w-full">Buat akun admin</button>
        <p class="hint">Untuk mengganti password akun sendiri, buka <a href="pengaturan.php" class="text-brand-dark font-semibold">Pengaturan</a>.</p>
    </form>
</div>

<?php require '_footer.php'; ?>
