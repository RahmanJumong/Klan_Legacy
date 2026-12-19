<?php require 'includes/site.php';
require 'db.php';
$title = 'Order';
$set = $pdo->query('SELECT k,v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
$staff = in_array($_SESSION['staff']['role'] ?? '', ['owner', 'cashier'], true);
$open = $staff || ($set['ordering_paused'] !== '1' && date('H:i') >= '08:00' && date('H:i') <= '21:15');
$dishes = $pdo->query('SELECT * FROM dishes WHERE sold_out=0 AND (stock IS NULL OR stock>0) ORDER BY sort')->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
$opts = [];
foreach ($pdo->query('SELECT * FROM dish_options ORDER BY id') as $o) $opts[$o['dish_id']][$o['id']] = $o;
$bands = array_map(fn($b) => array_map('floatval', explode(':', $b)), explode(',', $set['delivery_bands']));
$v = array_fill_keys(['name', 'phone', 'type', 'payment', 'landmark', 'lat', 'lng', 'cart'], '');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim((string)($_POST[$k] ?? ''));
    $items = [];
    $sub = 0;
    $cart = json_decode($v['cart'], true);
    foreach (is_array($cart) ? array_slice($cart, 0, 30) : [] as $l) {
        $id = (int)($l['d'] ?? 0);
        $q = (int)($l['q'] ?? 0);
        if (!isset($dishes[$id]) || $q < 1 || $q > 20 || ($dishes[$id]['stock'] !== null && $q > $dishes[$id]['stock'])) {
            $err = 'A dish is no longer available in that amount. Remove it and add your food again.';
            break;
        }
        $unit = $dishes[$id]['price'];
        $names = [];
        $n = ['size' => 0, 'side' => 0, 'extra' => 0];
        foreach (array_unique(array_map('intval', (array)($l['o'] ?? []))) as $oid)
            if ($o = $opts[$id][$oid] ?? null) {
                $unit += $o['price'];
                $names[] = $o['name'];
                $n[$o['kind']]++;
            }
        foreach (['size', 'side'] as $kind)
            if ($n[$kind] !== (int)in_array($kind, array_column($opts[$id] ?? [], 'kind'), true)) $err = 'Choose a size and side where offered.';
        $items[] = [$id, $dishes[$id]['name'], implode(', ', $names), $q, $unit];
        $sub += $q * $unit;
    }
    $fee = 0;
    $km = $lat = $lng = null;
    if (!hash_equals($_SESSION['token'], (string)($_POST['token'] ?? ''))) $err = 'Your session expired. Send the order again.';
    elseif (!$open) $err = 'Online ordering is closed right now.';
    elseif (!$items) $err = $err ?: 'Add at least one dish.';
    elseif ($v['name'] === '' || !preg_match('/^\+?[0-9 ]{9,20}$/', $v['phone'])) $err = 'Enter your name and a phone number we can call.';
    elseif (!in_array($v['type'], ['delivery', 'pickup'], true) || !in_array($v['payment'], ['cash', 'momo'], true)) $err = 'Choose delivery or pickup, and how you will pay.';
    elseif (!$err && $v['type'] === 'delivery') {
        if (!is_numeric($v['lat']) || !is_numeric($v['lng']) || $v['landmark'] === '') $err = 'Drop a pin on the map and name a landmark.';
        else {
            $lat = (float)$v['lat'];
            $lng = (float)$v['lng'];
            $a = sin(deg2rad($lat - $set['rest_lat']) / 2) ** 2 + cos(deg2rad($lat)) * cos(deg2rad($set['rest_lat'])) * sin(deg2rad($lng - $set['rest_lng']) / 2) ** 2;
            $km = round(2 * 6371 * asin(sqrt($a)) * 1.3, 1);
            $fee = null;
            foreach ($bands as [$max, $f]) if ($km <= $max) {
                $fee = (int)$f;
                break;
            }
            if ($fee === null) $err = 'That is too far for delivery. Choose pickup.';
        }
    }
    if (!$err) {
        $t = bin2hex(random_bytes(16));
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO orders (token,customer_name,phone,type,payment,lat,lng,landmark,km,fee,total,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$t, mb_substr($v['name'], 0, 100), $v['phone'], $v['type'], $v['payment'], $lat, $lng, mb_substr($v['landmark'], 0, 255), $km, $fee, $sub + $fee, $staff ? 'Confirmed' : 'Placed']);
        $oid = $pdo->lastInsertId();
        $s = $pdo->prepare('INSERT INTO order_items (order_id,dish_id,name,details,qty,unit_price) VALUES (?,?,?,?,?,?)');
        foreach ($items as $i) $s->execute([$oid, ...$i]);
        $pdo->commit();
        if ($staff) stock($oid, -1);
        header("Location: " . ($staff ? "staff/orders.php" : "track.php?t=$t"));
        exit;
    }
}
require 'includes/header.php'; ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<section class="text">
    <h1><?= $staff ? 'Phone or WhatsApp order' : 'Order food' ?></h1>
    <?php if (!$open): ?><p class="note">Online ordering is closed. We take orders from 8:00 am to 9:15 pm.</p><?php endif ?>
    <?php if ($err): ?><p class="note bad" role="alert"><?= e($err) ?></p><?php endif ?>
    <?php foreach ($dishes as $id => $d): ?><div class="dish" data-dish="<?= $id ?>" data-name="<?= e($d['name']) ?>" data-price="<?= $d['price'] ?>">
            <?php if ($d['image']): ?><img class="dishpic" src="assets/images/dishes/<?= e($d['image']) ?>" alt="<?= e($d['name']) ?>" loading="lazy"><?php endif ?><h3><?= e($d['name']) ?>, <?= ugx($d['price']) ?></h3>
            <div class="choices">
                <?php foreach (['size' => 'Size', 'side' => 'Side', 'extra' => ''] as $kind => $label): $list = array_filter($opts[$id] ?? [], fn($o) => $o['kind'] === $kind);
                    if (!$list) continue;
                    if ($kind !== 'extra'): ?><select aria-label="<?= $label ?>"><?php foreach ($list as $o): ?><option value="<?= $o['id'] ?>" data-price="<?= $o['price'] ?>" data-name="<?= e($o['name']) ?>"><?= e($o['name']) ?></option><?php endforeach ?></select>
                        <?php else: foreach ($list as $o): ?><label class="pick"><input type="checkbox" value="<?= $o['id'] ?>" data-price="<?= $o['price'] ?>" data-name="<?= e($o['name']) ?>"><?= e($o['name']) ?> +<?= number_format($o['price']) ?></label><?php endforeach;
                                                                                                                                                                                                                                                        endif;
                                                                                                                                                                                                                                                    endforeach ?>
                <input class="qty" type="number" min="1" max="20" value="1" aria-label="Quantity"><button type="button" class="btn">Add</button>
            </div>
        </div><?php endforeach ?>
    <form method="post" id="checkout" data-rest="<?= e(json_encode([(float)$set['rest_lat'], (float)$set['rest_lng']])) ?>" data-bands="<?= e(json_encode($bands)) ?>">
        <h2>Your order</h2>
        <ul id="cart"></ul>
        <p id="total" aria-live="polite"></p>
        <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>"><input type="hidden" name="cart" value="<?= e($v['cart']) ?>">
        <label>How do you want it?<select name="type">
                <option value="delivery">Delivery</option>
                <option value="pickup" <?= $v['type'] === 'pickup' ? ' selected' : '' ?>>Pickup</option>
            </select></label>
        <div id="delivery">
            <p>Tap the map where we should deliver.</p>
            <div id="map"></div>
            <p><button type="button" class="btn line" id="gps">Use my location</button></p>
            <label>Nearby landmark<input name="landmark" value="<?= e($v['landmark']) ?>"></label><input type="hidden" name="lat" value="<?= e($v['lat']) ?>"><input type="hidden" name="lng" value="<?= e($v['lng']) ?>">
        </div>
        <label>Your name<input name="name" required autocomplete="name" value="<?= e($v['name']) ?>"></label>
        <label>Phone number<input type="tel" name="phone" required autocomplete="tel" value="<?= e($v['phone']) ?>"></label>
        <label>Payment<select name="payment">
                <option value="cash">Cash</option>
                <option value="momo" <?= $v['payment'] === 'momo' ? ' selected' : '' ?>>MoMo merchant code</option>
            </select></label>
        <button class="btn" <?= $open ? '' : ' disabled' ?>>Place order</button>
    </form>
</section>
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script src="assets/js/order.js"></script>
<?php require 'includes/footer.php';
