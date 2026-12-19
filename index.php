<?php require 'includes/site.php';
require 'db.php';
$title = 'Food in Masaka';
$top = $pdo->query('SELECT name,description,price,image FROM dishes WHERE sold_out=0 AND (stock IS NULL OR stock>0) ORDER BY sort LIMIT 3')->fetchAll();
require 'includes/header.php'; ?>
<section class="hero">
    <div>
        <h1>Fried tilapia, hot chips and fresh kachumbari</h1>
        <p>Come and eat with us in Masaka, any day from morning to night.</p>
        <p><a class="btn" href="order.php">Order food</a> <a class="btn line" href="book.php">Book a table</a></p>
    </div>
    <img src="assets/images/restaurant-hero.jpg" alt="Fried tilapia with chips, tomato, onion and lime">
</section>
<section>
    <h2>On the menu today</h2>
    <ul class="board">
        <?php foreach ($top as $d): ?><li><?php if ($d['image']): ?><img class="dishpic" src="assets/images/dishes/<?= e($d['image']) ?>" alt="<?= e($d['name']) ?>" loading="lazy"><?php endif ?><div class="dishtxt">
                    <div class="row">
                        <h3><?= e($d['name']) ?></h3><span><?= ugx($d['price']) ?></span>
                    </div>
                    <p><?= e($d['description']) ?></p>
                </div>
            </li><?php endforeach ?>
    </ul>
</section>
<?php require 'includes/footer.php';
