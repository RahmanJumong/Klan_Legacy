<?php require 'includes/site.php'; $title='Contact'; require 'includes/header.php'; ?>
<section class="text"><h1>Find us</h1><p><?= e(S('address')) ?></p><p>Open every day, <?= hm(S('open_time')) ?> to <?= hm(S('close_time')) ?>.</p>
<p><a class="btn" href="tel:<?= e(preg_replace('/[^+\d]/','',PHONE)) ?>">Call <?= e(PHONE) ?></a> <a class="btn line" href="<?= WHATSAPP ?>">WhatsApp us</a></p></section>
<?php require 'includes/footer.php';
