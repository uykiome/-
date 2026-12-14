<?php require 'inc.php';head(tr3('Күнтізбе','Календарь','Calendar'));
$items=ev('nxt IS NOT NULL','nxt ASC',[],120);$day=''; ?>
<div class="nova-discover"><header class="page-intro"><h1><?=tr3('Іс-шара күнтізбесі','Календарь событий','Event calendar')?></h1><p><?=tr3('Алдағы іс-шаралардың күндері.','Ближайшие события по датам.','Upcoming events by date.')?></p></header>
<?php foreach($items as $e): $d=substr($e['nxt'],0,10);if($d!==$day){if($day)echo '</div></section>';$day=$d;echo '<section class="discover-section"><h2>'.h(date('d.m.Y',strtotime($d))).'</h2><div class="discover-events">';} ?>
<a class="discover-event" href="event.php?id=<?=(int)$e['id']?>"><span><small><?=h(fdate($e['nxt']))?> · <?=h(cat($e['type']))?></small><strong><?=h(tx($e,'title'))?></strong><small><?=h($e['nv'])?></small><b><?=pricelbl($e['minp'])?></b></span><div class="discover-poster" style="<?=poster($e)?>"></div></a>
<?php endforeach;if($day)echo '</div></section>';else echo '<p>'.t('no_ses').'</p>'; ?></div><?php foot(); ?>
