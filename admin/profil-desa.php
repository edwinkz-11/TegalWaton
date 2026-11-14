<?php
require_once '../includes/init.php';
require_admin();

$statistics = [
    'stat_penduduk' => 'Jumlah penduduk',
    'stat_hektar'   => 'Luas area (hektar)',
    'stat_wisata'   => 'Jumlah wisata alam',
    'stat_event'    => 'Event tahunan',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    switch ($_POST['action'] ?? '') {
        case 'profile':
            $vision = input('visi', 1000);
            $missions = missions_from_input('misi');
            if ($vision === '' || $missions === '') {
                flash('error', 'Visi dan minimal satu misi (Bahasa Indonesia) wajib diisi.');
                break;
            }
            save_setting('visi', $vision);
            save_setting('visi_en', input('visi_en', 1000));
            save_setting('misi', $missions);
            save_setting('misi_en', missions_from_input('misi_en'));
            foreach ($statistics as $key => $_) {
                save_setting($key, (string) max(0, min(10000000, (int) ($_POST[$key] ?? 0))));
            }
            flash('success', 'Profil desa disimpan.');
            break;

        case 'facility-save':
            $data = [input('judul', 150), input('judul_en', 150), input('deskripsi', 1000), input('deskripsi_en', 1000), max(0, (int) ($_POST['urutan'] ?? 0))];
            if ($data[0] === '' || $data[2] === '') {
                flash('error', 'Judul dan deskripsi fasilitas (Bahasa Indonesia) wajib diisi.');
                break;
            }
            $facilityId = (int) ($_POST['id'] ?? 0);
            if ($facilityId && query_value('SELECT COUNT(*) FROM fasilitas WHERE id = ?', [$facilityId])) {
                execute('UPDATE fasilitas SET judul = ?, judul_en = ?, deskripsi = ?, deskripsi_en = ?, urutan = ? WHERE id = ?', [...$data, $facilityId]);
                flash('success', 'Fasilitas diperbarui.');
            } else {
                execute('INSERT INTO fasilitas (judul, judul_en, deskripsi, deskripsi_en, urutan) VALUES (?, ?, ?, ?, ?)', $data);
                flash('success', 'Fasilitas ditambahkan.');
            }
            break;

        case 'facility-delete':
            execute('DELETE FROM fasilitas WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
            flash('success', 'Fasilitas dihapus.');
            break;
    }
    redirect('profil-desa.php');
}

$missionRows = mission_items(setting('misi'));
$missionRowsEn = mission_items(setting('misi_en'));
$rowCount = max(count($missionRows), count($missionRowsEn)) + 1;
$facilities = query_all('SELECT * FROM fasilitas ORDER BY urutan, id');

$pageTitle = 'Profil Desa';
$adminMenu = 'profil';
$pageActions = '<a href="../tentang.php" target="_blank" class="btn btn-ghost">Lihat halaman Tentang ↗</a>';
require '_header.php';
?>

<div class="grid grid-cols-1 2xl:grid-cols-[1.4fr_1fr] gap-6 max-w-7xl">
    <form method="POST" class="card p-6 space-y-6" data-dirty-check>
        <?= csrf_field() ?><input type="hidden" name="action" value="profile">
        <div><h2 class="font-bold text-gray-900 text-base">Visi &amp; Misi</h2><p class="hint">Tampil di halaman Tentang. Versi Inggris opsional; jika kosong memakai teks Indonesia.</p></div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div><label class="label" for="visi">Visi</label><textarea id="visi" name="visi" rows="4" maxlength="1000" class="inp"><?= e(setting('visi')) ?></textarea></div>
            <div><label class="label" for="visi_en">Vision (English)</label><textarea id="visi_en" name="visi_en" rows="4" maxlength="1000" class="inp"><?= e(setting('visi_en')) ?></textarea></div>
        </div>

        <div>
            <p class="label">Misi <span class="font-normal text-gray-500 text-xs">(kosongkan isi untuk menghapus baris; baris terakhir untuk misi baru)</span></p>
            <div class="space-y-3">
                <?php for ($i = 0; $i < $rowCount; $i++):
                    [$field, $text] = $missionRows[$i] ?? ['', ''];
                    [$fieldEn, $textEn] = $missionRowsEn[$i] ?? ['', '']; ?>
                    <div class="grid grid-cols-[2rem_1fr] gap-2 items-start">
                        <span class="pt-2.5 text-center font-extrabold text-brand-dark"><?= sprintf('%02d', $i + 1) ?></span>
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-2">
                            <div class="space-y-1.5">
                                <input name="misi_bidang[]" value="<?= e($field) ?>" maxlength="60" placeholder="Bidang (mis. Bidang Ekonomi)" class="inp" aria-label="Bidang misi <?= $i + 1 ?>">
                                <textarea name="misi_isi[]" rows="2" maxlength="500" placeholder="<?= $text === '' ? 'Isi misi baru…' : '' ?>" class="inp" aria-label="Isi misi <?= $i + 1 ?>"><?= e($text) ?></textarea>
                            </div>
                            <div class="space-y-1.5 en-box p-2">
                                <input name="misi_en_bidang[]" value="<?= e($fieldEn) ?>" maxlength="60" placeholder="Field (English)" class="inp" aria-label="Mission field <?= $i + 1 ?>">
                                <textarea name="misi_en_isi[]" rows="2" maxlength="500" placeholder="Mission (English)" class="inp" aria-label="Mission text <?= $i + 1 ?>"><?= e($textEn) ?></textarea>
                            </div>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>
        </div>

        <div>
            <h2 class="font-bold text-gray-900 text-base mb-3">Statistik desa</h2>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <?php foreach ($statistics as $key => $label): ?>
                    <div><label class="block text-xs font-semibold text-gray-600 mb-1" for="<?= $key ?>"><?= $label ?></label><input id="<?= $key ?>" type="number" min="0" name="<?= $key ?>" value="<?= (int) setting($key) ?>" class="inp"></div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="flex justify-end"><button class="btn btn-primary">Simpan profil</button></div>
    </form>

    <section class="card p-6">
        <h2 class="font-bold text-gray-900 text-base">Fasilitas desa</h2>
        <p class="hint mb-5">Kartu fasilitas di halaman Tentang.</p>

        <div class="space-y-3 mb-6">
            <?php if (!$facilities): ?><p class="text-gray-500">Belum ada fasilitas.</p><?php endif; ?>
            <?php foreach ($facilities as $facility): ?>
                <details class="border border-gray-200 rounded-xl group">
                    <summary class="cursor-pointer list-none p-4 flex justify-between gap-3">
                        <span class="font-semibold text-gray-900"><?= e($facility['judul']) ?><?php if (trim($facility['judul_en']) === ''): ?> <span class="text-[10px] font-bold bg-amber-100 text-amber-800 px-1.5 rounded">EN</span><?php endif; ?></span>
                        <span class="text-xs text-brand-dark font-bold group-open:hidden">Ubah</span>
                    </summary>
                    <div class="px-4 pb-4 space-y-3">
                        <form method="POST" class="space-y-2">
                            <?= csrf_field() ?><input type="hidden" name="action" value="facility-save"><input type="hidden" name="id" value="<?= $facility['id'] ?>">
                            <input name="judul" value="<?= e($facility['judul']) ?>" maxlength="150" class="inp" required aria-label="Judul">
                            <textarea name="deskripsi" rows="3" maxlength="1000" class="inp" required aria-label="Deskripsi"><?= e($facility['deskripsi']) ?></textarea>
                            <div class="en-box p-2 space-y-2">
                                <input name="judul_en" value="<?= e($facility['judul_en']) ?>" maxlength="150" placeholder="Title (English)" class="inp" aria-label="Title English">
                                <textarea name="deskripsi_en" rows="3" maxlength="1000" placeholder="Description (English)" class="inp" aria-label="Description English"><?= e($facility['deskripsi_en']) ?></textarea>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="number" name="urutan" min="0" value="<?= (int) $facility['urutan'] ?>" class="inp !w-24" aria-label="Urutan">
                                <button class="btn btn-primary btn-sm">Simpan</button>
                            </div>
                        </form>
                        <form method="POST" data-confirm="Hapus fasilitas ini?"><?= csrf_field() ?><input type="hidden" name="action" value="facility-delete"><input type="hidden" name="id" value="<?= $facility['id'] ?>">
                            <button class="text-xs font-semibold text-red-600 hover:underline">Hapus fasilitas</button></form>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>

        <form method="POST" class="space-y-2 border-t border-gray-100 pt-5">
            <?= csrf_field() ?><input type="hidden" name="action" value="facility-save">
            <p class="font-semibold">Tambah fasilitas</p>
            <input name="judul" maxlength="150" placeholder="Nama fasilitas" class="inp" required>
            <textarea name="deskripsi" rows="3" maxlength="1000" placeholder="Deskripsi singkat" class="inp" required></textarea>
            <div class="en-box p-2 space-y-2">
                <input name="judul_en" maxlength="150" placeholder="Title (English, optional)" class="inp">
                <textarea name="deskripsi_en" rows="2" maxlength="1000" placeholder="Description (English, optional)" class="inp"></textarea>
            </div>
            <div class="flex items-center gap-2">
                <input type="number" name="urutan" min="0" value="<?= count($facilities) + 1 ?>" class="inp !w-24" aria-label="Urutan">
                <button class="btn btn-primary btn-sm">+ Tambah</button>
            </div>
        </form>
    </section>
</div>

<?php require '_footer.php'; ?>
