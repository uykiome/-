<?php require 'inc.php';
// search suggestions for the header / listing search box
header('Content-Type: application/json; charset=utf-8');
$q=trim(str_replace(['%','_'],'',$_GET['q']??''));$out=[];
if(mb_strlen($q)>=2){
 foreach(ev('(title LIKE ? OR title_ru LIKE ? OR title_kk LIKE ? OR artist LIKE ? OR director LIKE ? OR stars LIKE ? OR genre LIKE ? OR genre_ru LIKE ? OR genre_kk LIKE ?)','popularity DESC',array_fill(0,9,"%$q%"),6) as $e){
  $sub=cat($e['type']).' · '.gtr($e['genre']);if(!empty($e['nxt']))$sub.=' · '.fdate($e['nxt']);
  $out[]=['id'=>(int)$e['id'],'t'=>tx($e,'title'),'s'=>$sub,'p'=>poster($e)];}}
echo json_encode(['all'=>t('sugg_all'),'none'=>t('none'),'r'=>$out],JSON_UNESCAPED_UNICODE);
