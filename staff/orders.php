<?php require 'auth.php';
need(['owner', 'cashier']);
if (post_ok()) {
    $id = (int)$_POST['id'];
    $q = fn($sql, $p) => $pdo->prepare($sql)->execute($p);
    $rd = (int)($_POST['rider'] ?? 0);
    $why = mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 255);
    match ($_POST['act'] ?? '') {
        'confirm' => (function () use ($pdo, $id) {
            $s = $pdo->prepare("UPDATE orders SET status='Confirmed' WHERE id=? AND status='Placed'");
            $s->execute([$id]);
            if ($s->rowCount()) stock($id, -1);
        })(),
        'cancel' => $why !== '' ? (function () use ($pdo, $id, $why) {
            $p = $pdo->prepare('SELECT status FROM orders WHERE id=?');
            $p->execute([$id]);
            $was = $p->fetchColumn();
            $s = $pdo->prepare("UPDATE orders SET status='Cancelled',cancel_reason=? WHERE id=? AND status IN ('Placed','Confirmed','Preparing','Ready')");
            $s->execute([$why, $id]);
            if ($s->rowCount() && $was !== 'Placed') stock($id, 1);
        })() : null,
        'send' => $q("UPDATE orders SET status='Out for delivery',rider_id=? WHERE id=? AND status='Ready' AND type='delivery' AND EXISTS (SELECT 1 FROM admin_users WHERE id=? AND role='rider')", [$rd, $id, $rd]),
        'collected' => $q("UPDATE orders SET status='Collected',cash_collected=IF(payment='cash',total,NULL),cash_received_at=IF(payment='cash',NOW(),NULL) WHERE id=? AND status='Ready' AND type='pickup'", [$id]),
        'handed' => $q("UPDATE orders SET cash_received_at=NOW() WHERE id=? AND cash_collected IS NOT NULL AND cash_received_at IS NULL", [$id]),
        'refunded' => $q("UPDATE orders SET refunded=1 WHERE id=? AND status='Cancelled' AND momo_txn IS NOT NULL", [$id]),
        default => null
    };
    header('Location: orders.php');
    exit;
}
$orders = $pdo->query("SELECT o.*,u.user_name rider FROM orders o LEFT JOIN admin_users u ON u.id=o.rider_id WHERE o.created_at>NOW()-INTERVAL 2 DAY OR o.status IN ('Placed','Confirmed','Preparing','Ready','Out for delivery') ORDER BY o.id DESC")->fetchAll();
$its = items(array_column($orders, 'id'));
$ro = '';
foreach ($pdo->query("SELECT id,user_name FROM admin_users WHERE role='rider'") as $r) $ro .= '<option value="' . $r['id'] . '">' . e($r['user_name']) . '</option>';
top('Orders', 'placed'); ?><div id="live"><?php if (!$orders) echo '<p>No orders yet.</p>';
                                            foreach ($orders as $o): $s = $o['status'];
                                                $c = $o['cash_collected'] !== null && !$o['cash_received_at']; ?>
        <article class="order <?= e(str_replace(' ', '', $s)) ?>">
            <h3>#<?= $o['id'] ?> <?= e($s) ?>: <?= e($o['customer_name']) ?>, <a href="tel:<?= e($o['phone']) ?>"><?= e($o['phone']) ?></a></h3>
            <p><?= date('D H:i', strtotime($o['created_at'])) ?> · <?= $o['type'] ?> · <?= $o['payment'] === 'momo' ? 'MoMo ' . e($o['momo_txn'] ?: '(no ID yet)') : 'Cash' ?> · <strong><?= ugx($o['total']) ?></strong></p>
            <?php if ($o['type'] === 'delivery'): ?><p><?= e($o['landmark']) ?>, <?= $o['km'] ?> km <a target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=<?= $o['lat'] ?>&amp;mlon=<?= $o['lng'] ?>#map=17/<?= $o['lat'] ?>/<?= $o['lng'] ?>">map</a><?= $o['rider'] ? ', rider ' . e($o['rider']) : '' ?></p><?php endif ?>
            <?= lines($its[$o['id']] ?? []) ?>
            <?php if ($s === 'Placed') echo f($o['id'], 'confirm', 'Confirm order');
                                                if ($s === 'Ready' && $o['type'] === 'delivery') echo f($o['id'], 'send', 'Send out', '<select name="rider" required><option value="">Rider</option>' . $ro . '</select>');
                                                if ($s === 'Ready' && $o['type'] === 'pickup') echo f($o['id'], 'collected', 'Collected');
                                                if (in_array($s, ['Placed', 'Confirmed', 'Preparing', 'Ready'])) echo f($o['id'], 'cancel', 'Cancel', '<input name="reason" placeholder="Reason" required>', 'line');
                                                if ($c) echo '<p class="warn">Rider holds ' . ugx($o['cash_collected']) . '</p>' . f($o['id'], 'handed', 'Cash handed in');
                                                if ($s === 'Cancelled' && $o['momo_txn'] && !$o['refunded']) echo '<p class="warn">Refund may be due. MoMo ID ' . e($o['momo_txn']) . '</p>' . f($o['id'], 'refunded', 'Mark refunded');
                                                if ($s === 'Cancelled') echo '<p>' . e($o['cancel_reason']) . '</p>'; ?>
        </article><?php endforeach ?>
</div><?php bottom();
