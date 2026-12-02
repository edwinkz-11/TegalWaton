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
$fieldClass = fn(string $name) => 'field' . (isset($errors[$name]) ? ' is-invalid' : '');

$pageTitle = t('contact.title') . ' - ' . t('site.name');
$activeMenu = 'kontak';
require 'includes/header.php';
?>

<div class="pt-20"></div>

<main>
<section class="page-hero">
    <div class="max-w-7xl mx-auto px-6 lg:px-12 py-14">
        <h1 class="text-4xl font-serif font-semibold"><?= t('contact.heading') ?></h1>
        <p class="text-white/80 mt-3 max-w-2xl text-lg"><?= t('contact.lead') ?></p>
    </div>
</section>

<section class="max-w-7xl mx-auto px-6 lg:px-12 py-16 grid grid-cols-1 lg:grid-cols-[1fr_1.2fr] gap-14 items-start">
    <div>
        <h2 class="font-serif text-2xl font-semibold text-gray-900 mb-5"><?= t('contact.info') ?></h2>
        <dl class="divide-y divide-gray-200 border-y border-gray-200 text-sm">
            <div class="py-4"><dt class="text-gray-500 text-xs mb-1"><?= t('wisata.address') ?></dt><dd class="text-gray-900 leading-relaxed"><?= e(setting('alamat_desa')) ?></dd></div>
            <?php if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)): ?>
                <div class="py-4"><dt class="text-gray-500 text-xs mb-1">Email</dt><dd><a href="mailto:<?= e($email) ?>" class="text-brand-dark underline underline-offset-4"><?= e($email) ?></a></dd></div>
            <?php endif; ?>
            <?php if ($whatsapp): ?>
                <div class="py-4"><dt class="text-gray-500 text-xs mb-1">WhatsApp</dt><dd><a href="<?= e($whatsapp) ?>" target="_blank" rel="noopener" class="text-brand-dark underline underline-offset-4"><?= e(setting('no_whatsapp')) ?></a></dd></div>
            <?php endif; ?>
        </dl>
        <div class="flex flex-wrap gap-3 mt-8">
            <?php if ($whatsapp): ?><a href="<?= e($whatsapp) ?>" target="_blank" rel="noopener" class="btn btn-primary">WhatsApp</a><?php endif; ?>
            <a href="#peta" class="btn btn-outline"><?= t('contact.location_button') ?></a>
        </div>
    </div>

    <div id="formulir" class="border border-gray-200 rounded p-7 bg-white scroll-mt-28">
        <?= flash_html() ?>
        <?php if (isset($errors['form'])): ?>
            <div role="alert" class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded mb-5 text-sm"><?= e($errors['form']) ?></div>
        <?php endif; ?>
        <form method="POST" action="kontak.php#formulir" class="space-y-5" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="wisata_id" value="<?= (int) $form['wisata_id'] ?>">
            <input type="hidden" name="event_id" value="<?= (int) $form['event_id'] ?>">
            <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

            <div>
                <label for="nama" class="field-label"><?= t('contact.name') ?></label>
                <input id="nama" name="nama" type="text" required maxlength="100" value="<?= e($form['nama']) ?>" placeholder="<?= t('contact.name_placeholder') ?>" class="<?= $fieldClass('nama') ?>" autocomplete="name" <?= isset($errors['nama']) ? 'aria-invalid="true" aria-describedby="err-nama"' : '' ?>>
                <?php if (isset($errors['nama'])): ?><p id="err-nama" class="field-error"><?= e($errors['nama']) ?></p><?php endif; ?>
            </div>
            <div>
                <label for="kontak" class="field-label"><?= t('contact.contact') ?></label>
                <input id="kontak" name="kontak" type="text" required maxlength="150" value="<?= e($form['kontak']) ?>" placeholder="<?= t('contact.contact_placeholder') ?>" class="<?= $fieldClass('kontak') ?>" autocomplete="email" <?= isset($errors['kontak']) ? 'aria-invalid="true" aria-describedby="err-kontak"' : '' ?>>
                <?php if (isset($errors['kontak'])): ?><p id="err-kontak" class="field-error"><?= e($errors['kontak']) ?></p><?php endif; ?>
            </div>
            <div>
                <label for="subjek" class="field-label"><?= t('contact.subject') ?></label>
                <select id="subjek" name="subjek" class="field">
                    <?php foreach (SUBJEK_PESAN as $subject): ?>
                        <option value="<?= $subject ?>" <?= $form['subjek'] === $subject ? 'selected' : '' ?>><?= t('subject.' . $subject) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="pesan" class="field-label"><?= t('contact.message') ?></label>
                <textarea id="pesan" name="pesan" rows="5" required maxlength="2000" placeholder="<?= t('contact.message_placeholder') ?>" class="<?= $fieldClass('pesan') ?> resize-y" <?= isset($errors['pesan']) ? 'aria-invalid="true" aria-describedby="err-pesan"' : '' ?>><?= e($form['pesan']) ?></textarea>
                <?php if (isset($errors['pesan'])): ?><p id="err-pesan" class="field-error"><?= e($errors['pesan']) ?></p><?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary w-full"><?= t('contact.send') ?></button>
            <p class="text-xs text-gray-500"><?= t('contact.reply_note') ?></p>
        </form>
    </div>
</section>

<section id="peta" class="max-w-7xl mx-auto px-6 lg:px-12 pb-20 scroll-mt-28">
    <?php section_heading('', t('map.heading'), '', '', t('map.subtitle')); ?>
    <?php map_card(['class' => 'h-[420px]']); ?>
</section>
</main>

<?php require 'includes/footer.php'; ?>
