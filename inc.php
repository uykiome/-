<?php
date_default_timezone_set('Asia/Almaty');
if(PHP_SAPI!=='cli')header('Referrer-Policy: no-referrer');
function base_url(){ $url=rtrim(getenv('NOVA_BASE_URL')?:'','/');if($url && preg_match('~^https?://[a-z0-9.:-]+(?:/[a-z0-9_-]+)*$~iD',$url))return $url;return 'http://localhost'.rtrim(dirname($_SERVER['SCRIPT_NAME']??'/afishaf/index.php'),'/');}
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
ini_set('session.use_strict_mode','1');
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['csrf'], (string)($_POST['csrf']??$_SERVER['HTTP_X_CSRF_TOKEN']??''))) {http_response_code(403);exit('Invalid CSRF token');}
require __DIR__.'/db.php';
require_once __DIR__.'/maintenance.php';
require_once __DIR__.'/icons.php';
maintain_nova();
if(isset($_SESSION['u'])){$q=$db->prepare('SELECT role,avatar FROM users WHERE id=?');$q->execute([$_SESSION['u']['id']]);$row=$q->fetch();if($row){$_SESSION['u']['role']=$row['role'];$_SESSION['u']['avatar']=$row['avatar'];}else unset($_SESSION['u']);}
function buyer_id(){return $_SESSION['u']['id']??($_SESSION['guest_id']??= -random_int(1,PHP_INT_MAX));}
function tr3($kk,$ru,$en){global $L;return $L==='kk'?$kk:($L==='ru'?$ru:$en);}
function session_price($s){$p=(int)$s['price'];if(($s['type']??'')!=='film')return $p;$hours=(strtotime($s['starts_at'])-time())/3600;return $p+($hours<3?500:($hours<24?300:0));}
ob_start(function($html){if(!str_contains($html,'<!doctype html>'))return $html;return preg_replace_callback('~<form\b[^>]*method=["\']?post["\']?[^>]*>~i',fn($m)=>$m[0].'<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">',$html);}); // admin, demo catalogue, posters, sessions (see seed.php)
if(isset($_GET['lang'])&&in_array($_GET['lang'],['kk','ru','en']))$_SESSION['lang']=$_GET['lang'];
$L=$_SESSION['lang']??'kk';
$raw=<<<'RAW'
home|Басты бет|Главная|Home
films|Фильмдер|Фильмы|Films
concerts|Концерттер|Концерты|Concerts
search|Атауы немесе әртіс|Название или артист|Title or artist
all|Барлығы|Все|All
genre|Жанр|Жанр|Genre
sort|Сұрыптау|Сортировка|Sort
date|Күні|Дата|Date
find|Табу|Найти|Find
new_week|Осы аптаның жаңалары|Новинки этой недели|New this week
pop_films|Танымал фильмдер|Популярные фильмы|Popular films
up_conc|Алдағы концерттер|Предстоящие концерты|Upcoming concerts
soon|Жақында экранда|Скоро на экранах|Coming soon
login|Кіру|Войти|Log in
register|Тіркелу|Регистрация|Sign up
logout|Шығу|Выйти|Log out
my|Менің билеттерім|Мои билеты|My tickets
buy|Сатып алу|Купить|Buy
total|Барлығы|Итого|Total
free|Бос|Свободно|Available
booked|Бос емес|Занято|Booked
chosen|Таңдалған|Выбрано|Selected
tickets|Таңдалған билеттер|Выбранные билеты|Selected tickets
time|Сеанс уақыты|Время сеанса|Session time
row|қатар|ряд|row
seat|орын|место|seat
fav|Таңдаулыға қосу|В избранное|Add to favorites
favs|Таңдаулылар|Избранное|Favorites
contact|Сұрақ қою|Задать вопрос|Ask a question
send|Жіберу|Отправить|Send
name|Аты-жөні|Имя|Name
pass|Құпиясөз|Пароль|Password
phone|Телефон|Телефон|Phone
country|Ел|Страна|Country
langs|Тілдері|Языки|Languages
venue|Орны|Место|Venue
screen|ЭКРАН / САХНА|ЭКРАН / СЦЕНА|SCREEN / STAGE
s_pop|Танымалдығы|Популярность|Popularity
s_date|Күні бойынша|По дате|By date
s_new|Жаңалығы|По новизне|Newest
s_price|Бағасы бойынша|По цене|By price
none|Ештеңе табылмады|Ничего не найдено|Nothing found
taken|Орын бос емес, қате таңдалды немесе брондау уақыты өтті|Место занято, выбрано неверно или время брони истекло|Seat is taken, invalid, or the reservation expired
need|Жалғастыру|Продолжить|Continue
pick|Орындарды таңдаңыз|Выберите места|Pick seats
sent|Хабарлама жіберілді|Сообщение отправлено|Message sent
bad|Қате email немесе құпиясөз|Неверный email или пароль|Wrong email or password
ok|Билеттер сатып алынды|Билеты куплены|Tickets purchased
no_ses|Сеанстар жоқ|Сеансов нет|No sessions
map|Карта|Карта|Map
nf|Бет табылмады|Страница не найдена|Page not found
rev|Пікірлер|Отзывы|Reviews
rate|Баға|Оценка|Rating
org_r|Ұйымдастыру|Организация|Organization
only_used|Пікірді іс-шараға келген қонақтар ғана қалдыра алады|Отзыв могут оставить только посетители с подтверждённым визитом|Only attendees can review
c_newyear|Жаңа жыл|Новый год|New Year
c_today|Бүгін қайда барамыз?|Куда сходить сегодня?|What is on today?
c_wk|Демалысқа идеялар|Идеи на выходные|Weekend ideas
c_cheap|5 000 ₸ дейінгі билеттер|Билеты до 5 000 ₸|Tickets under 5,000 ₸
c_fr|Достар компаниясына|Для компании друзей|For a group of friends
c_new|Кино жаңалықтары|Новинки кино|New films
trend|Апта трендтері|Тренды недели|Trends of the week
all_y|Барлық іс-шаралар|Все события|All events
hall|Зал|Зал|Hall
parterre|Партер|Партер|Parterre
balcony|Балкон|Балкон|Balcony
lab_screen|ЭКРАН|ЭКРАН|SCREEN
lab_stage|САХНА|СЦЕНА|STAGE
lab_field|АЛАҢ|ПОЛЕ|FIELD
lab_arena|АРЕНА|АРЕНА|ARENA
botfb|Хабарлама әкімшіге жіберілді, жақын арада жауап береді.|Сообщение передано администратору, скоро ответим.|Your message was passed to an admin, we will reply soon.
pdf|PDF жүктеу|Скачать PDF|Download PDF
mail|Поштаға жіберу|Отправить на почту|Email ticket
st_valid|Жарамды|Действителен|Valid
st_used|Пайдаланылған|Использован|Used
verify|Билетті тексеру|Проверить билет|Verify ticket
hist|Келген іс-шаралар|История посещений|Visit history
profile|Профиль|Профиль|Profile
save|Сақтау|Сохранить|Save
notif|Хабарламалар|Уведомления|Notifications
near|Маған жақын|Рядом со мной|Near me
reminder|Еске салу: іс-шара 24 сағат ішінде|Напоминание: мероприятие в ближайшие 24 часа|Reminder: event within 24 hours
expires|Брондау аяқталады|Бронь истекает через|Reservation ends in
today|Бүгін|Сегодня|Today
details|Толығырақ|Подробнее|Details
tag|Билет — бір минутта|Билеты за одну минуту|Tickets in one minute
s1|Орын таңдау|Выбор мест|Select seats
s2|Төлем|Оплата|Payment
s3|Растау|Подтверждение|Confirmation
sess|Жақын сеанстар|Ближайшие сеансы|Next sessions
tmr|Ертең|Завтра|Tomorrow
back|Артқа|Назад|Back
cur|₸|₸|₸
chat|Онлайн-чат|Онлайн-чат|Online chat
city|Қала|Город|City
all_kz|Бүкіл Қазақстан|Весь Казахстан|All Kazakhstan
city_find|Қала іздеу|Найти город|Find a city
venues|Карта|Карта|Map
pay|Төлеу (демо)|Оплатить (демо)|Pay (demo)
card|Карта нөмірі|Номер карты|Card number
demo|Демо-төлем: ақша алынбайды, карта деректері сақталмайды|Демо-оплата: деньги не списываются, данные карты не сохраняются|Demo payment: no money is charged, card data is not stored
prices|Бағалар|Цены|Prices
cal|Күнтізбе|Календарь|Calendar
mood|Көңіл-күй|По настроению|By mood
cmp|Салыстыру|Сравнение|Compare
cmp_add|Салыстыруға қосу|Добавить к сравнению|Add to compare
cmp_in|Салыстыруда ✓|В сравнении ✓|In compare ✓
cmp_rm|Алып тастау|Убрать|Remove
cmp_hint|Ең көбі 3 іс-шара таңдауға болады|Можно выбрать до 3 мероприятий|You can pick up to 3 events
cmp_pick|Іс-шараны таңдаңыз|Выберите мероприятие|Choose an event
cmp_empty|Салыстыру үшін іс-шараларды қосыңыз|Добавьте мероприятия для сравнения|Add events to compare
featured|Редакция таңдауы|Выбор редакции|Editor picks
recent|Жақында қаралғандар|Недавно просмотренные|Recently viewed
unfav|Таңдаулыдан алып тастау|Убрать из избранного|Remove from favorites
share|Бөлісу|Поделиться|Share
copied|Сілтеме көшірілді|Ссылка скопирована|Link copied
price_to|Бағасы (₸ дейін)|Цена до, ₸|Price up to, ₸
m_fun|Көңіл көтергім келеді|Хочу повеселиться|I want fun
m_calm|Тыныш кеш|Спокойный вечер|A calm evening
m_inspire|Шабыт іздеймін|Хочу вдохновения|Inspire me
m_family|Отбасымен уақыт|Время с семьёй|Family time
mood_t|Көңіл-күйіңіз қандай?|Какое у вас настроение?|What is your mood?
mood_s|Көңіл-күйді таңдаңыз — сәйкес іс-шараларды ұсынамыз|Выберите настроение — подберём подходящие события|Pick a mood and we will suggest events
wl_t|Қолайлы сеанс таппадыңыз ба?|Не нашли подходящий сеанс?|Cannot find a suitable session?
wl_s|Email қалдырыңыз — жаңа сеанстар қосылғанда хабарлаймыз|Оставьте email — сообщим, когда появятся новые сеансы|Leave your email and we will tell you when new sessions appear
wl_btn|Күту тізіміне қосылу|В лист ожидания|Join waitlist
wl_ok|Сіз күту тізіміндесіз|Вы в листе ожидания|You are on the waitlist
wl_new|Жаңа сеанс қосылды|Появился новый сеанс|New session added
more|тағы|ещё|more
no_ev|Іс-шара жоқ|Нет событий|No events
next_s|Жақын сеанс|Ближайший сеанс|Next session
from|бастап|от|from
age|Жасы|Возраст|Age
dur|Ұзақтығы|Длительность|Duration
year|Жылы|Год|Year
type|Түрі|Тип|Type
cal_s|Айдағы барлық сеанстар — күнді басып, іс-шараны ашыңыз|Все сеансы месяца — нажмите на день или событие|All sessions of the month — click a day or an event
nav_afisha|Афиша|Афиша|Listings
cinemas|Кинотеатрлар|Кинотеатры|Cinemas
promos|Акциялар|Акции|Deals
view_all|Барлығын көру|Смотреть все|View all
cinema_top|Кино: жаңалықтар мен топ фильмдер|Кино: новинки и топ фильмы|Cinema: new releases and top films
pop_conc|Танымал концерттер|Популярные концерты|Popular concerts
presale|Алдын ала сату|Предпродажа|Presale
open_map|Картаны ашу|Открыть карту|Open map
promo_t|Жеңілдіктер мен акциялар|Скидки и акции|Deals and offers
promo_s|Тиімді бағамен билеттер|Билеты по выгодным ценам|Tickets at great prices
learn_more|Толығырақ білу|Узнать больше|Learn more
choose_ses|Сеансты таңдаңыз|Выберите сеанс|Choose a session
watch_tr|Трейлерді көру|Смотреть трейлер|Watch trailer
watch_vid|Бейнені көру|Смотреть видео|Watch video
to_wl|Таңдаулыға қосу|В избранное|To watchlist
in_wl|Таңдаулыда|В избранном|In watchlist
read_more|Толығырақ оқу|Читать далее|Read more
read_less|Жасыру|Свернуть|Show less
director|Режиссёр|Режиссёр|Director
writers|Сценарий|Сценаристы|Writers
stars|Рөлдерде|В ролях|Stars
artist|Орындаушы|Исполнитель|Artist
info|Ақпарат|Информация|Info
choose_time|Уақытты таңдаңыз|Выберите время|Choose time
fmt_t|Формат|Формат|Type
addr_t|Мекенжай|Адрес|Address
sel_seats|Орындарды таңдаңыз|Выберите места|Select your seats
mtix|ТИКЕТТЕР|БИЛЕТЫ|TICKETS
dt_t|Күні мен уақыты|Дата и время|Date and time
tk_t|Билет санаты|Категория билета|Ticket category
adult|Ересек|Взрослый|Adult
student|Студент|Студенческий|Student
child|Бала|Детский|Child
comfort|Қос комфорт|Двойной комфорт|Double comfort
login_t|Аккаунтқа кіру|Вход в аккаунт|Sign in
welcome|Қош келдіңіз!|Добро пожаловать!|Welcome back!
em_ph|Email|Email|Email
forgot|Құпиясөзді ұмыттыңыз ба?|Забыли пароль?|Forgot password?
no_acc|Аккаунтыңыз жоқ па?|Нет аккаунта?|No account?
reg_here|Тіркеліңіз|Зарегистрируйтесь|Sign up
bot_t|Чат-көмекші|Чат-помощник|Chat assistant
online|Онлайн|Онлайн|Online
bot_hi|Сәлем! Мен NOVA көмекшісімін. Қалай көмектесе аламын?|Привет! Я помощник NOVA. Чем могу помочь?|Hi! I’m NOVA Support. How can I help?
q_sched|Сеанстар кестесі|Расписание сеансов|Showtimes
q_buy|Билет алу|Купить билет|Buy a ticket
q_promo|Акциялар мен жеңілдіктер|Акции и скидки|Deals and discounts
q_cin|Кинотеатрлар|Кинотеатры|Cinemas
write_msg|Хабарлама жазыңыз...|Написать сообщение...|Write a message...
menu|Мәзір|Меню|Menu
hero_tag|Үлкен экрандағы көбірек эмоция|Больше эмоций на большом экране|More emotions on the big screen
hero_tag2|Концерттер мен шоулар — тірі дыбыс|Концерты и шоу — живой звук|Concerts and shows — live sound
rating|Рейтинг|Рейтинг|Rating
all_cat|Барлық іс-шаралар|Все события|All events
foot_t|Есте қалатын әсерлер мен оқиғалар.|События, которые хочется пережить.|Find your next unforgettable experience.
call|Қоңырау шалу|Позвонить|Call us
cinema_s|Кинотеатр|Кинотеатр|Cinema
cheap_t|1 500 ₸ бастап|От 1 500 ₸|From 1,500 ₸
theme|Тақырып|Тема|Theme
sold_out|Сеанстар жоқ|Сеансов пока нет|No sessions yet
more|Тағы|Ещё|More
reset|Тазалау|Сбросить|Reset
show_more|Тағы көрсету|Показать ещё|Show more
s_rate|Рейтинг бойынша|По рейтингу|By rating
colls|Топтамалар|Подборки|Collections
cats_l|Санаттар|Категории|Categories
sugg_all|Барлық нәтиже|Все результаты|All results
no_sess|Сеанстар жоқ|Сеансов пока нет|No sessions yet
filters|Сүзгілер|Фильтры|Filters
apply|Қолдану|Применить|Apply
faq|Жиі қойылатын сұрақтар|Частые вопросы|FAQ
privacy|Құпиялылық саясаты|Политика конфиденциальности|Privacy policy
RAW;
foreach(explode("\n",trim($raw)) as $l){$p=explode('|',$l);if(count($p)>=4)$T[$p[0]]=['kk'=>$p[1],'ru'=>$p[2],'en'=>$p[3]];}
$CAT=['film'=>'Кино|Кино|Cinema','concert'=>'Концерттер|Концерты|Concerts','theatre'=>'Театр|Театр|Theatre','standup'=>'Стендап|Стендап|Stand-up','kids'=>'Балаларға|Детям|For kids','sport'=>'Спорт|Спорт|Sport','show'=>'Шоу|Шоу|Shows','festival'=>'Фестивальдер|Фестивали|Festivals','expo'=>'Көрмелер|Выставки|Exhibitions','museum'=>'Мұражайлар|Музеи|Museums'];
function cat($k){global $CAT,$L;return explode('|',$CAT[$k]??"$k|$k|$k")[['kk'=>0,'ru'=>1,'en'=>2][$L]];}
$CITY=$_SESSION['city']??'';
$SEAS=['newyear'=>['Жаңа жыл|Новый год|New Year','12-01','01-10'],'mar8'=>['8 наурыз|8 марта|March 8','02-20','03-09'],'nauryz'=>['Наурыз (22 наурыз)|Наурыз (22 марта)|Nauryz (March 22)','03-10','03-25']];
function seas($k){global $SEAS,$L;return explode('|',$SEAS[$k][0])[['kk'=>0,'ru'=>1,'en'=>2][$L]];}
function active(){global $SEAS;$md=date('m-d');foreach($SEAS as $k=>$z){if($z[1]<=$z[2]?($md>=$z[1]&&$md<=$z[2]):($md>=$z[1]||$md<=$z[2]))return $k;}return '';}
$ACT=active(); if(($_GET['col']??'')==='newyear')$ACT='newyear';
function season(){global $ACT;return (($_GET['season']??'')=='all')?'':$ACT;}
require_once __DIR__.'/mail_service.php';
function outbox($em,$sub,$body){return nova_mail((string)$em,$sub,$body);}
function notify($uid,$sub,$body){global $db;$db->prepare('INSERT INTO notes(user_id,text) VALUES(?,?)')->execute([$uid,"$sub: $body"]);$m=$db->prepare('SELECT email FROM users WHERE id=?');$m->execute([$uid]);outbox($m->fetchColumn(),$sub,$body);}
// events with next session (nxt), lowest price (minp), venue of the next session (nv) and tickets sold; respects the chosen city and the active season
function ev($w='1',$o='popularity DESC',$p=[],$n=8){global $db,$CITY,$ACT;$now=date('Y-m-d H:i');
 $cj=$CITY?' AND s.venue_id IN (SELECT id FROM venues WHERE city='.$db->quote($CITY).')':'';
 $base="SELECT e.*,(e.views+5*(SELECT COUNT(*) FROM tickets t JOIN sessions s ON s.id=t.session_id WHERE s.event_id=e.id)) popularity,(SELECT COUNT(*) FROM tickets t JOIN sessions s ON s.id=t.session_id WHERE s.event_id=e.id) sold,(SELECT MIN(starts_at) FROM sessions s WHERE s.event_id=e.id AND starts_at>='$now'$cj) nxt,(SELECT MIN(price) FROM sessions s WHERE s.event_id=e.id AND starts_at>='$now'$cj) minp,(SELECT v.name FROM sessions s JOIN venues v ON v.id=s.venue_id WHERE s.event_id=e.id AND starts_at>='$now'$cj ORDER BY starts_at LIMIT 1) nv FROM events e";
 if($CITY){$w.=' AND EXISTS(SELECT 1 FROM sessions s JOIN venues v ON v.id=s.venue_id WHERE s.event_id=e.id AND s.starts_at>=NOW() AND v.city=?)';$p[]=$CITY;}
 $w.=" AND e.visibility='active' AND (e.season IS NULL OR e.season='' OR e.season=?)";$p[]=$ACT;
 $s=$db->prepare("SELECT e.* FROM ($base) e WHERE $w ORDER BY $o LIMIT ".(int)$n);$s->execute($p);return $s->fetchAll();}
function is_staff(){return in_array($_SESSION['u']['role']??'',['admin','checker']);}
function seen($id){global $db;$u=$_SESSION['u']??null; // recently viewed: DB for users, session for guests
 if($u){$db->prepare('REPLACE INTO recent(user_id,event_id,viewed) VALUES(?,?,?)')->execute([$u['id'],$id,date('Y-m-d H:i:s')]);}
 else{$r=array_diff($_SESSION['rv']??[],[$id]);array_unshift($r,$id);$_SESSION['rv']=array_slice($r,0,12);}}
function seen_list($n=8){global $db;$u=$_SESSION['u']??null;
 if($u){$s=$db->prepare('SELECT e.* FROM recent r JOIN events e ON e.id=r.event_id WHERE r.user_id=? AND e.visibility=\'active\' ORDER BY r.viewed DESC LIMIT '.(int)$n);$s->execute([$u['id']]);return $s->fetchAll();}
 $o=[];foreach(array_map('intval',$_SESSION['rv']??[]) as $i){$s=$db->prepare('SELECT * FROM events WHERE id=? AND visibility=\'active\'');$s->execute([$i]);if($r=$s->fetch())$o[]=$r;}return array_slice($o,0,$n);}
function cmp_ids(){return array_values(array_unique(array_map('intval',$_SESSION['cmp']??[])));}
$MON=['kk'=>['Қаңтар','Ақпан','Наурыз','Сәуір','Мамыр','Маусым','Шілде','Тамыз','Қыркүйек','Қазан','Қараша','Желтоқсан'],'ru'=>['Январь','Февраль','Март','Апрель','Май','Июнь','Июль','Август','Сентябрь','Октябрь','Ноябрь','Декабрь'],'en'=>['January','February','March','April','May','June','July','August','September','October','November','December']];
$MONG=['kk'=>['қаңтар','ақпан','наурыз','сәуір','мамыр','маусым','шілде','тамыз','қыркүйек','қазан','қараша','желтоқсан'],'ru'=>['января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'],'en'=>['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec']];
$MONS=['kk'=>['Қаң','Ақп','Нау','Сәу','Мам','Мау','Шіл','Там','Қыр','Қаз','Қар','Жел'],'ru'=>['Янв','Фев','Мар','Апр','Май','Июн','Июл','Авг','Сен','Окт','Ноя','Дек'],'en'=>['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec']];
function nf(){http_response_code(404);head('404');echo '<div class="box"><h1 class="title e404">404</h1><p>'.t('nf').'</p><a class="btn" href="index.php">'.t('home').'</a></div>';foot();exit;}
function steps($n){echo '<div class="steps"><a class="back" href="javascript:history.back()">'.ico('chev-l',14).' '.t('back').'</a>';foreach([1,2,3] as $i)echo '<span class="'.($i==$n?'on':'').'">'.$i.'. '.t('s'.$i).'</span>';echo '</div>';}
function t($k){global $T,$L;return $T[$k][$L]??$k;}
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES);}
function dur($m){global $L;$m=(int)$m;if($m<=0)return ''; $u=['kk'=>['сағ','мин'],'ru'=>['ч','мин'],'en'=>['h','min']][$L];return trim(($m>=60?intdiv($m,60).' '.$u[0].' ':'').($m%60?($m%60).' '.$u[1]:''));}
function tx($e,$f){global $L;return ($L!='en'&&!empty($e[$f.'_'.$L]))?$e[$f.'_'.$L]:($e[$f]??'');}
function secn($n){$extra=['Hall A'=>['А залы','Зал A','Hall A'],'Hall B'=>['B залы','Зал B','Hall B'],'Floor'=>['Партер','Партер','Floor'],'Parterre L'=>['Сол жақ партер','Левый партер','Parterre L'],'Parterre R'=>['Оң жақ партер','Правый партер','Parterre R']];if(isset($extra[$n]))return tr3(...$extra[$n]);$m=['Hall'=>'hall','Parterre'=>'parterre','Balcony'=>'balcony','Comfort'=>'comfort'];return isset($m[$n])?t($m[$n]):$n;}
$WD=['kk'=>['Жс','Дс','Сс','Ср','Бс','Жм','Сб'],'ru'=>['Вс','Пн','Вт','Ср','Чт','Пт','Сб'],'en'=>['Sun','Mon','Tue','Wed','Thu','Fri','Sat']];
// genres/tags are stored in English; show them in the chosen language
function gtr($g){global $GENRES,$L;return implode(', ',array_map(function($x)use($GENRES,$L){$x=trim($x);return $L==='en'||!isset($GENRES[$x])?$x:explode('|',$GENRES[$x])[$L==='ru'?0:1];},explode(',',(string)$g)));}
function money($n){return number_format((int)$n,0,'',"\xC2\xA0");}
function pricelbl($p){global $L;$s=money($p)."\xC2\xA0₸";return $L=='kk'?"$s бастап":($L=='ru'?"От $s":"From $s");}
function fdate($dt){global $L,$MONG;$x=strtotime($dt);$m=$MONG[$L][(int)date('n',$x)-1];$d=(int)date('j',$x);return ($L=='en'?"$m $d":"$d $m").', '.date('H:i',$x);}
function poster($e){
 // Curated public poster artwork for real film titles; fictional/demo events keep their original NOVA artwork.
 if(!empty($e['poster']))return "background-image:url('".h($e['poster'])."')";
 // Never leave a blank poster: use a category-matched NOVA artwork as a fallback.
 $defaults=['film'=>'dune3','concert'=>'jazz','theatre'=>'swan','standup'=>'standup','kids'=>'kidsparty','show'=>'circus','sport'=>'derby','festival'=>'nauryz','expo'=>'goldexpo'];
 $key=$defaults[$e['type']??'']??'lights';
 $fallback='posters/'.$key.'.svg';
 if(is_file(__DIR__.'/'.$fallback))return "background-image:url('".$fallback."')";
 return 'background:linear-gradient(160deg,hsl('.(((int)($e['id']??1)*67)%360).',28%,40%),hsl('.((((int)($e['id']??1)*67+50)%360)).',30%,24%))';
}
function backdrop($e){return !empty($e['backdrop'])?"background-image:url('".h($e['backdrop'])."')":poster($e);}
function banner_art($e){
 $p=$e['poster']??'';$b=$e['backdrop']??'';
 if($b && $b!==$p && strpos($b,'posters/')!==0)return backdrop($e);
 return poster($e);
}
function is_presale($e){return ($e['type']??'')=='film'&&substr((string)($e['release_date']??''),0,10)>date('Y-m-d');}
function ico($n,$s=20){static $P=[
 'menu'=>'<path d="M4 7h16M4 12h16M4 17h16"/>','search'=>'<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>','pin'=>'<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
 'user'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/>','star'=>'<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z" fill="currentColor" stroke="none"/>',
 'play'=>'<path d="M8 5v14l11-7z" fill="currentColor" stroke="none"/>','plus'=>'<path d="M12 5v14M5 12h14"/>','check'=>'<path d="m5 12.5 4.5 4.5L19 7.5"/>',
 'heart'=>'<path d="M12 20s-7.5-4.6-9-9.3A4.8 4.8 0 0 1 12 7a4.8 4.8 0 0 1 9 3.7C19.5 15.4 12 20 12 20z"/>','heart-f'=>'<path d="M12 20s-7.5-4.6-9-9.3A4.8 4.8 0 0 1 12 7a4.8 4.8 0 0 1 9 3.7C19.5 15.4 12 20 12 20z" fill="currentColor"/>',
 'chev-r'=>'<path d="m9 5 7 7-7 7"/>','chev-l'=>'<path d="m15 5-7 7 7 7"/>','chev-d'=>'<path d="m5 9 7 7 7-7"/>','chev-u'=>'<path d="m5 15 7-7 7 7"/>',
 'share'=>'<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="m8.2 10.8 7.6-3.6M8.2 13.2l7.6 3.6"/>','compare'=>'<path d="M7 4 3 8l4 4M3 8h14M17 20l4-4-4-4M21 16H7"/>',
 'ticket'=>'<path d="M3 9V7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a3 3 0 0 0 0 6v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a3 3 0 0 0 0-6z"/><path d="M14 6v2M14 11v2M14 16v2"/>',
 'phone'=>'<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>','chat'=>'<path d="M21 12a8 8 0 0 1-11.6 7.1L3 20l1.1-4.9A8 8 0 1 1 21 12z"/>',
 'bot'=>'<rect x="4" y="8" width="16" height="11" rx="4"/><path d="M12 8V5M9 13v1.5M15 13v1.5"/><circle cx="12" cy="4" r="1"/>','arrow'=>'<path d="M5 12h14M13 6l6 6-6 6"/>','close'=>'<path d="M6 6l12 12M18 6 6 18"/>',
 'eye'=>'<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>','clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
 'hourglass'=>'<path d="M6 3h12M6 21h12M7 3c0 5 5 6 5 9s-5 4-5 9M17 3c0 5-5 6-5 9s5 4 5 9"/>','mail'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
 'lock'=>'<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>','moon'=>'<path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"/>','logout'=>'<path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9"/>',
 'cal'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>','smile'=>'<circle cx="12" cy="12" r="9"/><path d="M8 14c1 1.5 2.4 2 4 2s3-.5 4-2M9 9.5v.5M15 9.5v.5"/>','map'=>'<path d="m9 4-6 2v14l6-2 6 2 6-2V4l-6 2z"/><path d="M9 4v14M15 6v14"/>'];
 return '<svg class="ico" width="'.$s.'" height="'.$s.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($P[$n]??'').'</svg>';}
// plural-aware "Found N events"
function found($n){global $L;$n=(int)$n;
 if($L=='kk')return "$n іс-шара табылды";
 if($L=='en')return "$n event".($n==1?'':'s').' found';
 $m=$n%100;$d=$n%10;$w=($m>=11&&$m<=14)?'мероприятий':($d==1?'мероприятие':(($d>=2&&$d<=4)?'мероприятия':'мероприятий'));
 return "Найдено $n $w";}
// listing url that keeps the current filters; $o overrides (null removes a key)
function lst($o=[]){$p=[];foreach(['type','q','genre','d','mp','sort','col'] as $x)if(($_GET[$x]??'')!=='')$p[$x]=$_GET[$x];
 $p=array_merge($p,$o);foreach($p as $x=>$v)if($v===null||$v==='')unset($p[$x]);$p['all']=1;return 'index.php?'.http_build_query($p);}
// category bar: main categories + "More" popover; the active category stays visible even when it lives inside "More"
function catbar($active='',$extra=''){global $CAT;$main=['film','concert','theatre','sport'];$rest=array_values(array_diff(array_keys($CAT),$main));$inrest=in_array($active,$rest,true);
 echo '<div class="catbar" role="navigation" aria-label="'.h(t('cats_l')).'"><a class="'.($active===''?'on':'').'" href="'.h(lst(['type'=>null])).'">'.t('all').'</a>';
 foreach($main as $k)echo '<a class="'.($active===$k?'on':'').'" href="'.h(lst(['type'=>$k])).'">'.cat($k).'</a>';
 echo '<details class="more'.($inrest?' on':'').'"><summary>'.($inrest?cat($active):t('more')).' '.ico('chev-d',14).'</summary><div class="pop">';
 foreach($rest as $k)echo '<a class="'.($active===$k?'on':'').'" href="'.h(lst(['type'=>$k])).'">'.cat($k).'</a>';
 echo '</div></details>'.$extra.'</div>';}
// favourites of the current user (set of event ids)
function favset(){global $db;static $s=null;if($s===null){$s=[];if(!empty($_SESSION['u'])){$q=$db->prepare('SELECT event_id FROM favorites WHERE user_id=?');$q->execute([$_SESSION['u']['id']]);$s=array_flip($q->fetchAll(PDO::FETCH_COLUMN));}}return $s;}
function dayword($dt){$d=substr((string)$dt,0,10);if($d==date('Y-m-d'))return t('today');if($d==date('Y-m-d',strtotime('+1 day')))return t('tmr');return '';}
// event card: poster (age, presale, heart) + title, rating/genre, date, venue, price
function card($e,$hide=false){$id=(int)$e['id'];$pre=is_presale($e);$fv=isset(favset()[$id]);$href='event.php?id='.$id;$nxt=$e['nxt']??null;
 echo '<div class="tcard'.($hide?' more':'').'"><a class="tposter" href="'.$href.'" tabindex="-1" aria-hidden="true" style="'.poster($e).'">'.($pre?'<span class="presale">'.t('presale').'</span>':'').''.(!empty($e['age'])?'<span class="agebadge">'.h($e['age']).'</span>':'').'</a>';
 echo '<button type="button" class="heart'.($fv?' on':'').'" data-id="'.$id.'" aria-pressed="'.($fv?'true':'false').'" aria-label="'.h(t($fv?'unfav':'fav')).'" data-add="'.h(t('fav')).'" data-del="'.h(t('unfav')).'">'.ico('heart',19).ico('heart-f',19).'</button>';
 echo '<a class="tinfo" href="'.$href.'"><b class="tt">'.h(tx($e,'title')).'</b>';
 echo '<span class="tg">'.(!empty($e['tmdb_rating'])?'<span class="rt">TMDB '.number_format($e['tmdb_rating'],1).'</span>':'').'<span>'.h(gtr($e['genre'])).'</span></span>';
 if($nxt){$w=dayword($nxt);echo '<span class="tw">'.($w?'<b class="soon">'.h($w).'</b>, '.date('H:i',strtotime($nxt)):h(fdate($nxt))).'</span>';if(!empty($e['nv']))echo '<span class="tv">'.ico('pin',13).' '.h($e['nv']).'</span>';}
 else echo '<span class="tw">'.h($e['year']).' · '.tr3('Анонс','Скоро','Coming soon').'</span>';
 if(!empty($e['minp']))echo '<span class="tp">'.pricelbl($e['minp']).'</span>';
 echo '</a></div>';}
function mini($e,$rate=true){echo '<a class="mini" href="event.php?id='.$e['id'].'"><div class="mposter" style="'.poster($e).'"></div><b>'.h(tx($e,'title')).'</b><span>'.($rate&&!empty($e['tmdb_rating'])?'TMDB '.number_format($e['tmdb_rating'],1):(!empty($e['nxt'])?h(fdate($e['nxt'])):h(gtr($e['genre'])))).'</span></a>';}
// horizontal carousel row with a "view all" link and a round next button
function rowc($title,$list,$href=''){if(!$list)return;echo '<section class="rowc"><div class="rh"><h2>'.h($title).'</h2>'.($href?'<a class="all" href="'.h($href).'">'.t('view_all').'</a>':'').'</div><div class="track"><div class="scroller">';foreach($list as $e)card($e);echo '</div><button class="rbtn prev" type="button" aria-label="prev">'.ico('chev-l',22).'</button><button class="rbtn next" type="button" aria-label="next">'.ico('chev-r',22).'</button></div></section>';}
function sec($t,$l){rowc($t,$l);}
function head($t){global $L,$CITY,$db;$u=$_SESSION['u']??null;$pg=basename($_SERVER['SCRIPT_NAME'],'.php');$q=$_GET['type']??'';$col=$_GET['col']??'';
 $lp=$pg=='index'&&array_intersect_key($_GET,array_flip(['all','type','q','genre','d','mp','sort','col']));
 $nav=[['index.php',tr3('Іс-шаралар','События','Events'),$pg==='index'&&!$lp,'ticket'],['calendar.php',tr3('Күнтізбе','Календарь','Calendar'),$pg==='calendar','calendar'],['discover.php',t('nav_afisha'),$pg==='discover'||$lp,'compass']];
 $next=$pg=='auth'?'':preg_replace('/^.*\//','',$_SERVER['REQUEST_URI']);if(!preg_match('/^[a-z0-9_]+\.php(\?[\w=&%.\-]*)?$/i',$next))$next='';?><!doctype html><html lang="<?=$L?>"><head><meta charset="utf-8"><meta name="csrf-token" content="<?=h($_SESSION['csrf'])?>"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($t)?> — NOVA EVENTS</title><script>document.documentElement.classList.add('js');try{document.documentElement.dataset.theme=localStorage.theme||'dark'}catch(e){document.documentElement.dataset.theme='dark'}</script><link rel="stylesheet" href="style.css?v=21"><link rel="stylesheet" href="nova-ui.css?v=21"></head><body class="pg-<?=$pg?>"><div class="app">
<header class="top nova-top"><div class="bar nova-bar"><button class="iconbtn burger" id="menu-open" type="button" aria-label="<?=t('menu')?>"><?=ico('menu',22)?></button><a class="logo" href="index.php" aria-label="NOVA Events"><span class="brand-word">N<span class="brand-star">✦</span>VA</span><small>EVENTS</small></a>
<nav class="main nova-nav" aria-label="<?=t('menu')?>"><?php foreach($nav as $n): ?><a class="<?=$n[2]?'on':''?>" href="<?=$n[0]?>" aria-label="<?=h($n[1])?>"><?=$n[3]==='ticket'?ico('ticket',18):nova_icon($n[3],18)?><span><?=h($n[1])?></span></a><?php endforeach ?></nav>
<form class="hsearch" action="index.php" role="search"><?=ico('search',18)?><input name="q" autocomplete="off" data-suggest placeholder="<?=t('find')?>…" aria-label="<?=t('find')?>"><input type="hidden" name="all" value="1"></form>
<?php $back=urlencode($_SERVER['REQUEST_URI']);$cl=array_keys($GLOBALS['CITYLIST']);foreach($db->query('SELECT DISTINCT city FROM venues ORDER BY city')->fetchAll(PDO::FETCH_COLUMN) as $x)if(!in_array($x,$cl,true))$cl[]=$x; ?>
<details class="city" id="city"><summary aria-label="<?=t('city')?>"><?=ico('pin',17)?><span><?=h($CITY?cityn($CITY):t('all_kz'))?></span><?=ico('chev-d',14)?></summary>
<div class="citypop"><label class="citysearch"><?=ico('search',16)?><input type="text" placeholder="<?=t('city_find')?>" autocomplete="off" aria-label="<?=t('city_find')?>"></label>
<ul><li data-s=""><a class="<?=$CITY?'':'on'?>" href="city.php?c=&amp;back=<?=$back?>"><?=t('all_kz')?><?=ico('check',16)?></a></li><?php foreach($cl as $x): ?><li data-s="<?=h(mb_strtolower($x.' '.implode(' ',array_slice($GLOBALS['CITYLIST'][$x]??[],0,2))))?>"><a class="<?=$CITY==$x?'on':''?>" href="city.php?c=<?=urlencode($x)?>&amp;back=<?=$back?>"><?=h(cityn($x))?><?=ico('check',16)?></a></li><?php endforeach ?></ul></div></details>
<div class="langs"><?php foreach(['kk','ru','en'] as $l): ?><a class="<?=$l==$L?'on':''?>" href="?<?=h(http_build_query(array_merge($_GET,['lang'=>$l])))?>"><?=$l?></a><?php endforeach ?></div>
<?php if($u): ?><a class="nav-notify" href="account.php?tab=preferences" aria-label="<?=t('notif')?>"><?=nova_icon('bell',19)?></a><a class="avatar" href="account.php" title="<?=h($u['name'])?>"><?php if(!empty($u['avatar'])): ?><img src="<?=h($u['avatar'])?>" alt=""><?php else: ?><?=h(mb_strtoupper(mb_substr($u['name'],0,1)))?><?php endif ?></a><?php else: ?><a class="iconbtn" id="login-open" href="auth.php" aria-label="<?=t('login')?>"><?=ico('user',22)?></a><?php endif ?></div></header>
<div class="veil" id="veil" hidden></div>
<aside class="drawer left" id="menu" hidden><div class="dh"><a class="logo" href="index.php" aria-label="NOVA Events"><span class="brand-word">N<span class="brand-star">✦</span>VA</span><small>EVENTS</small></a><button class="iconbtn" data-close type="button" aria-label="close"><?=ico('close',20)?></button></div>
<form class="dsearch" action="index.php" role="search"><?=ico('search',18)?><input name="q" autocomplete="off" data-suggest placeholder="<?=t('search')?>" aria-label="<?=t('find')?>"><input type="hidden" name="all" value="1"></form>
<nav><a href="discover.php"><?=t('nav_afisha')?></a><a href="calendar.php"><?=tr3('Күнтізбе','Календарь','Calendar')?></a><a href="mood.php"><?=t('mood')?></a><a href="map.php"><?=t('map')?></a><hr><?php if($u): ?><a href="mytickets.php"><?=t('my')?></a><a href="account.php?tab=favorites"><?=t('favs')?></a><?php endif ?><a href="contact.php"><?=t('contact')?></a><hr>
<?php if($u): ?><a href="account.php"><?=t('my')?></a><?php if(in_array($u['role'],['admin','checker'])): ?><a href="admin.php">Admin</a><?php endif ?><?php if($u['role']==='admin'): ?><?php endif ?><form method="post" action="auth.php"><button class="nav-logout" name="out" value="1"><?=t('logout')?></button></form><?php else: ?><a href="auth.php"><?=t('login')?></a><a href="auth.php?reg=1"><?=t('register')?></a><?php endif ?></nav>
<button class="themebtn" id="theme" type="button"><?=ico('moon',18)?> <?=t('theme')?></button></aside>
<?php if(!$u): ?><aside class="drawer right" id="login" hidden><div class="dh"><span class="logo" aria-label="NOVA Events"><span class="brand-word">N<span class="brand-star">✦</span>VA</span><small>EVENTS</small></span><button class="iconbtn" data-close type="button" aria-label="close"><?=ico('close',20)?></button></div>
<h2><?=t('login_t')?></h2><p class="muted"><?=t('welcome')?></p><div class="seg"><a class="on" href="auth.php"><?=t('login')?></a><a href="auth.php?reg=1"><?=t('register')?></a></div>
<form method="post" action="auth.php"><input type="hidden" name="next" value="<?=h($next)?>"><label class="field"><?=ico('mail',18)?><input type="email" name="email" placeholder="<?=t('em_ph')?>" required autocomplete="email"></label><label class="field"><?=ico('lock',18)?><input type="password" name="pass" id="lpass" placeholder="<?=t('pass')?>" required autocomplete="current-password"><button type="button" class="eye" id="leye" aria-label="show"><?=ico('eye',18)?></button></label><button class="btn wide"><?=t('login')?></button></form>
<a class="lnk" href="contact.php"><?=t('forgot')?></a><p class="muted c"><?=t('no_acc')?> <a class="lnk" href="auth.php?reg=1"><?=t('reg_here')?></a></p></aside><?php endif ?>
<main>
<?php if($pg==='index' && (($_GET['col']??'')==='newyear')): ?><div class="snow-layer" id="snow-layer" aria-hidden="true"></div><?php endif ?>
<?php }
function foot(){global $L;
 $kk=$L==='kk';$en=$L==='en';
 $about=$kk?'NOVA туралы':($en?'About NOVA':'О NOVA');
 $vis=$kk?'Көрермендерге':($en?'For visitors':'Зрителям');
 $partners=$kk?'Серіктестерге':($en?'For partners':'Партнёрам');
 $all=$kk?'Афиша':($en?'Events':'Афиша');
 $map=$kk?'Карта':($en?'Map':'Карта');
 $contact=$kk?'Байланыс':($en?'Contact':'Контакты');
 $social=$kk?'Әлеуметтік желілер':($en?'Social networks':'Социальные сети');
 $faq=$kk?'Жиі қойылатын сұрақтар':($en?'FAQ':'Частые вопросы');
 $privacy=$kk?'Құпиялылық саясаты':($en?'Privacy policy':'Политика конфиденциальности');
 $become=$kk?'Серіктес болу':($en?'Become a partner':'Стать партнёром');
 $submit=$kk?'Іс-шара ұсыну':($en?'Submit an event':'Предложить мероприятие');
 echo '</main><footer class="nova-footer"><div class="nova-footer-inner"><a class="footer-mark" href="index.php">N<span>✦</span>VA EVENTS</a><nav><a href="about.php">'.$about.'</a><a href="discover.php">'.$all.'</a><a href="map.php">'.$map.'</a><a href="faq.php">'.$faq.'</a><a href="contact.php">'.$contact.'</a><a href="privacy.php">'.$privacy.'</a></nav><p class="demo-disclaimer">'.tr3('Оқу жобасы: сеанстар, бағалар және зал сызбалары үлгі ретінде берілген.','Учебный проект: сеансы, цены и схемы залов демонстрационные.','Educational project: showtimes, prices and seating layouts are illustrative.').'</p><div class="tmdb-credit"><a href="https://www.themoviedb.org" target="_blank" rel="noopener">'.(is_file(__DIR__.'/assets/tmdb.svg')?'<img src="assets/tmdb.svg" alt="TMDB">':'<img src="https://www.themoviedb.org/assets/v4/logos/v2/blue_short-8e7b30f73a4020692ccca9c88bafe5dcb6f8a62a4c6bc55cd9ba82bb2cd95f6c.svg" alt="TMDB">').'</a><span>This product uses the TMDB API but is not endorsed or certified by TMDB.</span></div><small>© '.date('Y').' NOVA EVENTS</small></div></footer></div>';
 $i=['t'=>t('bot_t'),'on'=>t('online'),'hi'=>t('bot_hi'),'q'=>[t('q_sched'),t('q_buy'),t('q_cin'),t('contact')],'ph'=>t('write_msg')];
 echo '<div id="fab"><button class="fabbtn chat" id="cb" type="button" aria-label="'.t('chat').'">'.ico('chat',24).'</button></div><div id="chat" data-i="'.h(json_encode($i,JSON_UNESCAPED_UNICODE)).'" data-bot="'.h(ico('bot',22)).'" data-send="'.h(ico('arrow',18)).'" data-close="'.h(ico('close',16)).'"></div><script src="app.js?v=21"></script></body></html>'; }
