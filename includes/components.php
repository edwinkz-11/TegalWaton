<?php

function map_card(array $options = []): void
{
    $query = $options['query'] ?? setting('maps_query', 'Desa Tegalwaton, Tengaran, Kabupaten Semarang');
    $link = $options['link'] ?? (setting('link_maps') ?: 'https://maps.google.com/?q=' . rawurlencode($query));
    $label = $options['label'] ?? t('map.village');
    $address = $options['address'] ?? setting('alamat_desa');
    $height = $options['class'] ?? 'h-[420px]';
    ?>
    <div class="border border-gray-200 rounded bg-white">
        <div class="relative <?= $height ?> bg-brand-light">
            <iframe src="<?= e(maps_embed_url($query)) ?>" title="<?= e(t('map.title') . ' ' . $label) ?>" loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade" allowfullscreen class="absolute inset-0 w-full h-full border-0"></iframe>
        </div>
        <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-3 border-t border-gray-200">
            <div>
                <p class="font-semibold text-gray-900"><?= e($label) ?></p>
                <?php if ($address): ?><p class="text-sm text-gray-600 mt-0.5"><?= e($address) ?></p><?php endif; ?>
            </div>
            <?php if (is_valid_url($link)): ?>
                <a href="<?= e($link) ?>" target="_blank" rel="noopener" class="btn btn-outline"><?= t('map.open') ?></a>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

/** Judul bagian dengan garis bawah. Parameter $eyebrow dipertahankan demi kompatibilitas pemanggil lama dan tidak ditampilkan. */
function section_heading(string $eyebrow, string $title, string $linkText = '', string $linkHref = '', string $subtitle = ''): void
{
    ?>
    <div class="section-head">
        <div>
            <h2 class="font-serif text-3xl font-semibold text-gray-900"><?= e($title) ?></h2>
            <?php if ($subtitle): ?><p class="text-gray-600 mt-2 max-w-2xl"><?= e($subtitle) ?></p><?php endif; ?>
        </div>
        <?php if ($linkText): ?><a href="<?= e($linkHref) ?>" class="link-plain shrink-0"><?= e($linkText) ?></a><?php endif; ?>
    </div>
    <?php
}

function destination_card(array $wisata, string $imageHeight = 'h-60'): void
{
    $name = tr($wisata, 'nama');
    ?>
    <a href="wisata.php?slug=<?= e($wisata['slug']) ?>" class="card-wisata group flex flex-col">
        <div class="<?= $imageHeight ?> overflow-hidden bg-brand-light">
            <img src="<?= media_url($wisata['gambar'], $name) ?>" alt="<?= e($name) ?>" loading="lazy" class="w-full h-full object-cover">
        </div>
        <div class="p-6 flex-1 flex flex-col">
            <p class="text-xs font-semibold uppercase tracking-wide text-brand">
                <?= category_label($wisata['kategori']) ?><?php if ($wisata['unggulan']): ?><span class="text-gray-400 font-normal"> / </span><span class="text-gray-600"><?= t('wisata.featured') ?></span><?php endif; ?>
            </p>
            <h3 class="font-serif text-xl font-semibold text-gray-900 mt-2 group-hover:text-brand"><?= e($name) ?></h3>
            <p class="text-gray-600 text-sm mt-2 leading-relaxed line-clamp-3 flex-1"><?= e(tr($wisata, 'ringkasan')) ?></p>
            <p class="mt-4 text-sm font-semibold text-brand-dark underline underline-offset-4"><?= t('common.see_detail') ?></p>
        </div>
    </a>
    <?php
}
