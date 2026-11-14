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
?>
<!DOCTYPE html>
<html lang="<?= LANG ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription ?? t('site.description')) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription ?? t('site.description')) ?>">
    <link rel="icon" href="<?= $logoPath ? asset($logoPath) : '' ?>">
    <?php foreach (array_keys(LANGUAGES) as $langCode): ?>
        <link rel="alternate" hreflang="<?= $langCode ?>" href="<?= e(lang_url($langCode)) ?>">
    <?php endforeach; ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: {
                colors: { brand: { DEFAULT: '#2a947d', dark: '#0b6e57', deep: '#05473a', light: '#e6f3f0' } },
                fontFamily: { serif: ['"Playfair Display"', 'serif'], sans: ['"Plus Jakarta Sans"', 'sans-serif'] }
            } }
        };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
</head>
<body class="font-sans antialiased text-gray-800 bg-white">

<a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[100] bg-white text-brand-deep px-4 py-2 rounded-lg font-bold"><?= t('nav.skip') ?></a>

<nav id="navbar" class="bg-brand text-white fixed top-0 inset-x-0 z-50 shadow-md">
    <div class="max-w-7xl mx-auto px-6 lg:px-12 h-20 flex justify-between items-center gap-6">
        <a href="index.php" class="flex items-center gap-2 shrink-0">
            <?php if ($logoPath): ?>
                <img src="<?= asset($logoPath) ?>" alt="<?= t('site.logo_alt') ?>" class="h-11 w-auto">
            <?php endif; ?>
            <span class="font-serif font-bold text-[15px] leading-[0.95] uppercase tracking-wide">Desa<br>Tegalwaton</span>
        </a>

        <ul class="hidden lg:flex items-center gap-8 xl:gap-10 font-serif font-bold text-sm tracking-[0.12em]">
            <?php foreach ($navMenu as $navKey => $navHref): ?>
                <li><a href="<?= $navHref ?>" class="nav-link <?= $activeMenu === $navKey ? 'is-active' : '' ?>" <?= $activeMenu === $navKey ? 'aria-current="page"' : '' ?>><?= t('nav.' . $navKey) ?></a></li>
            <?php endforeach; ?>
        </ul>

        <div class="flex items-center gap-3">
            <div class="flex rounded-full bg-white/15 p-1 text-xs font-bold" role="group" aria-label="<?= t('nav.language') ?>">
                <?php foreach (LANGUAGES as $langCode => $langName): ?>
                    <a href="<?= e(lang_url($langCode)) ?>" hreflang="<?= $langCode ?>" title="<?= $langName ?>"
                       class="px-2.5 py-1 rounded-full transition <?= LANG === $langCode ? 'bg-white text-brand-deep' : 'text-white/85 hover:text-white' ?>"><?= strtoupper($langCode) ?></a>
                <?php endforeach; ?>
            </div>
            <button id="menuToggle" class="lg:hidden p-2 -mr-2" aria-label="<?= t('nav.open_menu') ?>" aria-expanded="false" aria-controls="mobileMenu">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>

    <ul id="mobileMenu" class="hidden lg:hidden bg-brand-dark px-6 pb-4 font-serif font-bold text-sm tracking-widest">
        <?php foreach ($navMenu as $navKey => $navHref): ?>
            <li><a href="<?= $navHref ?>" class="block py-2.5 <?= $activeMenu === $navKey ? 'text-white' : 'text-white/75' ?>"><?= t('nav.' . $navKey) ?></a></li>
        <?php endforeach; ?>
    </ul>
</nav>

<div id="konten"></div>
