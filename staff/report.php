<?php require 'auth.php';
need(['owner']);
$dv = fn($x) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$x) ? $x : date('Y-m-d');
$day = $dv($_GET['day'] ?? '');
if (post_ok()) {
    $a = $_POST['act'] ?? '';
    $pd = $dv($_POST['day'] ?? '');
    $lab = trim((string)($_POST['label'] ?? ''));
    $amt = (int)($_POST['amount'] ?? 0);
    if ($a === 'exp' && $lab !== '' && $amt > 0) $pdo->prepare('INSERT INTO expenses (day,label,amount) VALUES (?,?,?)')->execute([$pd, mb_substr($lab, 0, 100), $amt]);
    if ($a === 'delexp') $pdo->prepare('DELETE FROM expenses WHERE id=?')->execute([(int)$_POST['id']]);
    header('Location: report.php?day=' . $pd);
    exit;
}
$one = function ($sql, $p = []) use ($pdo) {
    $s = $pdo->prepare($sql);
    $s->execute($p);
    return $s->fetchColumn();
};
$S = "status IN ('Confirmed','Preparing','Ready','Out for delivery','Delivered','Collected')";
$D = "DATE(created_at)=?";
$orders = (int)$one("SELECT COUNT(*) FROM orders WHERE $D AND $S", [$day]);
$cancelled = (int)$one("SELECT COUNT(*) FROM orders WHERE $D AND status='Cancelled'", [$day]);
$food = (int)$one("SELECT COALESCE(SUM(total-fee),0) FROM orders WHERE $D AND $S", [$day]);
$fees = (int)$one("SELECT COALESCE(SUM(fee),0) FROM orders WHERE $D AND $S", [$day]);
$momo = (int)$one("SELECT COALESCE(SUM(total),0) FROM orders WHERE $D AND $S AND payment='momo' AND momo_txn IS NOT NULL", [$day]);
$cash = (int)$one("SELECT COALESCE(SUM(cash_collected),0) FROM orders WHERE $D AND cash_received_at IS NOT NULL", [$day]);
$owed = (int)$one("SELECT COALESCE(SUM(total),0) FROM orders WHERE $D AND $S AND ((payment='cash' AND cash_collected IS NULL) OR (payment='momo' AND momo_txn IS NULL))", [$day]);
$exp = (int)$one('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE day=?', [$day]);
$refunds = $pdo->query("SELECT COUNT(*) c, COALESCE(SUM(total),0) t FROM orders WHERE status='Cancelled' AND momo_txn IS NOT NULL AND refunded=0")->fetch();
$unsold = (int)$pdo->query('SELECT COALESCE(SUM(stock*price),0) FROM dishes WHERE stock>0')->fetchColumn();
$riders = $pdo->prepare("SELECT u.user_name n, SUM(o.cash_collected) c, SUM(IF(o.cash_received_at IS NULL,o.cash_collected,0)) h FROM orders o JOIN admin_users u ON u.id=o.rider_id WHERE DATE(o.created_at)=? AND o.cash_collected IS NOT NULL GROUP BY u.id,u.user_name");
$riders->execute([$day]);
$top = $pdo->prepare("SELECT i.name, SUM(i.qty) q FROM order_items i JOIN orders o ON o.id=i.order_id WHERE DATE(o.created_at)=? AND o.$S GROUP BY i.name ORDER BY q DESC LIMIT 5");
$top->execute([$day]);
$top = $top->fetchAll();
$hour = $one("SELECT HOUR(created_at) FROM orders WHERE $D AND $S GROUP BY HOUR(created_at) ORDER BY COUNT(*) DESC LIMIT 1", [$day]);
$tips = [];
if ($orders + $cancelled && $cancelled / ($orders + $cancelled) > 0.15) $tips[] = 'More than 15% of orders were cancelled. Check delivery times and sold-out dishes.';
if ($unsold > 0) $tips[] = 'Unsold portions are worth ' . ugx($unsold) . '. Cook fewer tomorrow or offer them as a special.';
if ($top) $tips[] = 'Top seller: ' . e($top[0]['name']) . '. Keep it stocked and show it first.';
if ($hour !== false && $hour !== null) $tips[] = 'Busiest hour: ' . sprintf('%02d', $hour) . ':00. Start preparing before it.';
function row($l, $v)
{
    echo '<dt>' . $l . '</dt><dd>' . $v . '</dd>';
}
top('End of day'); ?><form method="get"><label>Day<input type="date" name="day" value="<?= e($day) ?>" max="<?= date('Y-m-d') ?>"></label><button class="btn line">Show</button> <button type="button" class="btn line" onclick="print()">Print</button></form>
<h2>Sales</h2>
<dl class="stats"><?php row('Orders', $orders);
                    row('Cancelled', $cancelled);
                    row('Food sales', ugx($food));
                    row('Delivery fees', ugx($fees)); ?></dl>
<h2>Money</h2>
<dl class="stats"><?php row('MoMo received', ugx($momo));
                    row('Cash received', ugx($cash));
                    row('Expenses entered', ugx($exp));
                    row('<strong>Money available</strong>', '<strong>' . ugx($momo + $cash - $exp) . '</strong>');
                    row('Still to come in (unpaid)', ugx($owed));
                    row('Refunds due (all days)', $refunds['c'] . ' (' . ugx($refunds['t']) . ')'); ?></dl>
<h2>Rider cash</h2><?php if (!$riders->rowCount()) echo '<p>No rider cash today.</p>'; ?><dl class="stats"><?php foreach ($riders as $r) row(e($r['n']), 'collected ' . ugx($r['c']) . ', holds ' . ugx($r['h'])); ?></dl>
<h2>Expenses</h2><?php $ex = $pdo->prepare('SELECT * FROM expenses WHERE day=?');
                    $ex->execute([$day]);
                    foreach ($ex as $x) echo '<p>' . e($x['label']) . ': ' . ugx($x['amount']) . ' ' . f($x['id'], 'delexp', 'Remove', '<input type="hidden" name="day" value="' . e($day) . '">', 'line') . '</p>'; ?>
<form method="post" class="rowform"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>"><input type="hidden" name="act" value="exp"><input type="hidden" name="day" value="<?= e($day) ?>">
    <input name="label" placeholder="What was bought" aria-label="What was bought" required><input type="number" name="amount" min="1" placeholder="Amount" aria-label="Amount" required><button class="btn">Add expense</button>
</form>
<h2>Top sellers</h2>
<dl class="stats"><?php foreach ($top as $t) row(e($t['name']), $t['q'] . ' sold'); ?></dl>
<h2>Unsold portions</h2>
<p><?= $unsold ? 'Worth ' . ugx($unsold) . ' at menu prices.' : 'No portions left, or portions are not being tracked.' ?></p>
<h2>To improve</h2><?= $tips ? '<ul><li>' . implode('</li><li>', $tips) . '</li></ul>' : '<p>Not enough orders yet.</p>' ?><?php bottom();
