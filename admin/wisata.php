<?php
require_once '../includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int) ($_POST['id'] ?? 0);
    $wisata = query_row('SELECT * FROM wisata WHERE id = ?', [$id]);
    if (!$wisata) {
        flash('error', 'Destinasi tidak ditemukan atau sudah dihapus.');
        redirect('wisata.php');
    }

    switch ($_POST['action'] ?? '') {
        case 'delete':
            foreach (['events', 'galleries', 'messages'] as $table) {
                execute("UPDATE $table SET wisata_id = NULL WHERE wisata_id = ?", [$id]);
            }
            execute('DELETE FROM wisata WHERE id = ?', [$id]);
            delete_upload($wisata['gambar']);
            flash('success', 'Destinasi "' . $wisata['nama'] . '" dihapus. Foto, event, dan pesan terkait tetap tersimpan.');
            break;
        case 'toggle-status':
            $status = $wisata['status'] === 'aktif' ? 'nonaktif' : 'aktif';
            execute('UPDATE wisata SET status = ? WHERE id = ?', [$status, $id]);
            flash('success', '"' . $wisata['nama'] . '" sekarang ' . ($status === 'aktif' ? 'tampil' : 'disembunyikan') . ' di website.');
            break;
        case 'toggle-featured':
            execute('UPDATE wisata SET unggulan = ? WHERE id = ?', [$wisata['unggulan'] ? 0 : 1, $id]);
            flash('success', $wisata['unggulan'] ? 'Tanda unggulan dilepas.' : '"' . $wisata['nama'] . '" dijadikan destinasi unggulan.');
            break;
    }
    redirect('wisata.php');
}

$search = trim((string) ($_GET['q'] ?? ''));
$destinations = $search !== ''
    ? query_all('SELECT * FROM wisata WHERE nama LIKE ? OR nama_en LIKE ? OR lokasi LIKE ? ORDER BY urutan, id', [like_pattern($search), like_pattern($search), like_pattern($search)])
    : query_all('SELECT * FROM wisata ORDER BY urutan, id');

$mediaCounts = array_column(query_all('SELECT wisata_id, COUNT(*) AS n FROM galleries WHERE wisata_id IS NOT NULL GROUP BY wisata_id'), 'n', 'wisata_id');
$messageCounts = array_column(query_all('SELECT wisata_id, COUNT(*) AS n FROM messages WHERE wisata_id IS NOT NULL GROUP BY wisata_id'), 'n', 'wisata_id');

$pageTitle = 'Destinasi Wisata';
$adminMenu = 'wisata';
$pageActions = '<a href="../wisata.php" target="_blank" class="btn btn-ghost">Lihat di website</a><a href="wisata-form.php" class="btn btn-primary">+ Tambah Destinasi</a>';
require '_header.php';
?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <p class="text-gray-600 max-w-2xl">Destinasi aktif tampil di halaman Wisata, Home, dan Tentang. Tandai <b>unggulan</b> agar tampil di beranda. Kolom bertanda <b>EN</b> belum diisi jika versi Inggrisnya masih kosong.</p>
    <form method="GET"><input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari destinasi…" class="inp w-60" aria-label="Cari destinasi"></form>
</div>

<?php if (!$destinations): ?>
    <div class="card p-12 text-center text-gray-500"><?= $search ? 'Tidak ada destinasi yang cocok.' : 'Belum ada destinasi.' ?> <a href="wisata-form.php" class="text-brand-dark font-bold">Tambah destinasi</a></div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-5">
    <?php foreach ($destinations as $wisata):
        $missingEnglish = trim($wisata['nama_en']) === '' || trim($wisata['deskripsi_en']) === ''; ?>
        <article class="card overflow-hidden flex flex-col <?= $wisata['status'] === 'nonaktif' ? 'opacity-60' : '' ?>">
            <div class="relative h-44">
                <img src="<?= media_url($wisata['gambar'], $wisata['nama']) ?>" alt="<?= e($wisata['nama']) ?>" <?= $wisata['gambar'] ? 'data-zoom data-group="admin-wisata"' : '' ?> class="w-full h-full object-cover">
                <div class="absolute top-3 left-3 flex gap-1.5">
                    <span class="bg-white text-brand-deep text-[11px] font-semibold px-2.5 py-1 rounded"><?= category_label($wisata['kategori']) ?></span>
                    <?php if ($wisata['status'] === 'nonaktif'): ?><span class="bg-gray-800 text-white text-[11px] font-semibold px-2.5 py-1 rounded">Nonaktif</span><?php endif; ?>
                    <?php if ($missingEnglish): ?><span class="bg-white text-gray-800 text-[11px] font-semibold px-2.5 py-1 rounded" title="Versi bahasa Inggris belum lengkap">EN belum lengkap</span><?php endif; ?>
                </div>
                <form method="POST" class="absolute top-3 right-3">
                    <?= csrf_field() ?><input type="hidden" name="action" value="toggle-featured"><input type="hidden" name="id" value="<?= $wisata['id'] ?>">
                    <button class="text-[11px] font-semibold px-2.5 py-1 rounded <?= $wisata['unggulan'] ? 'bg-brand-deep text-white' : 'bg-white text-gray-800 hover:bg-gray-100' ?>"><?= $wisata['unggulan'] ? 'Unggulan' : 'Jadikan unggulan' ?></button>
                </form>
            </div>
            <div class="p-5 flex-1 flex flex-col">
                <h2 class="font-serif font-semibold text-gray-900 text-lg"><?= e($wisata['nama']) ?></h2>
                <p class="text-gray-600 text-[13px] mt-1 line-clamp-2 flex-1"><?= e($wisata['ringkasan']) ?></p>
                <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500 mt-3">
                    <span>Tiket: <?= e($wisata['harga_tiket'] ?: '-') ?></span>
                    <span>Jam: <?= e($wisata['jam_buka'] ?: '-') ?></span>
                    <a href="galeri.php?wisata=<?= $wisata['id'] ?>" class="underline underline-offset-2 hover:text-brand-dark"><?= (int) ($mediaCounts[$wisata['id']] ?? 0) ?> media</a>
                    <a href="pesan.php?wisata=<?= $wisata['id'] ?>" class="underline underline-offset-2 hover:text-brand-dark"><?= (int) ($messageCounts[$wisata['id']] ?? 0) ?> pesan</a>
                </div>
                <div class="flex items-center gap-2 mt-4 pt-4 border-t border-gray-100">
                    <a href="wisata-form.php?id=<?= $wisata['id'] ?>" class="btn btn-ghost btn-sm">Ubah</a>
                    <?php if ($wisata['status'] === 'aktif'): ?><a href="../wisata.php?slug=<?= e($wisata['slug']) ?>" target="_blank" class="btn btn-ghost btn-sm">Lihat</a><?php endif; ?>
                    <form method="POST" class="ml-auto"><?= csrf_field() ?><input type="hidden" name="action" value="toggle-status"><input type="hidden" name="id" value="<?= $wisata['id'] ?>">
                        <button class="text-xs font-semibold text-gray-600 hover:text-gray-900"><?= $wisata['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
                    <form method="POST" data-confirm="Hapus destinasi &quot;<?= e($wisata['nama']) ?>&quot;? Foto, event, dan pesan terkait tidak ikut terhapus."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $wisata['id'] ?>">
                        <button class="text-xs font-semibold text-red-600 hover:text-red-700">Hapus</button></form>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php require '_footer.php'; ?>
