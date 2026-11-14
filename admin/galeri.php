<?php
require_once '../includes/init.php';
require_admin();

$destinations = query_all('SELECT id, nama FROM wisata ORDER BY urutan, nama');
$destinationNames = array_column($destinations, 'nama', 'id');
$validDestination = fn($value) => isset($destinationNames[(int) $value]) ? (int) $value : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'upload') {
        $title = input('judul', 150);
        $titleEn = input('judul_en', 150);
        $type = ($_POST['tipe'] ?? '') === 'video' ? 'video' : 'foto';
        $youtube = input('video_url', 255);
        $destinationId = $validDestination($_POST['wisata_id'] ?? 0);
        $insert = 'INSERT INTO galleries (judul, judul_en, tipe, file, video_url, wisata_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)';
        try {
            if ($type === 'video' && $youtube !== '') {
                if (!youtube_id($youtube)) {
                    throw new RuntimeException('Link YouTube tidak dikenali. Gunakan format youtube.com/watch?v=... atau youtu.be/...');
                }
                execute($insert, [$title, $titleEn, 'video', '', $youtube, $destinationId, db_now()]);
                flash('success', 'Video YouTube ditambahkan ke galeri.');
            } else {
                $files = upload_files('file', $type === 'video');
                if (!$files) {
                    throw new RuntimeException($type === 'video' ? 'Pilih file video atau isi link YouTube.' : 'Pilih minimal satu foto.');
                }
                $mismatched = array_filter($files, fn($file) => is_video_file($file) !== ($type === 'video'));
                if ($mismatched) {
                    array_walk($files, 'delete_upload');
                    throw new RuntimeException('Jenis file tidak sesuai dengan tipe "' . $type . '" yang dipilih.');
                }
                foreach ($files as $file) {
                    execute($insert, [$title, $titleEn, $type, $file, '', $destinationId, db_now()]);
                }
                flash('success', count($files) . ' ' . $type . ' ditambahkan' . ($destinationId ? ' ke ' . $destinationNames[$destinationId] : '') . '.');
            }
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
    } else {
        $item = query_row('SELECT * FROM galleries WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
        if (!$item) {
            flash('error', 'Media tidak ditemukan atau sudah dihapus.');
        } elseif ($action === 'update') {
            execute('UPDATE galleries SET judul = ?, judul_en = ?, wisata_id = ? WHERE id = ?',
                [input('judul', 150), input('judul_en', 150), $validDestination($_POST['wisata_id'] ?? 0), $item['id']]);
            flash('success', 'Data media diperbarui.');
        } elseif ($action === 'delete') {
            execute('DELETE FROM galleries WHERE id = ?', [$item['id']]);
            delete_upload($item['file']);
            flash('success', 'Media dihapus.');
        }
    }
    redirect('galeri.php?' . http_build_query(array_intersect_key($_GET, array_flip(['tipe', 'wisata', 'q', 'page']))));
}

$type = in_array($_GET['tipe'] ?? '', ['foto', 'video'], true) ? $_GET['tipe'] : '';
$destinationFilter = ($_GET['wisata'] ?? '') === 'umum' ? 'umum' : $validDestination($_GET['wisata'] ?? 0);
$search = trim((string) ($_GET['q'] ?? ''));

$conditions = [];
$params = [];
if ($type)                          { $conditions[] = 'tipe = ?'; $params[] = $type; }
if ($destinationFilter === 'umum')  { $conditions[] = 'wisata_id IS NULL'; }
elseif ($destinationFilter)         { $conditions[] = 'wisata_id = ?'; $params[] = $destinationFilter; }
if ($search !== '')                 { $conditions[] = '(judul LIKE ? OR judul_en LIKE ?)'; array_push($params, "%$search%", "%$search%"); }
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$total = (int) query_value("SELECT COUNT(*) FROM galleries $where", $params);
[$page, $pages, $offset] = paginate($total, 16, (int) ($_GET['page'] ?? 1));
$items = query_all("SELECT * FROM galleries $where ORDER BY created_at DESC, id DESC LIMIT 16 OFFSET $offset", $params);
$filters = array_filter(['tipe' => $type, 'wisata' => $destinationFilter, 'q' => $search], fn($value) => $value !== '' && $value !== null);
$link = fn(array $changes) => '?' . http_build_query(array_filter(array_merge($filters, $changes), fn($value) => $value !== '' && $value !== null));

$pageTitle = 'Galeri';
$adminMenu = 'galeri';
$pageActions = '<a href="../galeri.php" target="_blank" class="btn btn-ghost">Lihat di website ↗</a>';
require '_header.php';
?>

<p class="text-gray-600 mb-6 max-w-3xl">Kelola foto dan video kegiatan. Pilih <b>destinasi</b> agar media juga tampil di halaman detail destinasi tersebut. Klik gambar untuk memperbesar.</p>

<details class="card p-6 mb-6 group" <?= !$items && !$filters ? 'open' : '' ?>>
    <summary class="cursor-pointer font-bold text-brand-dark list-none flex items-center gap-2">
        <span class="w-6 h-6 rounded-full bg-brand-dark text-white flex items-center justify-center group-open:rotate-45 transition">+</span> Unggah media baru
    </summary>
    <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-5">
        <?= csrf_field() ?><input type="hidden" name="action" value="upload">
        <div><label class="label" for="u-judul">Judul</label><input id="u-judul" name="judul" maxlength="150" class="inp" placeholder="mis. Start Piala Pertamina 2026"></div>
        <div><label class="label" for="u-judul-en">Judul (English)</label><input id="u-judul-en" name="judul_en" maxlength="150" class="inp" placeholder="e.g. Pertamina Cup 2026 start"></div>
        <div>
            <label class="label" for="u-wisata">Destinasi</label>
            <select id="u-wisata" name="wisata_id" class="inp">
                <option value="">— Umum (tidak terkait destinasi) —</option>
                <?php foreach ($destinations as $destination): ?><option value="<?= $destination['id'] ?>" <?= $destinationFilter === (int) $destination['id'] ? 'selected' : '' ?>><?= e($destination['nama']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="label" for="u-tipe">Tipe</label>
            <select id="u-tipe" name="tipe" class="inp" data-toggle-target="youtubeField" data-toggle-value="video"><option value="foto">Foto</option><option value="video">Video</option></select>
        </div>
        <div class="md:col-span-2">
            <label class="label" for="u-file">File <span class="font-normal text-gray-500 text-xs">(boleh pilih beberapa sekaligus)</span></label>
            <input id="u-file" type="file" name="file[]" multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" class="file-input" data-preview="uploadPreview">
            <p class="hint">Foto: JPG/PNG/WEBP maks. 5 MB · Video: MP4/WEBM maks. 50 MB.</p>
        </div>
        <div id="youtubeField" class="md:col-span-2 hidden">
            <label class="label" for="u-yt">…atau link YouTube</label>
            <input id="u-yt" name="video_url" type="url" maxlength="255" class="inp" placeholder="https://youtu.be/...">
        </div>
        <div id="uploadPreview" class="md:col-span-2 grid grid-cols-4 sm:grid-cols-6 lg:grid-cols-8 gap-2"></div>
        <div class="md:col-span-2 flex justify-end"><button class="btn btn-primary">Unggah</button></div>
    </form>
</details>

<form method="GET" class="flex flex-wrap items-center gap-3 mb-6">
    <div class="flex gap-1 bg-white p-1 rounded-xl border border-gray-200">
        <?php foreach (['' => 'Semua', 'foto' => 'Foto', 'video' => 'Video'] as $value => $label): ?>
            <a href="<?= $link(['tipe' => $value, 'page' => '']) ?>" class="px-4 py-1.5 rounded-lg text-xs font-bold <?= $type === $value ? 'bg-brand-dark text-white' : 'text-gray-600 hover:bg-gray-50' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>
    <?php if ($type): ?><input type="hidden" name="tipe" value="<?= e($type) ?>"><?php endif; ?>
    <select name="wisata" class="inp !py-2 !w-auto text-xs" data-auto-submit aria-label="Filter destinasi">
        <option value="">Semua destinasi</option>
        <option value="umum" <?= $destinationFilter === 'umum' ? 'selected' : '' ?>>Umum (tanpa destinasi)</option>
        <?php foreach ($destinations as $destination): ?><option value="<?= $destination['id'] ?>" <?= $destinationFilter === (int) $destination['id'] ? 'selected' : '' ?>><?= e($destination['nama']) ?></option><?php endforeach; ?>
    </select>
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari judul…" class="inp !py-2 !w-48 text-xs" aria-label="Cari judul media">
    <p class="text-xs text-gray-500 ml-auto"><?= $total ?> media</p>
</form>

<?php if (!$items): ?>
    <div class="card p-10 text-center text-gray-500"><?= $filters ? 'Tidak ada media yang cocok dengan filter.' : 'Belum ada media. Unggah lewat form di atas.' ?></div>
<?php endif; ?>

<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
    <?php foreach ($items as $item):
        $youtube = youtube_id($item['video_url']);
        $isPhoto = $item['tipe'] === 'foto';
        $thumb = $isPhoto ? media_url($item['file'], $item['judul']) : ($youtube ? 'https://img.youtube.com/vi/' . $youtube . '/hqdefault.jpg' : video_poster($item['file'], $item['judul'])); ?>
        <article class="card overflow-hidden">
            <div class="relative h-44 bg-gray-100" data-zoom data-group="admin-galeri" data-caption="<?= e($item['judul']) ?>"
                 data-kind="<?= $youtube ? 'youtube' : ($isPhoto ? 'image' : 'video') ?>"
                 data-src="<?= $youtube ? 'https://www.youtube.com/embed/' . $youtube . '?autoplay=1' : ($isPhoto ? $thumb : e(asset($item['file']))) ?>">
                <img src="<?= $thumb ?>" alt="<?= e($item['judul']) ?>" loading="lazy" class="w-full h-full object-cover cursor-zoom-in">
                <span class="absolute top-2 left-2 text-[10px] font-bold uppercase bg-white/90 rounded px-2 py-0.5"><?= $item['tipe'] ?></span>
                <?php if (!$isPhoto): ?><span class="absolute inset-0 flex items-center justify-center pointer-events-none"><span class="w-10 h-10 rounded-full bg-black/55 text-white flex items-center justify-center pl-0.5">▶</span></span><?php endif; ?>
            </div>
            <form method="POST" class="p-3 space-y-1.5">
                <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= $item['id'] ?>">
                <input name="judul" maxlength="150" value="<?= e($item['judul']) ?>" placeholder="Judul" class="inp !py-1.5 !px-2 text-xs" aria-label="Judul">
                <input name="judul_en" maxlength="150" value="<?= e($item['judul_en']) ?>" placeholder="Title (English)" class="inp !py-1.5 !px-2 text-xs" aria-label="Judul bahasa Inggris">
                <div class="flex gap-1.5">
                    <select name="wisata_id" class="inp !py-1.5 !px-2 text-xs flex-1 min-w-0" aria-label="Destinasi">
                        <option value="">Umum</option>
                        <?php foreach ($destinations as $destination): ?><option value="<?= $destination['id'] ?>" <?= (int) $item['wisata_id'] === (int) $destination['id'] ? 'selected' : '' ?>><?= e($destination['nama']) ?></option><?php endforeach; ?>
                    </select>
                    <button class="btn btn-primary btn-sm">Simpan</button>
                </div>
            </form>
            <form method="POST" class="px-3 pb-3" data-confirm="Hapus media ini? File akan dihapus permanen.">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $item['id'] ?>">
                <button class="text-xs text-red-600 hover:underline">Hapus</button>
            </form>
        </article>
    <?php endforeach; ?>
</div>

<?php if ($pages > 1): ?>
    <nav class="mt-8 flex justify-center gap-1.5" aria-label="Halaman">
        <?php for ($p = 1; $p <= $pages; $p++): ?>
            <a href="<?= $link(['page' => $p]) ?>" class="w-8 h-8 rounded-lg border flex items-center justify-center text-xs <?= $p === $page ? 'bg-brand-dark text-white border-brand-dark' : 'bg-white hover:bg-gray-50' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>

<?php require '_footer.php'; ?>
