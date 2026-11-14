<?php
require_admin();

$unreadMessages = (int) query_value('SELECT COUNT(*) FROM messages WHERE dibaca = 0');
$pendingUsers = (int) query_value("SELECT COUNT(*) FROM users WHERE role = 'pending'");
$user = current_user();

$icons = [
    'dashboard'  => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
    'wisata'     => '<path d="M3 20h18M5 20l5-9 3 5 2-3 4 7"/><circle cx="16" cy="6" r="2"/>',
    'event'      => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/>',
    'galeri'     => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/>',
    'profil'     => '<path d="M3 21h18M5 21V10l7-5 7 5v11"/><path d="M10 21v-5h4v5"/>',
    'foto'       => '<rect x="3" y="6" width="18" height="14" rx="2"/><circle cx="12" cy="13" r="3.5"/><path d="M8 6l1.5-2h5L16 6"/>',
    'pesan'      => '<path d="M4 5h16v11H8l-4 4z"/>',
    'pengguna'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.3 3-5.5 6.5-5.5s6.5 2.2 6.5 5.5M16 4.8a3.5 3.5 0 0 1 0 6.4M18.5 14.8c1.8.7 3 2.6 3 5.2"/>',
    'pengaturan' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
];
$navigation = [
    ''           => [['dashboard', 'Dashboard', 'dashboard.php', 0]],
    'Pariwisata' => [['wisata', 'Destinasi Wisata', 'wisata.php', 0], ['event', 'Event', 'event.php', 0], ['galeri', 'Galeri', 'galeri.php', 0]],
    'Desa'       => [['profil', 'Profil Desa', 'profil-desa.php', 0], ['foto', 'Foto Website', 'foto-website.php', 0], ['pesan', 'Pesan Masuk', 'pesan.php', $unreadMessages]],
    'Sistem'     => [['pengguna', 'Pengguna', 'pengguna.php', $pendingUsers], ['pengaturan', 'Pengaturan', 'pengaturan.php', 0]],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle ?? 'Admin') ?> · Admin Desa Wisata Tegalwaton</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: {
            colors: { brand: { DEFAULT: '#2a947d', dark: '#0b6e57', deep: '#05473a', light: '#e7f3f0' } },
            fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] }
        } } };
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="font-sans bg-[#f4f7f6] text-gray-800 text-sm">
<div class="flex min-h-screen">
    <aside id="sidebar" class="fixed lg:sticky top-0 left-0 z-40 h-screen w-[260px] shrink-0 bg-brand-deep text-white flex flex-col -translate-x-full lg:translate-x-0 transition-transform">
        <div class="px-6 pt-7 pb-6 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-white/15 flex items-center justify-center font-extrabold text-lg">T</div>
            <div>
                <p class="font-bold leading-tight">Tegalwaton</p>
                <p class="text-[11px] text-white/60">Sistem Desa Wisata</p>
            </div>
        </div>
        <nav class="flex-1 overflow-y-auto px-3 pb-4 space-y-5" aria-label="Menu admin">
            <?php foreach ($navigation as $navGroup => $navItems): ?>
                <div>
                    <?php if ($navGroup): ?><p class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-[0.14em] text-white/45"><?= $navGroup ?></p><?php endif; ?>
                    <?php foreach ($navItems as [$navKey, $navLabel, $navHref, $navBadge]): $navActive = ($adminMenu ?? '') === $navKey; ?>
                        <a href="<?= $navHref ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition <?= $navActive ? 'bg-white text-brand-deep font-bold shadow' : 'text-white/80 hover:bg-white/10 hover:text-white' ?>" <?= $navActive ? 'aria-current="page"' : '' ?>>
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><?= $icons[$navKey] ?></svg>
                            <span class="flex-1"><?= $navLabel ?></span>
                            <?php if ($navBadge): ?><span class="text-[10px] font-bold rounded-full px-2 py-0.5 <?= $navActive ? 'bg-brand-deep text-white' : 'bg-amber-400 text-amber-950' ?>"><?= $navBadge ?></span><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </nav>
        <div class="p-4 border-t border-white/10">
            <div class="flex items-center gap-3 px-2 mb-3">
                <div class="w-9 h-9 rounded-full bg-white text-brand-deep text-xs font-extrabold flex items-center justify-center"><?= e(mb_strtoupper(mb_substr($user['nama'], 0, 2))) ?></div>
                <div class="min-w-0"><p class="font-semibold truncate"><?= e($user['nama']) ?></p><p class="text-[11px] text-white/55 truncate"><?= e($user['email']) ?></p></div>
            </div>
            <div class="grid grid-cols-2 gap-2 text-xs">
                <a href="../index.php" target="_blank" class="text-center py-2 rounded-lg bg-white/10 hover:bg-white/20">Lihat Web ↗</a>
                <form method="POST" action="logout.php"><?= csrf_field() ?><button class="w-full py-2 rounded-lg bg-red-500/80 hover:bg-red-500">Keluar</button></form>
            </div>
        </div>
    </aside>
    <div id="sidebarBackdrop" class="fixed inset-0 bg-black/40 z-30 hidden lg:hidden"></div>

    <div class="flex-1 min-w-0 flex flex-col">
        <header class="sticky top-0 z-20 bg-[#f4f7f6]/90 backdrop-blur px-5 lg:px-9 h-[72px] flex items-center justify-between gap-4 border-b border-gray-200/60">
            <div class="flex items-center gap-3 min-w-0">
                <button id="sidebarToggle" class="lg:hidden p-2 -ml-2" aria-label="Buka menu"><svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
                <div class="min-w-0">
                    <p class="text-[11px] text-gray-500">Pacuan Kuda &amp; Desa Wisata Tegalwaton</p>
                    <h1 class="text-lg font-bold text-gray-900 truncate"><?= e($pageTitle ?? '') ?></h1>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <?php if ($unreadMessages): ?><a href="pesan.php?status=baru" class="hidden sm:inline-flex text-xs font-semibold bg-red-100 text-red-700 px-3 py-1.5 rounded-full"><?= $unreadMessages ?> pesan baru</a><?php endif; ?>
                <?php if ($pendingUsers): ?><a href="pengguna.php" class="hidden sm:inline-flex text-xs font-semibold bg-amber-100 text-amber-900 px-3 py-1.5 rounded-full"><?= $pendingUsers ?> akun menunggu</a><?php endif; ?>
            </div>
        </header>

        <main class="flex-1 p-5 lg:p-9">
            <?php if (!empty($pageActions)): ?><div class="flex flex-wrap justify-end gap-2 mb-6 -mt-2"><?= $pageActions ?></div><?php endif; ?>
            <?= flash_html() ?>
