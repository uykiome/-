<?php
// CLI only. Never place credentials in the project or in the browser.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$token=trim(getenv('TMDB_READ_TOKEN')?:'');$key=trim(getenv('TMDB_API_KEY')?:'');
if(!$token&&!$key){fwrite(STDERR,"Set TMDB_READ_TOKEN (API Read Access Token) or TMDB_API_KEY (v3 key).\n");exit(1);}
require __DIR__.'/db.php';require __DIR__.'/maintenance.php';
function tmdb(string $path,array $params=[]): array {
 global $token,$key;
 if(!$token)$params['api_key']=$key; // v3 keys are supported for existing installations
 $url='https://api.themoviedb.org/3/'.$path.'?'.http_build_query($params);
 for($attempt=0;$attempt<4;$attempt++){
  $header="Accept: application/json\r\n".($token?"Authorization: Bearer $token\r\n":'');
  $ctx=stream_context_create(['http'=>['timeout'=>20,'ignore_errors'=>true,'header'=>$header,'follow_location'=>0]]);
  $raw=@file_get_contents($url,false,$ctx);$code=0;
  foreach($http_response_header??[] as $line)if(preg_match('~^HTTP/\S+ (\d+)~',$line,$m))$code=(int)$m[1];
  if($code===200&&$raw!==false){$data=json_decode($raw,true,512,JSON_THROW_ON_ERROR);if(is_array($data))return $data;}
  if(in_array($code,[401,403]))throw new RuntimeException('TMDB authorization failed (HTTP '.$code.'). Check the token/key.',401);
  if($code!==429&&$code<500&&$code!==0)throw new RuntimeException('TMDB HTTP '.$code.' for '.$path);
  if($attempt<3){$wait=2**$attempt;foreach($http_response_header??[] as $line)if(preg_match('/^Retry-After:\s*(\d+)/i',$line,$m))$wait=max($wait,min(30,(int)$m[1]));sleep($wait);}
 }
 throw new RuntimeException('TMDB unavailable (HTTP '.$code.') for '.$path);
}
function movie_translation(array $movie,string $lang,string $country):array {
 $all=$movie['translations']['translations']??[];
 foreach($all as $x)if(($x['iso_639_1']??'')===$lang&&($x['iso_3166_1']??'')===$country)return $x['data']??[];
 foreach($all as $x)if(($x['iso_639_1']??'')===$lang)return $x['data']??[];return [];
}
function translated_genres(array $names,int $index):string {global $GENRES;return implode(', ',array_map(fn($g)=>isset($GENRES[$g])?explode('|',$GENRES[$g])[$index]:$g,$names));}
function tmdb_age(array $movie):array {
 $kz=null;$age='';
 foreach($movie['release_dates']['results']??[] as $r)if(($r['iso_3166_1']??'')==='KZ')foreach($r['release_dates']??[] as $x){if(in_array($x['type']??0,[2,3],true)&&!empty($x['release_date'])){$d=substr($x['release_date'],0,10);if(!$kz||$d<$kz)$kz=$d;}if(preg_match('/^(?:0|6|12|14|16|18|21)\+?$/',trim($x['certification']??''),$m))$age=rtrim($m[0],'+').'+';}
 // Never misrepresent a US certification as Kazakhstan's legal rating.
 return [$kz,$age];
}
function sync_movie(int $id,?int $existing,array $config):bool {
 global $db;
 $m=tmdb('movie/'.$id,['language'=>'kk-KZ','append_to_response'=>'credits,videos,release_dates,translations','include_video_language'=>'kk,ru,en']);
 $en=movie_translation($m,'en','US');$ru=movie_translation($m,'ru','RU');$kk=movie_translation($m,'kk','KZ');
 $title=($en['title']??'')?:($m['original_title']??$m['title']??'');$descr=$en['overview']??'';
 $ruTitle=$ru['title']??'';$kkTitle=$kk['title']??'';$ruDesc=$ru['overview']??'';$kkDesc=$kk['overview']??'';
 // Original editorial Kazakh summary for the film specifically reported in the audit.
 if($id===280){$kkTitle=$kkTitle?:'Терминатор 2: Қиямет күні';$kkDesc=$kkDesc?:'Болашақтан келген T-1000 Джон Коннорды жоюға ұмтылады. Қайта бағдарламаланған терминатор Джон мен анасы Сараны қорғап, адамзаттың тағдырын өзгертуге тырысады.';}
 $genres=[]; // TMDB genre IDs are stable across locales
 $genreIds=[28=>'Action',12=>'Adventure',16=>'Animation',35=>'Comedy',80=>'Crime',99=>'Documentary',18=>'Drama',10751=>'Family',14=>'Fantasy',36=>'History',27=>'Horror',10402=>'Music',9648=>'Mystery',10749=>'Romance',878=>'Science Fiction',10770=>'TV Movie',53=>'Thriller',10752=>'War',37=>'Western'];
 foreach($m['genres']??[] as $g)if(isset($genreIds[$g['id']]))$genres[]=$genreIds[$g['id']];
 $crew=$m['credits']['crew']??[];$names=fn($rows)=>implode(', ',array_unique(array_filter(array_column($rows,'name'))));
 $director=$names(array_filter($crew,fn($x)=>($x['job']??'')==='Director'));$writers=$names(array_filter($crew,fn($x)=>in_array($x['job']??'',['Writer','Screenplay','Story'],true)));
 $cast=array_map(fn($x)=>['name'=>$x['name'],'role'=>$x['character']??'','tmdb_id'=>$x['id']],array_slice($m['credits']['cast']??[],0,12));
 $videos=array_values(array_filter($m['videos']['results']??[],fn($v)=>($v['site']??'')==='YouTube'&&($v['type']??'')==='Trailer'&&preg_match('/^[a-zA-Z0-9_-]{11}$/',$v['key']??'')));
 usort($videos,fn($a,$b)=>((int)($b['official']??false))<=>((int)($a['official']??false)) ?: array_search($a['iso_639_1']??'', ['kk','ru','en',''],true)<=>array_search($b['iso_639_1']??'', ['kk','ru','en',''],true));
 $image=$config['images']??[];$base=$image['secure_base_url']??'https://image.tmdb.org/t/p/';$bgSize=in_array('w1920',$image['backdrop_sizes']??[],true)?'w1920':'original';
 $img=fn($path,$size)=>$path?$base.$size.$path:null;
 [$kz,$age]=tmdb_age($m);$release=$m['release_date']??'';
 if(!$existing){$q=$db->prepare('SELECT id FROM events WHERE tmdb_id=?');$q->execute([$id]);$existing=$q->fetchColumn()?:null;}
 $fields=['title'=>$title,'title_ru'=>$ruTitle,'title_kk'=>$kkTitle,'descr'=>$descr,'descr_ru'=>$ruDesc,'descr_kk'=>$kkDesc,'duration'=>(int)($m['runtime']??0)?:null,'year'=>$release?(int)substr($release,0,4):null,'release_date'=>$release?:null,'release_date_kz'=>$kz,'age'=>$age,'genre'=>implode(', ',$genres),'genre_ru'=>translated_genres($genres,0),'genre_kk'=>translated_genres($genres,1),'country'=>implode(', ',array_column($m['production_countries']??[],'iso_3166_1')),'langs'=>implode(', ',array_column($m['spoken_languages']??[],'english_name')),'director'=>$director,'writers'=>$writers,'stars'=>$names($cast),'cast_json'=>$cast?json_encode($cast,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR):null,'poster'=>$img($m['poster_path']??null,'w500'),'backdrop'=>$img($m['backdrop_path']??null,$bgSize),'trailer_url'=>$videos?'https://www.youtube.com/watch?v='.$videos[0]['key']:null,'tmdb_rating'=>($m['vote_count']??0)>0?($m['vote_average']??null):null,'tmdb_votes'=>$m['vote_count']??0];
 $db->beginTransaction();try{
  if(!$existing){$db->prepare("INSERT INTO events(type,title,tmdb_id,visibility,demo_schedule) VALUES('film',?,?,'incomplete',1)")->execute([$title,$id]);$existing=(int)$db->lastInsertId();}
  $current=$db->prepare('SELECT * FROM events WHERE id=? FOR UPDATE');$current->execute([$existing]);$old=$current->fetch();
  $set=['tmdb_id=?'];$vals=[$id];foreach($fields as $k=>$val){if($val===null||$val==='')continue; // never overwrite with a missing API value
   // Preserve human-curated translations and locally uploaded artwork.
   if((str_ends_with($k,'_kk')&&!empty($old[$k]))||(in_array($k,['poster','backdrop'],true)&&str_starts_with($old[$k]??'','uploads/')))continue;
   $set[]="$k=?";$vals[]=$val;}
  $vals[]=$existing;$db->prepare('UPDATE events SET '.implode(',',$set).' WHERE id=?')->execute($vals);
  $current->execute([$existing]);$after=$current->fetch();$complete=!empty($after['title'])&&!empty($after['poster'])&&(!empty($after['descr'])||!empty($after['descr_ru'])||!empty($after['descr_kk']))&&!empty($after['genre'])&&!empty($after['year'])&&!empty($after['country']);
  if(in_array($after['visibility'],['active','incomplete'],true))$db->prepare('UPDATE events SET visibility=?,demo_schedule=1 WHERE id=?')->execute([$complete?'active':'incomplete',$existing]);
  $db->commit();return $complete;
 }catch(Throwable $e){$db->rollBack();throw $e;}
}
try{
 $config=tmdb('configuration'); // Fail immediately on invalid credentials; no partial DB updates.
 maintain_nova();$ok=0;$failed=0;$incomplete=0;$seen=[];
 $limit=max(0,min(100,(int)($argv[1]??50)));$single=isset($argv[2])?(int)$argv[2]:null;
 $run=function($id,$eid=null)use(&$ok,&$failed,&$incomplete,&$seen,$config){if(isset($seen[$id]))return;$seen[$id]=true;try{if(sync_movie((int)$id,$eid,$config)){$ok++;echo "OK TMDB #$id\n";}else{$incomplete++;echo "Incomplete TMDB #$id (hidden)\n";}}catch(Throwable $e){if($e->getCode()===401)throw $e;$failed++;fwrite(STDERR,"TMDB #$id: ".$e->getMessage()."\n");}};
 if($single){$run($single);}else{
 foreach($db->query("SELECT id,title,year,tmdb_id FROM events WHERE type='film' AND visibility NOT IN ('hidden','archived')")->fetchAll() as $e){$id=$e['tmdb_id'];if(!$id){$params=['query'=>$e['title'],'language'=>'en-US'];if($e['year'])$params['year']=$e['year'];try{$matches=tmdb('search/movie',$params)['results']??[];foreach($matches as $m){if(strcasecmp($m['title'],$e['title'])===0||strcasecmp($m['original_title'],$e['title'])===0){$id=$m['id'];break;}}}catch(Throwable $x){if($x->getCode()===401)throw $x;$failed++;fwrite(STDERR,"Search failed: ".$e['title']."\n");continue;}}if($id)$run($id,(int)$e['id']);else echo 'No match: '.$e['title']."\n";}
 $added=0;foreach([['now_playing','KZ'],['upcoming','KZ'],['now_playing',''],['upcoming','']] as [$list,$region]){for($page=1;$page<=5&&$added<$limit;$page++){$params=['language'=>'en-US','page'=>$page];if($region)$params['region']=$region;$result=tmdb('movie/'.$list,$params);foreach($result['results']??[] as $m){if($added>=$limit)break;if(isset($seen[$m['id']]))continue;$run($m['id']);$added++;}if($page>=($result['total_pages']??1))break;}}
 }
 maintain_nova(true);echo "Complete: $ok; incomplete: $incomplete; failed: $failed. Demo schedule refreshed.\n";exit($failed?2:0);
}catch(Throwable $e){fwrite(STDERR,'Import stopped: '.$e->getMessage()."\n");exit(1);}
