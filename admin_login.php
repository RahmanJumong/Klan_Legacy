<?php

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "secure" => !empty($_SERVER["HTTPS"]),
    "httponly" => true,
    "samesite" => "Lax"
]);

session_start();

require_once "db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");

    $password = $_POST["password"] ??"";

    $sql = "SELECT * FROM admin_users WHERE user_name = :username";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ":username" => $username
    ]);

    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin["password_hash"])) {
        # code...
        session_regenerate_id(true);

        $_SESSION["admin_id"] = $admin["id"];
        $_SESSION["admin_username"] = $admin["user_name"];

        header("Location: admin_dashboard.php");

        exit;
    } else {
        # code...
        $error = "Invalid username or password.";
    }

}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login| Klan Legacy</title>

    <style>
        body {
    font-family: Arial, Helvetica, sans-serif;
    background: #f4f4f4;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    margin: 0;
}

.login-box {
    background: white;
    padding: 30px;
    width: 320px;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

h2 {
    text-align: center;
}

input {
    width: 100%;
    padding: 12px;
    margin: 10px 0;
    box-sizing: border-box;
}

button {
    width: 100%;
    padding: 12px;
    background: #174b36;
    color: white;
    border: none;
    cursor: pointer;
}

.error {
    color: red;
    text-align: center;
}
    </style>
</head>
<body>
    <div class="login-box">
        <h2>Klan Legacy Admin</h2>
        <?php if ($error): ?>
            <p class="error">
            <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST">
        <input type="text" name="username" placeholder="Username" required>

        <input type="password" name="password" placeholder="Password" required>
        
        <button type="submit">Login</button>

        </form>
    </div>
</body>
</html>