<?php
require_once 'includes/init.php';

$today = date('Y-m-d');
$events = array_merge(
    query_all("SELECT e.*, w.nama AS wisata_nama, w.nama_en AS wisata_nama_en, w.slug AS wisata_slug FROM events e LEFT JOIN wisata w ON w.id = e.wisata_id AND w.status = 'aktif' WHERE e.status = 'active' AND e.tanggal >= ? ORDER BY e.tanggal", [$today]),
    query_all("SELECT e.*, w.nama AS wisata_nama, w.nama_en AS wisata_nama_en, w.slug AS wisata_slug FROM events e LEFT JOIN wisata w ON w.id = e.wisata_id AND w.status = 'aktif' WHERE e.status = 'active' AND e.tanggal < ? ORDER BY e.tanggal DESC LIMIT 6", [$today])
);

$pageTitle = t('event.title') . ' - ' . t('site.name');
$activeMenu = 'event';
require 'includes/header.php';
?>

<div class="pt-20"></div>

<main class="flex flex-col md:flex-row min-h-[calc(100vh-5rem)]">
    <div class="hidden md:block md:w-[36%] relative">
        <div class="sticky top-20 h-[calc(100vh-5rem)]">
            <img src="<?= site_photo('foto_event') ?>" alt="<?= t('event.side_alt') ?>" class="w-full h-full object-cover">
        </div>
    </div>

    <div class="flex-1 px-6 md:px-8 lg:pr-16 py-14">
        <h1 class="sr-only"><?= t('event.title') ?></h1>
        <?php if (!$events): ?>
            <p class="text-center text-gray-500 py-24"><?= t('event.empty') ?></p>
        <?php else: ?>
        <div class="relative pl-24 space-y-16">
            <div class="absolute left-10 top-10 bottom-10 w-px bg-gray-300"></div>
            <?php foreach ($events as $event):
                $title = tr($event, 'judul');
                $isPast = $event['tanggal'] < $today;
                $ticketState = $isPast ? 'past' : $event['status_tiket']; ?>
                <article id="event-<?= $event['id'] ?>" class="relative scroll-mt-28 <?= $isPast ? 'opacity-70' : '' ?>">
                    <div class="absolute -left-24 top-0 w-20 h-20 <?= $isPast ? 'bg-gray-400' : 'bg-brand-dark' ?> text-white rounded-md flex flex-col items-center justify-center shadow">
                        <span class="text-2xl font-bold leading-none"><?= date('d', strtotime($event['tanggal'])) ?></span>
                        <span class="text-xs font-semibold uppercase tracking-wide mt-1"><?= month_short((int) date('n', strtotime($event['tanggal']))) ?></span>
                    </div>
                    <div class="absolute -left-4 top-10 w-4 h-px bg-gray-300"></div>

                    <div class="bg-white rounded-xl border border-gray-100 shadow-sm hover:shadow-md transition flex flex-col sm:flex-row overflow-hidden">
                        <div class="sm:w-[42%] shrink-0 bg-white flex items-center justify-center">
                            <?php if ($event['gambar']): ?>
                                <img src="<?= media_url($event['gambar'], $title) ?>" alt="<?= e($title) ?>" data-zoom data-group="event" class="w-full h-60 object-contain p-4 cursor-zoom-in">
                            <?php else: ?>
                                <img src="<?= placeholder($title) ?>" alt="" class="w-full h-60 object-cover">
                            <?php endif; ?>
                        </div>
                        <div class="p-6 lg:p-8">
                            <div class="flex flex-wrap gap-2 mb-3 text-xs">
                                <span class="<?= $event['kategori'] === 'sports' ? 'bg-emerald-50 text-emerald-800' : 'bg-indigo-50 text-indigo-800' ?> font-semibold px-3 py-1 rounded-full"><?= e(event_category_label($event['kategori'])) ?></span>
                                <?php if (tr($event, 'label')): ?><span class="bg-gray-100 text-gray-700 px-3 py-1 rounded-full"><?= e(tr($event, 'label')) ?></span><?php endif; ?>
                                <?php if ($event['jam']): ?><span class="bg-gray-100 text-gray-700 px-3 py-1 rounded-full">🕑 <?= e($event['jam']) ?></span><?php endif; ?>
                                <?php if ($event['wisata_slug']): ?>
                                    <a href="wisata.php?slug=<?= e($event['wisata_slug']) ?>" class="bg-brand-light text-brand-deep font-semibold px-3 py-1 rounded-full hover:underline">📍 <?= e(tr(['nama' => $event['wisata_nama'], 'nama_en' => $event['wisata_nama_en']], 'nama')) ?></a>
                                <?php elseif (tr($event, 'lokasi')): ?>
                                    <span class="bg-gray-100 text-gray-700 px-3 py-1 rounded-full">📍 <?= e(tr($event, 'lokasi')) ?></span>
                                <?php endif; ?>
                                <?php if (tr($event, 'harga')): ?><span class="bg-gray-100 text-gray-700 px-3 py-1 rounded-full">🎟️ <?= e(tr($event, 'harga')) ?></span><?php endif; ?>
                            </div>
                            <h2 class="text-2xl lg:text-3xl font-bold text-gray-900 mb-2"><?= e($title) ?></h2>
                            <p class="text-xs text-gray-500 mb-3"><?= format_date($event['tanggal']) ?></p>
                            <p class="text-gray-600 leading-relaxed mb-5 event-desc line-clamp-3"><?= nl2br(e(tr($event, 'deskripsi'))) ?></p>
                            <div class="flex flex-wrap items-center gap-4">
                                <?php if ($ticketState === 'open'): ?>
                                    <a href="kontak.php?event=<?= $event['id'] ?>" class="px-6 py-2 rounded-full text-sm font-bold bg-brand-deep text-white hover:bg-brand-dark transition"><?= t('event.ask_ticket') ?></a>
                                <?php else: ?>
                                    <span class="px-6 py-2 rounded-full text-sm font-bold bg-gray-100 text-gray-500"><?= t('event.ticket_' . $ticketState) ?></span>
                                <?php endif; ?>
                                <button type="button" class="toggle-desc text-sm font-bold text-brand-deep hover:underline" data-more="<?= t('event.more') ?>" data-less="<?= t('event.less') ?>"><?= t('event.more') ?></button>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php require 'includes/footer.php'; ?>
