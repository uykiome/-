<?php
require 'inc.php';
if(empty($_SESSION['u'])){$_SESSION['next']='account.php';header('Location: auth.php');exit;}
$uid=(int)$_SESSION['u']['id'];$err='';
$q=$db->prepare('SELECT id,name,email,phone,card_last4,card_brand,card_exp,avatar,pass FROM users WHERE id=?');$q->execute([$uid]);$me=$q->fetch();
if(!$me){unset($_SESSION['u']);header('Location: auth.php');exit;}
$tab=$_GET['tab']??'profile';if(!in_array($tab,['profile','preferences','payment','favorites'],true))$tab='profile';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(isset($_POST['save_profile'])){
  $name=trim($_POST['name']??'');$phone=trim($_POST['phone']??'');$avatar=$me['avatar'];
  if(!$name||mb_strlen($name)>100||($phone&&!preg_match('/^\+?[0-9 ()-]{7,24}$/D',$phone)))$err=tr3('Деректерді тексеріңіз.','Проверьте имя и телефон.','Check your name and phone.');
  $file=$_FILES['avatar']??null;if(!$err&&$file&&$file['error']!==UPLOAD_ERR_NO_FILE){
   $type=$file['error']===UPLOAD_ERR_OK&&$file['size']<=3000000&&is_uploaded_file($file['tmp_name'])?@getimagesize($file['tmp_name']):false;
   $ext=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'][$type[2]??0]??null;
   if(!$ext)$err=tr3('JPG, PNG немесе WebP (3 МБ дейін).','Выберите JPG, PNG или WebP до 3 МБ.','Choose JPG, PNG or WebP up to 3 MB.');
   else{$avatar='uploads/avatar-'.bin2hex(random_bytes(12)).'.'.$ext;if(!move_uploaded_file($file['tmp_name'],__DIR__.'/'.$avatar))$err=tr3('Файл сақталмады.','Не удалось сохранить файл.','Could not save file.');}
  }
  if(!$err){$db->prepare('UPDATE users SET name=?,phone=?,avatar=? WHERE id=?')->execute([$name,$phone,$avatar,$uid]);$_SESSION['u']['name']=$name;$_SESSION['u']['avatar']=$avatar;header('Location: account.php?saved=1');exit;}
 }
 if(isset($_POST['change_password'])){
  $old=$_POST['old_password']??'';$new=$_POST['new_password']??'';
  if(!password_verify($old,$me['pass'])||strlen($new)<8||strlen($new)>72)$err=tr3('Құпиясөздерді тексеріңіз (8 таңбадан кем емес).','Проверьте пароли (новый — не менее 8 символов).','Check passwords (new password at least 8 characters).');
  else{$db->prepare('UPDATE users SET pass=? WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$uid]);session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(32));header('Location: account.php?saved=1');exit;}
 }
 if(isset($_POST['remove_card'])){$db->prepare('UPDATE users SET card_last4=NULL,card_brand=NULL,card_exp=NULL WHERE id=?')->execute([$uid]);header('Location: account.php?tab=payment');exit;}
}
head(tr3('Баптаулар','Настройки','Settings'));
?>
<section class="nova-account">
 <h1><?=tr3('Баптаулар','Настройки','Settings')?></h1>
 <nav class="account-tabs" aria-label="<?=t('profile')?>"><?php foreach(['profile'=>tr3('Аккаунт','Аккаунт','Account'),'preferences'=>tr3('Баптаулар','Настройки','Preferences'),'payment'=>tr3('Төлем','Оплата','Payment'),'favorites'=>t('favs')] as $key=>$label): ?><a href="?tab=<?=$key?>" class="<?=$tab===$key?'on':''?>"><?=h($label)?></a><?php endforeach ?><a href="mytickets.php"><?=t('my')?></a></nav>
 <?php if(isset($_GET['saved'])): ?><p class="ok" role="status"><?=tr3('Өзгерістер сақталды.','Изменения сохранены.','Changes saved.')?></p><?php endif ?>
 <?php if($err): ?><p class="err" role="alert"><?=h($err)?></p><?php endif ?>
 <?php if($tab==='profile'): ?>
 <section class="account-section"><h2><?=tr3('Сіздің профиліңіз','Ваш профиль','Your profile')?></h2>
 <form method="post" enctype="multipart/form-data" class="profile-layout"><div class="profile-form-new">
 <label><?=t('name')?><input name="name" required maxlength="100" value="<?=h($me['name'])?>" autocomplete="name"></label>
 <label><?=t('phone')?><input name="phone" type="tel" maxlength="24" value="<?=h($me['phone'])?>" autocomplete="tel" placeholder="+7"></label>
 <button class="btn" name="save_profile" value="1"><?=ico('check',16)?> <?=tr3('Өзгерістерді сақтау','Сохранить изменения','Save changes')?></button></div>
 <div class="profile-photo"><label class="avatar-label"><?=tr3('Профиль фотосы','Фото профиля','Profile photo')?><span class="profile-avatar"><?php if($me['avatar']): ?><img src="<?=h($me['avatar'])?>" alt=""><?php else: ?><?=h(mb_strtoupper(mb_substr($me['name'],0,1)))?><?php endif ?></span></label><label class="avatar-upload"><?=ico('plus',14)?> <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" aria-label="<?=tr3('Фото жүктеу','Загрузить фото','Upload photo')?>"></label></div></form></section>
 <section class="account-section"><h2>Email</h2><div class="settings-row"><div><?=h($me['email'])?><small><?=tr3('Негізгі электрондық пошта','Основной адрес электронной почты','Primary email address')?></small></div></div></section>
 <section class="account-section"><h2><?=tr3('Құпиясөз және қауіпсіздік','Пароль и безопасность','Password and security')?></h2><details class="settings-row"><summary><?=ico('lock',16)?> <?=tr3('Құпиясөзді өзгерту','Изменить пароль','Change password')?></summary><form method="post" class="profile-form-new" style="margin-top:14px"><label><?=tr3('Ағымдағы құпиясөз','Текущий пароль','Current password')?><input name="old_password" type="password" required autocomplete="current-password"></label><label><?=tr3('Жаңа құпиясөз','Новый пароль','New password')?><input name="new_password" type="password" required minlength="8" autocomplete="new-password"></label><button class="btn" name="change_password" value="1"><?=t('save')?></button></form></details></section>
 <?php elseif($tab==='preferences'): ?>
 <section class="account-section"><h2><?=tr3('Сыртқы көрініс','Внешний вид','Appearance')?></h2><div class="settings-row"><div><?=t('theme')?></div><button type="button" class="ghost" onclick="document.getElementById('theme').click()"><?=tr3('Тақырыпты ауыстыру','Сменить тему','Switch theme')?></button></div><div class="settings-row"><div><?=tr3('Интерфейс тілі','Язык интерфейса','Interface language')?></div><div class="langs"><?php foreach(['kk','ru','en'] as $lang): ?><a class="<?=$L===$lang?'on':''?>" href="?tab=preferences&amp;lang=<?=$lang?>"><?=$lang?></a><?php endforeach ?></div></div></section>
 <section class="account-section"><h2><?=t('notif')?></h2><?php $n=$db->prepare('SELECT text,created FROM notes WHERE user_id=? ORDER BY id DESC LIMIT 30');$n->execute([$uid]);$notes=$n->fetchAll();foreach($notes as $note): ?><div class="settings-row"><div><?=h($note['text'])?><small><?=h($note['created'])?></small></div></div><?php endforeach;if(!$notes)echo '<p class="muted">'.tr3('Хабарламалар жоқ','Нет уведомлений','No notifications').'</p>'; ?></section>
 <?php elseif($tab==='payment'): ?>
 <section class="account-section"><h2><?=tr3('Төлем тәсілдері','Способы оплаты','Payment methods')?></h2><p class="muted"><?=tr3('Бұл оқу жобасында төлем үлгілік режимде жүргізіледі. Нақты карта деректерін енгізбеңіз.','Оплата в учебном проекте демонстрационная. Не вводите данные настоящих карт.','This educational project uses demo payments. Do not enter real card details.')?></p><?php if($me['card_last4']): ?><div class="settings-row"><b><?=h($me['card_brand'])?> •••• <?=h($me['card_last4'])?></b><form method="post"><button class="ghost" name="remove_card" value="1"><?=tr3('Өшіру','Удалить','Remove')?></button></form></div><?php endif ?></section>
 <?php else: ?>
 <section class="account-section" id="favorites"><h2><?=t('favs')?></h2><?php $fq=$db->prepare("SELECT e.* FROM favorites f JOIN events e ON e.id=f.event_id WHERE f.user_id=? AND e.visibility='active' ORDER BY e.id DESC");$fq->execute([$uid]);$favorites=$fq->fetchAll(); ?><p id="favorites-empty" <?=$favorites?'hidden':''?>><?=tr3('Әзірге таңдаулылар жоқ.','Пока нет избранных мероприятий.','No favorites yet.')?></p><div class="tgrid"><?php foreach($favorites as $event)card($event); ?></div></section>
 <?php endif ?>
 <section class="account-section"><div class="settings-row"><div><b><?=t('my')?></b><small><?=tr3('Сатып алынған билеттер','Купленные билеты и история','Purchased tickets and history')?></small></div><a href="mytickets.php" class="ghost"><?=t('my')?> →</a></div><?php if(is_staff()): ?><div class="settings-row"><div><?=tr3('Басқару панелі','Панель управления','Administration')?></div><a href="admin.php" class="ghost">Admin →</a></div><?php endif ?><div class="settings-row"><div><?=t('logout')?></div><form method="post" action="auth.php"><button class="ghost" name="out" value="1"><?=t('logout')?></button></form></div></section>
</section><?php foot(); ?>
