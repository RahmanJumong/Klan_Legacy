<?php require 'auth.php';
need(['rider']);
if (post_ok() && ($_POST['act'] ?? '') === 'done') {
    $pdo->prepare("UPDATE orders SET status='Delivered',cash_collected=IF(payment='cash',?,NULL) WHERE id=? AND rider_id=? AND status='Out for delivery'")
        ->execute([max(0, (int)($_POST['cash'] ?? 0)), (int)$_POST['id'], $me['id']]);
    header('Location: rider.php');
    exit;
}
$st = $pdo->prepare("SELECT * FROM orders WHERE rider_id=? AND status='Out for delivery' ORDER BY id");
$st->execute([$me['id']]);
$orders = $st->fetchAll();
$its = items(array_column($orders, 'id'));
$h = $pdo->prepare('SELECT COALESCE(SUM(cash_collected),0) FROM orders WHERE rider_id=? AND cash_collected IS NOT NULL AND cash_received_at IS NULL');
$h->execute([$me['id']]);
top('My deliveries', 'mine'); ?><div id="live">
    <p class="warn">Cash you hold: <?= ugx($h->fetchColumn()) ?></p><?php if (!$orders) echo '<p>No deliveries right now.</p>';
                                                                    foreach ($orders as $o): ?><article class="order">
            <h3>#<?= $o['id'] ?>: <?= e($o['customer_name']) ?>, <a href="tel:<?= e($o['phone']) ?>"><?= e($o['phone']) ?></a></h3>
            <p><?= e($o['landmark']) ?> <a target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=<?= $o['lat'] ?>&amp;mlon=<?= $o['lng'] ?>#map=17/<?= $o['lat'] ?>/<?= $o['lng'] ?>">map</a></p>
            <?= lines($its[$o['id']] ?? []) ?><p><?= $o['payment'] === 'cash' ? 'Collect <strong>' . ugx($o['total']) . '</strong> in cash' : 'Paid by MoMo' ?></p>
            <?= f($o['id'], 'done', 'Delivered', $o['payment'] === 'cash' ? '<input type="number" name="cash" min="0" value="' . $o['total'] . '" aria-label="Cash collected">' : '') ?>
        </article><?php endforeach ?>
</div><?php bottom();
