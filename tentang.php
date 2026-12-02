<?php
require_once 'includes/init.php';

$missions = mission_items(setting_tr('misi'));
$facilities = query_all('SELECT * FROM fasilitas ORDER BY urutan, id');
$destinations = query_all("SELECT * FROM wisata WHERE status = 'aktif' ORDER BY unggulan DESC, urutan, id LIMIT 3");
$stats = [
    ['stat_penduduk', t('about.stat_population'), true],
    ['stat_hektar',   t('about.stat_area'),       false],
    ['stat_wisata',   t('about.stat_nature'),     false],
    ['stat_event',    t('about.stat_events'),     false],
];

$pageTitle = t('about.title') . ' - ' . t('site.name');
$activeMenu = 'tentang';
require 'includes/header.php';
?>

<div class="pt-20"></div>

<main>
<section class="page-hero">
    <div class="max-w-7xl mx-auto px-6 lg:px-12 py-14">
        <p class="text-sm text-white/70 mb-2"><?= t('about.eyebrow') ?></p>
        <h1 class="text-4xl font-serif font-semibold"><?= t('about.title') ?></h1>
    </div>
</section>

<section class="max-w-7xl mx-auto px-6 lg:px-12 py-16 grid grid-cols-1 lg:grid-cols-[1.1fr_1fr] gap-14 items-start">
    <div>
        <h2 class="font-serif text-2xl font-semibold text-gray-900 mb-3"><?= t('about.vision') ?></h2>
        <p class="text-lg leading-relaxed text-gray-800 mb-10"><?= e(setting_tr('visi')) ?></p>

        <h2 class="font-serif text-2xl font-semibold text-gray-900 mb-5"><?= t('about.mission') ?></h2>
        <ol class="divide-y divide-gray-200 border-y border-gray-200">
            <?php foreach ($missions as $i => [$field, $text]): ?>
                <li class="flex gap-5 py-4">
                    <span class="font-serif text-lg font-semibold text-brand w-8 shrink-0"><?= sprintf('%02d', $i + 1) ?></span>
                    <span class="text-gray-800 leading-relaxed"><?php if ($field): ?><strong class="font-semibold"><?= e($field) ?>:</strong> <?php endif; ?><?= e($text) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
    <figure>
        <img src="<?= site_photo('foto_gunung', true) ?>" alt="<?= t('about.photo_alt') ?>" class="w-full aspect-[4/5] object-cover rounded">
    </figure>
</section>

<?php if ($facilities): ?>
<section class="bg-gray-50 border-y border-gray-200 py-16">
    <div class="max-w-7xl mx-auto px-6 lg:px-12">
        <?php section_heading('', t('about.facilities')); ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <?php foreach ($facilities as $facility): ?>
                <article class="bg-white border border-gray-200 rounded p-6">
                    <h3 class="font-semibold text-gray-900"><?= e(tr($facility, 'judul')) ?></h3>
                    <p class="text-gray-600 text-sm leading-relaxed mt-2"><?= e(tr($facility, 'deskripsi')) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="max-w-7xl mx-auto px-6 lg:px-12 py-16 grid grid-cols-1 lg:grid-cols-2 gap-14 items-start">
    <div class="text-gray-800">
        <h2 class="font-serif text-2xl font-semibold text-gray-900"><?= t('about.government') ?></h2>
        <p class="font-semibold text-brand-dark mt-2 mb-6"><?= t('about.prima') ?></p>
        <p class="mb-5 leading-relaxed"><?= t('about.story_1') ?></p>
        <p class="leading-relaxed"><?= t('about.story_2') ?></p>
    </div>
    <figure class="border border-gray-200 rounded p-3 bg-white">
        <img src="<?= site_photo('foto_peta') ?>" alt="<?= t('about.map_alt') ?>" data-zoom data-caption="<?= t('about.map_alt') ?>"
             class="w-full aspect-[16/10] object-contain cursor-zoom-in">
        <figcaption class="text-gray-600 text-xs mt-2"><?= t('common.click_to_zoom') ?></figcaption>
    </figure>
</section>

<section class="border-y border-gray-200 bg-white" aria-label="<?= t('home.stats_label') ?>">
    <dl class="max-w-7xl mx-auto grid grid-cols-2 md:grid-cols-4 divide-x divide-gray-200">
        <?php foreach ($stats as $i => [$key, $label, $plus]): ?>
            <div class="px-6 py-8 <?= $i >= 2 ? 'border-t md:border-t-0 border-gray-200' : '' ?>">
                <dd class="font-serif text-4xl font-semibold text-brand-deep"><?= number_format((int) setting($key, '0')) ?><?= $plus ? '+' : '' ?></dd>
                <dt class="text-sm text-gray-600 mt-1"><?= $label ?></dt>
            </div>
        <?php endforeach; ?>
    </dl>
</section>

<section class="max-w-7xl mx-auto px-6 lg:px-12 py-16">
    <?php section_heading('', t('map.heading'), '', '', t('map.subtitle')); ?>
    <?php map_card(); ?>
</section>

<?php if ($destinations): ?>
<section class="max-w-7xl mx-auto px-6 lg:px-12 pb-20">
    <?php section_heading('', t('about.destinations'), t('home.featured_link'), 'wisata.php'); ?>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach ($destinations as $wisata) destination_card($wisata); ?>
    </div>
</section>
<?php endif; ?>
</main>

<?php require 'includes/footer.php'; ?>
