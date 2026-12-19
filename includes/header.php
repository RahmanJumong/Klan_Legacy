<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#5C7457">
    <meta name="description" content="Klan Legacy restaurant in Masaka: order food for delivery or pickup and book a table.">
    <title><?= e($title) ?> | Klan Legacy</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700&family=Figtree:wght@400;600&display=swap">
    <link rel="stylesheet" href="assets/css/site.css">
</head>

<body>
    <header class="top"><a class="brand" href="index.php">Klan Legacy</a>
        <nav>
            <?php foreach (['menu' => 'Menu', 'order' => 'Order', 'about' => 'About', 'contact' => 'Contact', 'book' => 'Book a table'] as $p => $label): ?>
                <a href="<?= $p ?>.php" <?= basename($_SERVER['SCRIPT_NAME']) === "$p.php" ? ' aria-current="page"' : '' ?>><?= $label ?></a>
            <?php endforeach ?>
        </nav>
    </header>
    <main>