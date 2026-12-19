<?php require 'auth.php'; need(['owner']);
if (post_ok()) { $a=$_POST['act']??''; $id=(int)$_POST['id']; $d=[trim((string)$_POST['category']),trim((string)$_POST['name']),mb_substr(trim((string)$_POST['description']),0,255),max(0,(int)$_POST['price']),isset($_POST['sold_out'])?1:0];
    if ($a==='del') $pdo->prepare('DELETE FROM dishes WHERE id=?')->execute([$id]);
    elseif ($d[0]!=='' && $d[1]!=='') { if ($a==='save') $pdo->prepare('UPDATE dishes SET category=?,name=?,description=?,price=?,sold_out=? WHERE id=?')->execute([...$d,$id]);
        if ($a==='add') $pdo->prepare('INSERT INTO dishes (category,name,description,price,sold_out,sort) VALUES (?,?,?,?,?,100)')->execute($d); }
    header('Location: menu.php'); exit; }
top('Menu'); $rows=$pdo->query('SELECT * FROM dishes ORDER BY category,sort')->fetchAll(); $rows[]=['id'=>0,'category'=>'','name'=>'','description'=>'','price'=>'','sold_out'=>0]; ?>
<p>Sizes, sides and extras can be changed in phpMyAdmin (table dish_options) for now. The last row adds a dish.</p>
<?php foreach ($rows as $d): ?><form method="post" class="rowform"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>"><input type="hidden" name="id" value="<?= $d['id'] ?>">
<input name="category" value="<?= e($d['category']) ?>" placeholder="Category" aria-label="Category"><input name="name" value="<?= e($d['name']) ?>" placeholder="Name" aria-label="Name">
<input name="description" value="<?= e($d['description']) ?>" placeholder="Description" aria-label="Description"><input type="number" name="price" min="0" value="<?= e($d['price']) ?>" placeholder="Price" aria-label="Price">
<label class="pick"><input type="checkbox" name="sold_out"<?= $d['sold_out']?' checked':'' ?>>Sold out</label>
<button class="btn" name="act" value="<?= $d['id']?'save':'add' ?>"><?= $d['id']?'Save':'Add dish' ?></button><?php if ($d['id']): ?><button class="btn line" name="act" value="del" onclick="return confirm('Delete this dish?')">Delete</button><?php endif ?></form><?php endforeach ?>
<?php bottom();
