<?php
require_once 'includes/init.php';
$activeMenu = 'wisata';

if (!empty($_GET['slug'])) {
    $wisata = query_row("SELECT * FROM wisata WHERE slug = ? AND status = 'aktif'", [(string) $_GET['slug']]);
    if (!$wisata) {
        http_response_code(404);
        $pageTitle = t('wisata.not_found');
        require 'includes/header.php';
        echo '<main class="pt-40 pb-32 text-center px-6"><h1 class="text-2xl font-bold mb-3">' . t('wisata.not_found') . '</h1>'
           . '<a href="wisata.php" class="text-brand-dark font-bold">← ' . t('wisata.back') . '</a></main>';
        require 'includes/footer.php';
        exit;
    }

    $name = tr($wisata, 'nama');
    $media = query_all("SELECT * FROM galleries WHERE wisata_id = ? ORDER BY CASE WHEN tipe = 'foto' THEN 0 ELSE 1 END, created_at DESC, id DESC", [$wisata['id']]);
    $events = query_all("SELECT * FROM events WHERE wisata_id = ? AND status = 'active' AND tanggal >= ? ORDER BY tanggal LIMIT 4", [$wisata['id'], date('Y-m-d')]);
    $others = query_all("SELECT * FROM wisata WHERE status = 'aktif' AND id <> ? ORDER BY unggulan DESC, urutan LIMIT 3", [$wisata['id']]);
    $facilities = array_filter(array_map('trim', explode(',', tr($wisata, 'fasilitas'))));
    $whatsapp = wa_link(t('wisata.wa_message', $name));
    $visibleMedia = $wisata['gambar'] ? 7 : 8;
    $photoCount = count($media) + ($wisata['gambar'] ? 1 : 0);

    $pageTitle = $name . ' - ' . t('site.name');
    $pageDescription = tr($wisata, 'ringkasan');
    require 'includes/header.php';
    ?>
    <section class="relative h-[62vh] min-h-[420px] flex items-end">
        <img src="<?= media_url($wisata['gambar'], $name) ?>" alt="<?= e($name) ?>" class="absolute inset-0 w-full h-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-black/10"></div>
        <div class="relative max-w-7xl w-full mx-auto px-6 lg:px-12 pb-12 text-white">
            <a href="wisata.php" class="text-sm text-white/80 hover:text-white">← <?= t('wisata.back') ?></a>
            <p class="mt-4"><span class="bg-white/90 text-brand-deep text-xs font-bold px-3 py-1 rounded-full"><?= category_label($wisata['kategori']) ?></span></p>
            <h1 class="text-4xl md:text-6xl font-serif font-bold mt-3"><?= e($name) ?></h1>
            <?php if (tr($wisata, 'ringkasan')): ?><p class="text-white/90 mt-3 max-w-2xl text-lg"><?= e(tr($wisata, 'ringkasan')) ?></p><?php endif; ?>
            <?php if ($photoCount): ?>
                <button type="button" data-open-group="wisata-foto" class="mt-5 inline-flex items-center gap-2 bg-white/15 hover:bg-white/25 backdrop-blur text-white text-sm font-semibold px-4 py-2 rounded-full">
                    📷 <?= t('wisata.view_photos', $photoCount) ?>
                </button>
            <?php endif; ?>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-6 lg:px-12 py-14 grid grid-cols-1 lg:grid-cols-[1.6fr_1fr] gap-12">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-4"><?= t('wisata.about') ?></h2>
            <div class="text-gray-700 leading-relaxed text-[17px]"><?= nl2br(e(tr($wisata, 'deskripsi'))) ?></div>

            <h3 class="text-lg font-bold text-gray-900 mt-10 mb-4"><?= t('wisata.gallery') ?></h3>
            <?php if (!$photoCount): ?>
                <img src="<?= placeholder($name) ?>" alt="" class="w-full max-w-md rounded-2xl">
            <?php else: ?>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <?php if ($wisata['gambar']): ?>
                        <img src="<?= media_url($wisata['gambar'], $name) ?>" alt="<?= e($name) ?>" data-zoom data-group="wisata-foto" class="w-full aspect-[4/3] object-cover rounded-xl cursor-zoom-in hover:opacity-90 transition">
                    <?php endif; ?>
                    <?php foreach (array_slice($media, 0, $visibleMedia) as $item):
                        $title = tr($item, 'judul');
                        $youtube = youtube_id($item['video_url']);
                        $isPhoto = $item['tipe'] === 'foto'; ?>
                        <div class="relative" data-zoom data-group="wisata-foto" data-caption="<?= e($title) ?>"
                             data-kind="<?= $youtube ? 'youtube' : ($isPhoto ? 'image' : 'video') ?>"
                             data-src="<?= $youtube ? 'https://www.youtube.com/embed/' . $youtube . '?autoplay=1' : ($isPhoto ? media_url($item['file'], $title) : e(asset($item['file']))) ?>">
                            <img src="<?= $isPhoto ? media_url($item['file'], $title) : ($youtube ? 'https://img.youtube.com/vi/' . $youtube . '/hqdefault.jpg' : video_poster($item['file'], $title)) ?>"
                                 alt="<?= e($title) ?>" loading="lazy" class="w-full aspect-[4/3] object-cover rounded-xl cursor-zoom-in hover:opacity-90 transition">
                            <?php if (!$isPhoto): ?>
                                <span class="absolute inset-0 flex items-center justify-center pointer-events-none"><span class="w-12 h-12 rounded-full bg-black/55 text-white flex items-center justify-center pl-1">▶</span></span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <?php if (count($media) > $visibleMedia): ?>
                        <a href="galeri.php?wisata=<?= e($wisata['slug']) ?>" class="w-full aspect-[4/3] rounded-xl bg-brand-deep text-white flex flex-col items-center justify-center hover:bg-brand-dark transition">
                            <span class="text-2xl font-extrabold">+<?= count($media) - $visibleMedia ?></span>
                            <span class="text-xs font-semibold"><?= t('wisata.more_media') ?></span>
                        </a>
                    <?php endif; ?>
                </div>
                <p class="text-xs text-gray-500 mt-2"><?= t('common.click_to_zoom') ?> <a href="galeri.php?wisata=<?= e($wisata['slug']) ?>" class="text-brand-dark font-semibold"><?= t('wisata.open_gallery') ?> →</a></p>
            <?php endif; ?>

            <?php if ($events): ?>
                <h3 class="text-lg font-bold text-gray-900 mt-10 mb-4"><?= t('wisata.events_here') ?></h3>
                <div class="space-y-3">
                    <?php foreach ($events as $event): ?>
                        <div class="flex items-center gap-4 rounded-2xl border border-gray-100 p-4">
                            <div class="w-14 h-14 rounded-xl bg-brand-dark text-white flex flex-col items-center justify-center shrink-0">
                                <span class="text-lg font-bold leading-none"><?= date('d', strtotime($event['tanggal'])) ?></span>
                                <span class="text-[10px] font-semibold uppercase"><?= month_short((int) date('n', strtotime($event['tanggal']))) ?></span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-bold text-gray-900"><?= e(tr($event, 'judul')) ?></p>
                                <p class="text-xs text-gray-500"><?= format_date($event['tanggal']) ?><?= $event['jam'] ? ' · ' . e($event['jam']) : '' ?><?= tr($event, 'harga') ? ' · ' . e(tr($event, 'harga')) : '' ?></p>
                            </div>
                            <?php if ($event['status_tiket'] === 'open'): ?>
                                <a href="kontak.php?event=<?= $event['id'] ?>" class="text-xs font-bold text-white bg-brand-deep px-4 py-2 rounded-full hover:bg-brand-dark shrink-0"><?= t('event.ask_ticket') ?></a>
                            <?php else: ?>
                                <a href="event.php#event-<?= $event['id'] ?>" class="text-xs font-bold text-brand-dark shrink-0"><?= t('common.see_detail') ?> →</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($facilities): ?>
                <h3 class="text-lg font-bold text-gray-900 mt-10 mb-4"><?= t('wisata.facilities') ?></h3>
                <ul class="flex flex-wrap gap-2">
                    <?php foreach ($facilities as $facility): ?>
                        <li class="bg-brand-light text-brand-deep text-sm font-semibold px-4 py-2 rounded-full">✓ <?= e($facility) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <h3 class="text-lg font-bold text-gray-900 mt-10 mb-4"><?= t('wisata.location') ?></h3>
            <?php map_card([
                'query'   => $wisata['nama'] . ', ' . ($wisata['lokasi'] ?: 'Tegalwaton, Tengaran'),
                'link'    => $wisata['link_maps'] ?: 'https://maps.google.com/?q=' . rawurlencode($wisata['nama'] . ' ' . $wisata['lokasi']),
                'label'   => $name,
                'address' => $wisata['lokasi'],
                'class'   => 'h-80',
            ]); ?>
        </div>

        <aside class="lg:sticky lg:top-28 self-start">
            <div class="rounded-2xl border border-gray-100 shadow-[0_10px_30px_-15px_rgba(5,71,58,.25)] p-6">
                <h2 class="font-bold text-gray-900 mb-4"><?= t('wisata.visit_info') ?></h2>
                <dl class="space-y-4 text-sm">
                    <?php foreach ([['🕑', t('wisata.hours'), tr($wisata, 'jam_buka')], ['🎟️', t('wisata.ticket'), tr($wisata, 'harga_tiket')], ['📍', t('wisata.address'), $wisata['lokasi']]] as [$icon, $label, $value]): ?>
                        <div class="flex gap-3">
                            <span class="text-lg leading-none" aria-hidden="true"><?= $icon ?></span>
                            <div><dt class="text-gray-500 text-xs"><?= $label ?></dt><dd class="font-semibold text-gray-900"><?= $value !== '' ? e($value) : t('wisata.ask_admin') ?></dd></div>
                        </div>
                    <?php endforeach; ?>
                </dl>
                <a href="kontak.php?wisata=<?= e($wisata['slug']) ?>" class="mt-6 block text-center bg-brand-deep text-white font-bold py-3 rounded-xl hover:bg-brand-dark transition"><?= t('wisata.contact_admin') ?></a>
                <?php if ($whatsapp): ?>
                    <a href="<?= e($whatsapp) ?>" target="_blank" rel="noopener" class="mt-2 block text-center border border-brand text-brand-dark font-bold py-3 rounded-xl hover:bg-brand-light transition"><?= t('wisata.whatsapp') ?></a>
                <?php endif; ?>
            </div>
        </aside>
    </section>

    <?php if ($others): ?>
    <section class="max-w-7xl mx-auto px-6 lg:px-12 pb-20">
        <h2 class="text-2xl font-serif font-bold text-gray-900 mb-6"><?= t('wisata.others') ?></h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php foreach ($others as $other) destination_card($other, 'h-44'); ?>
        </div>
    </section>
    <?php endif;
    require 'includes/footer.php';
    exit;
}

$category = in_array($_GET['kategori'] ?? '', KATEGORI_WISATA, true) ? $_GET['kategori'] : '';
$destinations = $category
    ? query_all("SELECT * FROM wisata WHERE status = 'aktif' AND kategori = ? ORDER BY unggulan DESC, urutan, id", [$category])
    : query_all("SELECT * FROM wisata WHERE status = 'aktif' ORDER BY unggulan DESC, urutan, id");
$usedCategories = array_column(query_all("SELECT DISTINCT kategori FROM wisata WHERE status = 'aktif'"), 'kategori');

$pageTitle = t('wisata.title') . ' - ' . t('site.name');
require 'includes/header.php';
?>

<section class="pt-20 bg-brand-deep text-white relative overflow-hidden">
    <div class="absolute -right-24 -bottom-24 w-96 h-96 rounded-full bg-brand/40 blur-3xl"></div>
    <div class="relative max-w-7xl mx-auto px-6 lg:px-12 py-16">
        <p class="text-xs font-bold tracking-[0.18em] uppercase text-white/70 mb-3"><?= t('wisata.eyebrow') ?></p>
        <h1 class="text-4xl md:text-5xl font-serif font-bold mb-4"><?= t('wisata.title') ?></h1>
        <p class="text-white/80 max-w-2xl text-lg"><?= t('wisata.lead') ?></p>
    </div>
</section>

<main class="max-w-7xl mx-auto px-6 lg:px-12 py-12">
    <nav class="flex flex-wrap gap-2 mb-10" aria-label="<?= t('wisata.filter') ?>">
        <a href="wisata.php" class="chip <?= !$category ? 'chip-active' : '' ?>"><?= t('common.all') ?></a>
        <?php foreach (KATEGORI_WISATA as $key): if (!in_array($key, $usedCategories, true)) continue; ?>
            <a href="?kategori=<?= $key ?>" class="chip <?= $category === $key ? 'chip-active' : '' ?>"><?= category_label($key) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$destinations): ?><p class="text-center text-gray-500 py-20"><?= t('wisata.empty') ?></p><?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
        <?php foreach ($destinations as $wisata) destination_card($wisata); ?>
    </div>
</main>

<?php require 'includes/footer.php'; ?>
