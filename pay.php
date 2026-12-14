<?php require 'inc.php';

$c=$_SESSION['cart']??null;if(!$c){header('Location: index.php');exit;}
$uid=buyer_id();
$uq=$db->prepare('SELECT card_last4,card_brand,card_exp FROM users WHERE id=?');$uq->execute([$uid]);$savedCard=$uq->fetch()?:[];
$ticketType=$c['ticket_type']??'adult';
$st=$db->prepare('SELECT s.*,v.name vn,v.city,e.visibility,e.type,e.title,e.title_ru,e.title_kk FROM sessions s JOIN venues v ON v.id=s.venue_id JOIN events e ON e.id=s.event_id WHERE s.id=?');$st->execute([$c['s']]);$S=$st->fetch();
if(!$S || $S['visibility']!=='active' || strtotime($S['starts_at'])<=time()){unset($_SESSION['cart']);header('Location: index.php');exit;}
$back='Location: event.php?id='.$S['event_id'].'&s='.$S['id'].'&taken=1';
$sec=[];foreach($db->query('SELECT * FROM sectors WHERE venue_id='.(int)$S['venue_id']) as $r)$sec[$r['id']]=$r;
$eventType=$db->query('SELECT type FROM events WHERE id='.(int)$S['event_id'])->fetchColumn();$rates=['adult'=>100,'student'=>70,'child'=>50];if(!isset($rates[$ticketType]))$ticketType='adult';if($eventType!=='film')$ticketType='adult';$rate=$rates[$ticketType];$c['price']??=session_price($S);$_SESSION['cart']=$c;
$items=[];$tot=0;
foreach($c['seats'] as $k){$p=array_pad(explode('-',$k),3,0);$X=$sec[$p[0]]??null;$r=$p[1];$n=(int)$p[2];
 if(!$X||!preg_match('/^[A-Z]$/',$r)||ord($r)-64>$X['nrows']||$n<1||$n>$X['ncols']){unset($_SESSION['cart']);header('Location: index.php');exit;}
 $pr=intdiv(intdiv($c['price']*$X['mult'],100)*$rate,100);$items[]=[$X,$r,$n,$pr];$tot+=$pr;}
$db->prepare('DELETE FROM holds WHERE expires_at<?')->execute([time()]);
if(empty($c['until'])){ // reserve the seats for 10 minutes
 try{$db->beginTransaction();$db->prepare('DELETE FROM holds WHERE user_id=? AND session_id=?')->execute([$uid,$S['id']]);
  $ck=$db->prepare('SELECT 1 FROM tickets WHERE session_id=? AND sector_id=? AND seat_row=? AND seat_no=?');$h=$db->prepare('INSERT INTO holds VALUES(?,?,?,?,?,?)');$c['until']=time()+600;
  foreach($items as $i){$ck->execute([$S['id'],$i[0]['id'],$i[1],$i[2]]);if($ck->fetch())throw new Exception('t');$h->execute([$S['id'],$i[0]['id'],$i[1],$i[2],$uid,$c['until']]);}
  $db->commit();$_SESSION['cart']=$c;}
 catch(Exception $x){if($db->inTransaction())$db->rollBack();unset($_SESSION['cart']);header($back);exit;}
} elseif(time()>$c['until']){unset($_SESSION['cart']);header($back);exit;}
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $email=trim($_POST['email']??'');$name=trim($_POST['name']??'');if($uid>0){$q=$db->prepare('SELECT email,name FROM users WHERE id=?');$q->execute([$uid]);$who=$q->fetch();$email=$who['email'];$name=$who['name'];}
 if($uid<0 && (!$name||!filter_var($email,FILTER_VALIDATE_EMAIL)))$err=tr3('Деректерді тексеріңіз','Проверьте контактные данные','Check contact details');
 if(!$err)try{$db->beginTransaction();$in=$db->prepare('INSERT INTO tickets(session_id,sector_id,user_id,seat_row,seat_no,code,ticket_type,price) VALUES(?,?,?,?,?,?,?,?)');$codes=[];$token=bin2hex(random_bytes(24));$db->prepare('INSERT INTO orders(user_id,name,email,token,total) VALUES(?,?,?,?,?)')->execute([$uid,$name,$email,$token,$tot]);$oid=$db->lastInsertId();$hold=$db->prepare('SELECT 1 FROM holds WHERE session_id=? AND sector_id=? AND seat_row=? AND seat_no=? AND user_id=? AND expires_at>?');
  foreach($items as $i){$hold->execute([$S['id'],$i[0]['id'],$i[1],$i[2],$uid,time()]);if(!$hold->fetch())throw new Exception('hold');$cd=strtoupper(bin2hex(random_bytes(16)));$codes[]=$cd;$in->execute([$S['id'],$i[0]['id'],$uid,$i[1],$i[2],$cd,$ticketType,$i[3]]);$db->prepare('INSERT INTO order_tickets VALUES(?,?)')->execute([$oid,$db->lastInsertId()]);}
  $db->prepare('DELETE FROM holds WHERE user_id=? AND session_id=?')->execute([$uid,$S['id']]);$db->commit();unset($_SESSION['cart']);
  try{if($uid>0)$db->prepare('INSERT INTO notes(user_id,text) VALUES(?,?)')->execute([$uid,'Order confirmed: '.$S['title']]);if(nova_mail_configured())outbox($email,'NOVA EVENTS: ticket confirmation',$S['title'].', '.$S['starts_at'].' — '.base_url().'/order.php?token='.$token);}catch(Throwable $mailError){error_log('NOVA: ticket email failed');}
  header('Location: order.php?token='.$token);exit;}
 catch(Exception $x){if($db->inTransaction())$db->rollBack();$err=t('taken');}
}
head(t('pay'));steps(2);?><div class="box"><h1 class="title"><?=h(tx($S,'title'))?></h1><p class="meta"><?=h($S['starts_at'])?>, <?=h($S['city'])?>, <?=h($S['vn'])?></p>
<p><?=t('expires')?> <b id="cd" data-left="<?=$c['until']-time()?>"></b></p>
<?php if($err): ?><p class="err"><?=$err?></p><?php endif ?>
<?php foreach($items as $i): ?><div class="tk"><?=h(secn($i[0]['name']))?> · <?=$i[1].$i[2]?> — <?=$i[3]?> <?=t('cur')?></div><?php endforeach ?>
<p><?=t('tk_t')?>: <b><?=t($ticketType)?></b></p><p><?=t('total')?>: <b><?=$tot?> <?=t('cur')?></b></p><p class="muted"><?=t('demo')?></p>
<form method="post" class="box pay-submit" style="margin:0;padding:0;border:0"><?php if($uid<0): ?><label><?=t('name')?><input name="name" required maxlength="100"></label><label>Email<input type="email" name="email" required maxlength="254"></label><?php endif ?><button class="btn"><?=t('pay')?></button></form></div><?php foot();