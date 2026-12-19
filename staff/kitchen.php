<?php require 'auth.php';
need(['kitchen']);
if (post_ok()) {
    $id = (int)$_POST['id'];
    $a = $_POST['act'] ?? '';
    if ($a === 'prep') $pdo->prepare("UPDATE orders SET status='Preparing' WHERE id=? AND status='Confirmed'")->execute([$id]);
    if ($a === 'ready') $pdo->prepare("UPDATE orders SET status='Ready' WHERE id=? AND status='Preparing'")->execute([$id]);
    if ($a === 'stock') {
        $v = trim((string)$_POST['stock']);
        $pdo->prepare('UPDATE dishes SET stock=? WHERE id=?')->execute([$v === '' ? null : max(0, (int)$v), $id]);
    }
    if ($a === 'soldout') $pdo->prepare('UPDATE dishes SET sold_out=1-sold_out WHERE id=?')->execute([$id]);
    header('Location: kitchen.php');
    exit;
}
$orders = $pdo->query("SELECT * FROM orders WHERE status IN ('Confirmed','Preparing') ORDER BY id")->fetchAll();
$its = items(array_column($orders, 'id'));
top('Kitchen', 'confirmed'); ?><div id="live"><?php if (!$orders) echo '<p>Nothing to cook right now.</p>';
                                                foreach ($orders as $o): ?><article class="order <?= $o['status'] ?>">
            <h3>#<?= $o['id'] ?> <?= e($o['status']) ?> (<?= $o['type'] ?>)</h3><?= lines($its[$o['id']] ?? []) ?>
            <?= $o['status'] === 'Confirmed' ? f($o['id'], 'prep', 'Start cooking') : f($o['id'], 'ready', 'Mark ready') ?>
        </article><?php endforeach ?>
    <h2>Sold out and portions left</h2><?php foreach ($pdo->query('SELECT id,name,sold_out,stock FROM dishes ORDER BY sort') as $d): ?><p><?= e($d['name']) ?> <?= f($d['id'], 'soldout', $d['sold_out'] ? 'Back on the menu' : 'Mark sold out', '', 'line') ?> <?= f($d['id'], 'stock', 'Set portions', '<input type="number" name="stock" min="0" value="' . e($d['stock']) . '" placeholder="Not tracked" aria-label="Portions left">', 'line') ?></p><?php endforeach ?>
</div><?php bottom();
