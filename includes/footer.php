</main><footer><p><strong>Klan Legacy</strong>, <?= e(S('address')) ?></p><p>Open daily, <?= hm(S('open_time')) ?> to <?= hm(S('close_time')) ?></p>
<p><a href="tel:<?= e(preg_replace('/[^+\d]/','',PHONE)) ?>"><?= e(PHONE) ?></a></p>
<p><a href="<?= WHATSAPP ?>">Chat on WhatsApp</a> · <a href="privacy.php">Privacy</a> · <a href="terms.php">Terms</a></p></footer></body></html>
