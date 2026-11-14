<?php
require_once '../includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $event = query_row('SELECT * FROM events WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    if (!$event) {
        flash('error', 'Event tidak ditemukan atau sudah dihapus.');
        redirect('event.php');
    }
    switch ($_POST['action'] ?? '') {
        case 'delete':
            execute('UPDATE messages SET event_id = NULL WHERE event_id = ?', [$event['id']]);
            execute('DELETE FROM events WHERE id = ?', [$event['id']]);
            delete_upload($event['gambar']);
            flash('success', 'Event "' . $event['judul'] . '" dihapus.');
            break;
        case 'toggle-status':
            $status = $event['status'] === 'active' ? 'draft' : 'active';
            execute('UPDATE events SET status = ? WHERE id = ?', [$status, $event['id']]);
            flash('success', '"' . $event['judul'] . '" sekarang ' . ($status === 'active' ? 'tampil di website.' : 'disembunyikan (draf).'));
            break;
        case 'duplicate':
            $copy = $event;
            unset($copy['id']);
            $copy['judul'] = mb_substr($event['judul'] . ' (salinan)', 0, 150);
            $copy['status'] = 'draft';
            $copy['tanggal'] = date('Y-m-d', strtotime($event['tanggal'] . ' +1 year'));
            $copy['created_at'] = db_now();
            execute('INSERT INTO events (' . implode(', ', array_keys($copy)) . ') VALUES (' . rtrim(str_repeat('?, ', count($copy)), ', ') . ')', array_values($copy));
            flash('success', 'Salinan dibuat sebagai draf untuk tahun depan. Periksa lalu aktifkan.');
            redirect('event-form.php?id=' . $pdo->lastInsertId());
    }
    redirect('event.php?' . http_build_query(array_intersect_key($_GET, array_flip(['q', 'kategori', 'status', 'waktu', 'page']))));
}

$search = trim((string) ($_GET['q'] ?? ''));
$category = in_array($_GET['kategori'] ?? '', KATEGORI_EVENT, true) ? $_GET['kategori'] : '';
$status = isset(STATUS_EVENT[$_GET['status'] ?? '']) ? $_GET['status'] : '';
$period = in_array($_GET['waktu'] ?? '', ['mendatang', 'selesai'], true) ? $_GET['waktu'] : '';
$today = date('Y-m-d');

$conditions = [];
$params = [];
if ($search !== '') { $conditions[] = '(judul LIKE ? OR judul_en LIKE ? OR lokasi LIKE ?)'; array_push($params, "%$search%", "%$search%", "%$search%"); }
if ($category)      { $conditions[] = 'kategori = ?'; $params[] = $category; }
if ($status)        { $conditions[] = 'status = ?'; $params[] = $status; }
if ($period)        { $conditions[] = $period === 'mendatang' ? 'tanggal >= ?' : 'tanggal < ?'; $params[] = $today; }
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$total = (int) query_value("SELECT COUNT(*) FROM events $where", $params);
[$page, $pages, $offset] = paginate($total, 10, (int) ($_GET['page'] ?? 1));
$events = query_all("SELECT * FROM events $where ORDER BY tanggal DESC, id DESC LIMIT 10 OFFSET $offset", $params);

$summary = [
    'Total event'      => (int) query_value('SELECT COUNT(*) FROM events'),
    'Mendatang'        => (int) query_value("SELECT COUNT(*) FROM events WHERE status = 'active' AND tanggal >= ?", [$today]),
    'Tiket dibuka'     => (int) query_value("SELECT COUNT(*) FROM events WHERE status = 'active' AND status_tiket = 'open' AND tanggal >= ?", [$today]),
    'Draf'             => (int) query_value("SELECT COUNT(*) FROM events WHERE status = 'draft'"),
];
$filters = array_filter(['q' => $search, 'kategori' => $category, 'status' => $status, 'waktu' => $period]);
$pageLink = fn(int $target) => '?' . http_build_query($filters + ['page' => $target]);

$pageTitle = 'Event';
$adminMenu = 'event';
$pageActions = '<a href="../event.php" target="_blank" class="btn btn-ghost">Lihat di website ↗</a><a href="event-export.php?' . e(http_build_query($filters)) . '" class="btn btn-ghost">⬇ Ekspor CSV</a><a href="event-form.php" class="btn btn-primary">+ Tambah Event</a>';
require '_header.php';
?>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <?php foreach ($summary as $label => $value): ?>
        <div class="card p-5"><p class="text-xs font-semibold text-gray-500"><?= $label ?></p><p class="text-2xl font-extrabold text-brand-deep mt-1"><?= $value ?></p></div>
    <?php endforeach; ?>
</div>

<form method="GET" class="card p-4 mb-6 flex flex-wrap items-end gap-3">
    <div class="flex-1 min-w-[200px]"><label class="block text-xs font-semibold text-gray-500 mb-1" for="q">Cari</label><input id="q" name="q" value="<?= e($search) ?>" placeholder="Nama atau lokasi event" class="inp"></div>
    <?php foreach ([
        'kategori' => ['Kategori', ['' => 'Semua'] + array_combine(KATEGORI_EVENT, array_map('event_category_label', KATEGORI_EVENT)), $category],
        'status'   => ['Status', ['' => 'Semua'] + STATUS_EVENT, $status],
        'waktu'    => ['Waktu', ['' => 'Semua', 'mendatang' => 'Mendatang', 'selesai' => 'Sudah lewat'], $period],
    ] as $name => [$label, $options, $current]): ?>
        <div><label class="block text-xs font-semibold text-gray-500 mb-1" for="<?= $name ?>"><?= $label ?></label>
            <select id="<?= $name ?>" name="<?= $name ?>" class="inp" data-auto-submit><?php foreach ($options as $value => $text): ?><option value="<?= $value ?>" <?= $current === $value ? 'selected' : '' ?>><?= $text ?></option><?php endforeach; ?></select></div>
    <?php endforeach; ?>
    <button class="btn btn-primary">Terapkan</button>
    <?php if ($filters): ?><a href="event.php" class="btn btn-ghost">Reset</a><?php endif; ?>
</form>

<div class="card overflow-hidden">
    <?php if (!$events): ?>
        <p class="p-12 text-center text-gray-500"><?= $filters ? 'Tidak ada event yang cocok dengan filter.' : 'Belum ada event.' ?></p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead class="bg-gray-50"><tr><th class="th px-5 py-3">Event</th><th class="th px-3 py-3">Tanggal</th><th class="th px-3 py-3">Kategori</th><th class="th px-3 py-3">Status</th><th class="th px-3 py-3">Tiket</th><th class="th px-5 py-3 text-right">Aksi</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($events as $event): $isPast = $event['tanggal'] < $today; ?>
                    <tr class="hover:bg-gray-50/70 align-middle">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <img src="<?= $event['gambar'] ? media_url($event['gambar'], $event['judul']) : placeholder($event['judul']) ?>" alt="" class="w-11 h-11 rounded-lg object-contain bg-white border border-gray-100">
                                <div>
                                    <p class="font-semibold text-gray-900"><?= e($event['judul']) ?><?php if (trim($event['judul_en']) === ''): ?> <span class="text-[10px] font-bold bg-amber-100 text-amber-800 px-1.5 rounded" title="Versi Inggris belum diisi">EN</span><?php endif; ?></p>
                                    <p class="text-xs text-gray-500"><?= e($event['lokasi']) ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap <?= $isPast ? 'text-gray-400' : '' ?>"><?= format_date($event['tanggal']) ?><?= $isPast ? '<br><span class="text-[10px]">sudah lewat</span>' : '' ?></td>
                        <td class="px-3 py-3"><span class="text-[10px] font-semibold px-2.5 py-1 rounded-full <?= $event['kategori'] === 'sports' ? 'bg-emerald-100 text-emerald-800' : 'bg-indigo-100 text-indigo-800' ?>"><?= e(event_category_label($event['kategori'])) ?></span></td>
                        <td class="px-3 py-3 font-medium <?= $event['status'] === 'active' ? 'text-brand-dark' : 'text-gray-500' ?>">● <?= STATUS_EVENT[$event['status']] ?? e($event['status']) ?></td>
                        <td class="px-3 py-3 text-xs"><?= STATUS_TIKET[$event['status_tiket']] ?? e($event['status_tiket']) ?></td>
                        <td class="px-5 py-3">
                            <div class="flex justify-end items-center gap-3 text-xs font-semibold whitespace-nowrap">
                                <a href="event-form.php?id=<?= $event['id'] ?>" class="text-blue-600 hover:underline">Ubah</a>
                                <?php foreach (['toggle-status' => $event['status'] === 'active' ? 'Jadikan draf' : 'Aktifkan', 'duplicate' => 'Duplikat'] as $action => $label): ?>
                                    <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $action ?>"><input type="hidden" name="id" value="<?= $event['id'] ?>"><button class="text-gray-600 hover:underline"><?= $label ?></button></form>
                                <?php endforeach; ?>
                                <form method="POST" data-confirm="Hapus event &quot;<?= e($event['judul']) ?>&quot;?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $event['id'] ?>"><button class="text-red-600 hover:underline">Hapus</button></form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="flex flex-wrap justify-between items-center gap-3 px-5 py-4 border-t border-gray-100">
        <p class="text-xs text-gray-500">Menampilkan <?= $offset + 1 ?>–<?= $offset + count($events) ?> dari <?= $total ?> event</p>
        <?php if ($pages > 1): ?>
            <nav class="flex gap-1.5" aria-label="Halaman">
                <?php for ($p = 1; $p <= $pages; $p++): ?>
                    <a href="<?= $pageLink($p) ?>" class="w-8 h-8 rounded-lg border flex items-center justify-center text-xs <?= $p === $page ? 'bg-brand-dark text-white border-brand-dark' : 'bg-white hover:bg-gray-50' ?>"><?= $p ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php require '_footer.php'; ?>
