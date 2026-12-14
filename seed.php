<?php
// Versioned demo catalogue and venue definitions.
//  1) first run: admin user + original venues, 2) catalogue sync (events, posters, people, venues), 3) daily session top-up.
require_once __DIR__.'/catalog.php';
function meta($k,$v=null){global $db;if($v===null){$s=$db->prepare('SELECT v FROM meta WHERE k=?');$s->execute([$k]);return $s->fetchColumn();}$db->prepare('REPLACE INTO meta(k,v) VALUES(?,?)')->execute([$k,$v]);}
// Kazakhstan cities with cinemas / arenas: English key (stored in venues.city) => [kk, ru, lat, lng]
$CITYLIST=['Almaty'=>['Алматы','Алматы',43.238,76.945],'Astana'=>['Астана','Астана',51.128,71.43],'Shymkent'=>['Шымкент','Шымкент',42.317,69.596],
 'Karaganda'=>['Қарағанды','Караганда',49.806,73.085],'Aktobe'=>['Ақтөбе','Актобе',50.283,57.167],'Taraz'=>['Тараз','Тараз',42.9,71.378],'Pavlodar'=>['Павлодар','Павлодар',52.287,76.967],
 'Oskemen'=>['Өскемен','Усть-Каменогорск',49.948,82.628],'Semey'=>['Семей','Семей',50.411,80.227],'Atyrau'=>['Атырау','Атырау',47.106,51.903],'Kostanay'=>['Қостанай','Костанай',53.214,63.625],
 'Kyzylorda'=>['Қызылорда','Кызылорда',44.852,65.509],'Oral'=>['Орал','Уральск',51.233,51.367],'Petropavl'=>['Петропавл','Петропавловск',54.866,69.15],'Aktau'=>['Ақтау','Актау',43.65,51.15],
 'Temirtau'=>['Теміртау','Темиртау',50.054,72.964],'Turkistan'=>['Түркістан','Туркестан',43.297,68.252],'Kokshetau'=>['Көкшетау','Кокшетау',53.283,69.383],'Taldykorgan'=>['Талдықорған','Талдыкорган',45.017,78.373],
 'Ekibastuz'=>['Екібастұз','Экибастуз',51.723,75.323],'Rudny'=>['Рудный','Рудный',52.972,63.117],'Zhezkazgan'=>['Жезқазған','Жезказган',47.783,67.767],'Balkhash'=>['Балқаш','Балхаш',46.848,74.995],
 'Konaev'=>['Қонаев','Конаев',43.867,77.067]];
function cityn($en){global $CITYLIST,$L;$c=$CITYLIST[$en]??null;return(!$c||$L=='en')?$en:$c[$L=='kk'?0:1];}

// index => [name, city, address, kind, lat, lng, profile]. Catalogue sessions refer to these indexes.
$VENUES=[1=>['Cinema Hall 1','Almaty','Abay ave 10','hall',43.238,76.945,'cinema'],2=>['Palace of Culture','Almaty','Dostyk ave 5','hall',43.2565,76.9285,'concert'],3=>['Central Stadium','Almaty','Satpayev st 1','stadium',43.246,76.94,'stadium'],
 4=>['Cinema Hall 2','Astana','Mangilik El 20','hall',51.128,71.43,'cinema'],5=>['Shymkent Concert Hall','Shymkent','Tauke Khan ave 7','hall',42.317,69.596,'concert'],6=>['Astana Concert Hall','Astana','Kabanbay Batyr 11','hall',51.1605,71.447,'concert'],
 7=>['Cinema Hall 3','Shymkent','Kunaev st 15','hall',42.341,69.59,'cinema'],8=>['Alatau Cinema','Almaty','Dostyk ave 111','hall',43.2331,76.9566,'cinema'],9=>['Samal Cinema','Almaty','Rozybakiev st 247','hall',43.2018,76.8928,'cinema'],
 10=>['Opera and Ballet Hall','Almaty','Kabanbay Batyr st 110','hall',43.254,76.9437,'concert'],11=>['Saryarka Cinema','Astana','Turan ave 37','hall',51.1325,71.4036,'cinema'],12=>['Capital Arena','Astana','Kabanbay Batyr ave 1','stadium',51.1086,71.4026,'stadium'],13=>['Nur Cinema','Shymkent','Tauke Khan ave 15','hall',42.3225,69.5953,'cinema'],14=>['Halyk Arena','Almaty','Kuldzhinsky tract 2D','arena',43.285,76.976,'halyk'],15=>['Almaty Arena','Almaty','Nurkent microdistrict 7','arena',43.235,76.836,'almaty_arena'],16=>['Palace of the Republic','Almaty','Dostyk ave 56','hall',43.237,76.956,'palace']];
$VENUES[17]=['Lumiera Cinema - Hall 4','Almaty','Almaty','hall',43.24,76.94,'lumiera'];
$VENUES[18]=['Chaplin MEGA Alma-Ata - Hall 8','Almaty','Rozybakiev st','hall',43.20,76.89,'chaplin'];
$VENUES[19]=['Kinopark 11 IMAX Esentai - Hall 1','Almaty','Esentai Mall','hall',43.22,76.93,'imax'];
$VENUES[20]=['Athletics Manege','Shymkent','Kazieva 2A','hall',42.32,69.60,'manege'];
$VENUES[21]=['Baluan Sholak Sports Palace','Almaty','Abay ave','arena',43.24,76.93,'baluan'];
$VENUES[22]=['Abay Opera and Ballet Theatre','Almaty','Kabanbay Batyr st','hall',43.25,76.94,'opera'];
// every other city gets a cinema (index 100+2k) and an arena (101+2k); Astana already has Capital Arena
$NEWCIN=[];$NEWARENA=[];$k=0;
foreach($CITYLIST as $en=>$c){
 if(!in_array($en,['Almaty','Astana','Shymkent'],true)){$VENUES[100+2*$k]=[$en.' Cinema',$en,'','hall',$c[2],$c[3],'cinema'];$NEWCIN[]=100+2*$k;}
 if($en!=='Astana'){$VENUES[101+2*$k]=[$en.' Arena',$en,'','stadium',round($c[2]+.007,4),round($c[3]+.01,4),'stadium'];$NEWARENA[]=101+2*$k;}
 $k++;}
function sectors_for($vid,$prof){global $db;$q=$db->prepare('INSERT INTO sectors(venue_id,name,mult,color,x,y,rot,nrows,ncols) VALUES(?,?,?,?,?,?,?,?,?)');
 $put=function($name,$mult,$x,$y,$rot,$rows,$cols)use($q,$vid){$q->execute([$vid,$name,$mult,$mult>=140?'#c58b2a':($mult>=100?'#4f86c0':'#7f8fa6'),$x,$y,$rot,$rows,$cols]);};
 if(in_array($prof,['lumiera','chaplin','imax'])){
  $counts=$prof==='lumiera'?[12,13,13,13,13,13,16,16,18]:($prof==='chaplin'?[14,15,15,15,15,15,12,8]:[24,29,31,31,31,31,31,31,31,31,31,31,29]);
  foreach($counts as $i=>$n)$put('Row '.($i+1),$prof==='chaplin'&&$i>=6?($i===7?160:130):100,$prof==='lumiera'&&$i<6?24:0,$i*24,0,1,$n);return;
 }
 if($prof==='palace'){foreach([['D',-240,8,-12,16,12],['G',-120,0,-5,16,12],['V',0,0,0,16,14],['B',120,0,5,16,12],['A',240,8,12,16,12]] as $z)$put($z[0],120,$z[1]*1.8,$z[2],$z[3],$z[4],$z[5]);foreach(['N','M','L','K','I','Zh','E'] as $i=>$n)$put($n,$i===3?100:75,($i-3)*205,330,($i-3)*4,18,12);return;}
 if($prof==='opera'){$put('Parterre L',120,-145,0,0,18,15);$put('Parterre R',120,145,0,0,18,15);$put('Amphitheatre L',90,-150,220,-12,4,15);$put('Amphitheatre R',90,150,220,12,4,15);foreach([-1,0,1] as $i)$put('Box '.($i+2),150,$i*180,300,0,2,8);$put('Balcony',65,0,370,0,4,28);return;}
 if($prof==='manege'){foreach([22,32,32,18] as $i=>$n)$put(chr(65+$i),100,[-660,-230,310,730][$i],150,0,6,$n);return;}
 if(in_array($prof,['stadium','halyk','almaty_arena','baluan'])){
  $count=$prof==='stadium'?24:($prof==='almaty_arena'?18:12);$rx=$prof==='stadium'?1050:700;$ry=$prof==='stadium'?720:490;
  for($i=0;$i<$count;$i++){$a=360*$i/$count;$rad=deg2rad($a);$put(($prof==='stadium'?'':'A').($i+1),100,round($rx*cos($rad)),round($ry*sin($rad)),$a+90,8,12);}
  if(in_array($prof,['stadium','almaty_arena']))for($i=0;$i<$count;$i++){$a=360*$i/$count;$rad=deg2rad($a);$put('C'.($i+1),65,round(($rx+220)*cos($rad)),round(($ry+220)*sin($rad)),$a+90,7,12);}
  if($prof==='halyk')foreach(range(3,10) as $i){$a=deg2rad(($i-3)*45);$put('VIP '.$i,160,round(($rx+180)*cos($a)),round(($ry+180)*sin($a)),($i-3)*45+90,2,8);}return;
 }
 if($prof=='cinema'){$rows=7+$vid%4;$cols=5+$vid%3;$q->execute([$vid,'Hall A',100,'#5b7fb5',-75,0,0,$rows,$cols]);$q->execute([$vid,'Hall B',100,'#5b7fb5',75,0,0,$rows,$cols]);$q->execute([$vid,'Comfort',135,'#c58b2a',0,110,0,2,6]);}
 elseif($prof=='concert'){$q->execute([$vid,'VIP',160,'#c58b2a',0,0,0,2,10]);$q->execute([$vid,'Parterre',100,'#4f86c0',0,70,0,7,14]);$q->execute([$vid,'Balcony',60,'#7f8fa6',0,190,0,3,18]);}
 elseif($prof=='palace'){$q->execute([$vid,'VIP',160,'#c58b2a',0,0,0,2,12]);$q->execute([$vid,'Parterre',120,'#4f86c0',0,55,0,8,18]);$q->execute([$vid,'Balcony',75,'#7f8fa6',0,185,0,5,20]);}
 elseif($prof=='arena'){foreach([['Floor',130,'#4f86c0',0,0,0,5,18],['Lower bowl',100,'#5b7fb5',0,-185,0,5,24],['Upper bowl',65,'#7f8fa6',0,-285,0,4,28]] as $z)$q->execute([$vid,$z[0],$z[1],$z[2],$z[3],$z[4],$z[5],$z[6],$z[7]]);}
 elseif($prof=='almaty_arena'){foreach([['Floor / Parterre',135,'#c58b2a',0,0,0,5,24],['West Stand',100,'#4f86c0',-205,0,-90,7,12],['East Stand',100,'#4f86c0',205,0,90,7,12],['North Stand',75,'#7f8fa6',0,-170,0,4,24],['South Stand',75,'#7f8fa6',0,170,0,4,24]] as $z)$q->execute([$vid,$z[0],$z[1],$z[2],$z[3],$z[4],$z[5],$z[6],$z[7]]);}
 elseif($prof=='halyk'){foreach([['Ice / Floor',130,'#c58b2a',0,0,0,4,18],['North Tribune',100,'#4f86c0',0,-145,0,5,22],['South Tribune',100,'#4f86c0',0,145,0,5,22],['West Tribune',75,'#7f8fa6',-185,0,-90,5,12],['East Tribune',75,'#7f8fa6',185,0,90,5,12]] as $z)$q->execute([$vid,$z[0],$z[1],$z[2],$z[3],$z[4],$z[5],$z[6],$z[7]]);}
 else for($i=0;$i<8;$i++){$a=$i*45;$q->execute([$vid,(string)(101+$i),$i%2?60:100,$i%2?'#7f8fa6':'#4f86c0',round(230*cos(deg2rad($a))),round(230*sin(deg2rad($a))),$a-90,6,9]);}}
function vid($i){global $db,$VENUES;static $c=[];if(isset($c[$i]))return $c[$i];$v=$VENUES[$i]??null;if(!$v)return null;
 $s=$db->prepare('SELECT id FROM venues WHERE name=?');$s->execute([$v[0]]);$id=$s->fetchColumn();
 if(!$id){$db->prepare('INSERT INTO venues(name,city,address,kind,lat,lng) VALUES(?,?,?,?,?,?)')->execute(array_slice($v,0,6));$id=(int)$db->lastInsertId();sectors_for($id,$v[6]);}
 return $c[$i]=(int)$id;}

function seed_catalogue(){global $db,$VENUES,$CATALOG,$GENRES;
// 1) first run
if(getenv('NOVA_ADMIN_PASSWORD') && strlen(getenv('NOVA_ADMIN_PASSWORD'))>=12 && !$db->query("SELECT 1 FROM users WHERE role='admin'")->fetch()){
 $db->prepare("INSERT INTO users(name,email,phone,pass,role) VALUES('Admin','admin@afisha.kz','+77000000000',?,'admin')")->execute([password_hash(getenv('NOVA_ADMIN_PASSWORD'),PASSWORD_DEFAULT)]);}

// 2) catalogue sync (runs once per catalogue version; safe on existing database: nothing is deleted, admin-uploaded images are kept)
$seedVersion='13';
if(meta('seed')!==$seedVersion){
 $db->beginTransaction();
 foreach($VENUES as $i=>$_)vid($i);
 // Rebuild only the two illustrative arena maps if there are no issued tickets or active holds.
 foreach(['Halyk Arena'=>'halyk','Almaty Arena'=>'almaty_arena','Central Stadium'=>'stadium','Palace of the Republic'=>'palace'] as $vn=>$profile){
  $vq=$db->prepare('SELECT id FROM venues WHERE name=?');$vq->execute([$vn]);$vId=(int)$vq->fetchColumn();
  if($vId){
   if($vn==='Almaty Arena')$db->prepare("UPDATE venues SET address='Nurkent microdistrict 7',kind='arena' WHERE id=?")->execute([$vId]);
   if($vn==='Halyk Arena')$db->prepare("UPDATE venues SET address='Kuldzhinsky tract 2D',kind='arena' WHERE id=?")->execute([$vId]);
   $busy=$db->prepare('SELECT (SELECT COUNT(*) FROM tickets t JOIN sessions s ON s.id=t.session_id WHERE s.venue_id=?)+(SELECT COUNT(*) FROM holds h WHERE h.session_id IN (SELECT id FROM sessions WHERE venue_id=?))');$busy->execute([$vId,$vId]);
   if((int)$busy->fetchColumn()===0 && !meta('seed')){$db->prepare('DELETE FROM sectors WHERE venue_id=?')->execute([$vId]);sectors_for($vId,$profile);}
  }
 }
 // Preserve seat identifiers for issued tickets and active holds.
 foreach($VENUES as $i=>$v){if(!in_array($v[6],['cinema','lumiera','chaplin','imax']))continue;$id=vid($i);$busy=$db->prepare('SELECT (SELECT COUNT(*) FROM tickets t JOIN sessions s ON s.id=t.session_id WHERE s.venue_id=?)+(SELECT COUNT(*) FROM holds h JOIN sessions s ON s.id=h.session_id WHERE s.venue_id=?)');$busy->execute([$id,$id]);if(!(int)$busy->fetchColumn()){$db->prepare('DELETE FROM sectors WHERE venue_id=?')->execute([$id]);$db->prepare("INSERT INTO sectors(venue_id,name,mult,color,x,y,rot,nrows,ncols) VALUES(?,'Hall',100,'#5b7fb5',0,0,0,10,12)")->execute([$id]);}else{$db->prepare('UPDATE sectors SET mult=100 WHERE venue_id=?')->execute([$id]);}}
 $db->exec("UPDATE events SET visibility='hidden' WHERE (slug='aruzhan' OR title='Aruzhan: Acoustic Evening') AND NOT EXISTS (SELECT 1 FROM sessions s JOIN tickets t ON t.session_id=s.id WHERE s.event_id=events.id)");
 $d=fn($n)=>date('Y-m-d',strtotime("$n day"));
 $nx=function($md){$t=strtotime(date('Y')."-$md");if($t<strtotime('today'))$t=strtotime((date('Y')+1)."-$md");return date('Y-m-d',$t);};
 $find=$db->prepare('SELECT id,poster,backdrop,imdb,views,tmdb_id FROM events WHERE title=?');
 $ins=$db->prepare('INSERT INTO events(type,title,year,country,duration,genre,age,descr,langs,artist,release_date,poster,backdrop,season,views,title_ru,title_kk,descr_ru,descr_kk,genre_ru,genre_kk,featured,slug,tags,director,writers,stars,imdb) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
 $upd=$db->prepare('UPDATE events SET slug=?,tags=?,director=?,writers=?,stars=?,imdb=?,poster=?,backdrop=?,views=?,title_ru=COALESCE(NULLIF(title_ru,\'\'),?),title_kk=COALESCE(NULLIF(title_kk,\'\'),?),descr_ru=COALESCE(NULLIF(descr_ru,\'\'),?),descr_kk=COALESCE(NULLIF(descr_kk,\'\'),?),genre_ru=COALESCE(NULLIF(genre_ru,\'\'),?),genre_kk=COALESCE(NULLIF(genre_kk,\'\'),?),age=COALESCE(NULLIF(age,\'\'),?) WHERE id=?');
 $isn=$db->prepare('INSERT INTO sessions(event_id,venue_id,starts_at,price,fmt) VALUES(?,?,?,?,?)');
 foreach($CATALOG as $e){[$en,$ru,$kk]=explode('|',$e['n']);[$xe,$xr,$xk]=explode('|',$e['x']);[$gr,$gk]=explode('|',$GENRES[$e['g']]);
  // a real image uploads/<key>.jpg (poster) or uploads/<key>-bg.jpg (banner) wins over the generated SVG
  $pic=fn($f)=>is_file(__DIR__.'/uploads/'.$e['k'].$f.'.jpg')?'uploads/'.$e['k'].$f.'.jpg':'posters/'.$e['k'].$f.'.svg';
  $img=fn($f,$cur)=>($cur===null||$cur===''||strpos($cur,'posters/')===0)?$pic($f):$cur;
  $find->execute([$en]);$o=$find->fetch();
  if($o && $o['tmdb_id'])continue;
  if(in_array($e['k'],['anime-demo','standup','openmic','mar8comedy','spider-demo'],true)){
   $old=$db->prepare('SELECT id FROM events WHERE slug=? AND tmdb_id IS NULL LIMIT 1');$old->execute([$e['k']]);$oid=$old->fetchColumn();
   if($oid){$db->prepare('UPDATE events SET title=?,title_ru=?,title_kk=?,descr=?,descr_ru=?,descr_kk=?,artist=?,year=?,poster=?,backdrop=?,featured=?,season=?,release_date=? WHERE id=?')->execute([$en,$ru,$kk,$xe,$xr,$xk,$e['ar']??'',$e['y'],$pic(''),$pic('-bg'),$e['f']??0,'',$e['date']??($e['t']==='film'?$d($e['r']??0):$d(-3)),$oid]);continue;}
  }
  if($o){$upd->execute([$e['k'],$e['tags'],$e['dr']??'',$e['wr']??'',$e['st']??'',($o['imdb']?:($e['im']??0))?:null,$img('',$o['poster']),$img('-bg',$o['backdrop']),max((int)$o['views'],$e['pop']??0),$ru,$kk,$xr,$xk,$gr,$gk,$e['a'],$o['id']]);continue;}
  $rel=$e['t']=='film'?($e['date']??$d($e['r']??0)):$d(-3);
  $ins->execute([$e['t'],$en,$e['y'],$e['c'],$e['d'],$e['g'],$e['a'],$xe,$e['l']??'',$e['ar']??'',$rel,$pic(''),$pic('-bg'),$e['s']??'',$e['pop']??0,$ru,$kk,$xr,$xk,$gr,$gk,$e['f']??0,$e['k'],$e['tags'],$e['dr']??'',$e['wr']??'',$e['st']??'',($e['im']??0)?:null]);
  $id=(int)$db->lastInsertId();
  if($e['t']!='film'){$dates=!empty($e['sd'])?[$nx($e['sd'])]:array_map($d,$e['o']??[3]);
   foreach($e['v']??[2] as $vi)if($v=vid($vi))foreach($dates as $dt)$isn->execute([$id,$v,$dt.' '.($e['tm']??'19:00'),$e['p']??5000,'']);}}
 $db->exec("UPDATE events SET featured=1 WHERE slug IN ('dune2','dune3','hunger','zootopia2','altynzhebe','classical','qyz','nauryz') AND featured <> 1");
 $demo=[['BAKR - Shymkent','BAKR — большой сольный концерт','BAKR — Шымкенттегі концерт',20,'2026-12-19 20:00',13200,120,'BAKR'],['The Neighbourhood - World Tour II','The Neighbourhood — World Tour II','The Neighbourhood — World Tour II',3,'2027-07-01 19:00',30000,120,'The Neighbourhood']];
 foreach($demo as $z){$find->execute([$z[0]]);if($find->fetch())continue;$db->prepare("INSERT INTO events(type,title,title_ru,title_kk,duration,age,artist,descr,descr_ru,descr_kk,season,poster) VALUES('concert',?,?,?,?,?,?,?,?,?,?,?)")->execute([$z[0],$z[1],$z[2],$z[6],'12+',$z[7],'Demo event','Учебный пример','Оқу үлгісі','','posters/jazz.svg']);$isn->execute([$db->lastInsertId(),vid($z[3]),$z[4],$z[5], '']);}
 foreach((meta('seed')?[]:[22=>'theatre',21=>'festival']) as $vi=>$typ){$eid=$db->query("SELECT id FROM events WHERE type=".$db->quote($typ)." LIMIT 1")->fetchColumn();if($eid)$isn->execute([$eid,vid($vi),date('Y-m-d',strtotime('+5 days')).' 19:00',8000,'']);}
 meta('seed',$seedVersion);$db->commit();meta('topup','');}

// User-supplied artwork migration, independent of catalogue/seat migration.
if(meta('artwork')!=='15'){
 $art=$db->prepare('UPDATE events SET poster=?,backdrop=? WHERE slug=? OR title=?');
 foreach(['openmic'=>'Арзан психологтар','mar8comedy'=>'О сұрақ','standup'=>'Ne angime','spider-demo'=>'Spider-Man: Beyond the Spider-Verse','neighbourhood'=>'The Neighbourhood - World Tour II'] as $slug=>$title){
  $art->execute(['uploads/'.$slug.'.jpg','uploads/'.$slug.'-bg.jpg',$slug,$title]);
 }
 meta('artwork','15');
}

// AI illustrations only replace old placeholder artwork.
if(meta('ai_artwork')!=='16'){
 $ai=$db->prepare("UPDATE events SET poster=?,backdrop=? WHERE slug=? AND (poster IS NULL OR poster='' OR poster LIKE 'posters/%')");
 foreach(['jazz','classical','filmmusic','gala','swan','nutcracker','derby','hockey','circus'] as $k)$ai->execute(['uploads/'.$k.'.jpg','uploads/'.$k.'-bg.jpg',$k]);
 meta('ai_artwork','16');
}

// v18: supplied anime artwork and distinct local fallback posters.
if(meta('artwork18')!=='18'){
 $db->prepare("UPDATE events SET poster=?,backdrop=? WHERE slug='anime-demo'")->execute(['uploads/anime-demo.jpg','uploads/anime-demo-bg.jpg']);
 foreach($CATALOG as $e){$k=$e['k'];$path=is_file(__DIR__.'/uploads/'.$k.'.jpg')?'uploads/'.$k.'.jpg':'posters/'.$k.'.svg';if(is_file(__DIR__.'/'.$path))$db->prepare("UPDATE events SET poster=? WHERE slug=? AND (poster IS NULL OR poster='' OR (poster LIKE 'posters/%' AND poster<>?))")->execute([$path,$k,$path]);}
 meta('artwork18','18');
}

}
// 3) daily top-up: cinemas always have sessions for the coming week, other events never run out of dates
function film_venues($id){global $NEWCIN;$A=[17,18,19,1,8,9];$S=[4,11];$H=[7,13];$o=[];$o[]=$A[$id%6];$o[]=$A[($id+1)%6];$o[]=$S[$id%2];if($id%3==0)$o[]=$S[($id+1)%2];$o[]=$H[$id%2];foreach($NEWCIN as $n=>$vi)if(($id+$n)%3!=0)$o[]=$vi;return array_filter(array_map('vid',array_unique($o)));}
function film_slots($id,$vi){$P=['10:00','12:30','14:45','17:10','19:30','21:50'];$r=($id*2+$vi)%3;$P=array_merge(array_slice($P,$r),array_slice($P,0,$r));
 $pick=(($id+$vi)%2)?[0,2,3,5]:[0,2,4];$o=[];foreach($pick as $k=>$i){$tm=$P[$i%6];$o[]=$tm;}sort($o);return $o;}
