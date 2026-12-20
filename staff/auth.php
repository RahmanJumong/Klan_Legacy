<?php
require __DIR__.'/../includes/site.php'; require __DIR__.'/../db.php';
function need(array $roles){ global $me; $me=$_SESSION['staff']??null; if(!$me||!in_array($me['role'],$roles,true)){ header('Location: login.php'); exit; } }
function post_ok(){ return $_SERVER['REQUEST_METHOD']==='POST' && hash_equals($_SESSION['token'],(string)($_POST['token']??'')); }
function f($id,$act,$label,$extra='',$cls=''){ return '<form method="post"><input type="hidden" name="token" value="'.e($_SESSION['token']).'"><input type="hidden" name="id" value="'.(int)$id.'">'.$extra.'<button class="btn '.$cls.'" name="act" value="'.$act.'">'.$label.'</button></form>'; }
function items(array $ids){ global $pdo; $r=[]; if($ids) foreach ($pdo->query('SELECT * FROM order_items WHERE order_id IN ('.implode(',',array_map('intval',$ids)).')') as $i) $r[$i['order_id']][]=$i; return $r; }
function lines($l){ $h='<ul>'; foreach ($l??[] as $i) $h.='<li>'.$i['qty'].' × '.e($i['name']).($i['details']?' ('.e($i['details']).')':'').'</li>'; return $h.'</ul>'; }
function top($t,$watch=''){ global $me;
    $nav=['owner'=>['orders'=>'Orders','../order.php'=>'Phone order','bookings'=>'Bookings','menu'=>'Menu','report'=>'End of day','settings'=>'Settings'],
          'cashier'=>['orders'=>'Orders','../order.php'=>'Phone order','bookings'=>'Bookings'],'kitchen'=>['kitchen'=>'Kitchen'],'rider'=>['rider'=>'My deliveries']][$me['role']];
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($t).' | Klan Legacy staff</title><link rel="stylesheet" href="../assets/css/site.css"><link rel="stylesheet" href="../assets/css/staff.css"></head><body data-watch="'.e($watch).'"><header class="top"><span class="brand">Staff: '.e($me['name']).'</span><nav>';
    foreach ($nav as $h=>$l) echo '<a href="'.(str_contains($h,'.')?$h:"$h.php").'">'.$l.'</a>';
    echo '<a href="../admin_logout.php">Log out</a></nav></header><main><h1>'.e($t).'</h1>'; }
function bottom(){ echo '</main><script src="../assets/js/staff.js"></script></body></html>'; }
function wa($phone,$text){ $d=preg_replace('/\D/','',$phone); if (str_starts_with($d,'0')) $d='256'.substr($d,1); return 'https://wa.me/'.$d.'?text='.rawurlencode($text); }
function msg($o){ $id='Order #'.$o['id']; $s=$o['status'];
    return 'Hello '.$o['customer_name'].', Klan Legacy here. '.match (true) { $s==='Placed'=>"$id received. We will confirm it shortly.", in_array($s,['Confirmed','Preparing'])=>"$id is confirmed and being prepared. Total ".ugx($o['total']).'.',
        $s==='Ready' && $o['type']==='pickup'=>"$id is ready for pickup.", in_array($s,['Ready','Out for delivery'])=>"$id is on its way to you.",
        $s==='Cancelled'=>"Sorry, $id was cancelled. ".$o['cancel_reason'], default=>'Thank you for ordering from Klan Legacy.' }; }
