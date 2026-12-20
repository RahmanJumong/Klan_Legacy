<?php require 'auth.php'; need(['owner']); $err=$ok='';
$set=$pdo->query('SELECT k,v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
if (post_ok()) { $a=$_POST['act']??'';
    if ($a==='settings') {
        $n=['ordering_paused'=>isset($_POST['paused'])?'1':'0']; foreach (['momo_code','rest_lat','rest_lng','delivery_bands','total_seats','open_time','close_time','last_order','last_booking','phone','whatsapp','address','about'] as $k) $n[$k]=trim((string)$_POST[$k]);
        $m=preg_match('/^\d+(\.\d+)?:\d+(,\d+(\.\d+)?:\d+)*$/',$n['delivery_bands']) ? array_map(fn($b)=>(float)$b,explode(',',preg_replace('/:\d+/','',$n['delivery_bands']))) : [0,0]; $m2=$m; sort($m2);
        if (!preg_match('/^[0-9A-Za-z ]{3,20}$/',$n['momo_code']) || !preg_match('/^(\d\d:\d\d){4}$/',$n['open_time'].$n['close_time'].$n['last_order'].$n['last_booking'])
            || $n['open_time']>=$n['last_order'] || $n['last_order']>$n['close_time'] || $n['last_booking']<$n['open_time'] || !preg_match('/^\+?[0-9 ]{9,20}$/',$n['phone']) || !preg_match('/^\d{9,15}$/',$n['whatsapp']) || strlen($n['address'])>150 || strlen($n['about'])>1500 || !is_numeric($n['rest_lat']) || abs($n['rest_lat'])>90 || !is_numeric($n['rest_lng']) || abs($n['rest_lng'])>180
            || $m!==$m2 || count(array_unique($m))!==count($m) || !ctype_digit($n['total_seats']) || $n['total_seats']<1) $err='Check the values. Delivery bands must go from nearest to farthest.';
        else { $s=$pdo->prepare('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)'); foreach ($n as $k=>$v) $s->execute([$k,$v]); $set=$n+$set; $SET=$n+$SET; $ok='Saved.'; } }
    if ($a==='add') { $u=trim((string)$_POST['user']); $p=(string)$_POST['pass']; $r=$_POST['role']??'';
        $x=$pdo->prepare('SELECT 1 FROM admin_users WHERE user_name=?'); $x->execute([$u]);
        if (!preg_match('/^\w{3,30}$/',$u) || strlen($p)<8 || !in_array($r,['owner','cashier','kitchen','rider'],true) || $x->fetch()) $err='Use a new username (3 to 30 letters or digits), a password of 8 or more characters, and pick a role.';
        else { $pdo->prepare('INSERT INTO admin_users (user_name,password_hash,role) VALUES (?,?,?)')->execute([$u,password_hash($p,PASSWORD_DEFAULT),$r]); $ok='Staff member added.'; } }
    if ($a==='del' && (int)$_POST['id']!==$me['id']) $pdo->prepare('DELETE FROM admin_users WHERE id=?')->execute([(int)$_POST['id']]); }
top('Settings'); if ($err) echo '<p class="note bad" role="alert">'.e($err).'</p>'; if ($ok) echo '<p class="note" role="status">'.e($ok).'</p>'; ?>
<form method="post"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>"><input type="hidden" name="act" value="settings">
<label class="pick"><input type="checkbox" name="paused"<?= $set['ordering_paused']==='1'?' checked':'' ?>>Pause online ordering</label>
<label>MoMo merchant code<input name="momo_code" value="<?= e($set['momo_code']) ?>"></label>
<label>Restaurant latitude<input name="rest_lat" value="<?= e($set['rest_lat']) ?>"></label><label>Restaurant longitude<input name="rest_lng" value="<?= e($set['rest_lng']) ?>"></label>
<label>Delivery fees (km:fee pairs, the last km is the delivery limit)<input name="delivery_bands" value="<?= e($set['delivery_bands']) ?>"></label>
<label>Total seats for bookings<input name="total_seats" value="<?= e($set['total_seats']) ?>"></label>
<label>Opens<input type="time" name="open_time" value="<?= e(S('open_time')) ?>"></label><label>Last online order<input type="time" name="last_order" value="<?= e(S('last_order')) ?>"></label>
<label>Closes<input type="time" name="close_time" value="<?= e(S('close_time')) ?>"></label><label>Last table booking<input type="time" name="last_booking" value="<?= e(S('last_booking')) ?>"></label>
<label>Phone number<input name="phone" value="<?= e(S('phone')) ?>"></label><label>WhatsApp number (digits with country code, like 256753112553)<input name="whatsapp" value="<?= e(S('whatsapp')) ?>"></label>
<label>Address<input name="address" maxlength="150" value="<?= e(S('address')) ?>"></label><label>About text (a blank line starts a new paragraph)<textarea name="about" rows="6" maxlength="1500"><?= e(S('about')) ?></textarea></label><button class="btn">Save settings</button></form>
<h2>Staff</h2><?php foreach ($pdo->query('SELECT id,user_name,role FROM admin_users ORDER BY role,user_name') as $u): ?><p><?= e($u['user_name']) ?> (<?= e($u['role']) ?>)
<?= $u['id']==$me['id'] ? '' : f($u['id'],'del','Remove','','line') ?></p><?php endforeach ?>
<form method="post"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>"><input type="hidden" name="act" value="add"><label>Username<input name="user" required></label>
<label>Password<input type="password" name="pass" required minlength="8" autocomplete="new-password"></label>
<label>Role<select name="role"><option>cashier</option><option>kitchen</option><option>rider</option><option>owner</option></select></label><button class="btn">Add staff member</button></form><?php bottom();
