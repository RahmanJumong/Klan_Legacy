<?php // Run in a terminal: php tools/make_admin.php USERNAME PASSWORD, then run the printed SQL in phpMyAdmin
if (PHP_SAPI !== 'cli' || $argc < 3 || !preg_match('/^\w+$/', $argv[1])) exit("Not allowed or missing details\n");
$h = password_hash($argv[2], PASSWORD_DEFAULT);
echo "INSERT INTO admin_users (user_name,password_hash) VALUES ('{$argv[1]}','$h') ON DUPLICATE KEY UPDATE password_hash='$h';\n";
