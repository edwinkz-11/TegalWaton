<?php
require_once '../includes/init.php';
require_admin();

$today = date('Y-m-d');
$monthStart = date('Y-m-01 00:00:00');

$messagesThisMonth = (int) query_value('SELECT COUNT(*) FROM messages WHERE created_at >= ?', [$monthStart]);
$unread = (int) query_value('SELECT COUNT(*) FROM messages WHERE dibaca = 0');
$activeDestinations = (int) query_value("SELECT COUNT(*) FROM wisata WHERE status = 'aktif'");
$visitors = (int) setting('total_visitor', '0');
$upcomingEvents = query_all("SELECT * FROM events WHERE status = 'active' AND tanggal >= ? ORDER BY tanggal LIMIT 4", [$today]);
$draftEvents = (int) query_value("SELECT COUNT(*) FROM events WHERE status = 'draft'");
$mediaCount = (int) query_value('SELECT COUNT(*) FROM galleries');

$months = [];
for ($i = 5; $i >= 0; $i--) {
    $months[date('Y-m', strtotime("first day of -$i month"))] = 0;
}
foreach (query_all('SELECT created_at FROM messages WHERE created_at >= ?', [array_key_first($months) . '-01 00:00:00']) as $row) {
    $key = substr($row['created_at'], 0, 7);
    if (isset($months[$key])) {
        $months[$key]++;
    }
}
$maxMonth = max(1, max($months));

$subjectCounts = array_fill_keys(SUBJEK_PESAN, 0);
foreach (query_all('SELECT subjek, COUNT(*) AS n FROM messages GROUP BY subjek') as $row) {
    $subjectCounts[$row['subjek']] = (int) $row['n'];
}
$totalMessages = max(1, array_sum($subjectCounts));

$askedDestinations = query_all("SELECT w.id, w.nama, w.gambar, COUNT(m.id) AS n FROM wisata w LEFT JOIN messages m ON m.wisata_id = w.id
                                WHERE w.status = 'aktif' GROUP BY w.id, w.nama, w.gambar ORDER BY n DESC, w.urutan LIMIT 5");
$latestMessages = query_all('SELECT * FROM messages ORDER BY created_at DESC, id DESC LIMIT 5');

$hour = (int) date('G');
$greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
$dayName = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][(int) date('w')];

$pageTitle = 'Dashboard';
$adminMenu = 'dashboard';
require '_header.php';
?>

<section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-dark to-brand-deep text-white p-7 lg:p-9 mb-7">
    <div class="absolute -right-10 -top-16 w-72 h-72 rounded-full bg-white/10"></div>
    <div class="relative flex flex-col lg:flex-row lg:items-end justify-between gap-6">
        <div>
            <p class="text-white/70 text-xs font-semibold"><?= $dayName ?>, <?= format_date($today) ?></p>
            <h2 class="text-2xl lg:text-3xl font-extrabold mt-1"><?= $greeting ?>, <?= e(explode(' ', $user['nama'])[0]) ?> 👋</h2>
            <p class="text-white/80 mt-2 max-w-xl">
                <?= $unread ? "Ada <b>$unread pesan</b> yang belum dibaca." : 'Semua pesan sudah dibaca.' ?>
                <?= $pendingUsers ? " <b>$pendingUsers akun</b> menunggu persetujuan." : '' ?>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="wisata-form.php" class="btn bg-white text-brand-deep hover:bg-brand-light">+ Destinasi</a>
            <a href="event-form.php" class="btn bg-white/15 hover:bg-white/25">+ Event</a>
            <a href="galeri.php" class="btn bg-white/15 hover:bg-white/25">+ Galeri</a>
        </div>
    </div>
</section>

<section class="grid grid-cols-2 xl:grid-cols-4 gap-4 lg:gap-5 mb-7">
    <?php foreach ([
        ['Pesan bulan ini', $messagesThisMonth, 'dari pengunjung website', 'bg-emerald-50 text-emerald-700', 'pesan', 'pesan.php'],
        ['Belum dibaca', $unread, $unread ? 'Perlu dibalas' : 'Tidak ada antrean', $unread ? 'bg-amber-50 text-amber-700' : 'bg-gray-100 text-gray-600', 'pesan', 'pesan.php?status=baru'],
        ['Destinasi aktif', $activeDestinations, count($upcomingEvents) . ' event mendatang', 'bg-sky-50 text-sky-700', 'wisata', 'wisata.php'],
        ['Pengunjung website', short_number($visitors), $mediaCount . ' foto & video di galeri', 'bg-violet-50 text-violet-700', 'galeri', 'galeri.php'],
    ] as [$label, $value, $hint, $tone, $icon, $href]): ?>
        <a href="<?= $href ?>" class="card p-5 hover:shadow-md transition">
            <div class="flex items-start justify-between">
                <p class="text-xs font-semibold text-gray-500"><?= $label ?></p>
                <span class="w-9 h-9 rounded-xl flex items-center justify-center <?= $tone ?>"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><?= $icons[$icon] ?></svg></span>
            </div>
            <p class="text-3xl font-extrabold text-gray-900 mt-2"><?= e($value) ?></p>
            <p class="text-xs text-gray-500 mt-1"><?= e($hint) ?></p>
        </a>
    <?php endforeach; ?>
</section>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5 lg:gap-6">
    <section class="card p-6 xl:col-span-2">
        <div class="flex justify-between items-center mb-6">
            <div><h2 class="font-bold text-gray-900">Tren pesan masuk</h2><p class="text-xs text-gray-500">Jumlah pesan per bulan (6 bulan terakhir)</p></div>
            <a href="pesan.php" class="text-xs font-bold text-brand-dark hover:underline">Detail →</a>
        </div>
        <div class="flex items-end gap-3 sm:gap-6 h-52" role="img" aria-label="Grafik pesan masuk per bulan">
            <?php foreach ($months as $month => $count): $height = $count ? max(6, round($count / $maxMonth * 100)) : 2; ?>
                <div class="flex-1 flex flex-col items-center justify-end h-full gap-2">
                    <span class="text-xs font-bold text-gray-700"><?= $count ?: '' ?></span>
                    <div class="w-full max-w-[56px] rounded-t-lg <?= $month === date('Y-m') ? 'bg-brand-dark' : 'bg-brand/35' ?>" style="height:<?= $height ?>%" title="<?= $count ?> pesan"></div>
                    <span class="text-[11px] text-gray-500 font-semibold"><?= month_short((int) substr($month, 5)) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-6 pt-5 border-t border-gray-100">
            <?php foreach ($subjectCounts as $subject => $count): ?>
                <div>
                    <p class="text-[11px] text-gray-500"><?= t('subject.' . $subject) ?></p>
                    <div class="flex items-center gap-2 mt-1">
                        <div class="flex-1 h-1.5 bg-gray-100 rounded-full overflow-hidden"><div class="h-full bg-brand" style="width:<?= round($count / $totalMessages * 100) ?>%"></div></div>
                        <span class="text-xs font-bold"><?= $count ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="card p-6">
        <div class="flex justify-between items-center mb-5">
            <h2 class="font-bold text-gray-900">Paling banyak ditanyakan</h2>
            <a href="wisata.php" class="text-xs font-bold text-brand-dark hover:underline">Kelola →</a>
        </div>
        <?php if (!$askedDestinations): ?><p class="text-gray-500">Belum ada destinasi aktif.</p><?php endif; ?>
        <ol class="space-y-4">
            <?php foreach ($askedDestinations as $i => $wisata): ?>
                <li class="flex items-center gap-3">
                    <span class="w-5 text-xs font-bold text-gray-400"><?= $i + 1 ?></span>
                    <img src="<?= media_url($wisata['gambar'], $wisata['nama']) ?>" alt="" class="w-11 h-11 rounded-xl object-cover">
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-gray-900 truncate"><?= e($wisata['nama']) ?></p>
                        <p class="text-xs text-gray-500"><?= (int) $wisata['n'] ?> pesan terkait</p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>

    <section class="card p-6 xl:col-span-2">
        <div class="flex justify-between items-center mb-4">
            <h2 class="font-bold text-gray-900">Pesan terbaru</h2>
            <a href="pesan.php" class="text-xs font-bold text-brand-dark hover:underline">Semua →</a>
        </div>
        <?php if (!$latestMessages): ?><p class="text-gray-500">Belum ada pesan. Pesan dari halaman Kontak akan muncul di sini.</p><?php endif; ?>
        <ul class="divide-y divide-gray-100">
            <?php foreach ($latestMessages as $message): ?>
                <li class="py-3 flex gap-3">
                    <div class="w-9 h-9 rounded-full bg-brand-light text-brand-deep font-bold flex items-center justify-center shrink-0"><?= e(mb_strtoupper(mb_substr($message['nama'], 0, 1))) ?></div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-semibold text-gray-900"><?= e($message['nama']) ?></p>
                            <span class="text-[10px] font-bold bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full"><?= t('subject.' . $message['subjek']) ?></span>
                            <?php if (!$message['dibaca']): ?><span class="text-[10px] font-bold bg-red-500 text-white px-2 py-0.5 rounded-full">BARU</span><?php endif; ?>
                            <span class="text-[11px] text-gray-400 ml-auto"><?= time_ago($message['created_at']) ?></span>
                        </div>
                        <p class="text-gray-600 text-[13px] truncate"><?= e($message['pesan']) ?></p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="card p-6">
        <div class="flex justify-between items-center mb-4">
            <h2 class="font-bold text-gray-900">Event mendatang</h2>
            <a href="event.php" class="text-xs font-bold text-brand-dark hover:underline">Kelola →</a>
        </div>
        <?php if (!$upcomingEvents): ?><p class="text-gray-500">Belum ada event terjadwal.</p><?php endif; ?>
        <ul class="space-y-3">
            <?php foreach ($upcomingEvents as $event): ?>
                <li class="flex gap-3 items-center">
                    <div class="w-11 h-11 rounded-xl bg-brand-light text-brand-deep flex flex-col items-center justify-center shrink-0">
                        <span class="text-sm font-extrabold leading-none"><?= date('d', strtotime($event['tanggal'])) ?></span>
                        <span class="text-[9px] font-bold uppercase"><?= month_short((int) date('n', strtotime($event['tanggal']))) ?></span>
                    </div>
                    <div class="min-w-0"><p class="font-semibold truncate"><?= e($event['judul']) ?></p><p class="text-xs text-gray-500 truncate"><?= e($event['lokasi']) ?></p></div>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($draftEvents): ?><p class="text-xs text-gray-500 mt-4"><?= $draftEvents ?> event masih berstatus draft.</p><?php endif; ?>
    </section>
</div>

<?php require '_footer.php'; ?>
