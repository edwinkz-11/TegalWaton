<?php
$socialLinks = array_filter([
    'Facebook'  => setting('link_facebook'),
    'Instagram' => setting('link_instagram'),
    'YouTube'   => setting('link_youtube'),
], 'is_valid_url');
$socialIcons = [
    'Facebook'  => '<path d="M14 9h3V5h-3a4 4 0 0 0-4 4v2H8v4h2v6h4v-6h3l1-4h-4V9z"/>',
    'Instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8"/>',
    'YouTube'   => '<rect x="2" y="5" width="20" height="14" rx="4"/><path d="m10 9 5 3-5 3z"/>',
];
$footerWa = wa_link(t('contact.wa_greeting'));
?>
<footer class="bg-white">
    <div class="max-w-6xl mx-auto px-6 lg:px-8">
        <div class="border-t border-gray-100 py-12 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-10">
            <div>
                <div class="flex items-center gap-2 text-brand-dark mb-3">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="9" r="2.2"/><circle cx="9.5" cy="5" r="2.2"/><circle cx="14.5" cy="5" r="2.2"/><circle cx="19" cy="9" r="2.2"/><path d="M12 10c-3 0-6.5 4.2-6.5 7.2 0 2 1.6 2.8 3.2 2.8 1.4 0 2.2-.7 3.3-.7s1.9.7 3.3.7c1.6 0 3.2-.8 3.2-2.8C18.5 14.2 15 10 12 10z"/></svg>
                    <span class="text-lg font-bold">Pacuan Kuda</span>
                </div>
                <p class="text-sm text-gray-600 leading-relaxed"><?= t('footer.tagline') ?></p>
            </div>
            <div>
                <h2 class="font-bold text-sm text-gray-800 mb-3"><?= t('footer.links') ?></h2>
                <ul class="text-sm text-gray-600 space-y-2">
                    <li><a href="tentang.php" class="hover:text-brand-dark"><?= t('footer.about') ?></a></li>
                    <li><a href="wisata.php" class="hover:text-brand-dark"><?= t('footer.destinations') ?></a></li>
                    <li><a href="event.php" class="hover:text-brand-dark"><?= t('footer.events') ?></a></li>
                    <li><a href="kontak.php" class="hover:text-brand-dark"><?= t('footer.contact') ?></a></li>
                </ul>
            </div>
            <div>
                <h2 class="font-bold text-sm text-gray-800 mb-3"><?= t('footer.connect') ?></h2>
                <ul class="text-sm text-gray-600 space-y-2">
                    <?php foreach ($socialLinks as $socialName => $socialUrl): ?>
                        <li><a href="<?= e($socialUrl) ?>" target="_blank" rel="noopener" class="flex items-center gap-2 hover:text-brand-dark">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><?= $socialIcons[$socialName] ?></svg><?= $socialName ?></a></li>
                    <?php endforeach; ?>
                    <?php if ($footerWa): ?>
                        <li><a href="<?= e($footerWa) ?>" target="_blank" rel="noopener" class="flex items-center gap-2 hover:text-brand-dark">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12a8 8 0 0 1-11.8 7L4 20l1-4.1A8 8 0 1 1 20 12z"/></svg>WhatsApp</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div>
                <h2 class="font-bold text-sm text-gray-800 mb-3"><?= t('footer.location') ?></h2>
                <a href="<?= e(setting('link_maps') ?: '#') ?>" target="_blank" rel="noopener" class="flex items-start gap-2 text-sm text-gray-600 hover:text-brand-dark">
                    <svg class="w-4 h-4 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>
                    <span><?= e(setting('alamat_desa')) ?></span>
                </a>
            </div>
        </div>
        <p class="border-t border-gray-100 py-6 text-center text-xs text-gray-500">&copy; <?= date('Y') ?> Pacuan Kuda Tegalwaton. <?= t('footer.rights') ?></p>
    </div>
</footer>

<script src="<?= asset('assets/js/lightbox.js') ?>"></script>
<script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>
