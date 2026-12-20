<?php
date_default_timezone_set('Africa/Kampala'); session_start();
$_SESSION['token'] ??= bin2hex(random_bytes(32));
require_once __DIR__.'/../db.php';
$SET = ['open_time'=>'08:00','close_time'=>'22:00','last_order'=>'21:15','last_booking'=>'20:00','phone'=>'+256 753 112553','whatsapp'=>'256753112553','address'=>'Masaka, Uganda',
 'about'=>"Klan Legacy serves freshly cooked food for family lunches, quick bites and evenings with friends.\n\n[Add the restaurant's real story in Settings.]"];
try { $SET = array_merge($SET, $pdo->query('SELECT k,v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR)); } catch (PDOException $x) {}
function S($k){ global $SET; return $SET[$k] ?? ''; }
define('PHONE', S('phone')); define('WHATSAPP', 'https://wa.me/'.preg_replace('/\D/','',S('whatsapp')));
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function ugx($n){ return 'UGX '.number_format((int)$n); }
function hm($t){ return date('g:i a', strtotime($t)); }
function tmin($t){ [$h,$m]=explode(':',$t); return $h*60+$m; }
function stock($orderId, $sign) { global $pdo; $s=$pdo->prepare('SELECT dish_id,qty FROM order_items WHERE order_id=?'); $s->execute([$orderId]);
    $u=$pdo->prepare('UPDATE dishes SET stock=GREATEST(stock+?,0) WHERE id=? AND stock IS NOT NULL'); foreach ($s->fetchAll() as $i) $u->execute([$sign*$i['qty'],$i['dish_id']]); }
