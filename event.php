<?php require 'inc.php';
$id=(int)($_GET['id']??0);
$st=$db->prepare('SELECT * FROM events WHERE id=?');$st->execute([$id]);$e=$st->fetch();
if(!$e||($e['visibility']!=='active'&&($_SESSION['u']['role']??'')!=='admin'))nf();
$st=$db->prepare('SELECT s.*,v.name vn,v.city,v.address,v.kind,v.verified_address FROM sessions s JOIN venues v ON v.id=s.venue_id WHERE event_id=? AND starts_at>=? ORDER BY starts_at');$st->execute([$id,date('Y-m-d H:i')]);$ss=$e['visibility']==='active'?$st->fetchAll():[];
if($CITY){$f=array_values(array_filter($ss,fn($x)=>$x['city']==$CITY));$ss=$f;}
$u=$_SESSION['u']??null;$err=isset($_GET['taken'])?t('taken'):'';
if($_SERVER['REQUEST_METHOD']==='GET'){$db->prepare('UPDATE events SET views=views+1 WHERE id=?')->execute([$id]);seen($id);}
$used=false;if($u){$c1=$db->prepare("SELECT 1 FROM tickets t JOIN sessions s ON s.id=t.session_id WHERE t.user_id=? AND s.event_id=? AND t.status='used'");$c1->execute([$u['id'],$id]);$used=(bool)$c1->fetch();}
// ---- session choice: s=ID wins; otherwise date (d), venue (v) and format (f) narrow it down, the first match is taken
$sid=(int)($_POST['s']??$_GET['s']??0);$S=null;
foreach($ss as $x)if($x['id']==$sid){$S=$x;break;}
$days=array_values(array_unique(array_map(fn($x)=>substr($x['starts_at'],0,10),$ss)));
if(!$S&&$ss){$d=$_GET['d']??'';if(!in_array($d,$days))$d=$days[0];
 $day=array_values(array_filter($ss,fn($x)=>substr($x['starts_at'],0,10)==$d));
 $vids=array_values(array_unique(array_column($day,'venue_id')));$v=(int)($_GET['v']??0);if(!in_array($v,$vids))$v=$vids[0];
 $fl=array_values(array_unique(array_column(array_filter($day,fn($x)=>$x['venue_id']==$v),'fmt')));$fm=$_GET['f']??null;if($fm===null||!in_array($fm,$fl,true))$fm=$fl[0];
 foreach($day as $x)if($x['venue_id']==$v&&$x['fmt']===$fm){$S=$x;break;}}
$cur=$S?substr($S['starts_at'],0,10):'';
$vN=$S?$S['venue_id']:0;$fN=$S?$S['fmt']:'';
$dayS=array_values(array_filter($ss,fn($x)=>substr($x['starts_at'],0,10)==$cur));
$venues=[];foreach($dayS as $x)$venues[$x['venue_id']]=$x['vn'].' · '.cityn($x['city']);
$fmts=array_values(array_unique(array_column(array_filter($dayS,fn($x)=>$x['venue_id']==$vN),'fmt')));
$times=array_values(array_filter($dayS,fn($x)=>$x['venue_id']==$vN&&$x['fmt']===$fN));
$self='event.php?id='.$id;
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(isset($_POST['rating'])&&$used){$db->prepare('INSERT IGNORE INTO reviews(event_id,user_id,rating,org,text) VALUES(?,?,?,?,?)')->execute([$id,$u['id'],max(1,min(5,(int)$_POST['rating'])),max(1,min(5,(int)$_POST['org'])),mb_substr(trim($_POST['text']),0,1000)]);header("Location: $self");exit;}
 if(isset($_POST['fav'])){ // add / remove favorite (login needed)
  if(!$u){$_SESSION['next']=$self;header('Location: auth.php');exit;}
  $c=$db->prepare('DELETE FROM favorites WHERE user_id=? AND event_id=?');$c->execute([$u['id'],$id]);
  if(!$c->rowCount())$db->prepare('INSERT IGNORE INTO favorites VALUES(?,?)')->execute([$u['id'],$id]);
  header("Location: $self");exit;}
 if(isset($_POST['wl'])){ // waitlist: tell me when new sessions appear
  $nm=trim($_POST['name']??'');$em=strtolower(trim($_POST['email']??''));
  if($nm&&filter_var($em,FILTER_VALIDATE_EMAIL))$db->prepare('INSERT IGNORE INTO waitlist(event_id,user_id,name,email) VALUES(?,?,?,?)')->execute([$id,$u['id']??null,$nm,$em]);
  header("Location: $self&wl=1");exit;}
 if(!empty($_POST['seats'])&&$S){
 if(count(array_unique((array)$_POST['seats']))>8){http_response_code(400);exit('Maximum 8 seats');}
  
  $db->prepare('DELETE FROM holds WHERE user_id=?')->execute([buyer_id()]);
  $_SESSION['cart']=['s'=>$S['id'],'seats'=>array_slice(array_unique((array)$_POST['seats']),0,8),'ticket_type'=>($_POST['ticket_type']??'adult')];header('Location: pay.php');exit;}
}
// ---- seat map (SVG). Cinema halls: dark seats, row letters on both sides, wide "double comfort" sofas
$secs=[];$taken=[];$svg='';$lg='';$priceLegend=[];
if($S){$q=$db->prepare('SELECT * FROM sectors WHERE venue_id=? ORDER BY y,id');$q->execute([$S['venue_id']]);$secs=$q->fetchAll();
 $q=$db->prepare('SELECT sector_id,seat_row,seat_no FROM tickets WHERE session_id=?');$q->execute([$S['id']]);foreach($q as $r)$taken[$r['sector_id'].'-'.$r['seat_row'].'-'.$r['seat_no']]=1;
 $q=$db->prepare('SELECT sector_id,seat_row,seat_no FROM holds WHERE session_id=? AND expires_at>? AND user_id<>?');$q->execute([$S['id'],time(),buyer_id()]);foreach($q as $r)$taken[$r['sector_id'].'-'.$r['seat_row'].'-'.$r['seat_no']]=1;
 $x0=$y0=1e9;$x1=$y1=-1e9;
 foreach($secs as $X){$step=$e['type']!='film' && $X['name']=='Comfort'?34:16;if($X['rot']==0){$rx=$X['ncols']*$step/2+22;$ry=$X['nrows']*8+10;}else $rx=$ry=hypot($X['ncols']*$step/2,$X['nrows']*8)+22;$x0=min($x0,$X['x']-$rx);$x1=max($x1,$X['x']+$rx);$y0=min($y0,$X['y']-$ry);$y1=max($y1,$X['y']+$ry);}
 $stad=$S['kind']=='stadium';$arena=$S['kind']=='arena';$top=($stad||$arena)?0:46;
 $etype=$e['type']??'';$lab=t($etype==='film'?'lab_screen':($etype==='theatre'?'lab_stage':($etype==='standup'?'lab_stage':($arena?'lab_arena':($stad?'lab_field':'lab_stage')))));
 $stageLabel=$etype==='film'?t('lab_screen'):($stad?t('lab_field'):t('lab_stage'));
 $svg="<svg data-w='".round(($x1-$x0+20)*2.6)."' style='max-width:".round(($x1-$x0+20)*2.6)."px;margin:auto' viewBox='".round($x0-10).' '.round($y0-$top-10).' '.round($x1-$x0+20).' '.round($y1-$y0+$top+20)."' xmlns='http://www.w3.org/2000/svg'>";
 if(($stad||$arena)&&in_array($etype,['concert','festival','show'])){$svg.="<rect class='rink' x='-240' y='-120' width='360' height='240' rx='12'/><text class='fl' x='-60' y='5'>".h(tr3('ПАРТЕР','ПАРТЕР','FLOOR'))."</text><rect class='fld' x='150' y='-120' width='80' height='240'/><text class='fl' x='190' y='5'>".h(t('lab_stage'))."</text>";}elseif($stad){$svg.="<ellipse class='fld' cx='0' cy='0' rx='150' ry='125'/><text class='fl' x='0' y='5'>$lab</text>";}elseif($arena){$svg.="<rect class='rink' x='-125' y='-75' width='250' height='150' rx='28'/><text class='fl' x='0' y='5'>$lab</text>";}else{if($etype==='standup'){$svg.="<rect class='rink' x='-95' y='".round($y0-$top+4)."' width='190' height='30' rx='8'/><text class='fl' x='0' y='".round($y0-$top+24)."'>".h($stageLabel)."</text>";}elseif(in_array($etype,['concert','festival','show'],true)){$svg.="<path class='arc' d='M".round($x0+12).' '.round($y0-$top+28).' L'.round($x0+12).' '.round($y0-$top+5).' L'.round($x1-12).' '.round($y0-$top+5).' L'.round($x1-12).' '.round($y0-$top+28)."'/><text class='fl' x='".round(($x0+$x1)/2)."' y='".round($y0-$top+23)."'>".h($stageLabel)."</text>";}else{$svg.="<path class='arc' d='M".round($x0+30).' '.round($y0-$top+26).' Q'.round(($x0+$x1)/2).' '.round($y0-$top-10).' '.round($x1-30).' '.round($y0-$top+26)."'/><text class='fl' x='".round(($x0+$x1)/2)."' y='".round($y0-$top+42)."'>".h($stageLabel)."</text>";}}
 foreach($secs as $X){$pr=intdiv(session_price($S+['type'=>$e['type']])*$X['mult'],100);$wide=$e['type']!='film' && $X['name']=='Comfort';$sw=$e['type']==='film'?10:($wide?30:14);$step=$wide?34:16;$nm=h($e['type']==='film'?tr3('Стандарт','Стандарт','Standard'):secn($X['name']));$rowName=str_starts_with($X['name'],'Row ')?substr($X['name'],4):null;
  $priceLegend[$pr]=$X['color'];
  $svg.="<g class='seat-sector' transform='translate({$X['x']},{$X['y']}) rotate({$X['rot']})'>".(in_array($X['name'],['Hall','Comfort'])?'':"<text class='sl' transform='rotate(".(-$X['rot']).")'>$nm</text>");
  for($r=1;$r<=$X['nrows'];$r++){$R=chr(64+$r);$cy=($r-($X['nrows']+1)/2)*16;$displayRow=$rowName??$R;
   $lx=-($X['ncols']*$step)/2-9;$svg.="<text class='rl' x='$lx' y='".($cy+3)."'>$displayRow</text><text class='rl' x='".(-$lx)."' y='".($cy+3)."'>$displayRow</text>";
   for($n=1;$n<=$X['ncols'];$n++){$k=$X['id']."-$R-$n";$bk=isset($taken[$k]);$cx=($n-($X['ncols']+1)/2)*$step;
    $svg.="<rect class='st".($bk?' bk':'').($wide?' wd':'')."' style='--c:{$X['color']}' x='".($cx-$sw/2)."' y='".($cy-5)."' width='$sw' height='".($etype==='film'?9:12)."' rx='3' tabindex='".($bk?-1:0)."' role='button' aria-pressed='false' aria-disabled='".($bk?'true':'false')."' aria-label='".h(strip_tags(html_entity_decode($nm)).' '.$displayRow.$n.' · '.money($pr).' ₸')."' data-k='$k' data-p='$pr' data-s='$nm' data-r='$displayRow' data-n='$n'><title>$nm · $R$n · ".money($pr).' '.t('cur')."</title></rect><rect class='sb".($bk?' bk':'')."' x='".($cx-$sw/2)."' y='".($cy+6)."' width='$sw' height='3' rx='1.5'/>";}}
  $svg.='</g>';}
 $svg.='</svg>';ksort($priceLegend);foreach($priceLegend as $pr=>$color)$lg.="<span><i style='background:".h($color)."'></i>".money($pr).' '.t('cur').'</span>';}
$rv=$db->prepare('SELECT r.*,u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE event_id=? AND r.hidden=0 ORDER BY r.id DESC');$rv->execute([$id]);$rv=$rv->fetchAll();
$avg=$rv?round(array_sum(array_column($rv,'rating'))/count($rv),1):0;$avo=$rv?round(array_sum(array_column($rv,'org'))/count($rv),1):0;
$can=$used&&!in_array($u['id']??0,array_column($rv,'user_id'));
$isfav=false;if($u){$c2=$db->prepare('SELECT 1 FROM favorites WHERE user_id=? AND event_id=?');$c2->execute([$u['id'],$id]);$isfav=(bool)$c2->fetch();}
$isf=$e['type']=='film';$score=$isf?($e['tmdb_rating']??null):null;
$tags=array_values(array_filter(array_map('trim',explode(',',$e['tags']?:$e['genre']))));
function people($s){$o=[];foreach(array_filter(array_map('trim',explode(',',(string)$s))) as $n)$o[]='<a href="index.php?all=1&amp;q='.urlencode($n).'">'.h($n).'</a>';return implode(' <i>•</i> ',$o);}
$rows=[];
if($isf){if($e['director'])$rows[]=[t('director'),people($e['director'])];if($e['writers'])$rows[]=[t('writers'),people($e['writers'])];if($e['stars']){$cast=json_decode($e['cast_json']??'[]',true)?:[];if($cast){$links=[];foreach($cast as $actor)$links[]='<a href="index.php?all=1&amp;q='.urlencode($actor['name']).'">'.h($actor['name']).'</a>'.(!empty($actor['role'])?' — '.h($actor['role']):'');$rows[]=[t('stars'),implode('<br>',$links)];}else $rows[]=[t('stars'),people($e['stars'])];}}
elseif($e['artist'])$rows[]=[t('artist'),people($e['artist'])];
if(!empty($e['country']))$rows[]=[tr3('Елі','Страна','Country'),h($e['country'])];
if(!empty($e['year']))$rows[]=[tr3('Жылы','Год','Year'),h($e['year'])];
if(!empty($e['genre']))$rows[]=[tr3('Жанры','Жанр','Genre'),h(gtr($e['genre']))];
if(!empty($e['langs']))$rows[]=[tr3('Тілі','Язык','Language'),h($e['langs'])];
$description=tx($e,'descr');
$missingTranslation=$L!=='en'&&!empty($e['tmdb_id'])&&empty($e['descr_'.$L]);
if($missingTranslation&&$L==='kk')$description=$e['descr_ru']?:$e['descr'];
if(!$description)$description=tr3('Сипаттама әзірге қолжетімсіз.','Описание пока недоступно.','Description not available yet.');
head(tx($e,'title'));?>
<section class="ehero event-type-<?=h($e['type'])?>"><div class="ebd" style="<?=banner_art($e)?>"></div>
<div class="erow"><div class="eposter"><div class="poster big" style="<?=poster($e)?>"></div></div>
<div class="einfo"><h1><?=h(tx($e,'title'))?></h1>
<div class="tags"><?php foreach($tags as $g): ?><a href="index.php?all=1&amp;q=<?=urlencode($g)?>"><?=h(gtr($g))?></a><?php endforeach ?></div>
<div class="badges"><?php if($score): ?><span class="b rate"><i><?=ico('star',12)?> TMDB</i><b><?=number_format($score,1)?></b><small>/ 10</small></span><?php endif ?><?php if(!empty($e['age'])): ?><span class="b"><i class="age"><?=h($e['age'])?></i></span><?php endif ?><?php if(dur($e['duration'])): ?><span class="b"><i class="dur"><?=ico('hourglass',13)?></i><b><?=dur($e['duration'])?></b></span><?php endif ?><?php if(is_presale($e)): ?><span class="b"><i class="pre"><?=t('presale')?></i></span><?php endif ?></div>
<?php if($missingTranslation): ?><small class="muted"><?=tr3('Бұл тілдегі аударма әзірге жоқ.','Перевод пока недоступен.','Translation not yet available.')?></small><?php endif ?><p class="event-intro" id="desc"><?=h($description)?></p><button type="button" class="ghost" id="rmore" hidden data-more="<?=t('details')?>" data-less="<?=tr3('Жасыру','Свернуть','Show less')?>"><span><?=t('details')?></span> <?=ico('chev-d',14)?></button>
<div class="eacts"><?php if(!empty($e['trailer_url'])): ?><a class="trail" href="<?=h($e['trailer_url'])?>" target="_blank" rel="noopener"><i><?=ico('play',16)?></i><span><?=$isf?t('watch_tr'):t('watch_vid')?></span></a><?php endif ?>
<form method="post"><button name="fav" value="1" class="outl<?=$isfav?' on':''?>"><?=$isfav?t('in_wl').' '.ico('check',16):t('to_wl').' '.ico('plus',16)?></button></form>

<button type="button" class="round" id="share" data-ok="<?=t('copied')?>" title="<?=t('share')?>" aria-label="<?=t('share')?>"><?=ico('share',18)?></button></div></div>
<?php if($rows): ?><aside class="people"><h3><?=t('info')?></h3><?php foreach($rows as $r): ?><div class="pr"><div><small><?=$r[0]?></small><span><?=$r[1]?></span></div></div><?php endforeach ?></aside><?php endif ?></div>
<?php if($S): ?><div class="dtbar" id="book"><div class="dlabel"><?=t('date')?></div><button type="button" class="dpn" data-dir="-1" aria-label="prev"><?=ico('chev-l',16)?></button>
<div class="dps" id="dps"><?php foreach($days as $dd): $x=strtotime($dd);$top=$dd==date('Y-m-d')?t('today'):($dd==date('Y-m-d',strtotime('+1 day'))?t('tmr'):$MONS[$L][(int)date('n',$x)-1]); ?><a class="dp<?=$dd==$cur?' on':''?>" href="<?=$self?>&amp;d=<?=$dd?>&amp;v=<?=$vN?>&amp;f=<?=urlencode($fN)?>#book"><small><?=$top?></small><b><?=date('d',$x)?></b><small><?=$WD[$L][date('w',$x)]?></small></a><?php endforeach ?></div><button type="button" class="dpn" data-dir="1" aria-label="next"><?=ico('chev-r',16)?></button>
<div class="dsels"><label class="fs"><span><?=t('time')?></span><select data-go aria-label="<?=t('time')?>"><?php foreach($times as $x): ?><option value="<?=$self?>&amp;s=<?=$x['id']?>#book"<?=$x['id']==$S['id']?' selected':''?>><?=substr($x['starts_at'],11,5)?></option><?php endforeach ?></select><?=ico('chev-d',14)?></label>
<?php if(count($fmts)>1): ?><label class="fs"><span><?=t('fmt_t')?></span><select data-go aria-label="<?=t('fmt_t')?>"><?php foreach($fmts as $f): ?><option value="<?=$self?>&amp;d=<?=$cur?>&amp;v=<?=$vN?>&amp;f=<?=urlencode($f)?>#book"<?=$f===$fN?' selected':''?>><?=h($f?:'—')?></option><?php endforeach ?></select><?=ico('chev-d',14)?></label><?php endif ?>
<label class="fs"><span><?=t('addr_t')?></span><select data-go aria-label="<?=t('addr_t')?>"><?php foreach($venues as $vi=>$vn): ?><option value="<?=$self?>&amp;d=<?=$cur?>&amp;v=<?=$vi?>#book"<?=$vi==$vN?' selected':''?>><?=h($vn)?></option><?php endforeach ?></select><?=ico('chev-d',14)?></label></div></div><?php endif ?></section>
<?php if($err): ?><p class="err"><?=$err?></p><?php endif ?>
<?php if(!$S): ?><p class="empty"><?=($CITY?tr3('Бұл қалада сеанстар жоқ','В выбранном городе нет сеансов','No sessions in this city'):tr3('Анонс · Жақында','Анонс · Скоро','Coming soon'))?></p><?php else: ?>
<form method="post" class="seats" id="seats"><input type="hidden" name="s" value="<?=$S['id']?>"><?php steps(1) ?>
<div class="sgrid"><aside class="side"><h2><?=t('sel_seats')?></h2>
<div class="tpanel"><div class="tph"><h3><?=t('mtix')?></h3><span class="tic"><?=ico('ticket',26)?></span></div>
<div class="tl"><span><?=t('dt_t')?></span><b><?=h(fdate($S['starts_at']))?></b></div>
<div class="tl"><span><?=t('venue')?></span><b><?=h($S['vn'])?></b></div><div class="tl"><span><?=t('addr_t')?></span><b><?=h(!empty($S['verified_address'])&&$S['address']?$S['address']:tr3('Мекенжай нақтыланады','Адрес уточняется','Address to be confirmed'))?></b></div><?php if($isf): ?><p class="muted"><?=tr3('Баға сеанс уақытына байланысты өзгеруі мүмкін.','Цена зависит от времени до сеанса.','Price may vary with time before the session.')?></p><?php endif ?>
<div class="tl col"><span><?=t('tk_t')?></span><div id="sel" class="sel" data-pick="<?=t('pick')?>"></div></div><div id="hid"></div><p id="seat-status" class="seat-status" role="status" aria-live="polite"></p><div class="tl col"><label for="ticket-type"><?=t('tk_t')?></label><select id="ticket-type" name="ticket_type"><option value="adult"><?=t('adult')?> · 100%</option><?php if($e['type']==='film'): ?><option value="student"><?=t('student')?> · 70%</option><option value="child"><?=t('child')?> · 50%</option><?php endif ?></select></div>
<div class="tl total"><span><?=t('total')?></span><b><span id="tot">0</span> <?=t('cur')?></b></div>
<button class="btn wide" id="go" data-l="<?=$u?t('buy'):t('need')?>" disabled><?=$u?t('buy'):t('need')?></button></div>
<div class="legend"><?=$lg?><span><i class="lg a"></i><?=($L==='kk'?'Бос':($L==='en'?'Available':'Свободно'))?></span><span><i class="lg s"></i><?=t('chosen')?></span><span><i class="lg b"></i><?=t('booked')?></span></div></aside>
<div class="mapcolumn"><p class="muted"><?=tr3('Залдың үлгілік сызбасы','Демонстрационная схема зала','Illustrative seating layout')?></p><div class="mapbox map-<?=h($e['type'])?>"><div class="zoom"><button type="button" data-zoom="1" aria-label="+">+</button><button type="button" data-zoom="-1" aria-label="-">−</button><button type="button" data-zoom="0">1:1</button></div><div id="map"><?=$svg?></div><div class="tip" id="tip" hidden></div></div></div></div></form><?php endif ?>
<?php if(!$S): ?><section class="wl"><h2><?=t('wl_t')?></h2><p class="muted"><?=t('wl_s')?></p><?php if(isset($_GET['wl'])): ?><p class="ok"><?=t('wl_ok')?></p><?php endif ?>
<form method="post" class="inline"><input type="hidden" name="wl" value="1"><input name="name" required placeholder="<?=t('name')?>" value="<?=h($u['name']??'')?>"><input type="email" name="email" required placeholder="Email"><button class="btn"><?=t('wl_btn')?></button></form></section><?php endif ?>
<?php if($rv||$can): ?><section class="rev"><h2><?=t('rev')?><?php if($rv): ?>: <?=ico('star',16)?> <?=$avg?>/5 <small><?=t('org_r')?> <?=$avo?> (<?=count($rv)?>)</small><?php endif ?></h2>
<?php if($can): ?><form method="post" class="inline"><select name="rating" aria-label="<?=t('rate')?>"><?php for($i=5;$i>0;$i--) echo "<option>$i</option>"; ?></select><select name="org" aria-label="<?=t('org_r')?>"><?php for($i=5;$i>0;$i--) echo "<option>$i</option>"; ?></select><input name="text" required placeholder="<?=t('rev')?>"><button class="btn"><?=t('send')?></button></form><?php elseif(!$used): ?><p class="muted"><?=t('only_used')?></p><?php endif ?>
<?php foreach($rv as $r): ?><p><b><?=h($r['name'])?></b> <?=$r['rating']?>/5 <small><?=t('org_r')?> <?=$r['org']?>/5</small> — <?=h($r['text'])?></p><?php endforeach ?></section><?php endif ?>
<?php foot();
