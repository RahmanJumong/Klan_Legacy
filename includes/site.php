<?php
date_default_timezone_set('Africa/Kampala');
session_start();
$_SESSION['token'] ??= bin2hex(random_bytes(32));
const PHONE = '+256 753 112553';
const WHATSAPP = 'https://wa.me/256753112553';
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function ugx($n){ return 'UGX '.number_format((int)$n); }
