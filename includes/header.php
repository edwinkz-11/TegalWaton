<?php
count_visitor();
$pageTitle = $pageTitle ?? t('site.name');
$activeMenu = $activeMenu ?? '';
$navMenu = [
    'home'    => 'index.php',
    'tentang' => 'tentang.php',
    'wisata'  => 'wisata.php',
    'event'   => 'event.php',
    'galeri'  => 'galeri.php',
    'kontak'  => 'kontak.php',
];
$logoPath = site_photo_path('foto_logo');
$metaDescription = $pageDescription ?? t('site.description');
?>
<!DOCTYPE html>
<html lang="<?= LANG ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($metaDescription) ?>">
    <meta property="og:locale" content="<?= LANG === 'en' ? 'en_US' : 'id_ID' ?>">
    <?php if ($logoPath): ?><link rel="icon" href="<?= asset($logoPath) ?>"><?php endif; ?>
    <?php foreach (array_keys(LANGUAGES) as $langCode): ?>
        <link rel="alternate" hreflang="<?= $langCode ?>" href="<?= e(lang_url($langCode)) ?>">
    <?php endforeach; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Serif+4:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('assets/css/tailwind.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
</head>
<body class="font-sans antialiased text-gray-800 bg-white">

<a href="#konten" class="skip-link"><?= t('nav.skip') ?></a>

<header id="navbar" class="site-nav fixed top-0 inset-x-0 z-50">
    <div class="max-w-7xl mx-auto px-6 lg:px-12 h-20 flex justify-between items-center gap-6">
        <a href="index.php" class="flex items-center gap-3 shrink-0">
            <?php if ($logoPath): ?>
                <img src="<?= asset($logoPath) ?>" alt="<?= t('site.logo_alt') ?>" class="h-11 w-auto">
            <?php endif; ?>
            <span class="font-serif font-semibold text-lg leading-tight text-brand-deep">Desa Wisata<br>Tegalwaton</span>
        </a>

        <nav aria-label="<?= t('nav.main') ?>" class="hidden lg:block">
            <ul class="flex items-center gap-8 text-sm font-medium">
                <?php foreach ($navMenu as $navKey => $navHref): ?>
                    <li><a href="<?= $navHref ?>" class="nav-link <?= $activeMenu === $navKey ? 'is-active' : '' ?>" <?= $activeMenu === $navKey ? 'aria-current="page"' : '' ?>><?= t('nav.' . $navKey) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="flex items-center gap-4">
            <div class="lang-switch" role="group" aria-label="<?= t('nav.language') ?>">
                <?php foreach (LANGUAGES as $langCode => $langName): ?>
                    <a href="<?= e(lang_url($langCode)) ?>" hreflang="<?= $langCode ?>" title="<?= $langName ?>" class="<?= LANG === $langCode ? 'is-active' : '' ?>" <?= LANG === $langCode ? 'aria-current="true"' : '' ?>><?= strtoupper($langCode) ?></a>
                <?php endforeach; ?>
            </div>
            <button id="menuToggle" type="button" class="lg:hidden text-sm font-semibold text-brand-deep border border-gray-300 rounded px-3 py-1.5" aria-label="<?= t('nav.open_menu') ?>" aria-expanded="false" aria-controls="mobileMenu" data-open="<?= t('nav.menu') ?>" data-close="<?= t('nav.close') ?>"><?= t('nav.menu') ?></button>
        </div>
    </div>

    <nav id="mobileMenu" class="hidden lg:hidden border-t border-gray-200 bg-white" aria-label="<?= t('nav.main') ?>">
        <ul class="max-w-7xl mx-auto px-6 py-2 text-sm font-medium">
            <?php foreach ($navMenu as $navKey => $navHref): ?>
                <li><a href="<?= $navHref ?>" class="block py-3 border-b border-gray-100 <?= $activeMenu === $navKey ? 'text-brand-deep font-semibold' : 'text-gray-700' ?>" <?= $activeMenu === $navKey ? 'aria-current="page"' : '' ?>><?= t('nav.' . $navKey) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>
</header>

<div id="konten" tabindex="-1"></div>
