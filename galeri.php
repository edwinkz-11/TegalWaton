<?php
require_once 'includes/init.php';

$type = in_array($_GET['tipe'] ?? '', ['foto', 'video'], true) ? $_GET['tipe'] : 'semua';
$limit = max(16, min(300, (int) ($_GET['limit'] ?? 16)));
$destination = !empty($_GET['wisata'])
    ? query_row("SELECT id, nama, nama_en, slug FROM wisata WHERE slug = ? AND status = 'aktif'", [(string) $_GET['wisata']])
    : null;

$baseWhere = $destination ? 'g.wisata_id = ?' : '1 = 1';
$baseParams = $destination ? [$destination['id']] : [];

$counts = ['semua' => 0, 'foto' => 0, 'video' => 0];
foreach (query_all("SELECT g.tipe, COUNT(*) AS n FROM galleries g WHERE $baseWhere GROUP BY g.tipe", $baseParams) as $row) {
    $counts[$row['tipe']] = (int) $row['n'];
    $counts['semua'] += (int) $row['n'];
}

$where = $baseWhere;
$params = $baseParams;
if ($type !== 'semua') {
    $where .= ' AND g.tipe = ?';
    $params[] = $type;
}
$sql = "SELECT g.*, w.nama AS wisata_nama, w.nama_en AS wisata_nama_en, w.slug AS wisata_slug FROM galleries g
        LEFT JOIN wisata w ON w.id = g.wisata_id AND w.status = 'aktif'
        WHERE $where ORDER BY CASE WHEN g.tipe = 'foto' THEN 0 ELSE 1 END, g.created_at DESC, g.id DESC";

$highlights = [];
if ($type !== 'video' && !$destination) {
    $highlights = array_values(array_filter(query_all("$sql LIMIT 5", $params), fn($item) => $item['tipe'] === 'foto'));
    if (count($highlights) < 5) {
        $highlights = [];
    }
}
$offset = count($highlights);
$remaining = $counts[$type] - $offset;
$items = query_all("$sql LIMIT $limit OFFSET $offset", $params);

$destinations = query_all("SELECT w.nama, w.nama_en, w.slug, COUNT(g.id) AS n FROM wisata w JOIN galleries g ON g.wisata_id = w.id
                           WHERE w.status = 'aktif' GROUP BY w.id, w.nama, w.nama_en, w.slug ORDER BY w.nama");

$link = function (array $changes) use ($type, $destination): string {
    $query = array_merge(['tipe' => $type === 'semua' ? '' : $type, 'wisata' => $destination['slug'] ?? ''], $changes);
    return '?' . http_build_query(array_filter($query, fn($value) => $value !== '' && $value !== null));
};

$present = function (array $item): array {
    $title = tr($item, 'judul');
    $place = $item['wisata_nama'] ? tr(['nama' => $item['wisata_nama'], 'nama_en' => $item['wisata_nama_en']], 'nama') : '';
    $youtube = youtube_id($item['video_url']);
    if ($item['tipe'] === 'foto') {
        $thumb = media_url($item['file'], $title ?: 'Foto');
        $size = image_size($item['file']);
        $kind = 'image';
        $source = $thumb;
    } elseif ($youtube) {
        $thumb = 'https://img.youtube.com/vi/' . $youtube . '/hqdefault.jpg';
        $size = [16, 9];
        $kind = 'youtube';
        $source = 'https://www.youtube.com/embed/' . $youtube . '?autoplay=1';
    } else {
        $thumb = video_poster($item['file'], $title);
        $size = image_size(preg_replace('/\.(mp4|webm)$/i', '.jpg', $item['file']), [9, 16]);
        $kind = 'video';
        $source = e(asset($item['file']));
    }
    $caption = trim($title . ($place ? ' — ' . $place : ''), ' —');
    $attributes = 'data-zoom data-group="galeri" data-kind="' . $kind . '" data-src="' . $source . '" data-caption="' . e($caption) . '"';
    return compact('title', 'place', 'thumb', 'size', 'attributes');
};

$pageTitle = t('gallery.title') . ' - ' . t('site.name');
$activeMenu = 'galeri';
require 'includes/header.php';
?>

<section class="pt-20 bg-brand-deep text-white relative overflow-hidden">
    <div class="absolute -right-24 -top-24 w-96 h-96 rounded-full bg-brand/40 blur-3xl"></div>
    <div class="relative max-w-7xl mx-auto px-6 lg:px-12 pt-14 pb-10">
        <p class="text-xs font-bold tracking-[0.18em] uppercase text-white/70 mb-3"><?= t('gallery.eyebrow') ?></p>
        <h1 class="text-4xl md:text-5xl font-serif font-bold mb-3"><?= $destination ? e(tr($destination, 'nama')) : t('gallery.title') ?></h1>
        <p class="text-white/80 max-w-2xl"><?= t('gallery.lead') ?></p>
        <nav class="flex flex-wrap gap-2 mt-8" aria-label="<?= t('gallery.type_filter') ?>">
            <?php foreach (['semua', 'foto', 'video'] as $key): ?>
                <a href="<?= $link(['tipe' => $key === 'semua' ? '' : $key, 'limit' => '']) ?>"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-sm font-bold transition <?= $type === $key ? 'bg-white text-brand-deep shadow' : 'bg-white/10 text-white hover:bg-white/20' ?>">
                    <?= t('gallery.tab_' . $key) ?> <span class="text-[11px] px-2 py-0.5 rounded-full <?= $type === $key ? 'bg-brand-light' : 'bg-white/15' ?>"><?= $counts[$key] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
</section>

<main class="max-w-7xl mx-auto px-6 lg:px-12 py-10">
    <?php if ($destinations): ?>
        <nav class="flex flex-wrap items-center gap-2 mb-10" aria-label="<?= t('gallery.destination_filter') ?>">
            <span class="text-xs font-bold uppercase tracking-wider text-gray-500 mr-1"><?= t('gallery.destination') ?></span>
            <a href="<?= $link(['wisata' => '', 'limit' => '']) ?>" class="chip chip-sm <?= !$destination ? 'chip-active' : '' ?>"><?= t('common.all') ?></a>
            <?php foreach ($destinations as $item): ?>
                <a href="<?= $link(['wisata' => $item['slug'], 'limit' => '']) ?>" class="chip chip-sm <?= ($destination['slug'] ?? '') === $item['slug'] ? 'chip-active' : '' ?>"><?= e(tr($item, 'nama')) ?> <span class="opacity-60"><?= $item['n'] ?></span></a>
            <?php endforeach; ?>
            <?php if ($destination): ?><a href="wisata.php?slug=<?= e($destination['slug']) ?>" class="ml-auto text-xs font-bold text-brand-dark hover:underline"><?= t('gallery.destination_info') ?> →</a><?php endif; ?>
        </nav>
    <?php endif; ?>

    <?php if (!$items && !$highlights): ?>
        <div class="max-w-md mx-auto py-10">
            <img src="<?= placeholder($type === 'video' ? t('gallery.no_video') : t('common.no_photo'), $destination ? tr($destination, 'nama') : t('gallery.title')) ?>" alt="" class="w-full rounded-2xl">
        </div>
    <?php endif; ?>

    <?php if ($highlights): ?>
        <?php $bento = ['col-span-2 md:col-span-3 md:row-span-2 h-72 md:h-auto', 'h-44 md:h-auto md:col-span-2', 'h-44 md:h-auto md:col-span-1', 'h-44 md:h-auto md:col-span-1', 'h-44 md:h-auto md:col-span-2']; ?>
        <div class="grid grid-cols-2 md:grid-cols-6 md:grid-rows-2 gap-3 md:gap-4 md:h-[540px] mb-12">
            <?php foreach ($highlights as $i => $item): $view = $present($item); ?>
                <figure <?= $view['attributes'] ?> class="g-tile reveal <?= $bento[$i] ?>">
                    <img src="<?= $view['thumb'] ?>" alt="<?= e($view['title']) ?>" class="w-full h-full object-cover" <?= $i ? 'loading="lazy"' : '' ?>>
                    <figcaption class="g-cap"><span class="font-semibold"><?= e($view['title']) ?></span><?php if ($view['place']): ?><span class="block text-[11px] opacity-80">📍 <?= e($view['place']) ?></span><?php endif; ?></figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
        <?php if ($items): ?>
            <div class="flex items-center gap-4 mb-6">
                <h2 class="text-lg font-bold text-gray-900"><?= t('gallery.all_docs') ?></h2>
                <div class="flex-1 h-px bg-gray-200"></div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="columns-2 md:columns-3 lg:columns-4 gap-3 md:gap-4">
        <?php foreach ($items as $item): $view = $present($item); [$width, $height] = $view['size']; ?>
            <figure <?= $view['attributes'] ?> class="g-tile reveal mb-3 md:mb-4 break-inside-avoid">
                <img src="<?= $view['thumb'] ?>" alt="<?= e($view['title']) ?>" width="<?= $width ?>" height="<?= $height ?>" loading="lazy" class="w-full h-auto block">
                <?php if ($item['tipe'] === 'video'): ?>
                    <span class="absolute top-3 left-3 bg-black/60 text-white text-[10px] font-bold uppercase tracking-wider px-2 py-1 rounded-full">Video</span>
                    <span class="absolute inset-0 flex items-center justify-center pointer-events-none">
                        <span class="w-14 h-14 rounded-full bg-white/90 text-brand-deep text-xl flex items-center justify-center pl-1 shadow-lg">▶</span>
                    </span>
                <?php endif; ?>
                <figcaption class="g-cap"><span class="font-semibold"><?= e($view['title']) ?></span><?php if ($view['place'] && !$destination): ?><span class="block text-[11px] opacity-80">📍 <?= e($view['place']) ?></span><?php endif; ?></figcaption>
            </figure>
        <?php endforeach; ?>
    </div>

    <?php if ($remaining > count($items)): ?>
        <div class="text-center mt-10">
            <a href="<?= $link(['limit' => $limit + 16]) ?>" data-keep-scroll class="inline-flex items-center gap-2 px-7 py-3 rounded-full font-bold text-brand-deep border-2 border-brand-deep hover:bg-brand-deep hover:text-white transition">
                <?= t('gallery.load_more') ?> <span class="text-xs font-semibold opacity-70">(<?= t('gallery.remaining', $remaining - count($items)) ?>)</span>
            </a>
        </div>
    <?php endif; ?>
</main>

<?php require 'includes/footer.php'; ?>
