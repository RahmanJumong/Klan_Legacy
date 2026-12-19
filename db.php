<?php
$out = dirname(__DIR__) . '/klan_config.php'; // safer: outside the web folder
$c = require(is_file($out) ? $out : __DIR__ . '/config.php');
try {
    $pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone='+03:00'",
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    http_response_code(500);
    exit('Unable to connect to the database');
}
