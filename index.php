<?php require 'inc.php';
$q=trim($_GET['q']??'');$ty=$_GET['type']??'';$g=$_GET['genre']??'';$d=$_GET['d']??'';$so=$_GET['sort']??'';$col=$_GET['col']??'';$mp=trim($_GET['mp']??'');$all=isset($_GET['all']);
$filt=$q||$ty||$g||$d||$so||$col||$mp!==''||$all;
$t0=date('Y-m-d');$sat=date('Y-m-d',strtotime('saturday this week'));$sun=date('Y-m-d',strtotime('sunday this week'));
$ex="EXISTS(SELECT 1 FROM sessions s WHERE s.event_id=e.id AND substr(s.starts_at,1,10)";
$C=['newyear'=>["season='newyear'",[]],'today'=>["$ex=?)",[$t0]],'wk'=>["$ex IN (?,?))",[$sat,$sun]],'fr'=>["type IN ('show','sport','standup','festival','kids')",[]]];
$POP='popularity DESC';
// ---------- listing / search / filters ----------
if($filt){
 head($ty?cat($ty):t('nav_afisha'));
 $genres=[];foreach($db->query("SELECT DISTINCT genre FROM events WHERE visibility='active'")->fetchAll(PDO::FETCH_COLUMN) as $str)foreach(explode(',',(string)$str) as $g0){$g0=trim($g0);if($g0!=='')$genres[$g0]=['genre'=>$g0];}ksort($genres);?>
<h1 class="ptitle"><?php if($col==='newyear') echo $L==='kk'?'Жаңа жыл':($L==='ru'?'Новый год':'New Year'); elseif($col&&isset($C[$col])) echo t('c_'.$col); else echo $ty?cat($ty):($q?h($q):t('nav_afisha')); ?></h1>
<?php catbar($ty) ?>
<div class="qf"><span><?=t('colls')?></span><?php foreach($C as $k=>$_): ?><a class="<?=$col==$k?'on':''?>" href="<?=h(lst(['col'=>$col==$k?null:$k]))?>"><?=t('c_'.$k)?></a><?php endforeach ?><a href="mood.php"><?=t('mood')?></a></div>
<div class="lwrap">
<details class="fside" id="fside" open><summary><?=t('filters')?></summary>
<form class="fbar" method="get" role="search"><input type="hidden" name="all" value="1"><?php if($ty): ?><input type="hidden" name="type" value="<?=h($ty)?>"><?php endif ?><?php if($col): ?><input type="hidden" name="col" value="<?=h($col)?>"><?php endif ?>
<label><span><?=t('find')?></span><input name="q" value="<?=h($q)?>" placeholder="<?=t('search')?>" autocomplete="off" data-suggest></label>
<label><span><?=t('genre')?></span><select name="genre"><option value=""><?=t('all')?></option><?php foreach($genres as $x): ?><option value="<?=h($x['genre'])?>"<?=$g==$x['genre']?' selected':''?>><?=h(gtr($x['genre']))?></option><?php endforeach ?></select></label>
<label><span><?=t('date')?></span><input type="date" name="d" value="<?=h($d)?>"></label>
<label><span><?=t('price_to')?></span><input type="number" min="0" step="500" name="mp" value="<?=h($mp)?>" placeholder="₸" class="num"></label>
<label><span><?=t('sort')?></span><select name="sort" data-auto><option value=""><?=t('s_pop')?></option><?php foreach(['date'=>'s_date','rate'=>'s_rate','new'=>'s_new','price'=>'s_price'] as $k=>$v): ?><option value="<?=$k?>"<?=$so==$k?' selected':''?>><?=t($v)?></option><?php endforeach ?></select></label>
<button class="btn"><?=t('apply')?></button><a class="resetl" href="index.php?all=1<?=$ty?'&amp;type='.h($ty):''?>"><?=t('reset')?></a></form></details>
<div class="lmain">
<?php
 $w=['1'];$p=[];
 if($col&&isset($C[$col])){$w[]=$C[$col][0];$p=array_merge($p,$C[$col][1]);}
 if($q){$w[]='(title LIKE ? OR title_ru LIKE ? OR title_kk LIKE ? OR artist LIKE ? OR genre LIKE ? OR director LIKE ? OR writers LIKE ? OR stars LIKE ? OR tags LIKE ?)';for($i=0;$i<9;$i++)$p[]="%$q%";}
 if($ty){$w[]='type=?';$p[]=$ty;} if($g){$w[]="FIND_IN_SET(?, REPLACE(genre, ', ', ','))>0";$p[]=$g;}
 if($d){$w[]='EXISTS(SELECT 1 FROM sessions s WHERE s.event_id=e.id AND substr(starts_at,1,10)=?)';$p[]=$d;}
 if($mp!==''){$w[]='minp<=? AND nxt IS NOT NULL';$p[]=(int)$mp;}
 $o=['date'=>'nxt IS NULL, nxt','new'=>'release_date DESC','price'=>'minp IS NULL, minp','rate'=>'tmdb_rating IS NULL, tmdb_rating DESC'][$so]??$POP;
 $l=ev(implode(' AND ',$w),$o,$p,120);
 $PAGE=24;$reset=$q||$ty||$g||$d||$so||$col||$mp!=='';
 echo '<div class="resbar"><p class="cnt" role="status">'.h(found(count($l))).'</p>'.($reset?'<a class="reset" href="index.php?all=1">'.ico('close',14).' '.t('reset').'</a>':'').'</div>';
 if($l){echo '<div class="tgrid" id="res">';foreach($l as $i=>$e)card($e,$i>=$PAGE);echo '</div>';if(count($l)>$PAGE)echo '<div class="moreWrap"><button type="button" class="ghostbtn" id="showmore" data-step="'.$PAGE.'" data-label="'.h(t('show_more')).'">'.t('show_more').' ('.(count($l)-$PAGE).') '.ico('chev-d',16).'</button></div>';}else echo '<p class="empty">'.t('none').'</p>';
 echo '</div></div>';
 foot();exit;}

// ---------- home ----------
head(t('home'));
// hero: the best of every kind of event, not only cinema
$pk=[];foreach([['concert',2],['film',2],['theatre',1],['sport',1],['show',1]] as [$ty,$n])$pk[]=ev("type='$ty' AND nxt IS NOT NULL",'featured DESC,'.$POP,[],$n);
$sl=ev("(slug IN ('spider-demo','anime-demo') OR type='standup') AND nxt IS NOT NULL","CASE WHEN slug='spider-demo' THEN 0 WHEN slug='anime-demo' THEN 1 ELSE 2 END,nxt",[],3);for($i=0;$i<2;$i++)foreach($pk as $l)if(isset($l[$i])&&!in_array($l[$i]['id'],array_column($sl,'id')))$sl[]=$l[$i];
?>
<?php if($sl): ?><section class="hero" id="hero" data-n="<?=count($sl)?>">
 <?php foreach($sl as $i=>$e): $film=$e['type']=='film'; ?>
 <article class="hslide<?=$i?'':' on'?>"><div class="hbd" style="<?=banner_art($e)?>"></div>
  <div class="hcopy"><p class="eyebrow"><?=h(cat($e['type']))?></p>
   <h1><?=h(tx($e,'title'))?></h1>
   <div class="pills"><?php if(!empty($e['age'])): ?><span class="age"><?=h($e['age'])?></span><?php endif ?><span><?=h(gtr($e['genre']))?></span><?php if($film): ?><span><?=h($e['year'])?></span><span><?=ico('clock',14)?> <?=dur($e['duration'])?></span><?php else: ?><span><?=ico('clock',14)?> <?=h(fdate($e['nxt']))?></span><?php if(!empty($e['nv'])): ?><span><?=ico('pin',14)?> <?=h($e['nv'])?></span><?php endif ?><?php endif ?><?php if(is_presale($e)): ?><span class="pre"><?=t('presale')?></span><?php endif ?></div>
   <p class="hd"><?=h(tx($e,'title'))?> — <?=tr3('жаңа әсерлерге бір қадам жақын.','на шаг ближе к новым впечатлениям.','one step closer to new experiences.')?></p>
   <div class="acts"><a class="btn" href="event.php?id=<?=$e['id']?>#book"><?=t('buy')?> <?=ico('arrow',18)?></a><a class="textbtn" href="event.php?id=<?=$e['id']?>"><?=t('details')?> <?=ico('play',14)?></a></div></div></article>
 <?php endforeach ?>
 <div class="hnav"><span class="hcount"><b id="hc">01</b> / <span id="hn"><?=str_pad(count($sl),2,'0',STR_PAD_LEFT)?></span></span><button type="button" id="hprev" aria-label="prev"><?=ico('chev-l',18)?></button><button type="button" id="hnext" aria-label="next"><?=ico('chev-r',18)?></button></div>
</section><?php endif ?>
<?php catbar('',$ACT?'<a class="hot" href="#season">'.h(seas($ACT)).'</a>':'') ?>

<?php
$t0=date('Y-m-d');

rowc(t('featured'),ev('featured=1 AND nxt IS NOT NULL',$POP,[],10),'index.php?all=1');
if($ACT){echo '<span id="season"></span>';rowc(seas($ACT),ev('season=? AND nxt IS NOT NULL','nxt',[$ACT],10),'index.php?all=1');}
rowc(cat('film'),ev('type=? AND nxt IS NOT NULL','CASE WHEN tmdb_id IS NULL THEN 1 ELSE 0 END, id DESC',['film'],10),'index.php?type=film&season=all');
rowc(cat('concert'),ev('type=? AND nxt IS NOT NULL','nxt',['concert'],12),'index.php?type=concert&season=all');
rowc(cat('sport'),ev('type=? AND nxt IS NOT NULL','nxt',['sport'],10),'index.php?type=sport&season=all');
$tour27=$db->query("SELECT * FROM events WHERE visibility='active' AND (slug IN ('spider-demo','anime-demo') OR title='The Neighbourhood - World Tour II') ORDER BY year, id")->fetchAll();
if($tour27){echo '<section class="tour-carousel" aria-label="2027">';foreach($tour27 as $i=>$te){echo '<a class="tour-slide'.($i?'':' on').'" style="'.h(banner_art($te)).'" href="event.php?id='.(int)$te['id'].'"><div><span class="eyebrow">'.tr3('КӨПТЕН КҮТКЕН ОҚИҒАЛАР · 2027','ОЖИДАЕМЫЕ СОБЫТИЯ · 2027','ANTICIPATED EVENTS · 2027').'</span><h2>'.h(tx($te,'title')).'</h2><span>'.tr3('Толығырақ','Подробнее','Details').' ↗</span></div></a>';}echo '</section>';}

rowc(cat('theatre'),ev('type=? AND nxt IS NOT NULL','nxt',['theatre'],10),'index.php?type=theatre&season=all');
rowc(cat('kids'),ev('type=? AND nxt IS NOT NULL','nxt',['kids'],10),'index.php?type=kids&season=all');
rowc(cat('festival'),ev('type=? AND nxt IS NOT NULL','nxt',['festival'],10),'index.php?type=festival&season=all');
rowc(cat('expo'),ev('type=? AND nxt IS NOT NULL','nxt',['expo'],10),'index.php?type=expo&season=all');
rowc(cat('standup'),ev('type=? AND nxt IS NOT NULL','nxt',['standup'],10),'index.php?type=standup&season=all');
rowc(cat('show'),ev('type=? AND nxt IS NOT NULL','nxt',['show'],10),'index.php?type=show&season=all');
$more=ev("type IN ('standup','show','sport','festival','expo') AND nxt IS NOT NULL",'nxt',[],14);rowc(t('more'),$more,'index.php?all=1');
foot();
