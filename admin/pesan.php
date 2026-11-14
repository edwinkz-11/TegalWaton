<?php
require_once '../includes/init.php';
require_admin();

$filterKeys = ['status', 'subjek', 'wisata', 'q', 'page'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int) ($_POST['id'] ?? 0);
    switch ($_POST['action'] ?? '') {
        case 'toggle-read':
            execute('UPDATE messages SET dibaca = 1 - dibaca WHERE id = ?', [$id]);
            break;
        case 'read-all':
            $count = execute('UPDATE messages SET dibaca = 1 WHERE dibaca = 0');
            flash('success', $count . ' pesan ditandai sudah dibaca.');
            break;
        case 'delete':
            if (execute('DELETE FROM messages WHERE id = ?', [$id])) {
                flash('success', 'Pesan dihapus.');
            }
            break;
        case 'delete-read':
            $count = execute('DELETE FROM messages WHERE dibaca = 1 AND created_at < ?', [date('Y-m-d H:i:s', strtotime('-90 days'))]);
            flash('success', $count ? "$count pesan lama yang sudah dibaca dihapus." : 'Tidak ada pesan lama (> 90 hari) yang sudah dibaca.');
            break;
    }
    redirect('pesan.php?' . http_build_query(array_intersect_key($_GET, array_flip($filterKeys))));
}

$status = in_array($_GET['status'] ?? '', ['baru', 'dibaca'], true) ? $_GET['status'] : '';
$subject = in_array($_GET['subjek'] ?? '', SUBJEK_PESAN, true) ? $_GET['subjek'] : '';
$destinationId = (int) ($_GET['wisata'] ?? 0);
$search = trim((string) ($_GET['q'] ?? ''));

$conditions = [];
$params = [];
if ($status)        { $conditions[] = 'm.dibaca = ?'; $params[] = $status === 'dibaca' ? 1 : 0; }
if ($subject)       { $conditions[] = 'm.subjek = ?'; $params[] = $subject; }
if ($destinationId) { $conditions[] = 'm.wisata_id = ?'; $params[] = $destinationId; }
if ($search !== '') { $conditions[] = '(m.nama LIKE ? OR m.kontak LIKE ? OR m.pesan LIKE ?)'; array_push($params, "%$search%", "%$search%", "%$search%"); }
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

if (($_GET['export'] ?? '') === 'csv') {
    $rows = array_map(fn($m) => [$m['created_at'], $m['nama'], $m['kontak'], $m['subjek'], $m['wisata_nama'] ?? '', $m['event_judul'] ?? '', $m['pesan'], $m['dibaca'] ? 'Ya' : 'Belum'],
        query_all("SELECT m.*, w.nama AS wisata_nama, e.judul AS event_judul FROM messages m LEFT JOIN wisata w ON w.id = m.wisata_id LEFT JOIN events e ON e.id = m.event_id $where ORDER BY m.created_at DESC", $params));
    send_csv('pesan-tegalwaton-' . date('Ymd') . '.csv', ['Waktu', 'Nama', 'Kontak', 'Keperluan', 'Destinasi', 'Event', 'Pesan', 'Dibaca'], $rows);
}

$total = (int) query_value("SELECT COUNT(*) FROM messages m $where", $params);
[$page, $pages, $offset] = paginate($total, 15, (int) ($_GET['page'] ?? 1));
$messages = query_all("SELECT m.*, w.nama AS wisata_nama, w.slug AS wisata_slug, e.judul AS event_judul FROM messages m
                       LEFT JOIN wisata w ON w.id = m.wisata_id LEFT JOIN events e ON e.id = m.event_id
                       $where ORDER BY m.dibaca, m.created_at DESC, m.id DESC LIMIT 15 OFFSET $offset", $params);
$destinations = query_all('SELECT id, nama FROM wisata ORDER BY nama');
$counts = ['' => (int) query_value('SELECT COUNT(*) FROM messages'), 'baru' => (int) query_value('SELECT COUNT(*) FROM messages WHERE dibaca = 0')];
$filters = array_filter(['status' => $status, 'subjek' => $subject, 'wisata' => $destinationId ?: '', 'q' => $search]);
$link = fn(array $changes) => '?' . http_build_query(array_filter(array_merge($filters, $changes), fn($value) => $value !== '' && $value !== null));

$pageTitle = 'Pesan Masuk';
$adminMenu = 'pesan';
$pageActions = '<a href="' . e($link(['export' => 'csv', 'page' => ''])) . '" class="btn btn-ghost">⬇ Ekspor CSV</a>';
require '_header.php';
?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <p class="text-gray-600 max-w-2xl">Pertanyaan, permintaan tiket event, dan kunjungan rombongan dari halaman Kontak. Balas langsung lewat WhatsApp atau email pengirim.</p>
    <div class="flex gap-2">
        <?php if ($unreadMessages): ?>
            <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="read-all"><button class="btn btn-ghost btn-sm">Tandai semua dibaca</button></form>
        <?php endif; ?>
        <form method="POST" data-confirm="Hapus semua pesan yang sudah dibaca dan berumur lebih dari 90 hari?"><?= csrf_field() ?><input type="hidden" name="action" value="delete-read"><button class="btn btn-ghost btn-sm">Bersihkan pesan lama</button></form>
    </div>
</div>

<form method="GET" class="card p-4 mb-6 flex flex-wrap items-end gap-3">
    <div class="flex gap-1 bg-gray-50 p-1 rounded-xl border border-gray-200 self-center">
        <?php foreach (['' => 'Semua', 'baru' => 'Belum dibaca', 'dibaca' => 'Sudah dibaca'] as $value => $label): ?>
            <a href="<?= $link(['status' => $value, 'page' => '']) ?>" class="px-3 py-1.5 rounded-lg text-xs font-bold <?= $status === $value ? 'bg-brand-dark text-white' : 'text-gray-600 hover:bg-white' ?>"><?= $label ?><?= isset($counts[$value]) ? ' (' . $counts[$value] . ')' : '' ?></a>
        <?php endforeach; ?>
    </div>
    <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <div><label class="block text-xs font-semibold text-gray-500 mb-1" for="subjek">Keperluan</label>
        <select id="subjek" name="subjek" class="inp" data-auto-submit><option value="">Semua</option><?php foreach (SUBJEK_PESAN as $key): ?><option value="<?= $key ?>" <?= $subject === $key ? 'selected' : '' ?>><?= t('subject.' . $key) ?></option><?php endforeach; ?></select></div>
    <div><label class="block text-xs font-semibold text-gray-500 mb-1" for="wisata">Destinasi</label>
        <select id="wisata" name="wisata" class="inp" data-auto-submit><option value="">Semua</option><?php foreach ($destinations as $destination): ?><option value="<?= $destination['id'] ?>" <?= $destinationId === (int) $destination['id'] ? 'selected' : '' ?>><?= e($destination['nama']) ?></option><?php endforeach; ?></select></div>
    <div class="flex-1 min-w-[180px]"><label class="block text-xs font-semibold text-gray-500 mb-1" for="q">Cari</label><input id="q" name="q" value="<?= e($search) ?>" placeholder="Nama, kontak, atau isi pesan" class="inp"></div>
    <button class="btn btn-primary">Cari</button>
    <?php if ($filters): ?><a href="pesan.php" class="btn btn-ghost">Reset</a><?php endif; ?>
</form>

<?php if (!$messages): ?>
    <div class="card p-12 text-center text-gray-500"><?= $filters ? 'Tidak ada pesan yang cocok dengan filter.' : 'Belum ada pesan masuk.' ?></div>
<?php endif; ?>

<div class="space-y-4">
    <?php foreach ($messages as $message):
        $isEmail = (bool) filter_var($message['kontak'], FILTER_VALIDATE_EMAIL);
        $reply = 'Halo ' . $message['nama'] . ', terima kasih telah menghubungi Desa Wisata Tegalwaton. ';
        $replyLink = $isEmail
            ? 'mailto:' . $message['kontak'] . '?subject=' . rawurlencode('Balasan Desa Wisata Tegalwaton') . '&body=' . rawurlencode($reply)
            : 'https://wa.me/' . whatsapp_number($message['kontak']) . '?text=' . rawurlencode($reply); ?>
        <article class="card p-5 <?= $message['dibaca'] ? '' : '!border-brand/40 !bg-brand-light/50' ?>">
            <div class="flex flex-wrap justify-between gap-3 mb-3">
                <div>
                    <p class="font-semibold text-gray-900 flex flex-wrap items-center gap-2">
                        <?= e($message['nama']) ?>
                        <span class="text-[10px] font-bold bg-gray-100 text-gray-700 px-2 py-0.5 rounded-full"><?= t('subject.' . $message['subjek']) ?></span>
                        <?php if (!$message['dibaca']): ?><span class="text-[10px] bg-red-500 text-white rounded-full px-2 py-0.5">BARU</span><?php endif; ?>
                    </p>
                    <p class="text-xs text-gray-600 mt-0.5"><?= e($message['kontak']) ?> · <?= format_date($message['created_at']) ?>, <?= date('H:i', strtotime($message['created_at'])) ?> (<?= time_ago($message['created_at']) ?>)</p>
                    <?php if ($message['wisata_nama'] || $message['event_judul']): ?>
                        <p class="text-xs mt-1 flex flex-wrap gap-2">
                            <?php if ($message['wisata_nama']): ?><a href="../wisata.php?slug=<?= e($message['wisata_slug']) ?>" target="_blank" class="text-brand-dark font-semibold hover:underline">📍 <?= e($message['wisata_nama']) ?></a><?php endif; ?>
                            <?php if ($message['event_judul']): ?><span class="text-indigo-700 font-semibold">🎟️ <?= e($message['event_judul']) ?></span><?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>
                <div class="flex items-center gap-3 text-xs font-semibold">
                    <a href="<?= e($replyLink) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Balas via <?= $isEmail ? 'Email' : 'WhatsApp' ?></a>
                    <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="toggle-read"><input type="hidden" name="id" value="<?= $message['id'] ?>">
                        <button class="text-gray-600 hover:underline"><?= $message['dibaca'] ? 'Tandai belum dibaca' : 'Tandai dibaca' ?></button></form>
                    <form method="POST" data-confirm="Hapus pesan dari <?= e($message['nama']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $message['id'] ?>">
                        <button class="text-red-600 hover:underline">Hapus</button></form>
                </div>
            </div>
            <p class="text-gray-800 whitespace-pre-line"><?= e($message['pesan']) ?></p>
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
