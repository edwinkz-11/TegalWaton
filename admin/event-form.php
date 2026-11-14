<?php
require_once '../includes/init.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$textFields = [
    'judul' => 150, 'judul_en' => 150, 'lokasi' => 150, 'lokasi_en' => 150, 'jam' => 20,
    'label' => 50, 'label_en' => 50, 'harga' => 50, 'harga_en' => 50, 'deskripsi' => 5000, 'deskripsi_en' => 5000,
];
$event = array_fill_keys(array_keys($textFields), '') + [
    'lokasi' => 'Main Arena Pacuan Kuda', 'tanggal' => date('Y-m-d', strtotime('+1 month')), 'kategori' => 'sports',
    'status' => 'active', 'status_tiket' => 'open', 'gambar' => '', 'wisata_id' => null,
];
if ($id) {
    $event = query_row('SELECT * FROM events WHERE id = ?', [$id]);
    if (!$event) {
        flash('error', 'Event tidak ditemukan.');
        redirect('event.php');
    }
}
$destinations = query_all('SELECT id, nama FROM wisata ORDER BY urutan, nama');
$destinationIds = array_map('intval', array_column($destinations, 'id'));
$errors = [];
$warnings = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($textFields as $field => $max) {
        $event[$field] = input($field, $max);
    }
    $event['tanggal'] = (string) ($_POST['tanggal'] ?? '');
    $event['kategori'] = in_array($_POST['kategori'] ?? '', KATEGORI_EVENT, true) ? $_POST['kategori'] : 'sports';
    $event['status'] = isset(STATUS_EVENT[$_POST['status'] ?? '']) ? $_POST['status'] : 'draft';
    $event['status_tiket'] = in_array($_POST['status_tiket'] ?? '', ['open', 'soon', 'sold'], true) ? $_POST['status_tiket'] : 'soon';
    $event['wisata_id'] = in_array((int) ($_POST['wisata_id'] ?? 0), $destinationIds, true) ? (int) $_POST['wisata_id'] : null;

    if ($event['judul'] === '') {
        $errors['judul'] = 'Nama event wajib diisi.';
    }
    $date = DateTime::createFromFormat('!Y-m-d', $event['tanggal']);
    if (!$date || $date->format('Y-m-d') !== $event['tanggal']) {
        $errors['tanggal'] = 'Tanggal tidak valid.';
    } elseif ($event['tanggal'] < date('Y-m-d') && $event['status'] === 'active' && $event['status_tiket'] === 'open') {
        $event['status_tiket'] = 'soon';
        $warnings[] = 'Tanggal event sudah lewat, jadi status tiket diubah dari "Dibuka" ke "Segera".';
    }
    if (mb_strlen($event['deskripsi']) < 10) {
        $errors['deskripsi'] = 'Deskripsi minimal 10 karakter.';
    }

    $previousImage = $event['gambar'];
    if (!$errors) {
        try {
            $newImage = upload_file('gambar');
            if ($newImage) {
                $event['gambar'] = $newImage;
            } elseif (!empty($_POST['hapus_gambar'])) {
                $event['gambar'] = '';
            }
        } catch (RuntimeException $e) {
            $errors['gambar'] = $e->getMessage();
        }
    }

    if (!$errors) {
        $columns = array_merge(array_keys($textFields), ['tanggal', 'kategori', 'status', 'status_tiket', 'gambar', 'wisata_id']);
        $values = array_map(fn($column) => $event[$column], $columns);
        if ($id) {
            execute('UPDATE events SET ' . implode(' = ?, ', $columns) . ' = ? WHERE id = ?', [...$values, $id]);
            if ($previousImage !== $event['gambar']) {
                delete_upload($previousImage);
            }
        } else {
            execute('INSERT INTO events (' . implode(', ', $columns) . ', created_at) VALUES (' . str_repeat('?, ', count($columns)) . '?)', [...$values, db_now()]);
        }
        flash('success', trim('Event "' . $event['judul'] . '" disimpan. ' . implode(' ', $warnings)));
        redirect('event.php');
    }
}

$pageTitle = $id ? 'Edit Event' : 'Tambah Event';
$adminMenu = 'event';
$pageActions = '<a href="event.php" class="btn btn-ghost">← Kembali</a>';
require '_header.php';

$input = function (string $name, string $label, string $placeholder = '') use ($event, $errors, $textFields) {
    echo '<div><label class="label" for="f-' . $name . '">' . $label . '</label>'
       . '<input id="f-' . $name . '" name="' . $name . '" maxlength="' . $textFields[$name] . '" value="' . e($event[$name]) . '" placeholder="' . e($placeholder) . '" class="inp' . (isset($errors[$name]) ? ' is-invalid' : '') . '">'
       . (isset($errors[$name]) ? '<p class="text-xs text-red-600 mt-1">' . e($errors[$name]) . '</p>' : '') . '</div>';
};
$select = function (string $name, string $label, array $options) use ($event) {
    echo '<div><label class="label" for="f-' . $name . '">' . $label . '</label><select id="f-' . $name . '" name="' . $name . '" class="inp">';
    foreach ($options as $value => $text) {
        echo '<option value="' . e($value) . '"' . ((string) $event[$name] === (string) $value ? ' selected' : '') . '>' . e($text) . '</option>';
    }
    echo '</select></div>';
};
?>

<?php if ($errors): ?>
    <div role="alert" class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-6">Periksa kembali: <?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 xl:grid-cols-[1.6fr_1fr] gap-6 max-w-6xl" data-dirty-check>
    <?= csrf_field() ?>
    <div class="space-y-6">
        <section class="card p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
            <h2 class="font-bold text-gray-900 sm:col-span-2">Detail event (Bahasa Indonesia)</h2>
            <div class="sm:col-span-2"><?php $input('judul', 'Nama event *', 'mis. Piala Bank Mandiri Tbk'); ?></div>
            <div>
                <label class="label" for="f-tanggal">Tanggal *</label>
                <input id="f-tanggal" type="date" name="tanggal" value="<?= e($event['tanggal']) ?>" class="inp<?= isset($errors['tanggal']) ? ' is-invalid' : '' ?>">
                <?php if (isset($errors['tanggal'])): ?><p class="text-xs text-red-600 mt-1"><?= e($errors['tanggal']) ?></p><?php endif; ?>
            </div>
            <?php $input('jam', 'Jam', 'mis. 14:00 WIB'); ?>
            <div class="sm:col-span-2">
                <?php $select('wisata_id', 'Destinasi tempat event', ['' => '— Tidak terkait destinasi —'] + array_column($destinations, 'nama', 'id')); ?>
                <p class="hint">Event juga tampil di halaman detail destinasi tersebut.</p>
            </div>
            <?php $input('lokasi', 'Area / lokasi'); ?>
            <?php $input('label', 'Label', 'mis. Championship'); ?>
            <?php $input('harga', 'Harga tiket', 'mis. Rp 50.000 / Gratis'); ?>
            <div class="sm:col-span-2">
                <label class="label" for="f-deskripsi">Deskripsi *</label>
                <textarea id="f-deskripsi" name="deskripsi" rows="5" maxlength="5000" class="inp<?= isset($errors['deskripsi']) ? ' is-invalid' : '' ?>"><?= e($event['deskripsi']) ?></textarea>
                <?php if (isset($errors['deskripsi'])): ?><p class="text-xs text-red-600 mt-1"><?= e($errors['deskripsi']) ?></p><?php endif; ?>
            </div>
        </section>

        <section class="card p-6 en-box grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div class="sm:col-span-2">
                <h2 class="font-bold text-gray-900">English version <span class="font-normal text-gray-500 text-xs">(opsional)</span></h2>
                <p class="hint">Kolom kosong otomatis memakai teks Bahasa Indonesia.</p>
            </div>
            <div class="sm:col-span-2"><?php $input('judul_en', 'Event name', 'e.g. Bank Mandiri Cup'); ?></div>
            <?php $input('lokasi_en', 'Venue'); ?>
            <?php $input('label_en', 'Label'); ?>
            <?php $input('harga_en', 'Ticket price', 'e.g. IDR 50,000 / Free'); ?>
            <div class="sm:col-span-2">
                <label class="label" for="f-deskripsi_en">Description</label>
                <textarea id="f-deskripsi_en" name="deskripsi_en" rows="5" maxlength="5000" class="inp"><?= e($event['deskripsi_en']) ?></textarea>
            </div>
        </section>
    </div>

    <div class="space-y-6">
        <section class="card p-6 space-y-4">
            <h2 class="font-bold text-gray-900">Publikasi</h2>
            <?php $select('kategori', 'Kategori', array_combine(KATEGORI_EVENT, array_map('event_category_label', KATEGORI_EVENT))); ?>
            <?php $select('status', 'Status', ['active' => 'Aktif (tampil di website)', 'draft' => 'Draf (disembunyikan)']); ?>
            <?php $select('status_tiket', 'Status tiket', ['open' => 'Dibuka (tombol "Tanya Tiket")', 'soon' => 'Segera dibuka', 'sold' => 'Habis']); ?>
        </section>
        <section class="card p-6 space-y-4">
            <h2 class="font-bold text-gray-900">Gambar / logo sponsor / poster</h2>
            <img src="<?= $event['gambar'] ? media_url($event['gambar'], $event['judul']) : placeholder($event['judul'] ?: 'Event') ?>" alt="" <?= $event['gambar'] ? 'data-zoom' : '' ?> class="w-full h-44 object-contain bg-white border border-gray-100 rounded-xl">
            <?php if ($event['gambar']): ?><label class="text-sm text-red-600 flex items-center gap-2"><input type="checkbox" name="hapus_gambar" value="1"> Hapus gambar</label><?php endif; ?>
            <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp" class="file-input" aria-label="Pilih gambar event">
            <?php if (isset($errors['gambar'])): ?><p class="text-xs text-red-600"><?= e($errors['gambar']) ?></p><?php else: ?><p class="hint">JPG/PNG/WEBP, maks. 5 MB.</p><?php endif; ?>
        </section>
        <button class="btn btn-primary w-full !py-3">Simpan event</button>
    </div>
</form>

<?php require '_footer.php'; ?>
