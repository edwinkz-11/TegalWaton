<?php

function map_card(array $options = []): void
{
    $query = $options['query'] ?? setting('maps_query', 'Desa Tegalwaton, Tengaran, Kabupaten Semarang');
    $link = $options['link'] ?? (setting('link_maps') ?: 'https://maps.google.com/?q=' . rawurlencode($query));
    $label = $options['label'] ?? t('map.village');
    $address = $options['address'] ?? setting('alamat_desa');
    $height = $options['class'] ?? 'h-[420px]';
    ?>
    <div class="relative rounded-3xl overflow-hidden border border-gray-100 shadow-[0_10px_30px_-15px_rgba(5,71,58,.3)] bg-brand-light <?= $height ?>">
        <iframe src="<?= e(maps_embed_url($query)) ?>" title="<?= e(t('map.title') . ' ' . $label) ?>" loading="lazy"
                referrerpolicy="no-referrer-when-downgrade" allowfullscreen class="absolute inset-0 w-full h-full border-0"></iframe>
        <div class="absolute left-4 bottom-4 right-4 sm:right-auto sm:max-w-sm bg-white/95 backdrop-blur rounded-2xl p-4 shadow-lg">
            <p class="font-bold text-gray-900"><?= e($label) ?></p>
            <?php if ($address): ?><p class="text-xs text-gray-600 mt-0.5"><?= e($address) ?></p><?php endif; ?>
            <?php if (is_valid_url($link)): ?>
                <a href="<?= e($link) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1 mt-3 text-sm font-bold text-brand-dark hover:underline"><?= t('map.open') ?> ↗</a>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

function section_heading(string $eyebrow, string $title, string $linkText = '', string $linkHref = '', string $subtitle = ''): void
{
    ?>
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
        <div>
            <p class="section-eyebrow"><?= e($eyebrow) ?></p>
            <h2 class="text-3xl md:text-4xl font-serif font-bold text-gray-900"><?= e($title) ?></h2>
            <?php if ($subtitle): ?><p class="text-gray-600 mt-2 max-w-xl"><?= e($subtitle) ?></p><?php endif; ?>
        </div>
        <?php if ($linkText): ?><a href="<?= e($linkHref) ?>" class="text-sm font-bold text-brand-dark hover:underline shrink-0"><?= e($linkText) ?> →</a><?php endif; ?>
    </div>
    <?php
}

function destination_card(array $wisata, string $imageHeight = 'h-60'): void
{
    $name = tr($wisata, 'nama');
    ?>
    <a href="wisata.php?slug=<?= e($wisata['slug']) ?>" class="card-wisata group flex flex-col">
        <div class="relative <?= $imageHeight ?> overflow-hidden">
            <img src="<?= media_url($wisata['gambar'], $name) ?>" alt="<?= e($name) ?>" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
            <span class="absolute top-4 left-4 bg-white/95 text-brand-deep text-[11px] font-bold px-3 py-1 rounded-full"><?= category_label($wisata['kategori']) ?></span>
            <?php if ($wisata['unggulan']): ?><span class="absolute top-4 right-4 bg-amber-400 text-amber-950 text-[11px] font-bold px-3 py-1 rounded-full">★ <?= t('wisata.featured') ?></span><?php endif; ?>
        </div>
        <div class="p-6 flex-1 flex flex-col">
            <h3 class="text-xl font-bold text-gray-900 group-hover:text-brand-dark transition"><?= e($name) ?></h3>
            <p class="text-gray-600 text-sm mt-2 leading-relaxed line-clamp-3 flex-1"><?= e(tr($wisata, 'ringkasan')) ?></p>
            <p class="mt-4 text-sm font-bold text-brand-dark"><?= t('common.see_detail') ?> →</p>
        </div>
    </a>
    <?php
}
