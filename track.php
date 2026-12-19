<?php require 'includes/site.php';
require 'db.php';
$title = 'Your order';
$q = $pdo->prepare('SELECT * FROM orders WHERE token=?');
$q->execute([(string)($_GET['t'] ?? '')]);
$o = $q->fetch();
if ($o && $_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($_SESSION['token'], (string)($_POST['token'] ?? ''))) {
    $txn = trim((string)($_POST['txn'] ?? ''));
    if (isset($_POST['cancel'])) $pdo->prepare("UPDATE orders SET status='Cancelled', cancel_reason='Cancelled by customer' WHERE id=? AND status='Placed'")->execute([$o['id']]);
    elseif ($o['payment'] === 'momo' && preg_match('/^[A-Za-z0-9.\-]{6,40}$/', $txn)) $pdo->prepare("UPDATE orders SET momo_txn=? WHERE id=? AND status='Placed'")->execute([$txn, $o['id']]);
    header('Location: track.php?t=' . $o['token']);
    exit;
}
if (!$o) http_response_code(404);
require 'includes/header.php'; ?>
<section class="text"><?php if (!$o): ?><h1>Order not found</h1>
        <p>Check your link, or call <?= PHONE ?>.</p><?php else:
                                                        $i = $pdo->prepare('SELECT * FROM order_items WHERE order_id=?');
                                                        $i->execute([$o['id']]);
                                                        $placed = $o['status'] === 'Placed';
                                                        $needTxn = $placed && $o['payment'] === 'momo' && !$o['momo_txn']; ?>
        <h1>Order <?= $o['id'] ?>: <?= e($o['status']) ?></h1>
        <p>Save this page's link to follow your order.</p>
        <ul><?php foreach ($i as $r): ?><li><?= $r['qty'] ?> × <?= e($r['name']) ?> <?= $r['details'] ? '(' . e($r['details']) . ')' : '' ?>: <?= ugx($r['qty'] * $r['unit_price']) ?></li><?php endforeach ?></ul>
        <p><?php if ($o['fee']): ?>Delivery: <?= ugx($o['fee']) ?><br><?php endif ?><strong>Total: <?= ugx($o['total']) ?></strong></p>
        <?php if ($needTxn): $code = $pdo->query("SELECT v FROM settings WHERE k='momo_code'")->fetchColumn(); ?>
            <form method="post" class="note">
                <p>Pay <?= ugx($o['total']) ?> to merchant code <strong><?= e($code) ?></strong>, then enter the transaction ID.</p>
                <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>"><label>Transaction ID<input name="txn" required minlength="6" maxlength="40"></label><button class="btn">Send transaction ID</button>
            </form>
        <?php elseif ($placed): ?><p class="note"><?= $o['payment'] === 'momo' ? 'We will check your payment and confirm.' : 'We will call you to confirm before cooking.' ?></p><?php endif ?>
        <p><a class="btn line" href="<?= WHATSAPP ?>?text=<?= rawurlencode('Help with order ' . $o['id']) ?>">Get help on WhatsApp</a></p>
        <?php if ($placed): ?><form method="post"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>"><button class="btn line" name="cancel" value="1">Cancel order</button></form><?php endif ?>
        <?php if (!$needTxn && !in_array($o['status'], ['Delivered', 'Collected', 'Cancelled'])): ?><script>
                setTimeout(() => location.reload(), 30000)
            </script><?php endif ?>
    <?php endif ?>
</section>
<?php require 'includes/footer.php';
