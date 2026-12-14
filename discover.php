<?php
require 'inc.php';
head(tr3('Іс-шаралар афишасы','Афиша событий','Discover events'));
$categories=[
 ['film','film','#a984df'],['standup','mic','#e9bc58'],['concert','music','#d98c43'],
 ['museum','museum','#708cdd'],['theatre','theatre','#e2a04f'],['expo','palette','#df78a5'],
 ['sport','sport','#91ba5a'],['show','sparkles','#c2ba55'],['festival','festival','#64bb87'],['kids','kids','#65b8d3']
];
$counts=[];foreach(ev('1','id',[],10000) as $e)$counts[$e['type']]=($counts[$e['type']]??0)+1;
?>
<div class="nova-discover">
 <header class="page-intro"><h1><?=tr3('Іс-шаралар афишасы','Афиша событий','Discover events')?></h1><p><?=tr3('Өз қалаңыздағы танымал іс-шараларды табыңыз. Ұнаған санатты таңдап, жаңа әсерлерге жол ашыңыз.','Найдите популярные события в своём городе, выберите интересную категорию и спланируйте досуг.','Find popular events in your city, explore categories and plan your next outing.')?></p></header>
 <section class="discover-section"><h2><?=tr3('Іс-шара санаттары','Категории событий','Event categories')?></h2><div class="discover-grid">
 <?php foreach($categories as [$type,$icon,$color]): ?>
 <a class="discover-category" href="index.php?type=<?=h($type)?>&amp;all=1" style="--category-color:<?=$color?>"><span class="category-icon"><?=nova_icon($icon)?></span><span><strong><?=h($type==='film'?t('films'):cat($type))?></strong><small><?=h(preg_replace('/^(Найдено )| (found|табылды)$/u','',found($counts[$type]??0)))?></small></span></a>
 <?php endforeach ?>
 </div></section>
 <section class="discover-section"><div class="discover-heading"><h2><?=tr3('Танымал іс-шаралар','Популярные события','Popular events')?></h2><a href="index.php?all=1"><?=t('view_all')?> →</a></div><div class="discover-events"><?php foreach(ev('nxt IS NOT NULL','popularity DESC',[],6) as $e): ?><a class="discover-event" href="event.php?id=<?=(int)$e['id']?>"><span><small><?=h(cat($e['type']))?> · <?=h(fdate($e['nxt']))?></small><strong><?=h(tx($e,'title'))?></strong><small><?=h($e['nv'])?></small><b><?=pricelbl($e['minp'])?></b></span><div class="discover-poster" style="<?=poster($e)?>"></div></a><?php endforeach ?></div></section>
 <section class="discover-section"><h2><?=tr3('Қала бойынша','События по городам','Explore by city')?></h2><div class="discover-cities"><?php foreach($CITYLIST as $city=>$c): ?><a href="city.php?c=<?=urlencode($city)?>&amp;back=<?=urlencode(dirname($_SERVER['SCRIPT_NAME']).'/discover.php')?>"><span class="city-glyph"><?=ico('pin',20)?></span><?=h(cityn($city))?></a><?php endforeach ?></div></section>
</div>
<?php foot(); ?>
