<?php
require_once '../includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $slot = (string) ($_POST['slot'] ?? '');
    if (!isset(FOTO_SLOTS[$slot])) {
        flash('error', 'Slot foto tidak dikenal.');
        redirect('foto-website.php');
    }
    $label = FOTO_SLOTS[$slot][0];

    if (($_POST['action'] ?? '') === 'upload') {
        try {
            $path = upload_file('foto');
            if ($path === '') {
                throw new RuntimeException('Pilih foto terlebih dahulu.');
            }
            delete_upload(setting($slot));
            save_setting($slot, $path);
            flash('success', 'Foto "' . $label . '" diperbarui.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
    } elseif (($_POST['action'] ?? '') === 'reset') {
        delete_upload(setting($slot));
        save_setting($slot, '');
        flash('success', 'Foto "' . $label . '" dikembalikan ke foto bawaan.');
    }
    redirect('foto-website.php#' . $slot);
}

$pageTitle = 'Foto Website';
$adminMenu = 'foto';
$pageActions = '<a href="../index.php" target="_blank" class="btn btn-ghost">Lihat website ↗</a>';
require '_header.php';
?>

<p class="text-gray-600 mb-6 max-w-3xl">Ganti foto yang tampil di halaman website. Foto destinasi diatur di <a href="wisata.php" class="text-brand-dark font-semibold">Destinasi Wisata</a>, foto kegiatan di <a href="galeri.php" class="text-brand-dark font-semibold">Galeri</a>. Slot tanpa foto tampil sebagai kotak "Belum ada foto".</p>

<div class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-4 gap-5">
    <?php foreach (FOTO_SLOTS as $slot => [$label]):
        $uploaded = setting($slot) !== '' && is_file(ROOT_DIR . '/' . setting($slot));
        $hasPhoto = site_photo_path($slot) !== ''; ?>
        <article id="<?= $slot ?>" class="card overflow-hidden flex flex-col scroll-mt-24">
            <div class="relative h-44 bg-gray-100">
                <img src="<?= site_photo($slot) ?>" alt="<?= e($label) ?>" data-zoom data-caption="<?= e($label) ?>" class="w-full h-full <?= $slot === 'foto_logo' ? 'object-contain p-6 bg-brand' : 'object-cover' ?>">
                <span class="absolute top-3 left-3 text-[10px] font-bold px-2 py-0.5 rounded-full <?= $uploaded ? 'bg-emerald-500 text-white' : ($hasPhoto ? 'bg-white/90 text-gray-700' : 'bg-amber-400 text-amber-950') ?>">
                    <?= $uploaded ? 'Foto upload' : ($hasPhoto ? 'Foto bawaan' : 'Kosong') ?>
                </span>
            </div>
            <div class="p-5 flex-1 flex flex-col gap-3">
                <h2 class="font-bold text-gray-900"><?= e($label) ?></h2>
                <form method="POST" enctype="multipart/form-data" class="space-y-2">
                    <?= csrf_field() ?><input type="hidden" name="action" value="upload"><input type="hidden" name="slot" value="<?= $slot ?>">
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" required class="file-input text-xs" data-auto-submit aria-label="Ganti <?= e($label) ?>">
                    <p class="hint">Pilih file, otomatis terupload. Maks. 5 MB.</p>
                </form>
                <?php if ($uploaded): ?>
                    <form method="POST" class="mt-auto" data-confirm="Hapus foto upload dan kembali ke foto bawaan?">
                        <?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="slot" value="<?= $slot ?>">
                        <button class="text-xs font-semibold text-red-600 hover:underline">Kembalikan ke foto bawaan</button>
                    </form>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php require '_footer.php'; ?>
