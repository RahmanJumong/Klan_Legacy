<?php require __DIR__ . '/../includes/site.php';
require __DIR__ . '/../db.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($_SESSION['token'], (string)($_POST['token'] ?? ''))) {
    $s = $pdo->prepare('SELECT * FROM admin_users WHERE user_name=?');
    $s->execute([trim((string)($_POST['user'] ?? ''))]);
    $u = $s->fetch();
    if ($u && password_verify((string)($_POST['pass'] ?? ''), $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['staff'] = ['id' => (int)$u['id'], 'name' => $u['user_name'], 'role' => $u['role']];
        if (in_array($u['role'], ['owner', 'cashier'], true)) {
            $_SESSION['admin_id'] = $u['id'];
            $_SESSION['admin_username'] = $u['user_name'];
        }
        $to = ['kitchen' => 'kitchen.php', 'rider' => 'rider.php'][$u['role']] ?? 'orders.php';
        header("Location: $to");
        exit;
    }
    usleep(600000);
    $err = 'Wrong username or password.';
}
$title = 'Staff login';
$base = '../'; ?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Staff login | Klan Legacy</title>
    <link rel="stylesheet" href="../assets/css/site.css">
</head>

<body>
    <section class="text">
        <h1>Staff login</h1><?php if ($err): ?><p class="note bad" role="alert"><?= e($err) ?></p><?php endif ?>
        <form method="post"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>"><label>Username<input name="user" required autocomplete="username"></label>
            <label>Password<input type="password" name="pass" required autocomplete="current-password"></label><button class="btn">Log in</button>
        </form>
    </section>
</body>

</html>