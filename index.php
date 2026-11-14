<?php
require_once 'includes/init.php';

$featured = query_all("SELECT * FROM wisata WHERE status = 'aktif' ORDER BY unggulan DESC, urutan, id LIMIT 3");
$upcoming = query_all("SELECT * FROM events WHERE status = 'active' AND tanggal >= ? ORDER BY tanggal LIMIT 3", [date('Y-m-d')]);
$photos = query_all("SELECT * FROM galleries WHERE tipe = 'foto' ORDER BY created_at DESC, id DESC LIMIT 5");
$destinationCount = (int) query_value("SELECT COUNT(*) FROM wisata WHERE status = 'aktif'");

$pageTitle = t('site.name');
$activeMenu = 'home';
require 'includes/header.php';
?>

<section class="relative w-full min-h-screen flex items-center">
    <div class="absolute inset-0 bg-cover bg-center" style="background-image:url('<?= site_photo('foto_hero') ?>')"></div>
    <div class="absolute inset-0 bg-gradient-to-r from-black/65 via-black/25 to-transparent"></div>

    <div class="relative z-10 max-w-7xl w-full mx-auto px-6 lg:px-12 pt-24 pb-32">
        <p class="text-white text-xs font-bold tracking-[0.15em] mb-6 uppercase"><?= t('home.eyebrow') ?></p>
        <h1 class="text-5xl md:text-7xl text-white font-serif font-bold mb-8 leading-tight"><?= t('site.name') ?></h1>
        <p class="text-white/95 font-serif font-medium max-w-md text-lg leading-relaxed mb-10 drop-shadow"><?= t('home.lead') ?></p>
        <div class="flex flex-wrap gap-3">
            <a href="wisata.php" class="bg-white text-gray-900 px-6 py-3 rounded-md text-xs font-bold tracking-wider hover:bg-gray-100 transition"><?= t('home.cta_explore') ?></a>
            <a href="event.php" class="border border-white/70 text-white px-6 py-3 rounded-md text-xs font-bold tracking-wider hover:bg-white hover:text-gray-900 transition"><?= t('home.cta_events') ?></a>
        </div>
    </div>

    <div class="absolute bottom-0 inset-x-0 z-10 translate-y-1/2 px-6">
        <dl class="max-w-5xl mx-auto bg-white rounded-2xl shadow-xl grid grid-cols-2 md:grid-cols-4 divide-x divide-gray-100">
            <?php foreach ([
                [$destinationCount, t('home.stat_destinations')],
                [count($upcoming) ?: '-', t('home.stat_events')],
                [number_format((int) setting('stat_hektar')), t('home.stat_area')],
                [number_format((int) setting('stat_penduduk')) . '+', t('home.stat_population')],
            ] as $i => [$value, $label]): ?>
                <div class="text-center py-5 px-3 <?= $i >= 2 ? 'border-t md:border-t-0 border-gray-100' : '' ?>">
                    <dd class="text-2xl md:text-3xl font-extrabold text-brand-deep"><?= e($value) ?></dd>
                    <dt class="text-[11px] uppercase tracking-wider text-gray-500 font-semibold mt-1"><?= $label ?></dt>
                </div>
            <?php endforeach; ?>
        </dl>
    </div>
</section>

<section class="max-w-7xl mx-auto px-6 lg:px-12 pt-36 pb-20">
    <?php section_heading(t('home.featured_eyebrow'), t('home.featured_title'), t('home.featured_link'), 'wisata.php', t('home.featured_sub')); ?>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach ($featured as $wisata) destination_card($wisata, 'h-64'); ?>
    </div>
</section>

<section class="bg-brand-light/60 py-20">
    <div class="max-w-7xl mx-auto px-6 lg:px-12">
        <?php section_heading(t('home.events_eyebrow'), t('home.events_title'), t('home.events_link'), 'event.php'); ?>
        <?php if (!$upcoming): ?>
            <p class="text-gray-600 bg-white rounded-2xl p-8 text-center"><?= t('event.empty') ?></p>
        <?php endif; ?>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php foreach ($upcoming as $event): ?>
                <article class="bg-white rounded-2xl p-6 flex gap-5 shadow-sm hover:shadow-md transition">
                    <div class="w-16 h-16 shrink-0 bg-brand-dark text-white rounded-xl flex flex-col items-center justify-center">
                        <span class="text-xl font-bold leading-none"><?= date('d', strtotime($event['tanggal'])) ?></span>
                        <span class="text-[11px] uppercase font-semibold mt-0.5"><?= month_short((int) date('n', strtotime($event['tanggal']))) ?></span>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-bold text-gray-900 leading-snug"><?= e(tr($event, 'judul')) ?></h3>
                        <p class="text-xs text-gray-500 mt-1"><?= e(tr($event, 'lokasi')) ?><?= $event['jam'] ? ' · ' . e($event['jam']) : '' ?></p>
                        <?php if ($event['status_tiket'] === 'open'): ?>
                            <a href="kontak.php?event=<?= $event['id'] ?>" class="inline-block mt-3 text-xs font-bold text-white bg-brand-deep px-4 py-1.5 rounded-full hover:bg-brand-dark"><?= t('event.ask_ticket') ?></a>
                        <?php else: ?>
                            <span class="inline-block mt-3 text-xs font-bold text-gray-600 bg-gray-100 px-4 py-1.5 rounded-full"><?= t('event.ticket_' . $event['status_tiket']) ?></span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if (count($photos) >= 3): ?>
<section class="max-w-7xl mx-auto px-6 lg:px-12 py-20">
    <?php section_heading(t('home.gallery_eyebrow'), t('home.gallery_title'), t('home.gallery_link'), 'galeri.php'); ?>
    <?php $mosaic = count($photos) >= 5; ?>
    <div class="grid gap-4 <?= $mosaic ? 'grid-cols-2 md:grid-cols-4 md:grid-rows-2 md:h-[440px]' : 'grid-cols-2 md:grid-cols-3' ?>">
        <?php foreach ($photos as $i => $photo): $title = tr($photo, 'judul'); ?>
            <figure data-zoom data-group="home" data-caption="<?= e($title) ?>" data-src="<?= media_url($photo['file'], $title) ?>"
                    class="g-tile <?= $mosaic ? ($i === 0 ? 'col-span-2 row-span-2 h-72 md:h-auto' : 'h-40 md:h-auto') : 'h-56' ?>">
                <img src="<?= media_url($photo['file'], $title) ?>" alt="<?= e($title) ?>" loading="lazy" class="w-full h-full object-cover">
            </figure>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="max-w-7xl mx-auto px-6 lg:px-12 pb-24">
    <div class="relative overflow-hidden rounded-3xl bg-brand-deep text-white px-8 md:px-14 py-14 grid md:grid-cols-[1.4fr_1fr] gap-8 items-center">
        <div class="absolute -right-16 -top-16 w-72 h-72 rounded-full bg-brand/40 blur-2xl"></div>
        <div class="relative">
            <h2 class="text-3xl md:text-4xl font-serif font-bold mb-3"><?= t('home.cta_title') ?></h2>
            <p class="text-white/80 max-w-lg"><?= t('home.cta_text') ?></p>
        </div>
        <div class="relative flex flex-wrap gap-3 md:justify-end">
            <a href="kontak.php" class="bg-white text-brand-deep px-6 py-3 rounded-full font-bold hover:bg-brand-light transition"><?= t('home.cta_contact') ?></a>
            <?php if ($wa = wa_link(t('contact.wa_greeting'))): ?>
                <a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="border border-white/60 px-6 py-3 rounded-full font-bold hover:bg-white/10 transition">WhatsApp</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
