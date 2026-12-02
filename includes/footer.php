<?php
$socialLinks = array_filter([
    'Facebook'  => setting('link_facebook'),
    'Instagram' => setting('link_instagram'),
    'YouTube'   => setting('link_youtube'),
], 'is_valid_url');
$footerWa = wa_link(t('contact.wa_greeting'));
$footerEmail = setting('email_desa');
?>
<footer class="site-footer mt-8">
    <div class="max-w-7xl mx-auto px-6 lg:px-12">
        <div class="py-14 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-10">
            <div>
                <p class="font-serif text-xl font-semibold text-white">Desa Wisata Tegalwaton</p>
                <p class="text-sm text-white/75 leading-relaxed mt-3 max-w-xs"><?= t('footer.tagline') ?></p>
            </div>
            <div>
                <h2 class="footer-title"><?= t('footer.links') ?></h2>
                <ul class="text-sm space-y-2.5">
                    <li><a href="tentang.php"><?= t('footer.about') ?></a></li>
                    <li><a href="wisata.php"><?= t('footer.destinations') ?></a></li>
                    <li><a href="event.php"><?= t('footer.events') ?></a></li>
                    <li><a href="galeri.php"><?= t('nav.galeri') ?></a></li>
                    <li><a href="kontak.php"><?= t('footer.contact') ?></a></li>
                </ul>
            </div>
            <div>
                <h2 class="footer-title"><?= t('footer.connect') ?></h2>
                <ul class="text-sm space-y-2.5">
                    <?php foreach ($socialLinks as $socialName => $socialUrl): ?>
                        <li><a href="<?= e($socialUrl) ?>" target="_blank" rel="noopener"><?= $socialName ?></a></li>
                    <?php endforeach; ?>
                    <?php if ($footerWa): ?><li><a href="<?= e($footerWa) ?>" target="_blank" rel="noopener">WhatsApp</a></li><?php endif; ?>
                    <?php if ($footerEmail && filter_var($footerEmail, FILTER_VALIDATE_EMAIL)): ?><li><a href="mailto:<?= e($footerEmail) ?>"><?= e($footerEmail) ?></a></li><?php endif; ?>
                </ul>
            </div>
            <div>
                <h2 class="footer-title"><?= t('footer.location') ?></h2>
                <address class="not-italic text-sm text-white/75 leading-relaxed"><?= e(setting('alamat_desa')) ?></address>
                <?php if (is_valid_url(setting('link_maps'))): ?>
                    <a href="<?= e(setting('link_maps')) ?>" target="_blank" rel="noopener" class="inline-block mt-3 text-sm underline underline-offset-4"><?= t('map.open') ?></a>
                <?php endif; ?>
            </div>
        </div>
        <p class="border-t border-white/15 py-6 text-xs text-white/60">&copy; <?= date('Y') ?> Pemerintah Desa Tegalwaton. <?= t('footer.rights') ?></p>
    </div>
</footer>

<script src="<?= asset('assets/js/lightbox.js') ?>"></script>
<script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>
