<?php
require_once __DIR__.'/seed.php';
require_once __DIR__.'/venue_data.php';
const NOVA_VERSION='luma-1';
function ensure_column($table,$column,$definition){global $db;$q=$db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');$q->execute([$table,$column]);if(!$q->fetchColumn())$db->exec("ALTER TABLE `$table` ADD `$column` $definition");}
function ensure_index($table,$index,$columns){global $db;$q=$db->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?');$q->execute([$table,$index]);if(!$q->fetchColumn())$db->exec("CREATE INDEX `$index` ON `$table` ($columns)");}
function migrate_database(){global $db;
 ensure_column('events','visibility',"VARCHAR(16) NOT NULL DEFAULT 'active'");
 ensure_column('events','tmdb_rating','DECIMAL(4,2) NULL');ensure_column('events','tmdb_votes','INT NULL');ensure_column('events','cast_json','LONGTEXT NULL');ensure_column('events','release_date_kz','DATE NULL');
 ensure_column('events','demo_schedule','TINYINT NOT NULL DEFAULT 0');ensure_column('sessions','is_demo','TINYINT NOT NULL DEFAULT 0');ensure_column('venues','verified_address','TINYINT NOT NULL DEFAULT 0');
 ensure_column('users','avatar','VARCHAR(255) NULL');
 $db->exec("CREATE TABLE IF NOT EXISTS login_attempts (identity_hash CHAR(64) PRIMARY KEY, attempts INT NOT NULL, window_start BIGINT NOT NULL) ENGINE=InnoDB");
 ensure_index('sessions','idx_sessions_event_date','event_id, starts_at');ensure_index('sessions','idx_sessions_venue_date','venue_id, starts_at');ensure_index('holds','idx_holds_expiry','expires_at');
 // Convert only well-formed legacy dates. Never silently discard invalid historical values.
 foreach([['sessions','starts_at','DATETIME'],['events','release_date','DATE']] as [$table,$col,$type]){
  $q=$db->prepare('SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');$q->execute([$table,$col]);if($q->fetchColumn()==='varchar'){
   $db->exec("UPDATE `$table` SET `$col`=NULL WHERE `$col`='' OR `$col`='0000-00-00'");
   $db->exec("ALTER TABLE `$table` MODIFY `$col` $type NULL");
  }
 }
 seed_catalogue();migrate_venues();
 // Restore only legacy films archived by the obsolete schedule, never hidden events.
 $db->exec("UPDATE events SET demo_schedule=1 WHERE type='film' AND visibility='active'");
 // Archived and manually hidden listings are never automatically reopened.
 // Non-film events are one-off unless the administrator explicitly schedules another date.
 // Existing legacy schedules are retained, not recreated.
 // Keep non-film dates already assigned by the administrator. New demo sessions are clearly marked.
 $db->exec("UPDATE events SET visibility='hidden' WHERE title IN ('Stand-up Night','Open Mic','Anime: Moonlight Journey','Стендап кеші','Ашық микрофон','Аниме: Ай сәулесімен саяхат')");
 // Old TMDB imports stored their votes in an IMDb field. Do not label them IMDb.
 $db->exec('UPDATE events SET tmdb_rating=imdb WHERE tmdb_id IS NOT NULL AND tmdb_rating IS NULL');
 
 $db->exec("UPDATE events SET visibility='incomplete' WHERE tmdb_id IS NOT NULL AND visibility='active' AND (COALESCE(title,'')='' OR COALESCE(poster,'')='' OR (COALESCE(descr,'')='' AND COALESCE(descr_ru,'')='' AND COALESCE(descr_kk,'')='') OR COALESCE(genre,'')='' OR COALESCE(country,'')='' OR year IS NULL)");
 meta('nova_version',NOVA_VERSION);
}
function maintain_schedule(){global $db;
 $now=date('Y-m-d H:i:s');$end=date('Y-m-d',strtotime('+7 days'));
 $db->beginTransaction();try{
  $db->prepare('DELETE FROM holds WHERE expires_at<=?')->execute([time()]);
  $v=$db->query("SELECT DISTINCT v.id FROM venues v WHERE v.verified_address=1 AND EXISTS(SELECT 1 FROM sectors x WHERE x.venue_id=v.id) AND v.name REGEXP 'Cinema|Kinopark|Kinoforum|Kinoplexx|Chaplin|Cinemax|Сарыжайлау' ORDER BY v.id")->fetchAll(PDO::FETCH_COLUMN);
  $list=$db->query("SELECT id,release_date,release_date_kz,type FROM events WHERE visibility='active' AND demo_schedule=1")->fetchAll();
  $add=$db->prepare("INSERT INTO sessions(event_id,venue_id,starts_at,price,fmt,is_demo) SELECT ?,?,?,?,?,1 FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM sessions WHERE event_id=? AND venue_id=? AND starts_at=?)");
  $occupied=$db->prepare('SELECT 1 FROM sessions WHERE venue_id=? AND starts_at BETWEEN ? AND ? LIMIT 1');
  // Rotate titles across slots to prevent the first few films from occupying every venue.
  $idx=0;
  for($d=0;$d<7;$d++){
   $day=date('Y-m-d',strtotime("+$d days"));$eligible=array_values(array_filter($list,fn($e)=>$e['type']==='film'&&(!$e['release_date_kz']&&!$e['release_date']||($e['release_date_kz']?:$e['release_date'])<=$day)));
   if(!$eligible)continue;
   $idx=(int)date('z',strtotime($day))*count($v)*5;
   foreach($v as $venue)foreach(['10:00:00','13:00:00','16:00:00','19:00:00','22:00:00'] as $tm){$dt="$day $tm";$e=$eligible[$idx++%count($eligible)];if($dt<=$now)continue;
    $occupied->execute([$venue,date('Y-m-d H:i:s',strtotime($dt)-3*3600+1),date('Y-m-d H:i:s',strtotime($dt)+3*3600-1)]);if($occupied->fetchColumn())continue;
    $id=(int)$e['id'];$add->execute([$id,$venue,$dt,2500+500*(($id+$d)%3),'2D',$id,$venue,$dt]);
   }
  }
  // A finished one-off event is archived; rolling demo films remain in the catalogue.
  $db->exec("UPDATE events SET visibility='archived' WHERE visibility='active' AND demo_schedule=0 AND EXISTS(SELECT 1 FROM sessions s WHERE s.event_id=events.id) AND NOT EXISTS(SELECT 1 FROM sessions s WHERE s.event_id=events.id AND s.starts_at>=NOW()) AND (release_date IS NULL OR release_date<=CURDATE())");
  meta('topup',date('Y-m-d'));$db->commit();
 }catch(Throwable $e){$db->rollBack();throw $e;}
}
function maintain_nova($force=false){global $db;
 $upgrade=meta('nova_version')!==NOVA_VERSION;$daily=meta('topup')!==date('Y-m-d');if(!$upgrade&&!$daily&&!$force)return;
 if((int)$db->query("SELECT GET_LOCK('nova_maintenance', 3)")->fetchColumn()!==1){if($upgrade)throw new RuntimeException('Database upgrade busy');return;}
 try{if(meta('nova_version')!==NOVA_VERSION)migrate_database();if($upgrade||$force||meta('topup')!==date('Y-m-d'))maintain_schedule();}finally{$db->query("SELECT RELEASE_LOCK('nova_maintenance')");}
}
