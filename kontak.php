<?php
require_once 'includes/init.php';

$form = ['nama' => '', 'kontak' => '', 'subjek' => 'wisata', 'pesan' => '', 'wisata_id' => null, 'event_id' => null];
$errors = [];

if (!empty($_GET['wisata'])) {
    $related = query_row("SELECT id, nama, nama_en FROM wisata WHERE slug = ? AND status = 'aktif'", [(string) $_GET['wisata']]);
    if ($related) {
        $form['wisata_id'] = (int) $related['id'];
        $form['pesan'] = t('contact.prefill_destination', tr($related, 'nama'));
    }
}
if (!empty($_GET['event'])) {
    $related = query_row("SELECT id, judul, judul_en, tanggal FROM events WHERE id = ? AND status = 'active' AND tanggal >= ?", [(int) $_GET['event'], date('Y-m-d')]);
    if ($related) {
        $form['event_id'] = (int) $related['id'];
        $form['subjek'] = 'tiket';
        $form['pesan'] = t('contact.prefill_event', tr($related, 'judul'), format_date($related['tanggal']));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $form = [
        'nama'      => input('nama', 100),
        'kontak'    => input('kontak', 150),
        'subjek'    => in_array($_POST['subjek'] ?? '', SUBJEK_PESAN, true) ? $_POST['subjek'] : 'lainnya',
        'pesan'     => input('pesan', 2000),
        'wisata_id' => (int) ($_POST['wisata_id'] ?? 0) ?: null,
        'event_id'  => (int) ($_POST['event_id'] ?? 0) ?: null,
    ];
    if ($form['wisata_id'] && !query_value('SELECT COUNT(*) FROM wisata WHERE id = ?', [$form['wisata_id']])) {
        $form['wisata_id'] = null;
    }
    if ($form['event_id'] && !query_value('SELECT COUNT(*) FROM events WHERE id = ?', [$form['event_id']])) {
        $form['event_id'] = null;
    }

    $isSpam = trim((string) ($_POST['website'] ?? '')) !== '';
    $waitSeconds = CONTACT_COOLDOWN - (time() - ($_SESSION['last_message_at'] ?? 0));

    if ($form['nama'] === '') {
        $errors['nama'] = t('contact.error_name');
    }
    if (!filter_var($form['kontak'], FILTER_VALIDATE_EMAIL) && !is_valid_phone($form['kontak'])) {
        $errors['kontak'] = t('contact.error_contact');
    }
    if (mb_strlen($form['pesan']) < 10) {
        $errors['pesan'] = t('contact.error_message');
    }
    if (!$errors && $waitSeconds > 0) {
        $errors['form'] = t('contact.error_wait', $waitSeconds);
    }

    if (!$errors) {
        if (!$isSpam) {
            execute('INSERT INTO messages (nama, kontak, subjek, pesan, wisata_id, event_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$form['nama'], $form['kontak'], $form['subjek'], $form['pesan'], $form['wisata_id'], $form['event_id'], db_now()]);
        }
        $_SESSION['last_message_at'] = time();
        flash('success', t('contact.success'));
        redirect('kontak.php#formulir');
    }
}

$whatsapp = wa_link(t('contact.wa_greeting'));
$email = setting('email_desa');
$fieldClass = fn(string $name) => 'glass-input w-full' . (isset($errors[$name]) ? ' is-invalid' : '');

$pageTitle = t('contact.title') . ' - ' . t('site.name');
$activeMenu = 'kontak';
require 'includes/header.php';
?>

<section class="relative w-full min-h-screen flex items-center pt-20 overflow-hidden">
    <div class="absolute inset-0 bg-cover bg-center blur-[2px] scale-105" style="background-image:url('<?= site_photo('foto_kontak') ?>')"></div>
    <div class="absolute inset-0 bg-black/55"></div>

    <div class="relative z-10 max-w-6xl mx-auto px-6 lg:px-12 w-full grid grid-cols-1 md:grid-cols-2 gap-12 items-center py-16">
        <div class="text-white">
            <h1 class="text-3xl md:text-4xl font-serif font-medium mb-4"><?= t('contact.heading') ?></h1>
            <p class="text-lg leading-relaxed max-w-md"><?= t('contact.lead') ?></p>
            <ul class="mt-8 space-y-3 text-sm text-white/90">
                <li class="flex gap-3"><span aria-hidden="true">📍</span><span><?= e(setting('alamat_desa')) ?></span></li>
                <?php if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)): ?>
                    <li class="flex gap-3"><span aria-hidden="true">✉️</span><a href="mailto:<?= e($email) ?>" class="underline-offset-2 hover:underline"><?= e($email) ?></a></li>
                <?php endif; ?>
            </ul>
            <div class="flex flex-wrap gap-3 mt-10">
                <?php if ($whatsapp): ?>
                    <a href="<?= e($whatsapp) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-2 bg-[#25D366] text-white px-6 py-3 rounded-full font-bold shadow-lg hover:brightness-95">WhatsApp</a>
                <?php endif; ?>
                <a href="#peta" class="inline-block bg-brand text-white px-6 py-3 rounded-full font-serif font-bold tracking-wider shadow-lg hover:bg-brand-dark transition"><?= t('contact.location_button') ?></a>
            </div>
        </div>

        <div id="formulir" class="glass-panel p-7 rounded-lg scroll-mt-24">
            <?= flash_html() ?>
            <?php if (isset($errors['form'])): ?>
                <div role="alert" class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-5 text-sm"><?= e($errors['form']) ?></div>
            <?php endif; ?>
            <form method="POST" action="kontak.php#formulir" class="space-y-5" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="wisata_id" value="<?= (int) $form['wisata_id'] ?>">
                <input type="hidden" name="event_id" value="<?= (int) $form['event_id'] ?>">
                <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                <div>
                    <label for="nama" class="block text-[11px] text-white/90 tracking-wider mb-2 uppercase"><?= t('contact.name') ?></label>
                    <input id="nama" name="nama" type="text" required maxlength="100" value="<?= e($form['nama']) ?>" placeholder="<?= t('contact.name_placeholder') ?>" class="<?= $fieldClass('nama') ?>" autocomplete="name">
                    <?php if (isset($errors['nama'])): ?><p class="field-error"><?= e($errors['nama']) ?></p><?php endif; ?>
                </div>
                <div>
                    <label for="kontak" class="block text-[11px] text-white/90 tracking-wider mb-2 uppercase"><?= t('contact.contact') ?></label>
                    <input id="kontak" name="kontak" type="text" required maxlength="150" value="<?= e($form['kontak']) ?>" placeholder="<?= t('contact.contact_placeholder') ?>" class="<?= $fieldClass('kontak') ?>" autocomplete="email">
                    <?php if (isset($errors['kontak'])): ?><p class="field-error"><?= e($errors['kontak']) ?></p><?php endif; ?>
                </div>
                <div>
                    <label for="subjek" class="block text-[11px] text-white/90 tracking-wider mb-2 uppercase"><?= t('contact.subject') ?></label>
                    <select id="subjek" name="subjek" class="glass-input w-full">
                        <?php foreach (SUBJEK_PESAN as $subject): ?>
                            <option value="<?= $subject ?>" <?= $form['subjek'] === $subject ? 'selected' : '' ?> class="text-gray-900"><?= t('subject.' . $subject) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="pesan" class="block text-[11px] text-white/90 tracking-wider mb-2 uppercase"><?= t('contact.message') ?></label>
                    <textarea id="pesan" name="pesan" rows="4" required maxlength="2000" placeholder="<?= t('contact.message_placeholder') ?>" class="<?= $fieldClass('pesan') ?> resize-none"><?= e($form['pesan']) ?></textarea>
                    <?php if (isset($errors['pesan'])): ?><p class="field-error"><?= e($errors['pesan']) ?></p><?php endif; ?>
                </div>
                <button type="submit" class="w-full bg-white text-gray-900 font-bold text-sm tracking-widest py-3 mt-3 rounded hover:bg-gray-100 transition shadow uppercase"><?= t('contact.send') ?></button>
                <p class="text-[11px] text-white/70 text-center"><?= t('contact.reply_note') ?></p>
            </form>
        </div>
    </div>
</section>

<section id="peta" class="max-w-7xl mx-auto px-6 lg:px-12 py-20 scroll-mt-24">
    <?php section_heading(t('map.eyebrow'), t('map.heading'), '', '', t('map.subtitle')); ?>
    <?php map_card(['class' => 'h-[460px]']); ?>
</section>

<?php require 'includes/footer.php'; ?>
