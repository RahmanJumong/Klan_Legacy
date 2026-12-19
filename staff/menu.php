<?php require 'auth.php';
need(['owner']);
function photo($pdo, $id)
{
    $f = $_FILES['photo'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 6000000 || !function_exists('imagecreatefromstring')) return;
    $im = @imagecreatefromstring(file_get_contents($f['tmp_name']));
    if (!$im) return;
    if (imagesx($im) > 900) $im = imagescale($im, 900);
    $dir = __DIR__ . '/../assets/images/dishes/';
    @mkdir($dir, 0755, true);
    $name = $id . '-' . time() . '.jpg';
    if (!imagejpeg($im, $dir . $name, 80)) return;
    $o = $pdo->prepare('SELECT image FROM dishes WHERE id=?');
    $o->execute([$id]);
    if ($old = $o->fetchColumn()) @unlink($dir . basename($old));
    $pdo->prepare('UPDATE dishes SET image=? WHERE id=?')->execute([$name, $id]);
}
if (post_ok()) {
    $a = $_POST['act'] ?? '';
    $id = (int)$_POST['id'];
    $d = [trim((string)$_POST['category']), trim((string)$_POST['name']), mb_substr(trim((string)$_POST['description']), 0, 255), max(0, (int)$_POST['price']), isset($_POST['sold_out']) ? 1 : 0];
    if ($a === 'del') $pdo->prepare('DELETE FROM dishes WHERE id=?')->execute([$id]);
    elseif ($d[0] !== '' && $d[1] !== '') {
        if ($a === 'save') $pdo->prepare('UPDATE dishes SET category=?,name=?,description=?,price=?,sold_out=? WHERE id=?')->execute([...$d, $id]) && photo($pdo, $id);
        if ($a === 'add') $pdo->prepare('INSERT INTO dishes (category,name,description,price,sold_out,sort) VALUES (?,?,?,?,?,100)')->execute($d) && photo($pdo, (int)$pdo->lastInsertId());
    }
    header('Location: menu.php');
    exit;
}
top('Menu');
$rows = $pdo->query('SELECT * FROM dishes ORDER BY category,sort')->fetchAll();
$rows[] = ['id' => 0, 'category' => '', 'name' => '', 'description' => '', 'price' => '', 'sold_out' => 0, 'image' => null]; ?>
<p>Sizes, sides and extras can be changed in phpMyAdmin (table dish_options) for now. The last row adds a dish.</p>
<?php foreach ($rows as $d): ?><form method="post" enctype="multipart/form-data" class="rowform"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>"><input type="hidden" name="id" value="<?= $d['id'] ?>"><?php if ($d['image']): ?><img class="dishpic" src="../assets/images/dishes/<?= e($d['image']) ?>" alt=""><?php endif ?>
        <input name="category" value="<?= e($d['category']) ?>" placeholder="Category" aria-label="Category"><input name="name" value="<?= e($d['name']) ?>" placeholder="Name" aria-label="Name">
        <input name="description" value="<?= e($d['description']) ?>" placeholder="Description" aria-label="Description"><input type="number" name="price" min="0" value="<?= e($d['price']) ?>" placeholder="Price" aria-label="Price">
        <label class="pick"><input type="checkbox" name="sold_out" <?= $d['sold_out'] ? ' checked' : '' ?>>Sold out</label>
        <input type="file" name="photo" accept="image/*" aria-label="Photo"><button class="btn" name="act" value="<?= $d['id'] ? 'save' : 'add' ?>"><?= $d['id'] ? 'Save' : 'Add dish' ?></button><?php if ($d['id']): ?><button class="btn line" name="act" value="del" onclick="return confirm('Delete this dish?')">Delete</button><?php endif ?>
    </form><?php endforeach ?>
<?php bottom();
