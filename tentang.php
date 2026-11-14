<?php
require_once 'includes/init.php';

$missions = mission_items(setting_tr('misi'));
$facilities = query_all('SELECT * FROM fasilitas ORDER BY urutan, id');
$destinations = query_all("SELECT * FROM wisata WHERE status = 'aktif' ORDER BY unggulan DESC, urutan, id LIMIT 3");
$stats = [
    ['stat_penduduk', t('about.stat_population'), true,  '<path d="M16 11a3 3 0 1 0-3-3 3 3 0 0 0 3 3zm-8 0a3 3 0 1 0-3-3 3 3 0 0 0 3 3zm0 2c-2.3 0-7 1.2-7 3.5V19h14v-2.5C15 14.2 10.3 13 8 13zm8 0h-1c1.2.9 2 2 2 3.5V19h6v-2.5c0-2.3-4.7-3.5-7-3.5z"/>'],
    ['stat_hektar',   t('about.stat_area'),       false, '<path d="M14 6l-4.2 5.6 3.2 4.3-1.6 1.2L7 11l-6 8h22z"/>'],
    ['stat_wisata',   t('about.stat_nature'),     false, '<path d="M2 18c2 0 2-1.5 4-1.5S8 18 10 18s2-1.5 4-1.5 2 1.5 4 1.5 2-1.5 4-1.5V20c-2 0-2 1.5-4 1.5S16 20 14 20s-2 1.5-4 1.5S8 20 6 20s-2 1.5-4 1.5zM12 4l7 9H5z"/>'],
    ['stat_event',    t('about.stat_events'),     false, '<path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V9h14z"/>'],
];

$pageTitle = t('about.title') . ' - ' . t('site.name');
$activeMenu = 'tentang';
require 'includes/header.php';
?>

<div class="pt-20"></div>

<section class="grid grid-cols-1 lg:grid-cols-[38%_62%]">
    <div class="px-6 lg:pl-[max(1.5rem,calc((100vw-80rem)/2+3rem))] lg:pr-10 py-14 font-serif">
        <p class="text-[11px] font-bold text-gray-400 tracking-widest mb-2 uppercase font-sans"><?= t('about.eyebrow') ?></p>
        <h1 class="text-4xl font-bold mb-8 text-gray-900"><?= t('about.title') ?></h1>

        <h2 class="font-extrabold mb-3"><?= t('about.vision') ?></h2>
        <p class="font-extrabold uppercase leading-snug mb-8"><?= e(setting_tr('visi')) ?></p>

        <h2 class="font-extrabold mb-4"><?= t('about.mission') ?></h2>
        <ol class="space-y-5">
            <?php foreach ($missions as $i => [$field, $text]): ?>
                <li>
                    <span class="block font-extrabold"><?= sprintf('%02d', $i + 1) ?></span>
                    <span class="text-gray-800 leading-snug"><?php if ($field): ?><strong><?= e($field) ?>:</strong> <?php endif; ?><?= e($text) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>

    <div class="relative min-h-[560px] bg-cover bg-center flex items-end lg:items-center p-6 lg:p-16" style="background-image:url('<?= site_photo('foto_gunung', true) ?>')">
        <div class="relative grid grid-cols-1 sm:grid-cols-2 gap-2 lg:mt-48">
            <?php foreach ($facilities as $facility): ?>
                <div class="bg-white/95 rounded-md p-3.5 font-serif text-[12px] leading-snug text-gray-800 shadow">
                    <strong><?= e(tr($facility, 'judul')) ?></strong> <?= e(tr($facility, 'deskripsi')) ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="max-w-7xl mx-auto px-6 lg:px-12 py-24 grid grid-cols-1 lg:grid-cols-2 gap-14 items-center">
    <div class="text-gray-800">
        <h2 class="font-bold text-lg underline underline-offset-4 uppercase"><?= t('about.government') ?></h2>
        <p class="font-bold text-lg mb-6 uppercase"><?= t('about.prima') ?></p>
        <p class="mb-6 leading-relaxed"><?= t('about.story_1') ?></p>
        <p class="leading-relaxed"><?= t('about.story_2') ?></p>
    </div>
    <div class="relative pt-12 pr-12">
        <div class="absolute top-0 right-0 w-[80%] h-[85%] bg-brand-dark rounded-3xl"></div>
        <figure class="relative bg-brand rounded-3xl p-5 shadow-xl">
            <img src="<?= site_photo('foto_peta') ?>" alt="<?= t('about.map_alt') ?>" data-zoom data-caption="<?= t('about.map_alt') ?>"
                 class="w-full aspect-[16/10] object-contain rounded-2xl bg-white cursor-zoom-in">
            <figcaption class="text-white/90 text-xs text-center mt-3"><?= t('common.click_to_zoom') ?></figcaption>
        </figure>
    </div>
</section>

<section class="max-w-6xl mx-auto px-6 mb-24">
    <div class="stats-section rounded-3xl shadow-[0_10px_40px_-10px_rgba(42,148,125,.25)] bg-gradient-to-b from-[#effbf8] to-white grid grid-cols-2 md:grid-cols-4 py-8">
        <?php foreach ($stats as $i => [$key, $label, $plus, $icon]): ?>
            <div class="text-center px-4 py-3 <?= $i < 3 ? 'md:border-r' : '' ?> <?= $i % 2 === 0 ? 'border-r' : '' ?> border-gray-200">
                <svg class="w-8 h-8 mx-auto mb-2 text-brand-dark" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><?= $icon ?></svg>
                <p class="text-3xl md:text-4xl font-bold text-gray-900">
                    <span class="stat-counter" data-target="<?= (int) setting($key, '0') ?>" <?= $plus ? 'data-plus="true"' : '' ?>><?= number_format((int) setting($key, '0')) ?><?= $plus ? '+' : '' ?></span>
                </p>
                <p class="text-xs text-gray-700 uppercase tracking-wide mt-2 font-medium"><?= $label ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="max-w-7xl mx-auto px-6 lg:px-12 mb-24">
    <?php section_heading(t('map.eyebrow'), t('map.heading'), '', '', t('map.subtitle')); ?>
    <?php map_card(); ?>
</section>

<?php if ($destinations): ?>
<section class="max-w-7xl mx-auto px-6 lg:px-12 mb-24">
    <h2 class="text-center text-3xl font-bold text-brand-dark mb-10"><?= t('about.destinations') ?></h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach ($destinations as $wisata) destination_card($wisata); ?>
    </div>
    <p class="text-center mt-10"><a href="wisata.php" class="inline-block bg-brand-deep text-white font-bold px-6 py-3 rounded-full hover:bg-brand-dark"><?= t('home.featured_link') ?> →</a></p>
</section>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
