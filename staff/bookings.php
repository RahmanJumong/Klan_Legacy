<?php require 'auth.php';
need(['owner', 'cashier']);
$ST = ['Pending', 'Confirmed', 'Cancelled'];
if (post_ok()) {
    $id = (int)$_POST['id'];
    $a = $_POST['act'] ?? '';
    if (in_array($a, ['Confirmed', 'Cancelled'], true)) $pdo->prepare('UPDATE reservations SET status=? WHERE id=?')->execute([$a, $id]);
    if ($a === 'edit') {
        $d = DateTime::createFromFormat('!Y-m-d H:i', ($_POST['date'] ?? '') . ' ' . ($_POST['time'] ?? ''));
        $n = trim((string)$_POST['name']);
        $g = (int)$_POST['guests'];
        if ($d && $n !== '' && $g >= 1 && $g <= 200) $pdo->prepare('UPDATE reservations SET customer_name=?,phone=?,reservation_date=?,reservation_time=?,guests=?,special_request=? WHERE id=?')
            ->execute([mb_substr($n, 0, 100), mb_substr(trim((string)$_POST['phone']), 0, 20), $d->format('Y-m-d'), $d->format('H:i'), $g, mb_substr(trim((string)$_POST['note']), 0, 500), $id]);
    }
    header('Location: bookings.php');
    exit;
}
$w = [];
$p = [];
$s = $_GET['s'] ?? '';
$q = trim((string)($_GET['q'] ?? ''));
if (in_array($s, $ST, true)) {
    $w[] = 'status=?';
    $p[] = $s;
}
if ($q !== '') {
    $w[] = '(customer_name LIKE ? OR phone LIKE ?)';
    $p[] = "%$q%";
    $p[] = "%$q%";
}
if (empty($_GET['all'])) $w[] = 'reservation_date>=CURDATE()';
$st = $pdo->prepare('SELECT * FROM reservations' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY reservation_date,reservation_time LIMIT 200');
$st->execute($p);
top('Bookings'); ?><form method="get" class="rowform"><input name="q" value="<?= e($q) ?>" placeholder="Search name or phone" aria-label="Search"><select name="s" aria-label="Status">
        <option value="">Any status</option>
        <?php foreach ($ST as $x) echo '<option' . ($x === $s ? ' selected' : '') . '>' . $x . '</option>'; ?>
    </select><label class="pick"><input type="checkbox" name="all" value="1" <?= empty($_GET['all']) ? '' : ' checked' ?>>Include past</label><button class="btn line">Filter</button></form>
<?php $n = 0;
foreach ($st as $r): $n++; ?><article class="order <?= e($r['status']) ?>">
        <h3><?= date('D j M', strtotime($r['reservation_date'])) ?>, <?= substr($r['reservation_time'], 0, 5) ?>: <?= e($r['customer_name']) ?>, <?= (int)$r['guests'] ?> guests</h3>
        <p><?= e($r['status']) ?> · <a href="tel:<?= e($r['phone']) ?>"><?= e($r['phone']) ?></a><?= $r['special_request'] ? ' · ' . e($r['special_request']) : '' ?></p>
        <?php if ($r['status'] === 'Pending') echo f($r['id'], 'Confirmed', 'Confirm');
        if ($r['status'] !== 'Cancelled') echo f($r['id'], 'Cancelled', 'Cancel', '', 'line'); ?>
        <details>
            <summary>Edit</summary>
            <form method="post" class="rowform"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="act" value="edit">
                <input name="name" value="<?= e($r['customer_name']) ?>" aria-label="Name" required><input name="phone" value="<?= e($r['phone']) ?>" aria-label="Phone"><input type="date" name="date" value="<?= e($r['reservation_date']) ?>" aria-label="Date" required>
                <input type="time" name="time" value="<?= substr($r['reservation_time'], 0, 5) ?>" aria-label="Time" required><input type="number" name="guests" min="1" max="200" value="<?= (int)$r['guests'] ?>" aria-label="Guests"><input name="note" value="<?= e($r['special_request']) ?>" placeholder="Note" aria-label="Note"><button class="btn">Save</button>
            </form>
        </details>
    </article>
<?php endforeach;
if (!$n) echo '<p>No bookings match.</p>';
bottom();
