<?php require 'inc.php';
// Admin panel with tabs. Role "admin" sees everything, role "checker" only the ticket check.
$role=$_SESSION['u']['role']??'';
if(!in_array($role,['admin','checker'])){header('Location: auth.php');exit;}
$isAdmin=$role==='admin';
$P=$_GET['p']??($isAdmin?'dash':'chk');
$TABS=$isAdmin?['dash'=>'Dashboard','chk'=>'Ticket check','ev'=>'Events','ven'=>'Venues','ord'=>'Orders','usr'=>'Users','rev'=>'Reviews','msg'=>'Messages','wl'=>'Waitlist']:['chk'=>'Ticket check'];
if(!isset($TABS[$P]))$P=array_key_first($TABS);
$F=['type','title','year','country','duration','genre','age','descr','langs','artist','release_date','poster','season','title_ru','title_kk','descr_ru','descr_kk','genre_ru','genre_kk','backdrop','tags','director','writers','stars','tmdb_rating','trailer_url'];
$chk=null;$a=$_POST['a']??'';
if($_SERVER['REQUEST_METHOD']==='POST'){
 // --- ticket check: admin and checker
 if($a=='chk'){$s=$db->prepare('SELECT t.*,u.name,u.phone,u.id uid,e.title,s.starts_at FROM tickets t LEFT JOIN users u ON u.id=t.user_id JOIN sessions s ON s.id=t.session_id JOIN events e ON e.id=s.event_id WHERE t.code=?');$s->execute([strtoupper(trim($_POST['code']))]);$chk=$s->fetch()?:false;}
 elseif($a=='use'){$db->prepare("UPDATE tickets SET status='used',used_at=? WHERE id=? AND status='valid'")->execute([date('Y-m-d H:i'),(int)$_POST['id']]);header('Location: admin.php?p=chk');exit;}
 elseif(!$isAdmin){http_response_code(403);exit('Forbidden');}
 // --- everything below: admin only
 elseif($a=='ev'){$v=array_map(fn($k)=>trim($_POST[$k]??''),$F);$v[]=(int)($_POST['featured']??0);
  if(!in_array($v[0],array_keys($CAT),true)||$v[1]===''){http_response_code(400);exit('Invalid event');}foreach(['year','duration','release_date'] as $field){$ii=array_search($field,$F);if($v[$ii]==='')$v[$ii]=null;}foreach(['year','duration'] as $field){$ii=array_search($field,$F);if($v[$ii]!==null&&!ctype_digit($v[$ii])){http_response_code(400);exit('Invalid numeric field');}}
  foreach(['poster','backdrop'] as $fk){$fl=$_FILES[$fk.'_file']??null; // uploaded poster / banner image
   if($fl&&!empty($fl['tmp_name'])&&is_uploaded_file($fl['tmp_name'])){$ext=strtolower(pathinfo($fl['name'],PATHINFO_EXTENSION));
    if(in_array($ext,['jpg','jpeg','png','webp','gif'])&&$fl['size']<8000000&&@getimagesize($fl['tmp_name'])){@mkdir(__DIR__.'/uploads');$fn='uploads/'.bin2hex(random_bytes(6)).'.'.$ext;if(move_uploaded_file($fl['tmp_name'],__DIR__.'/'.$fn))$v[array_search($fk,$F)]=$fn;}}}
  $ii=array_search('tmdb_rating',$F);if($v[$ii]==='')$v[$ii]=null;elseif(!is_numeric($v[$ii])||$v[$ii]<0||$v[$ii]>10){http_response_code(400);exit('Invalid rating');}
  if(!empty($_POST['id'])){$v[]=(int)$_POST['id'];$db->prepare('UPDATE events SET '.implode('=?,',$F).'=?,featured=? WHERE id=?')->execute($v);}
  else $db->prepare('INSERT INTO events('.implode(',',$F).',featured) VALUES('.rtrim(str_repeat('?,',count($F)+1),',').')')->execute($v);
  header('Location: admin.php?p=ev');exit;}
 elseif($a=='visibility'){$v=$_POST['visibility']??'';if(in_array($v,['active','archived','hidden','incomplete'],true))$db->prepare('UPDATE events SET visibility=? WHERE id=?')->execute([$v,(int)$_POST['id']]);header('Location: admin.php?p=ev');exit;}
 elseif($a=='del'){$db->prepare("UPDATE events SET visibility='hidden',demo_schedule=0 WHERE id=?")->execute([(int)$_POST['id']]);header('Location: admin.php?p=ev');exit;}
 elseif($a=='ses'){$eid=(int)$_POST['event_id'];$vq=$db->prepare('SELECT 1 FROM events e JOIN venues v ON v.id=? WHERE e.id=?');$vq->execute([(int)$_POST['venue_id'],$eid]);if(!$vq->fetchColumn()){http_response_code(400);exit('Unknown event or venue');}if((int)$_POST['price']<0 || strtotime($_POST['starts_at'])<=time() || !in_array($_POST['fmt'],['','2D','3D','IMAX','VIP'],true)){http_response_code(400);exit('Invalid session');}
  $db->prepare('INSERT INTO sessions(event_id,venue_id,starts_at,price,fmt) VALUES(?,?,?,?,?)')->execute([$eid,(int)$_POST['venue_id'],str_replace('T',' ',$_POST['starts_at']),(int)$_POST['price'],$_POST['fmt']]);
  // tell everybody from the waitlist about the new session, then clear the list for this event
  $tt=$db->prepare('SELECT title FROM events WHERE id=?');$tt->execute([$eid]);$title=$tt->fetchColumn();
  $w=$db->prepare('SELECT * FROM waitlist WHERE event_id=?');$w->execute([$eid]);
  foreach($w->fetchAll() as $x){$body="$title, ".str_replace('T',' ',$_POST['starts_at']);if($x['user_id'])notify($x['user_id'],'New session',$body);else outbox($x['email'],'New session',$body);}
  $db->prepare('DELETE FROM waitlist WHERE event_id=?')->execute([$eid]);
  header('Location: admin.php?p=ev');exit;}
 elseif($a=='dels'){$db->prepare('DELETE FROM sessions WHERE id=? AND NOT EXISTS (SELECT 1 FROM tickets WHERE session_id=sessions.id) AND NOT EXISTS (SELECT 1 FROM holds WHERE session_id=sessions.id AND expires_at>UNIX_TIMESTAMP())')->execute([(int)$_POST['id']]);header('Location: admin.php?p=ev');exit;}
 elseif($a=='venue'){$nm=trim($_POST['name']);$rows=max(1,min(20,(int)$_POST['nrows']));$cols=max(1,min(30,(int)$_POST['ncols']));
  if($nm){$db->prepare('INSERT INTO venues(name,city,address,kind,lat,lng) VALUES(?,?,?,?,?,?)')->execute([$nm,trim($_POST['city']),trim($_POST['address']),'hall',(float)$_POST['lat'],(float)$_POST['lng']]);
   $db->prepare('INSERT INTO sectors(venue_id,name,mult,color,x,y,rot,nrows,ncols) VALUES(?,?,?,?,?,?,?,?,?)')->execute([$db->lastInsertId(),'Hall',100,'#5b7fb5',0,0,0,$rows,$cols]);}
  header('Location: admin.php?p=ven');exit;}
 elseif($a=='delv'){try{$db->prepare('DELETE FROM venues WHERE id=?')->execute([(int)$_POST['id']]);}catch(Exception $x){} // fails if sessions still use the venue
  header('Location: admin.php?p=ven');exit;}
 elseif($a=='role'){if((int)$_POST['id']===(int)$_SESSION['u']['id']){http_response_code(400);exit('Cannot change your own role');}$db->prepare('UPDATE users SET role=? WHERE id=?')->execute([in_array($_POST['role'],['user','checker','admin'])?$_POST['role']:'user',(int)$_POST['id']]);header('Location: admin.php?p=usr');exit;}
 elseif($a=='hide'){$db->prepare('UPDATE reviews SET hidden=? WHERE id=?')->execute([(int)$_POST['v'],(int)$_POST['id']]);header('Location: admin.php?p=rev');exit;}
 elseif($a=='delr'){$db->prepare('DELETE FROM reviews WHERE id=?')->execute([(int)$_POST['id']]);header('Location: admin.php?p=rev');exit;}
 elseif($a=='rep'){$db->prepare('UPDATE messages SET reply=? WHERE id=?')->execute([trim($_POST['reply']),(int)$_POST['id']]);header('Location: admin.php?p=msg');exit;}
 elseif($a=='delw'){$db->prepare('DELETE FROM waitlist WHERE id=?')->execute([(int)$_POST['id']]);header('Location: admin.php?p=wl');exit;}
 else{header('Location: admin.php');exit;}
}
head('Admin');?>
<div class="cats"><?php foreach($TABS as $k=>$n): ?><a class="<?=$k==$P?'on':''?>" href="admin.php?p=<?=$k?>"><?=$n?></a><?php endforeach ?></div>
<?php if($P=='dash'):
 $one=fn($sql)=>$db->query($sql)->fetchColumn();
 $rev=$one("SELECT COALESCE(SUM(CASE WHEN t.price>0 THEN t.price ELSE s.price*x.mult/100 END),0) FROM tickets t JOIN sessions s ON s.id=t.session_id JOIN sectors x ON x.id=t.sector_id");
 $stats=['Events'=>$one('SELECT COUNT(*) FROM events'),'Upcoming sessions'=>$one("SELECT COUNT(*) FROM sessions WHERE starts_at>='".date('Y-m-d H:i')."'"),'Tickets sold'=>$one('SELECT COUNT(*) FROM tickets'),'Revenue, ₸'=>number_format((float)$rev,0,'.',' '),'Users'=>$one("SELECT COUNT(*) FROM users WHERE role='user'"),'Unanswered messages'=>$one("SELECT COUNT(*) FROM messages WHERE reply IS NULL OR reply=''"),'Waitlist'=>$one('SELECT COUNT(*) FROM waitlist')];?>
<div class="stats4"><?php foreach($stats as $k=>$v): ?><div class="stat"><small><?=$k?></small><b><?=h($v)?></b></div><?php endforeach ?></div>
<h2>Top events</h2><table><?php foreach($db->query('SELECT e.title,e.views,(SELECT COUNT(*) FROM tickets t JOIN sessions s ON s.id=t.session_id WHERE s.event_id=e.id) sold FROM events e ORDER BY sold DESC,views DESC LIMIT 8') as $r): ?><tr><td><?=h($r['title'])?></td><td class="muted"><?=$r['views']?> views</td><td><b><?=$r['sold']?></b> tickets</td></tr><?php endforeach ?></table>

<?php elseif($P=='chk'): ?>
<h2>Ticket check</h2><form class="inline" method="post"><input type="hidden" name="a" value="chk"><input name="code" placeholder="CODE" required><button class="btn">OK</button></form>
<?php if($chk): ?><p class="<?=$chk['status']=='valid'?'ok':'err'?>"><?=h($chk['title'])?>, <?=h($chk['starts_at'])?>, <?=h($chk['seat_row'].$chk['seat_no'])?> — ID <?=$chk['uid']?>, <?=h($chk['name'])?>, <?=h($chk['phone'])?> — <b><?=h($chk['status'])?></b> <?=h($chk['used_at'])?></p>
<?php if($chk['status']=='valid'): ?><form method="post"><input type="hidden" name="a" value="use"><input type="hidden" name="id" value="<?=$chk['id']?>"><button class="btn">Mark as used</button></form><?php endif ?>
<?php elseif($chk===false): ?><p class="err">Not found</p><?php endif ?>

<?php elseif($P=='ev'):
 $ed=null;if(isset($_GET['edit'])){$s=$db->prepare('SELECT * FROM events WHERE id=?');$s->execute([(int)$_GET['edit']]);$ed=$s->fetch();}
 $evs=$db->query('SELECT * FROM events ORDER BY id DESC')->fetchAll();$vns=$db->query('SELECT * FROM venues ORDER BY city,name')->fetchAll();?>
<h2><?=$ed?'Edit event':'New event'?></h2><form class="box wide" method="post" enctype="multipart/form-data"><input type="hidden" name="a" value="ev"><input type="hidden" name="id" value="<?=$ed['id']??''?>">
<?php foreach($F as $k): $val=h($ed[$k]??''); if($k=='type'): ?><label>type<select name="type"><?php foreach($CAT as $c=>$_): ?><option value="<?=$c?>"<?=($ed['type']??'')==$c?' selected':''?>><?=$c?></option><?php endforeach ?></select></label>
<?php elseif(strpos($k,'descr')===0): ?><label><?=$k?><textarea name="<?=$k?>" rows="3"><?=$val?></textarea></label>
<?php else: ?><label><?=$k?><input name="<?=$k?>" type="<?=['year'=>'number','duration'=>'number','release_date'=>'date','tmdb_rating'=>'number'][$k]??'text'?>"<?=$k=='tmdb_rating'?' step="0.1" min="0" max="10"':''?> value="<?=$val?>"></label><?php endif; endforeach ?>
<label>poster image (upload)<input type="file" name="poster_file" accept="image/*"></label><label>banner image (upload)<input type="file" name="backdrop_file" accept="image/*"></label>
<label>editor's pick<select name="featured"><option value="0">no</option><option value="1"<?=!empty($ed['featured'])?' selected':''?>>yes</option></select></label><button class="btn">Save</button></form>
<h2>Add session</h2><form class="box wide" method="post"><input type="hidden" name="a" value="ses"><label>event<select name="event_id"><?php foreach($evs as $e): ?><option value="<?=$e['id']?>"><?=h($e['title'])?></option><?php endforeach ?></select></label>
<label>start<input type="datetime-local" name="starts_at" required></label><label>venue<select name="venue_id"><?php foreach($vns as $v): ?><option value="<?=$v['id']?>"><?=h($v['city'].', '.$v['name'])?></option><?php endforeach ?></select></label><label>price<input type="number" name="price" value="2500"></label><label>format<input name="fmt" placeholder="2D"></label><button class="btn">Add</button></form>
<h2>Events</h2><table><?php foreach($evs as $e): ?><tr><td><?=h($e['title'])?> <small><?=$e['type']?><?=$e['featured']?' · ★ pick':''?></small></td><td><a href="?p=ev&amp;edit=<?=$e['id']?>">edit</a><form method="post"><input type="hidden" name="a" value="visibility"><input type="hidden" name="id" value="<?=$e['id']?>"><select name="visibility"><?php foreach(['active','archived','hidden','incomplete'] as $v): ?><option <?=$e['visibility']===$v?'selected':''?>><?=$v?></option><?php endforeach ?></select><button class="ghost">Save status</button></form></td><td><form method="post" onsubmit="return confirm('Hide event?')"><input type="hidden" name="a" value="del"><input type="hidden" name="id" value="<?=$e['id']?>"><button class="ghost">hide</button></form></td></tr>
<?php $s=$db->prepare('SELECT s.*,v.name venue FROM sessions s JOIN venues v ON v.id=s.venue_id WHERE event_id=? ORDER BY starts_at');$s->execute([$e['id']]);foreach($s as $x): ?><tr class="sub"><td><?=$x['starts_at']?>, <?=h($x['venue'])?>, <?=$x['price']?></td><td></td><td><form method="post"><input type="hidden" name="a" value="dels"><input type="hidden" name="id" value="<?=$x['id']?>"><button class="ghost">x</button></form></td></tr><?php endforeach; endforeach ?></table>

<?php elseif($P=='ven'): ?>
<h2>New venue (a hall with one sector)</h2><form class="box wide" method="post"><input type="hidden" name="a" value="venue"><label>name<input name="name" required></label><label>city<input name="city" required></label><label>address<input name="address"></label><label>lat<input name="lat" type="number" step="any" value="43.238"></label><label>lng<input name="lng" type="number" step="any" value="76.945"></label><label>rows<input name="nrows" type="number" value="7"></label><label>seats per row<input name="ncols" type="number" value="12"></label><button class="btn">Add</button></form>
<h2>Venues</h2><table><?php foreach($db->query('SELECT v.*,(SELECT COUNT(*) FROM sessions s WHERE s.venue_id=v.id) n FROM venues v ORDER BY city,name') as $v): ?><tr><td><b><?=h($v['name'])?></b> <small><?=h($v['kind'])?></small></td><td class="muted"><?=h($v['city'])?>, <?=h($v['address'])?></td><td><?=$v['n']?> sessions</td><td><?php if(!$v['n']): ?><form method="post" onsubmit="return confirm('Delete?')"><input type="hidden" name="a" value="delv"><input type="hidden" name="id" value="<?=$v['id']?>"><button class="ghost">delete</button></form><?php endif ?></td></tr><?php endforeach ?></table>

<?php elseif($P=='ord'): ?>
<h2>Orders (last 200 tickets)</h2><table><?php foreach($db->query('SELECT t.code,t.status,t.created,t.seat_row,t.seat_no,e.title,s.starts_at,COALESCE(NULLIF(t.price,0),s.price*x.mult/100) pr,t.ticket_type,u.name,u.email FROM tickets t JOIN sessions s ON s.id=t.session_id JOIN events e ON e.id=s.event_id JOIN sectors x ON x.id=t.sector_id LEFT JOIN users u ON u.id=t.user_id ORDER BY t.id DESC LIMIT 200') as $r): ?><tr><td><code><?=h($r['code'])?></code></td><td><?=h($r['title'])?> <small class="muted"><?=h($r['starts_at'])?> · <?=h($r['seat_row'].$r['seat_no'])?></small></td><td><?=h($r['name'])?> <small class="muted"><?=h($r['email'])?></small></td><td><?=(int)$r['pr']?> ₸ <small><?=h($r['ticket_type']??'adult')?></small></td><td><?=h($r['status'])?></td></tr><?php endforeach ?></table>

<?php elseif($P=='usr'): ?>
<h2>Users and roles</h2><table><?php foreach($db->query('SELECT id,name,email,phone,role FROM users ORDER BY id') as $r): ?><tr><td>ID <?=$r['id']?></td><td><b><?=h($r['name'])?></b> <small class="muted"><?=h($r['email'])?>, <?=h($r['phone'])?></small></td><td><form method="post" class="inline" style="margin:0"><input type="hidden" name="a" value="role"><input type="hidden" name="id" value="<?=$r['id']?>"><select name="role"><?php foreach(['user','checker','admin'] as $o): ?><option<?=$r['role']==$o?' selected':''?>><?=$o?></option><?php endforeach ?></select><button class="ghost">Save</button></form></td></tr><?php endforeach ?></table>
<p class="muted">checker = may only check tickets at the entrance. The role applies after the user logs in again.</p>

<?php elseif($P=='rev'): ?>
<h2>Reviews</h2><table><?php foreach($db->query('SELECT r.*,u.name,e.title FROM reviews r JOIN users u ON u.id=r.user_id JOIN events e ON e.id=r.event_id ORDER BY r.id DESC LIMIT 200') as $r): ?><tr><td><b><?=h($r['title'])?></b> <small class="muted"><?=h($r['name'])?> ★<?=$r['rating']?> / org ★<?=$r['org']?></small><br><?=h($r['text'])?></td><td><?=$r['hidden']?'<i class="err">hidden</i>':'visible'?></td>
<td><form method="post" style="display:inline"><input type="hidden" name="a" value="hide"><input type="hidden" name="id" value="<?=$r['id']?>"><input type="hidden" name="v" value="<?=$r['hidden']?0:1?>"><button class="ghost"><?=$r['hidden']?'show':'hide'?></button></form>
<form method="post" style="display:inline" onsubmit="return confirm('Delete?')"><input type="hidden" name="a" value="delr"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="ghost">delete</button></form></td></tr><?php endforeach ?></table>
<p class="muted">Only visitors with a ticket marked "used" can leave a review; hide a review here if it breaks the rules.</p>

<?php elseif($P=='msg'): ?>
<h2>Messages</h2><?php foreach($db->query('SELECT * FROM messages ORDER BY id DESC LIMIT 50') as $m): ?><form method="post" class="inline"><input type="hidden" name="a" value="rep"><input type="hidden" name="id" value="<?=$m['id']?>"><span><b><?=h($m['name'])?></b> <?=h($m['email'])?>: <?=h($m['text'])?></span><input name="reply" value="<?=h($m['reply'])?>" placeholder="reply"><button class="ghost">OK</button></form><?php endforeach ?>

<?php elseif($P=='wl'): ?>
<h2>Waitlist</h2><p class="muted">When you add a session for an event, everybody waiting for it is notified automatically and removed from the list.</p>
<table><?php foreach($db->query('SELECT w.*,e.title FROM waitlist w JOIN events e ON e.id=w.event_id ORDER BY w.id DESC LIMIT 200') as $r): ?><tr><td><b><?=h($r['title'])?></b></td><td><?=h($r['name'])?> <small class="muted"><?=h($r['email'])?></small></td><td class="muted"><?=h($r['created'])?></td><td><form method="post"><input type="hidden" name="a" value="delw"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="ghost">x</button></form></td></tr><?php endforeach ?></table>
<?php endif;
foot();
