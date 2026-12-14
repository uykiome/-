<?php require 'inc.php';
// toggle a favourite from the heart on a card (fetch only; the custom header blocks cross-site form posts)
if($_SERVER['REQUEST_METHOD']==='GET'){header('Location: account.php#favorites');exit;}
header('Content-Type: application/json');
if($_SERVER['REQUEST_METHOD']!=='POST'||($_SERVER['HTTP_X_REQUESTED_WITH']??'')!=='fetch'){http_response_code(400);exit('{}');}
$u=$_SESSION['u']??null;if(!$u){http_response_code(401);exit('{"login":1}');}
$id=(int)($_POST['id']??0);$c=$db->prepare('SELECT 1 FROM events WHERE id=? AND visibility=\'active\'');$c->execute([$id]);if(!$c->fetch()){http_response_code(404);exit('{}');}
$d=$db->prepare('DELETE FROM favorites WHERE user_id=? AND event_id=?');$d->execute([$u['id'],$id]);$on=!$d->rowCount();
if($on)$db->prepare('INSERT IGNORE INTO favorites VALUES(?,?)')->execute([$u['id'],$id]);
$n=$db->prepare('SELECT COUNT(*) FROM favorites WHERE user_id=?');$n->execute([$u['id']]);
echo json_encode(['on'=>$on,'n'=>(int)$n->fetchColumn()]);
