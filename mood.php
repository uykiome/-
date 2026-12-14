<?php require 'inc.php';
// "pick by mood": each mood is a SQL condition on type / genre
$M=['fun'=>"type IN ('standup','show','festival','sport') OR (genre REGEXP '(^|, ?)(Comedy|Pop)(,|$)')",
 'calm'=>"genre REGEXP '(^|, ?)(Classical|Drama|Ballet)(,|$)'",
 'inspire'=>"genre REGEXP '(^|, ?)(Sci-Fi|Science Fiction|Drama|Classical|Ballet|Festival)(,|$)' OR type IN ('expo','festival')",
 'family'=>"type='kids' OR genre REGEXP '(^|, ?)(Animation|Family|Family show|Ice show|Kids)(,|$)'"];
$m=$_GET['m']??'fun';if(!isset($M[$m]))$m='fun';
$l=ev('nxt IS NOT NULL AND ('.$M[$m].')','sold DESC, nxt',[],24);
head(t('mood'));?>
<h1 class="title"><?=t('mood_t')?></h1><p class="muted"><?=t('mood_s')?></p>
<div class="cats"><?php foreach($M as $k=>$_): ?><a class="<?=$k==$m?'on':''?>" href="?m=<?=$k?>"><?=t('m_'.$k)?></a><?php endforeach ?></div>
<?php if($l): ?><div class="grid"><?php foreach($l as $e)card($e); ?></div><?php else: ?><p class="empty"><?=t('none')?></p><?php endif;
foot();
