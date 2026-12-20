<?php require 'includes/site.php'; $title='About'; require 'includes/header.php'; ?>
<section class="text"><h1>Our table in Masaka</h1><?php foreach (preg_split('/\n\s*\n/', S('about')) as $p) echo '<p>'.e(trim($p)).'</p>'; ?>
<p><a class="btn" href="book.php">Book a table</a></p></section>
<?php require 'includes/footer.php';
