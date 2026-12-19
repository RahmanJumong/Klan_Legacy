<?php require 'includes/site.php';
require 'db.php';
$title = 'Book a table';
$slots = [];
for ($m = 480; $m <= 1200; $m += 30) $slots[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
$v = ['name' => '', 'phone' => '', 'date' => '', 'time' => '', 'guests' => '2', 'note' => ''];
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim((string)($_POST[$k] ?? ''));
    $at = "{$v['date']} {$v['time']}";
    $d = DateTime::createFromFormat('!Y-m-d H:i', $at);
    $g = (int)$v['guests'];
    if (!hash_equals($_SESSION['token'], (string)($_POST['token'] ?? ''))) $err = 'Your session expired. Send the form again.';
    elseif ($v['name'] === '' || !preg_match('/^\+?[0-9 ]{9,20}$/', $v['phone'])) $err = 'Enter your name and a phone number we can call.';
    elseif (!$d || $d->format('Y-m-d H:i') !== $at || !in_array($v['time'], $slots, true) || $d <= new DateTime) $err = 'Pick a time that has not passed yet.';
    elseif ($g < 1 || $g > 10) $err = 'Online booking takes 1 to 10 guests. For a bigger group, call ' . PHONE . '.';
    elseif (!$pdo->query("SELECT GET_LOCK('klan_book',5)")->fetchColumn()) $err = 'We are busy. Send the form again.';
    else {
        $seats = (int)($pdo->query("SELECT v FROM settings WHERE k='total_seats'")->fetchColumn() ?: 40);
        $q = $pdo->prepare("SELECT TIME_TO_SEC(reservation_time) DIV 60 m, guests g FROM reservations WHERE reservation_date=? AND status<>'Cancelled'");
        $q->execute([$v['date']]);
        $rows = $q->fetchAll();
        $start = (int)$d->format('H') * 60 + (int)$d->format('i');
        $points = [$start];
        $peak = 0;
        foreach ($rows as $r) if ($r['m'] > $start && $r['m'] < $start + 120) $points[] = $r['m'];
        foreach ($points as $p) {
            $sum = 0;
            foreach ($rows as $r) if ($r['m'] <= $p && $p < $r['m'] + 120) $sum += $r['g'];
            $peak = max($peak, $sum);
        }
        if ($peak + $g > $seats) $err = 'We are full at that time. Try another time or call ' . PHONE . '.';
        else $pdo->prepare("INSERT INTO reservations (customer_name,phone,reservation_date,reservation_time,guests,special_request,status) VALUES (?,?,?,?,?,?,'Pending')")
            ->execute([mb_substr($v['name'], 0, 100), $v['phone'], $v['date'], $v['time'], $g, mb_substr($v['note'], 0, 500)]);
        $pdo->query("SELECT RELEASE_LOCK('klan_book')");
        if (!$err) {
            header('Location: book.php?sent=1');
            exit;
        }
    }
}
require 'includes/header.php'; ?>
<section class="text">
    <h1>Book a table</h1>
    <?php if (isset($_GET['sent'])): ?><p class="note" role="status">Booking request sent. We will call you to confirm it.</p><?php endif ?>
    <?php if ($err): ?><p class="note bad" role="alert"><?= e($err) ?></p><?php endif ?>
    <form method="post"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
        <label>Your name<input name="name" required maxlength="100" autocomplete="name" value="<?= e($v['name']) ?>"></label>
        <label>Phone number<input type="tel" name="phone" required autocomplete="tel" placeholder="+256 7XX XXX XXX" value="<?= e($v['phone']) ?>"></label>
        <label>Date<input type="date" name="date" required min="<?= date('Y-m-d') ?>" value="<?= e($v['date']) ?>"></label>
        <label>Time<select name="time" required><?php foreach ($slots as $s): ?><option<?= $s === $v['time'] ? ' selected' : '' ?>><?= $s ?></option><?php endforeach ?></select></label>
        <label>Guests<input type="number" name="guests" min="1" max="10" required value="<?= e($v['guests']) ?>"></label>
        <label>Special requests (optional)<textarea name="note" maxlength="500" rows="3"><?= e($v['note']) ?></textarea></label>
        <button class="btn">Send booking request</button>
    </form>
</section>
<?php require 'includes/footer.php';
