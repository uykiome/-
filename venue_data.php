<?php
// Verified names and addresses; coordinates are inherited approximations and layouts are illustrative.
function verified_venues(): array {
 return [
 'Lumiera Cinema - Hall 4'=>['Lumiera Cinema (ЦУМ), зал 4','пр. Абылай хана, 62'],
 'Chaplin MEGA Alma-Ata - Hall 8'=>['Chaplin MEGA Alma-Ata, зал 8','ул. Розыбакиева, 247А'],
 'Kinopark 11 IMAX Esentai - Hall 1'=>['Kinopark 11 IMAX Esentai, зал 1','пр. Аль-Фараби, 77/8'],
 'Cinema Hall 1'=>['Kinoforum 15 (Forum Almaty)','ул. Сейфуллина, 617'],
 'Alatau Cinema'=>['Kinoplexx 12 Alatau Plaza','ул. Ырысты, 46/4'],
 'Samal Cinema'=>['Cinemax Dostyk Multiplex','мкр. Самал-2, 111'],
 'Cinema Hall 2'=>['Kinopark 7 IMAX Keruen','ул. Достык, 9'],
 'Saryarka Cinema'=>['Chaplin Khan Shatyr','пр. Туран, 37'],
 'Cinema Hall 3'=>['Kinopark 5 Mega Planet','пр. Тауке хана, 13'],
 'Nur Cinema'=>['Kinopark 4 Nauryz Park','пр. Байдибек би, 25'],
 'Abay Opera and Ballet Theatre'=>['Театр оперы и балета имени Абая','ул. Кабанбай батыра, 110'],
 'Karaganda Cinema'=>['Сарыжайлау','пр. Бухар Жырау, 32'],
 'Almaty Arena'=>['Almaty Arena','мкр. Нуркент, 7'],
 'Halyk Arena'=>['Halyk Arena','Кульджинский тракт, 2Д'],
 'Palace of the Republic'=>['Дворец Республики','пр. Достык, 56']
 ];
}
function migrate_venues(): void {
 global $db;
 // Only update known venues in place; placeholders with historical sessions stay untouched.
 $q=$db->prepare('SELECT * FROM venues WHERE name=?');
 $update=$db->prepare('UPDATE venues SET name=?,address=?,verified_address=1 WHERE id=?');
 $busy=$db->prepare('SELECT COUNT(*) FROM sessions WHERE venue_id=?');
 $exists=$db->prepare('SELECT id FROM venues WHERE name=? AND city=? LIMIT 1');
 $insert=$db->prepare('INSERT INTO venues(name,city,address,kind,lat,lng,verified_address) VALUES(?,?,?,?,?,?,1)');
 $known=['Lumiera Cinema - Hall 4','Chaplin MEGA Alma-Ata - Hall 8','Kinopark 11 IMAX Esentai - Hall 1','Abay Opera and Ballet Theatre','Almaty Arena','Halyk Arena','Palace of the Republic'];
 foreach(verified_venues() as $old=>[$name,$address]){
  $q->execute([$old]);foreach($q->fetchAll() as $v){
   $busy->execute([$v['id']]);
   if(in_array($old,$known,true)||!(int)$busy->fetchColumn()){$update->execute([$name,$address,$v['id']]);continue;}
   $exists->execute([$name,$v['city']]);if($exists->fetchColumn())continue;
   $insert->execute([$name,$v['city'],$address,$v['kind'],$v['lat'],$v['lng']]);$id=(int)$db->lastInsertId();
   $db->prepare("INSERT INTO sectors(venue_id,name,mult,color,x,y,rot,nrows,ncols) VALUES(?,'Hall',100,'#5b7fb5',0,0,0,10,12)")->execute([$id]);
  }
 }
 // Historical placeholders remain identifiable and cannot be advertised as verified addresses.
}
