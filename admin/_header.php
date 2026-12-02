<?php
require_admin();

$unreadMessages = (int) query_value('SELECT COUNT(*) FROM messages WHERE dibaca = 0');
$pendingUsers = (int) query_value("SELECT COUNT(*) FROM users WHERE role = 'pending'");
$user = current_user();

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
    <title><?= e($pageTitle ?? 'Admin') ?> | Admin Desa Wisata Tegalwaton</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Serif+4:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/tailwind.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="font-sans bg-gray-100 text-gray-800 text-sm">
<a href="#isi" class="skip-link">Lewati ke konten</a>
<div class="flex min-h-screen">
    <aside id="sidebar" class="fixed lg:sticky top-0 left-0 z-40 h-screen w-[250px] shrink-0 bg-brand-deep text-white flex flex-col -translate-x-full lg:translate-x-0 transition-transform">
        <div class="px-6 pt-7 pb-6 border-b border-white/15">
            <p class="font-serif text-lg font-semibold leading-tight">Desa Wisata Tegalwaton</p>
            <p class="text-xs text-white/60 mt-1">Panel pengelola</p>
        </div>
        <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-6" aria-label="Menu admin">
            <?php foreach ($navigation as $navGroup => $navItems): ?>
                <div>
                    <?php if ($navGroup): ?><p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-white/50"><?= $navGroup ?></p><?php endif; ?>
                    <?php foreach ($navItems as [$navKey, $navLabel, $navHref, $navBadge]): $navActive = ($adminMenu ?? '') === $navKey; ?>
                        <a href="<?= $navHref ?>" class="admin-nav-item <?= $navActive ? 'is-active' : '' ?>" <?= $navActive ? 'aria-current="page"' : '' ?>>
                            <span class="flex-1"><?= $navLabel ?></span>
                            <?php if ($navBadge): ?><span class="text-[11px] font-semibold rounded px-1.5 py-0.5 bg-white text-brand-deep"><?= $navBadge ?></span><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </nav>
        <div class="p-4 border-t border-white/15">
            <div class="px-2 mb-3 min-w-0"><p class="font-semibold truncate"><?= e($user['nama']) ?></p><p class="text-xs text-white/60 truncate"><?= e($user['email']) ?></p></div>
            <div class="grid grid-cols-2 gap-2 text-xs">
                <a href="../index.php" target="_blank" rel="noopener" class="text-center py-2 rounded border border-white/30 hover:bg-white/10">Lihat website</a>
                <form method="POST" action="logout.php"><?= csrf_field() ?><button class="w-full py-2 rounded border border-white/30 hover:bg-white/10">Keluar</button></form>
            </div>
        </div>
    </aside>
    <div id="sidebarBackdrop" class="fixed inset-0 bg-black/40 z-30 hidden lg:hidden"></div>

    <div class="flex-1 min-w-0 flex flex-col">
        <header class="sticky top-0 z-20 bg-white px-5 lg:px-9 h-[68px] flex items-center justify-between gap-4 border-b border-gray-200">
            <div class="flex items-center gap-3 min-w-0">
                <button id="sidebarToggle" type="button" class="lg:hidden text-sm font-semibold border border-gray-300 rounded px-3 py-1.5" aria-label="Buka menu">Menu</button>
                <h1 class="font-serif text-xl font-semibold text-gray-900 truncate"><?= e($pageTitle ?? '') ?></h1>
            </div>
            <div class="flex items-center gap-2">
                <?php if ($unreadMessages): ?><a href="pesan.php?status=baru" class="hidden sm:inline-flex text-xs font-semibold bg-gray-100 text-gray-800 border border-gray-300 px-3 py-1.5 rounded"><?= $unreadMessages ?> pesan baru</a><?php endif; ?>
                <?php if ($pendingUsers): ?><a href="pengguna.php" class="hidden sm:inline-flex text-xs font-semibold bg-gray-100 text-gray-800 border border-gray-300 px-3 py-1.5 rounded"><?= $pendingUsers ?> akun menunggu</a><?php endif; ?>
            </div>
        </header>

        <main id="isi" class="flex-1 p-5 lg:p-9">
            <?php if (!empty($pageActions)): ?><div class="flex flex-wrap justify-end gap-2 mb-6 -mt-2"><?= $pageActions ?></div><?php endif; ?>
            <?= flash_html() ?>
