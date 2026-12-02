<?php
require_once 'includes/init.php';

$featured = query_all("SELECT * FROM wisata WHERE status = 'aktif' ORDER BY unggulan DESC, urutan, id LIMIT 3");
$upcoming = query_all("SELECT * FROM events WHERE status = 'active' AND tanggal >= ? ORDER BY tanggal LIMIT 3", [date('Y-m-d')]);
$photos = query_all("SELECT * FROM galleries WHERE tipe = 'foto' ORDER BY created_at DESC, id DESC LIMIT 5");
$destinationCount = (int) query_value("SELECT COUNT(*) FROM wisata WHERE status = 'aktif'");
$upcomingCount = (int) query_value("SELECT COUNT(*) FROM events WHERE status = 'active' AND tanggal >= ?", [date('Y-m-d')]);

$pageTitle = t('site.name');
$activeMenu = 'home';
require 'includes/header.php';
?>

<section class="relative w-full min-h-[560px] h-[78vh] flex items-end">
    <div class="absolute inset-0 bg-cover bg-center" style="background-image:url('<?= site_photo('foto_hero') ?>')"></div>
    <div class="absolute inset-0 bg-black/50"></div>

    <div class="relative z-10 max-w-7xl w-full mx-auto px-6 lg:px-12 pt-28 pb-16">
        <p class="text-white/85 text-sm font-medium mb-4"><?= t('home.eyebrow') ?></p>
        <h1 class="text-4xl md:text-6xl text-white font-serif font-semibold mb-5 leading-tight max-w-3xl"><?= t('site.name') ?></h1>
        <p class="text-white/90 max-w-xl text-lg leading-relaxed mb-8"><?= t('home.lead') ?></p>
        <div class="flex flex-wrap gap-3">
            <a href="wisata.php" class="btn btn-light"><?= t('home.cta_explore') ?></a>
            <a href="event.php" class="btn btn-ghost-light"><?= t('home.cta_events') ?></a>
        </div>
    </div>
</section>

<section class="border-b border-gray-200 bg-white" aria-label="<?= t('home.stats_label') ?>">
    <dl class="max-w-7xl mx-auto grid grid-cols-2 md:grid-cols-4 divide-x divide-gray-200">
        <?php foreach ([
            [$destinationCount, t('home.stat_destinations')],
            [$upcomingCount, t('home.stat_events')],
            [number_format((int) setting('stat_hektar')), t('home.stat_area')],
            [number_format((int) setting('stat_penduduk')) . '+', t('home.stat_population')],
        ] as $i => [$value, $label]): ?>
            <div class="px-6 py-6 <?= $i >= 2 ? 'border-t md:border-t-0 border-gray-200' : '' ?> <?= $i === 2 ? 'border-l-0' : '' ?>">
                <dd class="font-serif text-3xl font-semibold text-brand-deep"><?= e($value) ?></dd>
                <dt class="text-sm text-gray-600 mt-1"><?= $label ?></dt>
            </div>
        <?php endforeach; ?>
    </dl>
</section>

<section class="max-w-7xl mx-auto px-6 lg:px-12 pt-20 pb-16">
    <?php section_heading(t('home.featured_eyebrow'), t('home.featured_title'), t('home.featured_link'), 'wisata.php', t('home.featured_sub')); ?>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach ($featured as $wisata) destination_card($wisata, 'h-56'); ?>
    </div>
</section>

<section class="bg-gray-50 border-y border-gray-200 py-16">
    <div class="max-w-7xl mx-auto px-6 lg:px-12">
        <?php section_heading(t('home.events_eyebrow'), t('home.events_title'), t('home.events_link'), 'event.php'); ?>
        <?php if (!$upcoming): ?>
            <p class="text-gray-600 bg-white border border-gray-200 rounded p-8 text-center"><?= t('event.empty') ?></p>
        <?php endif; ?>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php foreach ($upcoming as $event): ?>
                <article class="bg-white border border-gray-200 rounded p-6 flex gap-5">
                    <div class="date-block">
                        <span class="text-2xl font-semibold leading-none"><?= date('d', strtotime($event['tanggal'])) ?></span>
                        <span class="text-xs uppercase font-medium mt-1"><?= month_short((int) date('n', strtotime($event['tanggal']))) ?></span>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-semibold text-gray-900 leading-snug"><?= e(tr($event, 'judul')) ?></h3>
                        <p class="text-sm text-gray-600 mt-1"><?= e(tr($event, 'lokasi')) ?><?= $event['jam'] ? ' &middot; ' . e($event['jam']) : '' ?></p>
                        <?php if ($event['status_tiket'] === 'open'): ?>
                            <a href="kontak.php?event=<?= $event['id'] ?>" class="btn btn-primary btn-sm mt-4"><?= t('event.ask_ticket') ?></a>
                        <?php else: ?>
                            <span class="inline-block mt-4 text-xs font-semibold text-gray-600 border border-gray-300 rounded px-3 py-1.5"><?= t('event.ticket_' . $event['status_tiket']) ?></span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if (count($photos) >= 3): ?>
<section class="max-w-7xl mx-auto px-6 lg:px-12 py-16">
    <?php section_heading(t('home.gallery_eyebrow'), t('home.gallery_title'), t('home.gallery_link'), 'galeri.php'); ?>
    <?php $mosaic = count($photos) >= 5; ?>
    <div class="grid gap-3 <?= $mosaic ? 'grid-cols-2 md:grid-cols-4 md:grid-rows-2 md:h-[440px]' : 'grid-cols-2 md:grid-cols-3' ?>">
        <?php foreach ($photos as $i => $photo): $title = tr($photo, 'judul'); ?>
            <figure data-zoom data-group="home" data-caption="<?= e($title) ?>" data-src="<?= media_url($photo['file'], $title) ?>"
                    class="g-tile <?= $mosaic ? ($i === 0 ? 'col-span-2 row-span-2 h-72 md:h-auto' : 'h-40 md:h-auto') : 'h-56' ?>">
                <img src="<?= media_url($photo['file'], $title) ?>" alt="<?= e($title) ?>" loading="lazy" class="w-full h-full object-cover">
            </figure>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="max-w-7xl mx-auto px-6 lg:px-12 pb-20">
    <div class="bg-brand-deep text-white rounded px-8 md:px-12 py-12 grid md:grid-cols-[1.4fr_1fr] gap-8 items-center">
        <div>
            <h2 class="text-3xl font-serif font-semibold mb-3"><?= t('home.cta_title') ?></h2>
            <p class="text-white/80 max-w-lg"><?= t('home.cta_text') ?></p>
        </div>
        <div class="flex flex-wrap gap-3 md:justify-end">
            <a href="kontak.php" class="btn btn-light"><?= t('home.cta_contact') ?></a>
            <?php if ($wa = wa_link(t('contact.wa_greeting'))): ?>
                <a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="btn btn-ghost-light">WhatsApp</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
