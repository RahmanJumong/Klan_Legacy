<?php require 'includes/site.php';
require 'db.php';
$title = 'Menu';
$dishes = $pdo->query('SELECT * FROM dishes ORDER BY category,sort')->fetchAll();
$opts = [];
foreach ($pdo->query('SELECT * FROM dish_options ORDER BY id') as $o)
    $opts[$o['dish_id']][$o['kind']][] = $o['name'] . ($o['price'] ? ' (+' . number_format($o['price']) . ')' : '');
$groups = [];
foreach ($dishes as $d) $groups[$d['category']][] = $d;
require 'includes/header.php'; ?>
<section>
    <h1>Menu</h1>
    <?php if (!$groups): ?><p>The menu is being updated. Call <?= PHONE ?> to ask what is cooking.</p><?php endif ?>
    <?php foreach ($groups as $cat => $list): ?><h2><?= e($cat) ?></h2>
        <ul class="board">
            <?php foreach ($list as $d): ?><li<?= ($d['sold_out'] || ($d['stock'] !== null && $d['stock'] < 1)) ? ' class="out"' : '' ?>><?php if ($d['image']): ?><img class="dishpic" src="assets/images/dishes/<?= e($d['image']) ?>" alt="<?= e($d['name']) ?>" loading="lazy"><?php endif ?><div class="dishtxt">
                        <div class="row">
                            <h3><?= e($d['name']) ?></h3><span><?= ($d['sold_out'] || ($d['stock'] !== null && $d['stock'] < 1)) ? 'Sold out' : ugx($d['price']) ?></span>
                        </div>
                        <p><?= e($d['description']) ?></p>
                        <?php foreach (['size' => 'Sizes', 'side' => 'Choose a side', 'extra' => 'Extras'] as $k => $label) if (!empty($opts[$d['id']][$k])): ?>
                            <p class="opt"><strong><?= $label ?>:</strong> <?= e(implode(', ', $opts[$d['id']][$k])) ?></p><?php endif ?>
                    </div>
                    </li><?php endforeach ?></ul><?php endforeach ?>
</section>
<?php require 'includes/footer.php';
