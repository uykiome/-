<?php require 'inc.php';
// compare up to 3 events (ids kept in the session)
if($_SERVER['REQUEST_METHOD']==='POST'){
 $ids=cmp_ids();
 if(isset($_POST['add'])){$i=(int)$_POST['add'];$ok=$db->prepare('SELECT 1 FROM events WHERE id=? AND visibility=\'active\'');$ok->execute([$i]);if($ok->fetch()&&!in_array($i,$ids)&&count($ids)<3)$ids[]=$i;}
 if(isset($_POST['rm']))$ids=array_values(array_diff($ids,[(int)$_POST['rm']]));
 if(isset($_POST['clear']))$ids=[];
 $_SESSION['cmp']=$ids;header('Location: compare.php');exit;
}
$now=date('Y-m-d H:i');$list=[];
$q=$db->prepare("SELECT e.*,
 (SELECT MIN(starts_at) FROM sessions s WHERE s.event_id=e.id AND s.starts_at>=?) nxt,
 (SELECT MIN(price) FROM sessions s WHERE s.event_id=e.id AND s.starts_at>=?) minp,
 (SELECT ROUND(AVG(rating),1) FROM reviews r WHERE r.event_id=e.id AND r.hidden=0) avg,
 (SELECT CONCAT(v.city, ', ', v.name) FROM sessions s JOIN venues v ON v.id=s.venue_id WHERE s.event_id=e.id AND s.starts_at>=? ORDER BY s.starts_at LIMIT 1) place
 FROM events e WHERE e.id=?");
foreach(cmp_ids() as $i){$q->execute([$now,$now,$now,$i]);if($r=$q->fetch())$list[]=$r;}
$free=$db->query('SELECT id,title,title_ru,title_kk FROM events WHERE visibility=\'active\' ORDER BY title')->fetchAll();
$free=array_filter($free,fn($x)=>!in_array((int)$x['id'],cmp_ids()));
$rows=[
 'type'=>fn($e)=>cat($e['type']),
 'genre'=>fn($e)=>tx($e,'genre'),
 'year'=>fn($e)=>$e['year'],
 'dur'=>fn($e)=>$e['duration']?dur($e['duration']):'—',
 'age'=>fn($e)=>$e['age'],
 'country'=>fn($e)=>$e['country'],
 'langs'=>fn($e)=>$e['langs']?:'—',
 'rate'=>fn($e)=>$e['avg']?'★ '.$e['avg']:'—',
 'next_s'=>fn($e)=>$e['nxt']?substr($e['nxt'],8,2).'.'.substr($e['nxt'],5,2).'.'.substr($e['nxt'],0,4).' '.substr($e['nxt'],11):'—',
 'venue'=>fn($e)=>$e['place']?:'—',
 'prices'=>fn($e)=>$e['minp']?t('from').' '.$e['minp'].' '.t('cur'):'—',
];
head(t('cmp'));?>
<h1 class="title"><?=t('cmp')?></h1><p class="muted"><?=t('cmp_hint')?></p>
<?php if(count($list)<3&&$free): ?><form method="post" class="inline"><select name="add" aria-label="<?=t('cmp_pick')?>"><?php foreach($free as $x): ?><option value="<?=$x['id']?>"><?=h(tx($x,'title'))?></option><?php endforeach ?></select><button class="btn"><?=t('cmp_add')?></button></form><?php endif ?>
<?php if(!$list): ?><p class="empty"><?=t('cmp_empty')?></p><?php else: ?>
<div class="cmpwrap"><table class="cmp"><thead><tr><th></th><?php foreach($list as $e): ?><th><a href="event.php?id=<?=$e['id']?>"><div class="poster" style="<?=poster($e)?>"></div><b><?=h(tx($e,'title'))?></b></a>
<form method="post"><button class="ghost" name="rm" value="<?=$e['id']?>">× <?=t('cmp_rm')?></button></form></th><?php endforeach ?></tr></thead>
<tbody><?php foreach($rows as $k=>$f): ?><tr><td class="muted"><?=t($k)?></td><?php foreach($list as $e): ?><td><?=h($f($e))?></td><?php endforeach ?></tr><?php endforeach ?>
<tr><td></td><?php foreach($list as $e): ?><td><a class="btn" href="event.php?id=<?=$e['id']?>#seats"><?=t('buy')?></a></td><?php endforeach ?></tr></tbody></table></div>
<form method="post"><button class="ghost" name="clear" value="1"><?=t('cmp_rm')?> ×</button></form>
<?php endif; foot();
