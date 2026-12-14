<?php
require __DIR__.'/inc.php';
$c=$_GET['c']??'';if(is_string($c)&&($c===''||isset($CITYLIST[$c])))$_SESSION['city']=$c;
// Accept only relative local PHP routes within this application.
$back=$_GET['back']??'';$base=rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'])),'/');
$path=is_string($back)?parse_url($back,PHP_URL_PATH):null;
if(!is_string($path)||str_contains($back, chr(92))||preg_match('~[\x00-\x20]~',$back)||!str_starts_with($path,$base.'/')||!preg_match('~^[a-z_]+\.php$~D',substr($path,strlen($base)+1))||str_contains($back,'//'))$back='index.php';
header('Location: '.$back);exit;
