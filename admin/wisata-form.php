<?php
require_once '../includes/init.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$fields = [
    'nama' => 150, 'nama_en' => 150, 'ringkasan' => 255, 'ringkasan_en' => 255, 'deskripsi' => 5000, 'deskripsi_en' => 5000,
    'harga_tiket' => 80, 'harga_tiket_en' => 80, 'jam_buka' => 80, 'jam_buka_en' => 80, 'fasilitas' => 255, 'fasilitas_en' => 255,
    'lokasi' => 200, 'link_maps' => 255,
];
$wisata = array_fill_keys(array_keys($fields), '') + [
    'kategori' => 'alam', 'gambar' => '', 'unggulan' => 0, 'status' => 'aktif', 'urutan' => 0,
    'lokasi' => 'Desa Tegalwaton, Kec. Tengaran, Kab. Semarang',
];
if ($id) {
    $wisata = query_row('SELECT * FROM wisata WHERE id = ?', [$id]);
    if (!$wisata) {
        flash('error', 'Destinasi tidak ditemukan.');
        redirect('wisata.php');
    }
}
$gallery = $id ? query_all("SELECT * FROM galleries WHERE wisata_id = ? AND tipe = 'foto' ORDER BY created_at DESC, id DESC", [$id]) : [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($fields as $field => $max) {
        $wisata[$field] = input($field, $max);
    }
    $wisata['kategori'] = in_array($_POST['kategori'] ?? '', KATEGORI_WISATA, true) ? $_POST['kategori'] : 'alam';
    $wisata['status'] = ($_POST['status'] ?? '') === 'nonaktif' ? 'nonaktif' : 'aktif';
    $wisata['unggulan'] = empty($_POST['unggulan']) ? 0 : 1;
    $wisata['urutan'] = max(0, min(999, (int) ($_POST['urutan'] ?? 0)));

    if ($wisata['nama'] === '') {
        $errors['nama'] = 'Nama destinasi wajib diisi.';
    } elseif (query_value('SELECT COUNT(*) FROM wisata WHERE nama = ? AND id <> ?', [$wisata['nama'], $id])) {
        $errors['nama'] = 'Nama destinasi sudah dipakai.';
    }
    if (mb_strlen($wisata['deskripsi']) < 20) {
        $errors['deskripsi'] = 'Deskripsi minimal 20 karakter.';
    }
    if ($wisata['link_maps'] !== '' && !is_valid_url($wisata['link_maps'])) {
        $errors['link_maps'] = 'Link Google Maps harus diawali http:// atau https://.';
    }

    $previousImage = $wisata['gambar'];
    $newImage = '';
    $newGallery = [];
    if (!$errors) {
        try {
            $newImage = upload_file('gambar');
            $newGallery = upload_files('galeri');
        } catch (RuntimeException $e) {
            delete_upload($newImage);
            $errors['gambar'] = $e->getMessage();
        }
    }

    if (!$errors) {
        if ($newImage) {
            $wisata['gambar'] = $newImage;
        } elseif (!empty($_POST['hapus_gambar'])) {
            $wisata['gambar'] = '';
        }
        $wisata['slug'] = unique_slug($wisata['nama'], $id);
        $columns = array_merge(array_keys($fields), ['slug', 'kategori', 'gambar', 'unggulan', 'status', 'urutan']);
        $values = array_map(fn($column) => $wisata[$column], $columns);

        if ($id) {
            execute('UPDATE wisata SET ' . implode(' = ?, ', $columns) . ' = ? WHERE id = ?', [...$values, $id]);
            if ($previousImage !== $wisata['gambar']) {
                delete_upload($previousImage);
            }
        } else {
            execute('INSERT INTO wisata (' . implode(', ', $columns) . ', created_at) VALUES (' . str_repeat('?, ', count($columns)) . '?)', [...$values, db_now()]);
            $id = (int) $pdo->lastInsertId();
        }

        foreach ($newGallery as $file) {
            execute("INSERT INTO galleries (judul, judul_en, tipe, file, wisata_id, created_at) VALUES (?, ?, 'foto', ?, ?, ?)",
                [$wisata['nama'], $wisata['nama_en'], $file, $id, db_now()]);
        }
        foreach (array_map('intval', (array) ($_POST['hapus_galeri'] ?? [])) as $galleryId) {
            $file = query_value('SELECT file FROM galleries WHERE id = ? AND wisata_id = ?', [$galleryId, $id]);
            if ($file !== false) {
                execute('DELETE FROM galleries WHERE id = ?', [$galleryId]);
                delete_upload($file);
            }
        }

        $message = 'Destinasi "' . $wisata['nama'] . '" disimpan.';
        if ($newGallery) {
            $message .= ' ' . count($newGallery) . ' foto galeri ditambahkan.';
        }
        flash('success', $message);
        redirect(!empty($_POST['stay']) ? 'wisata-form.php?id=' . $id : 'wisata.php');
    }
}

$pageTitle = $id ? 'Edit Destinasi' : 'Tambah Destinasi';
$adminMenu = 'wisata';
$pageActions = '<a href="wisata.php" class="btn btn-ghost">← Kembali</a>';
require '_header.php';

$field = function (string $name, string $label, string $type = 'text', string $placeholder = '', string $hint = '') use ($wisata, $errors, $fields) {
    $value = e($wisata[$name] ?? '');
    $invalid = isset($errors[$name]) ? ' is-invalid' : '';
    echo '<div><label class="label" for="f-' . $name . '">' . $label . '</label>';
    echo $type === 'textarea'
        ? '<textarea id="f-' . $name . '" name="' . $name . '" rows="6" maxlength="' . $fields[$name] . '" class="inp' . $invalid . '" placeholder="' . e($placeholder) . '">' . $value . '</textarea>'
        : '<input id="f-' . $name . '" name="' . $name . '" type="' . $type . '" maxlength="' . $fields[$name] . '" value="' . $value . '" class="inp' . $invalid . '" placeholder="' . e($placeholder) . '">';
    if (isset($errors[$name])) echo '<p class="text-xs text-red-600 mt-1">' . e($errors[$name]) . '</p>';
    elseif ($hint) echo '<p class="hint">' . $hint . '</p>';
    echo '</div>';
};
?>

<?php if ($errors): ?>
    <div role="alert" class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-6">Periksa kembali: <?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 xl:grid-cols-[1.6fr_1fr] gap-6 max-w-6xl" data-dirty-check>
    <?= csrf_field() ?>
    <div class="space-y-6">
        <section class="card p-6 space-y-5">
            <h2 class="font-bold text-gray-900">Informasi destinasi (Bahasa Indonesia)</h2>
            <?php $field('nama', 'Nama destinasi *', 'text', 'mis. Kali Senjoyo'); ?>
            <?php $field('ringkasan', 'Ringkasan singkat', 'text', '1 kalimat yang tampil di kartu destinasi'); ?>
            <?php $field('deskripsi', 'Deskripsi lengkap *', 'textarea'); ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <?php $field('harga_tiket', 'Harga tiket', 'text', 'mis. Rp 10.000 / Gratis', 'Kosongkan jika belum pasti, website menampilkan "Tanyakan ke admin".'); ?>
                <?php $field('jam_buka', 'Jam buka', 'text', 'mis. Setiap hari, 08.00 - 17.00'); ?>
            </div>
            <?php $field('fasilitas', 'Fasilitas', 'text', 'Pisahkan dengan koma: Parkir, Toilet, Musala'); ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <?php $field('lokasi', 'Alamat / lokasi'); ?>
                <?php $field('link_maps', 'Link Google Maps', 'url', 'https://maps.app.goo.gl/...'); ?>
            </div>
        </section>

        <section class="card p-6 en-box space-y-5">
            <div>
                <h2 class="font-bold text-gray-900">English version <span class="font-normal text-gray-500 text-xs">(opsional)</span></h2>
                <p class="hint">Tampil saat pengunjung memilih bahasa Inggris. Kolom kosong otomatis memakai teks Bahasa Indonesia.</p>
            </div>
            <?php $field('nama_en', 'Destination name', 'text', 'e.g. Senjoyo Spring'); ?>
            <?php $field('ringkasan_en', 'Short summary'); ?>
            <?php $field('deskripsi_en', 'Full description', 'textarea'); ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <?php $field('harga_tiket_en', 'Admission', 'text', 'e.g. IDR 10,000 / Free'); ?>
                <?php $field('jam_buka_en', 'Opening hours', 'text', 'e.g. Daily, 8 AM - 5 PM'); ?>
            </div>
            <?php $field('fasilitas_en', 'Facilities', 'text', 'Comma separated: Parking, Restrooms'); ?>
        </section>
    </div>

    <div class="space-y-6">
        <section class="card p-6 space-y-4">
            <h2 class="font-bold text-gray-900">Foto utama</h2>
            <img src="<?= media_url($wisata['gambar'], $wisata['nama'] ?: 'Foto destinasi') ?>" alt="" <?= $wisata['gambar'] ? 'data-zoom' : '' ?> class="w-full h-44 object-cover rounded-xl">
            <?php if ($wisata['gambar']): ?><label class="text-sm text-red-600 flex items-center gap-2"><input type="checkbox" name="hapus_gambar" value="1"> Hapus foto utama</label><?php endif; ?>
            <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp" class="file-input" aria-label="Pilih foto utama">
            <?php if (isset($errors['gambar'])): ?><p class="text-xs text-red-600"><?= e($errors['gambar']) ?></p><?php else: ?><p class="hint">JPG/PNG/WEBP, maks. 5 MB. Disarankan foto landscape minimal 1600 px.</p><?php endif; ?>
        </section>

        <section class="card p-6 space-y-4">
            <h2 class="font-bold text-gray-900">Pengaturan tampil</h2>
            <div><label class="label" for="kategori">Kategori</label>
                <select id="kategori" name="kategori" class="inp"><?php foreach (KATEGORI_WISATA as $key): ?><option value="<?= $key ?>" <?= $wisata['kategori'] === $key ? 'selected' : '' ?>><?= category_label($key) ?></option><?php endforeach; ?></select></div>
            <div><label class="label" for="status">Status</label>
                <select id="status" name="status" class="inp"><option value="aktif" <?= $wisata['status'] === 'aktif' ? 'selected' : '' ?>>Aktif (tampil di website)</option><option value="nonaktif" <?= $wisata['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif (disembunyikan)</option></select></div>
            <div><label class="label" for="urutan">Urutan tampil</label><input id="urutan" type="number" min="0" max="999" name="urutan" value="<?= (int) $wisata['urutan'] ?>" class="inp"><p class="hint">Angka kecil tampil lebih dulu.</p></div>
            <label class="flex items-center gap-2 font-semibold"><input type="checkbox" name="unggulan" value="1" <?= $wisata['unggulan'] ? 'checked' : '' ?> class="w-4 h-4 accent-brand-dark"> ★ Destinasi unggulan (tampil di beranda)</label>
        </section>

        <section class="card p-6 space-y-4">
            <div><h2 class="font-bold text-gray-900">Galeri foto destinasi</h2><p class="hint">Tampil di halaman detail destinasi dan galeri website.</p></div>
            <?php if ($gallery): ?>
                <div class="grid grid-cols-3 gap-2">
                    <?php foreach ($gallery as $photo): ?>
                        <label class="relative block">
                            <img src="<?= media_url($photo['file'], $photo['judul']) ?>" alt="" data-zoom data-group="form-galeri" class="w-full aspect-square object-cover rounded-lg">
                            <span class="absolute bottom-1 left-1 right-1 bg-white/90 rounded text-[10px] font-semibold px-1.5 py-0.5 flex items-center gap-1">
                                <input type="checkbox" name="hapus_galeri[]" value="<?= $photo['id'] ?>" class="accent-red-600"> Hapus
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-sm text-gray-500">Belum ada foto galeri.</p>
            <?php endif; ?>
            <input type="file" name="galeri[]" multiple accept="image/jpeg,image/png,image/webp" class="file-input" data-preview="galleryPreview" aria-label="Tambah foto galeri">
            <div id="galleryPreview" class="grid grid-cols-4 gap-2"></div>
            <p class="hint">Bisa memilih beberapa foto sekaligus.<?= $id ? ' <a href="galeri.php?wisata=' . $id . '" class="text-brand-dark font-semibold">Kelola di menu Galeri →</a>' : '' ?></p>
        </section>

        <div class="grid grid-cols-2 gap-2">
            <button name="stay" value="1" class="btn btn-ghost !py-3">Simpan &amp; lanjut edit</button>
            <button class="btn btn-primary !py-3">Simpan</button>
        </div>
    </div>
</form>

<?php require '_footer.php'; ?>
