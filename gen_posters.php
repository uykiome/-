<?php
// Generates original poster (600x900) and banner (1600x900) artwork as SVG for every event of catalog.php.
// Run:  php gen_posters.php        (files go to posters/). Real posters can be uploaded in Admin > Events.
require __DIR__.'/catalog.php';
@mkdir(__DIR__.'/posters');
function R($a,$b){return $a+mt_rand()/mt_getrandmax()*($b-$a);}
function f($n){return round($n,1);}
function lg($id,$st,$x1=0,$y1=0,$x2=0,$y2=1){$s="<linearGradient id='$id' x1='$x1' y1='$y1' x2='$x2' y2='$y2'>";foreach($st as $i=>$c){$o=$c[1]??1;$s.="<stop offset='".($c[2]??($i/(count($st)-1)))."' stop-color='{$c[0]}' stop-opacity='$o'/>";}return $s.'</linearGradient>';}
function rg($id,$c,$o1=1,$o2=0){return "<radialGradient id='$id'><stop offset='0' stop-color='$c' stop-opacity='$o1'/><stop offset='1' stop-color='$c' stop-opacity='$o2'/></radialGradient>";}
function wave($w,$h,$y,$amp,$n,$fill,$op=1){$p=[];for($i=0;$i<=$n;$i++)$p[]=[$w*$i/$n,$y+R(-$amp,$amp)];$d='M0 '.f($p[0][1]);for($i=1;$i<=$n;$i++){$mx=($p[$i-1][0]+$p[$i][0])/2;$my=($p[$i-1][1]+$p[$i][1])/2;$d.=' Q'.f($p[$i-1][0]).' '.f($p[$i-1][1]).' '.f($mx).' '.f($my);}$d.=' L'.f($w).' '.f($p[$n][1]).' L'.f($w).' '.f($h).' L0 '.f($h).'Z';return "<path d='$d' fill='$fill' opacity='$op'/>";}
function stars($w,$h,$n,$c='#fff',$maxy=1){$s='';for($i=0;$i<$n;$i++){$s.="<circle cx='".f(R(0,$w))."' cy='".f(R(0,$h*$maxy))."' r='".f(R(.6,2.2))."' fill='$c' opacity='".f(R(.3,1))."'/>";}return $s;}
function mix($a,$b,$t){$A=sscanf($a,'#%02x%02x%02x');$B=sscanf($b,'#%02x%02x%02x');return sprintf('#%02x%02x%02x',$A[0]+($B[0]-$A[0])*$t,$A[1]+($B[1]-$A[1])*$t,$A[2]+($B[2]-$A[2])*$t);}

function motif($m,$w,$h,$P){[$c1,$c2,$c3,$c4]=$P;$u=min($w,$h);$o='';$d='';
 $d.=lg('bg',[[$c1],[$c2]]);
 switch($m){
 case 'dunes':
  $d.=lg('bg',[[$c1],[mix($c2,$c3,.35),1,.62],[$c3]]).rg('sun',$c4,1,0);
  $o.="<rect width='$w' height='$h' fill='url(#bg)'/><circle cx='".f($w*.62)."' cy='".f($h*.34)."' r='".f($u*.5)."' fill='url(#sun)'/><circle cx='".f($w*.62)."' cy='".f($h*.34)."' r='".f($u*.17)."' fill='$c4'/>";
  for($i=0;$i<5;$i++)$o.=wave($w,$h,$h*(.52+$i*.09),$h*.035,6,mix($c3,$c1,.2+$i*.2));
  $x=$w*R(.3,.5);$y=$h*.7;$o.="<path d='M".f($x)." ".f($y)."l".f($u*.01)." ".f(-$u*.07)."l".f($u*.012)." ".f($u*.07)."z' fill='$c1'/><circle cx='".f($x+$u*.01)."' cy='".f($y-$u*.08)."' r='".f($u*.012)."' fill='$c1'/>";break;
 case 'orbs':
  $o.="<rect width='$w' height='$h' fill='url(#bg)'/>";$cols=[$c3,$c4,'#ff5d8f','#4cc9f0','#80ed99'];
  foreach($cols as $i=>$c){$d.=rg("o$i",$c,1,.15);} 
  for($i=0;$i<9;$i++){$r=R($u*.1,$u*.26);$o.="<circle cx='".f(R(0,$w))."' cy='".f(R($h*.1,$h*.75))."' r='".f($r)."' fill='url(#o".($i%5).")' opacity='".f(R(.55,.95))."'/>";}
  $o.=stars($w,$h,40,'#fff',.8);break;
 case 'planet':
  $d.=lg('pl',[[$c3],[$c2],[$c1]],.2,0,.8,1).rg('gl',$c4,.9,0);
  $o.="<rect width='$w' height='$h' fill='$c1'/>".stars($w,$h,160,'#fff')."<circle cx='".f($w*.5)."' cy='".f($h*.46)."' r='".f($u*.62)."' fill='url(#gl)'/><circle cx='".f($w*.5)."' cy='".f($h*.46)."' r='".f($u*.24)."' fill='#000'/>";
  $o.="<ellipse cx='".f($w*.5)."' cy='".f($h*.46)."' rx='".f($u*.5)."' ry='".f($u*.07)."' fill='none' stroke='$c4' stroke-width='".f($u*.018)."' opacity='.9'/><ellipse cx='".f($w*.5)."' cy='".f($h*.46)."' rx='".f($u*.3)."' ry='".f($u*.3)."' fill='none' stroke='$c4' stroke-width='".f($u*.012)."' opacity='.7'/>";
  $o.="<circle cx='".f($w*.5)."' cy='".f($h*.46+$u*.24)."' r='".f($u*.012)."' fill='#fff'/>";break;
 case 'hills':
  $d.=lg('bg',[[$c1],[$c2],[$c3,1,.78]]).rg('sun',$c4,1,0);
  $o.="<rect width='$w' height='$h' fill='url(#bg)'/><circle cx='".f($w*.7)."' cy='".f($h*.5)."' r='".f($u*.45)."' fill='url(#sun)'/><circle cx='".f($w*.7)."' cy='".f($h*.5)."' r='".f($u*.09)."' fill='$c4'/>";
  for($i=0;$i<2;$i++){$x=R(0,$w);$y=R($h*.15,$h*.4);$o.="<path d='M".f($x)." ".f($y)."q".f($u*.02)." ".f(-$u*.02)." ".f($u*.04)." 0q".f($u*.02)." ".f(-$u*.02)." ".f($u*.04)." 0' fill='none' stroke='#fff' stroke-width='2' opacity='.7'/>";}
  for($i=0;$i<4;$i++)$o.=wave($w,$h,$h*(.58+$i*.1),$h*.05,5,mix($c2,$c1,.25+$i*.25));break;
 case 'beams':
  $o.="<rect width='$w' height='$h' fill='url(#bg)'/>";
  for($i=0;$i<4;$i++){$d.=lg("b$i",[[$c4,.55],[$c4,0]],0,0,0,1);$x=$w*(.1+.25*$i)+R(-$w*.05,$w*.05);$wd=$w*R(.08,.16);$o.="<polygon points='".f($x)." 0 ".f($x-$wd)." $h ".f($x+$wd*1.4)." $h' fill='url(#b$i)' opacity='".f(R(.25,.55))."'/>";}
  $o.="<ellipse cx='".f($w*.5)."' cy='".f($h*1.02)."' rx='".f($w*.7)."' ry='".f($h*.2)."' fill='$c3' opacity='.35'/>";
  for($i=0;$i<14;$i++)$o.="<circle cx='".f(R(0,$w))."' cy='".f(R($h*.3,$h))."' r='".f(R($u*.03,$u*.14))."' fill='#fff' opacity='".f(R(.02,.07))."'/>";break;
 case 'road':
  $d.=lg('bg',[[$c1],[$c2],[$c4,1,.9]]).rg('sun',$c4,1,0);$hz=$h*.52;
  $o.="<rect width='$w' height='$h' fill='url(#bg)'/><circle cx='".f($w*.5)."' cy='".f($hz)."' r='".f($u*.4)."' fill='url(#sun)'/><rect y='".f($hz)."' width='$w' height='".f($h-$hz)."' fill='".mix($c1,'#000',.5)."'/>";
  $o.="<polygon points='".f($w*.5-$u*.02)." ".f($hz)." ".f($w*.5+$u*.02)." ".f($hz)." ".f($w*.95)." $h ".f($w*.05)." $h' fill='".mix($c1,'#000',.15)."'/>";
  for($i=0;$i<7;$i++){$t=pow(($i+1)/7,2);$y=$hz+($h-$hz)*$t;$wd=$u*.004+$u*.03*$t;$o.="<rect x='".f($w*.5-$wd/2)."' y='".f($y)."' width='".f($wd)."' height='".f(($h-$hz)*.06*$t+3)."' fill='$c4' opacity='.9'/>";}
  $o.=wave($w,$h,$hz,$h*.02,6,mix($c1,'#000',.6),1);
  $o.="<rect y='".f($hz+$h*.04)."' width='$w' height='".f($h)."' fill='".mix($c1,'#000',.5)."' opacity='0'/>";
  $o.="<polygon points='".f($w*.5-$u*.02)." ".f($hz+4)." ".f($w*.5+$u*.02)." ".f($hz+4)." ".f($w*.95)." $h ".f($w*.05)." $h' fill='".mix($c1,'#000',.15)."'/>";
  for($i=0;$i<7;$i++){$t=pow(($i+1)/7,2);$y=$hz+($h-$hz)*$t;$wd=$u*.004+$u*.03*$t;$o.="<rect x='".f($w*.5-$wd/2)."' y='".f($y)."' width='".f($wd)."' height='".f(($h-$hz)*.06*$t+3)."' fill='$c4'/>";}break;
 case 'curtain':
  $d.=lg('cu',[[$c2],[$c3],[$c2]],0,0,1,0).rg('sp',$c4,.9,0);
  $o.="<rect width='$w' height='$h' fill='$c1'/>";$n=max(6,round($w/90));
  for($i=0;$i<$n;$i++){$x=$w/$n*$i;$o.="<rect x='".f($x)."' width='".f($w/$n+1)."' height='$h' fill='url(#cu)' opacity='".f(R(.55,.9))."'/>";}
  $o.="<ellipse cx='".f($w*.5)."' cy='".f($h*.75)."' rx='".f($w*.45)."' ry='".f($h*.45)."' fill='url(#sp)'/><ellipse cx='".f($w*.5)."' cy='".f($h*.93)."' rx='".f($w*.3)."' ry='".f($h*.05)."' fill='$c4' opacity='.55'/>";break;
 case 'rings':
  $d.=rg('gl',$c3,.6,0);
  $o.="<rect width='$w' height='$h' fill='url(#bg)'/><circle cx='".f($w*.5)."' cy='".f($h*.42)."' r='".f($u*.7)."' fill='url(#gl)'/>";
  for($i=1;$i<=9;$i++){$o.="<circle cx='".f($w*.5)."' cy='".f($h*.42)."' r='".f($u*.07*$i)."' fill='none' stroke='".($i%3?$c3:$c4)."' stroke-width='".f($u*(.004+.002*($i%3)))."' opacity='".f(1-$i*.07)."'/>";}
  $o.="<circle cx='".f($w*.5)."' cy='".f($h*.42)."' r='".f($u*.05)."' fill='$c4'/>";for($i=0;$i<24;$i++){$a=$i*M_PI/12;$o.="<line x1='".f($w*.5+cos($a)*$u*.1)."' y1='".f($h*.42+sin($a)*$u*.1)."' x2='".f($w*.5+cos($a)*$u*.65)."' y2='".f($h*.42+sin($a)*$u*.65)."' stroke='$c3' stroke-width='1' opacity='.18'/>";}break;
 case 'stripes':
  $o.="<rect width='$w' height='$h' fill='$c1'/>";$n=14;$cx=$w*.5;$cy=$h*.4;
  for($i=0;$i<$n;$i++){if($i%2)continue;$a1=$i*2*M_PI/$n;$a2=($i+1)*2*M_PI/$n;$R=$w+$h;$o.="<polygon points='".f($cx)." ".f($cy)." ".f($cx+cos($a1)*$R)." ".f($cy+sin($a1)*$R)." ".f($cx+cos($a2)*$R)." ".f($cy+sin($a2)*$R)."' fill='$c2' opacity='.85'/>";}
  $d.=rg('sp',$c4,.9,0);$o.="<circle cx='$cx' cy='".f($cy)."' r='".f($u*.5)."' fill='url(#sp)'/><circle cx='$cx' cy='".f($cy)."' r='".f($u*.1)."' fill='$c3'/>";break;
 case 'pitch':
  $o.="<rect width='$w' height='$h' fill='$c1'/>";for($i=0;$i<8;$i++)$o.="<rect y='".f($h/8*$i)."' width='$w' height='".f($h/8)."' fill='".($i%2?$c2:mix($c2,$c1,.4))."' opacity='.55'/>";
  $o.="<g fill='none' stroke='#fff' stroke-width='".f($u*.006)."' opacity='.85'><rect x='".f($w*.08)."' y='".f($h*.06)."' width='".f($w*.84)."' height='".f($h*.88)."'/><line x1='".f($w*.08)."' y1='".f($h*.5)."' x2='".f($w*.92)."' y2='".f($h*.5)."'/><circle cx='".f($w*.5)."' cy='".f($h*.5)."' r='".f($u*.14)."'/><rect x='".f($w*.3)."' y='".f($h*.06)."' width='".f($w*.4)."' height='".f($h*.14)."'/><rect x='".f($w*.3)."' y='".f($h*.8)."' width='".f($w*.4)."' height='".f($h*.14)."'/></g>";
  $d.=rg('fl',$c4,.9,0);$o.="<circle cx='".f($w*.3)."' cy='".f($h*.3)."' r='".f($u*.5)."' fill='url(#fl)' opacity='.5'/><circle cx='".f($w*.5)."' cy='".f($h*.5)."' r='".f($u*.045)."' fill='#fff'/>";break;
 case 'snow':
  $o.="<rect width='$w' height='$h' fill='url(#bg)'/>".stars($w,$h,60,'#fff',.6);$d.=rg('mn',$c4,.9,0);
  $o.="<circle cx='".f($w*.72)."' cy='".f($h*.2)."' r='".f($u*.3)."' fill='url(#mn)'/><circle cx='".f($w*.72)."' cy='".f($h*.2)."' r='".f($u*.06)."' fill='$c4'/>";
  for($i=0;$i<70;$i++)$o.="<circle cx='".f(R(0,$w))."' cy='".f(R(0,$h))."' r='".f(R(1,4.5))."' fill='#fff' opacity='".f(R(.3,.9))."'/>";
  $n=max(7,round($w/70));for($i=0;$i<$n;$i++){$x=$w/$n*($i+.5)+R(-15,15);$s=R($u*.13,$u*.26);$b=$h*R(.9,1);for($k=0;$k<3;$k++){$yy=$b-$k*$s*.45;$ww=$s*(1-$k*.25);$o.="<polygon points='".f($x)." ".f($yy-$s*.7)." ".f($x-$ww*.5)." ".f($yy)." ".f($x+$ww*.5)." ".f($yy)."' fill='".mix($c1,'#000',.55)."'/>";}}break;
 case 'flowers':
  $o.="<rect width='$w' height='$h' fill='url(#bg)'/>";
  for($i=0;$i<14;$i++){$x=R(0,$w);$y=R($h*.05,$h*.8);$s=R($u*.05,$u*.16);$col=[$c3,$c4,'#ffffff',$c2][$i%4];for($k=0;$k<6;$k++){$a=$k*M_PI/3;$o.="<circle cx='".f($x+cos($a)*$s)."' cy='".f($y+sin($a)*$s)."' r='".f($s*.8)."' fill='$col' opacity='.55'/>";}$o.="<circle cx='".f($x)."' cy='".f($y)."' r='".f($s*.55)."' fill='#ffd166'/>";}break;
 case 'neon':
  $d.=lg('sunn',[[$c4],[$c3]]);$hz=$h*.6;
  $o.="<rect width='$w' height='$h' fill='url(#bg)'/><circle cx='".f($w*.5)."' cy='".f($hz-$u*.02)."' r='".f($u*.3)."' fill='url(#sunn)'/>";
  for($i=0;$i<6;$i++)$o.="<rect x='".f($w*.5-$u*.31)."' y='".f($hz-$u*.2+$i*$u*.055)."' width='".f($u*.62)."' height='".f($u*.006*$i+2)."' fill='$c1'/>";
  $o.="<rect y='".f($hz)."' width='$w' height='".f($h-$hz)."' fill='".mix($c1,'#000',.4)."'/><g stroke='$c3' stroke-width='1.5' opacity='.8'>";
  for($i=-12;$i<=12;$i++)$o.="<line x1='".f($w*.5+$i*$u*.02)."' y1='".f($hz)."' x2='".f($w*.5+$i*$w*.12)."' y2='$h'/>";
  for($i=1;$i<9;$i++){$y=$hz+($h-$hz)*pow($i/9,2);$o.="<line x1='0' y1='".f($y)."' x2='$w' y2='".f($y)."'/>";}$o.='</g>'.stars($w,$h,50,'#fff',.55);break;
 case 'ornament':
  $o.="<rect width='$w' height='$h' fill='url(#bg)'/>";$d.=rg('gl',$c3,.5,0);$o.="<circle cx='".f($w*.5)."' cy='".f($h*.42)."' r='".f($u*.6)."' fill='url(#gl)'/>";
  for($r=0;$r<2;$r++){$by=$r?$h*.12:$h*.88;$n=max(6,round($w/60));for($i=0;$i<$n;$i++){$x=$w/$n*($i+.5);$s=$u*.03;$o.="<polygon points='".f($x)." ".f($by-$s*1.4)." ".f($x+$s)." ".f($by)." ".f($x)." ".f($by+$s*1.4)." ".f($x-$s)." ".f($by)."' fill='none' stroke='$c3' stroke-width='2'/><circle cx='".f($x)."' cy='".f($by)."' r='".f($s*.3)."' fill='$c4'/>";}}
  $cx=$w*.5;$cy=$h*.42;for($k=0;$k<8;$k++){$a=$k*M_PI/4;$x=$cx+cos($a)*$u*.26;$y=$cy+sin($a)*$u*.26;$o.="<path d='M".f($cx)." ".f($cy)." Q".f($cx+cos($a+.5)*$u*.2)." ".f($cy+sin($a+.5)*$u*.2)." ".f($x)." ".f($y)."' fill='none' stroke='$c3' stroke-width='".f($u*.012)."' stroke-linecap='round'/><circle cx='".f($x)."' cy='".f($y)."' r='".f($u*.03)."' fill='none' stroke='$c4' stroke-width='3'/>";}
  $o.="<circle cx='".f($cx)."' cy='".f($cy)."' r='".f($u*.09)."' fill='$c4'/><circle cx='".f($cx)."' cy='".f($cy)."' r='".f($u*.05)."' fill='$c2'/>";break;
 case 'waves':
  $d.=rg('mn',$c4,.95,0);$o.="<rect width='$w' height='$h' fill='url(#bg)'/>".stars($w,$h,70,'#fff',.6)."<circle cx='".f($w*.5)."' cy='".f($h*.3)."' r='".f($u*.4)."' fill='url(#mn)'/><circle cx='".f($w*.5)."' cy='".f($h*.3)."' r='".f($u*.14)."' fill='$c4'/>";
  for($i=0;$i<6;$i++)$o.=wave($w,$h,$h*(.55+$i*.07),$h*.03,7,mix($c2,$c1,.1+$i*.15),.9);
  $o.="<path d='M".f($w*.5-$u*.12)." ".f($h*.66)."q".f($u*.06)." ".f(-$u*.2)." ".f($u*.14)." ".f(-$u*.12)."q".f($u*.06)." ".f($u*.02)." ".f($u*.02)." ".f($u*.08)."q".f(-$u*.06)." ".f(-$u*.1)." ".f(-$u*.1)." ".f($u*.1)."z' fill='#fff' opacity='.9'/>";break;
 case 'lanterns':
  $o.="<rect width='$w' height='$h' fill='url(#bg)'/>";
  for($i=0;$i<22;$i++){$d.='';$o.="<circle cx='".f(R(0,$w))."' cy='".f(R(0,$h))."' r='".f(R($u*.03,$u*.12))."' fill='$c4' opacity='".f(R(.06,.2))."'/>";}
  $n=max(4,round($w/150));for($i=0;$i<$n;$i++){$x=$w/$n*($i+.5)+R(-20,20);$y=R($h*.2,$h*.55);$s=R($u*.05,$u*.1);$o.="<line x1='".f($x)."' y1='0' x2='".f($x)."' y2='".f($y-$s)."' stroke='$c4' stroke-width='2' opacity='.6'/><rect x='".f($x-$s*.7)."' y='".f($y-$s)."' width='".f($s*1.4)."' height='".f($s*1.9)."' rx='".f($s*.6)."' fill='$c3'/><rect x='".f($x-$s*.7)."' y='".f($y-$s)."' width='".f($s*1.4)."' height='".f($s*1.9)."' rx='".f($s*.6)."' fill='none' stroke='$c4' stroke-width='3'/>";}
  break;
 case 'prism':
  $o.="<rect width='$w' height='$h' fill='url(#bg)'/>";
  for($i=0;$i<9;$i++){$d.=lg("p$i",[[[$c3,$c4,'#ff4d6d','#4cc9f0','#80ed99'][$i%5],.85],[$c2,.1]],0,0,1,1);$x=R(0,$w);$y=R(0,$h);$s=R($u*.25,$u*.6);$o.="<polygon points='".f($x)." ".f($y)." ".f($x+$s*R(.4,1))." ".f($y+$s*R(.1,.5))." ".f($x+$s*R(-.2,.5))." ".f($y+$s)."' fill='url(#p$i)' opacity='".f(R(.35,.8))."'/>";}
  $o.=stars($w,$h,40,'#fff');break;
 case 'court':
  $o.="<rect width='$w' height='$h' fill='url(#bg)'/><g fill='none' stroke='#fff' stroke-width='".f($u*.006)."' opacity='.7'><circle cx='".f($w*.5)."' cy='".f($h*.55)."' r='".f($u*.2)."'/><rect x='".f($w*.3)."' y='".f($h*.05)."' width='".f($w*.4)."' height='".f($h*.3)."'/><path d='M".f($w*.12)." ".f($h*.05)."Q".f($w*.5)." ".f($h*.75)." ".f($w*.88)." ".f($h*.05)."'/><line x1='0' y1='".f($h*.55)."' x2='$w' y2='".f($h*.55)."'/></g>";
  $d.=rg('bl',$c4,.8,0);$o.="<circle cx='".f($w*.5)."' cy='".f($h*.55)."' r='".f($u*.4)."' fill='url(#bl)'/><circle cx='".f($w*.5)."' cy='".f($h*.55)."' r='".f($u*.09)."' fill='".mix($c2,'#000',.1)."' stroke='$c1' stroke-width='".f($u*.006)."'/><path d='M".f($w*.5-$u*.09)." ".f($h*.55)."h".f($u*.18)."M".f($w*.5)." ".f($h*.55-$u*.09)."v".f($u*.18)."' stroke='$c1' stroke-width='".f($u*.005)."'/>";break;
 case 'rink':
  $o.="<rect width='$w' height='$h' fill='url(#bg)'/>";$d.=rg('gl',$c4,.8,0);$o.="<circle cx='".f($w*.5)."' cy='".f($h*.35)."' r='".f($u*.6)."' fill='url(#gl)' opacity='.6'/><g fill='none' stroke-width='".f($u*.008)."'><line x1='0' y1='".f($h*.5)."' x2='$w' y2='".f($h*.5)."' stroke='#e63946'/><line x1='0' y1='".f($h*.3)."' x2='$w' y2='".f($h*.3)."' stroke='#4895ef'/><line x1='0' y1='".f($h*.7)."' x2='$w' y2='".f($h*.7)."' stroke='#4895ef'/><circle cx='".f($w*.5)."' cy='".f($h*.5)."' r='".f($u*.14)."' stroke='#4895ef'/></g>";
  for($i=0;$i<40;$i++)$o.="<line x1='".f(R(0,$w))."' y1='".f(R(0,$h))."' x2='".f(R(0,$w))."' y2='".f(R(0,$h))."' stroke='#fff' stroke-width='1' opacity='.07'/>";$o.="<ellipse cx='".f($w*.5)."' cy='".f($h*.5)."' rx='".f($u*.03)."' ry='".f($u*.015)."' fill='#111'/>";break;
 case 'flame':
  $d.=lg('bg',[[$c1],[$c2,1,.6],[$c3]]);$o.="<rect width='$w' height='$h' fill='url(#bg)'/>";$d.=rg('ar',$c4,.7,0);
  $o.="<circle cx='".f($w*.5)."' cy='".f($h*.42)."' r='".f($u*.55)."' fill='url(#ar)'/><circle cx='".f($w*.5)."' cy='".f($h*.42)."' r='".f($u*.3)."' fill='none' stroke='$c4' stroke-width='".f($u*.02)."'/><circle cx='".f($w*.5)."' cy='".f($h*.42)."' r='".f($u*.22)."' fill='none' stroke='$c3' stroke-width='".f($u*.008)."'/>";
  for($i=0;$i<5;$i++)$o.=wave($w,$h,$h*(.72+$i*.05),$h*.06,9,mix($c4,$c3,$i*.25),.75);
  for($i=0;$i<60;$i++)$o.="<circle cx='".f(R(0,$w))."' cy='".f(R($h*.2,$h*.9))."' r='".f(R(.8,2.6))."' fill='$c4' opacity='".f(R(.3,1))."'/>";break;
 case 'bio':
  $d.=lg('bg',[[$c1],[$c2]]);$o.="<rect width='$w' height='$h' fill='url(#bg)'/>";$d.=rg('gl',$c3,.8,0);
  $o.="<ellipse cx='".f($w*.5)."' cy='".f($h*.55)."' rx='".f($w*.5)."' ry='".f($h*.35)."' fill='url(#gl)' opacity='.6'/>";
  for($i=0;$i<3;$i++){$x=R($w*.15,$w*.85);$y=R($h*.08,$h*.25);$s=R($u*.12,$u*.22);$o.="<path d='M".f($x-$s)." ".f($y)."Q".f($x)." ".f($y-$s*.6)." ".f($x+$s)." ".f($y)."Q".f($x+$s*.2)." ".f($y+$s*1.6)." ".f($x)." ".f($y+$s*2)."Q".f($x-$s*.2)." ".f($y+$s*1.6)." ".f($x-$s)." ".f($y)."Z' fill='".mix($c2,'#000',.4)."' opacity='.85'/>";}
  for($i=0;$i<7;$i++){$x=R(0,$w);$s=R($u*.2,$u*.5);$o.="<path d='M".f($x)." $h Q".f($x+R(-$u*.2,$u*.2))." ".f($h-$s*.6)." ".f($x+R(-$u*.25,$u*.25))." ".f($h-$s)." Q".f($x+R(-$u*.05,$u*.1))." ".f($h-$s*.5)." ".f($x+$u*.06)." {$h}Z' fill='".mix($c2,$c3,R(.1,.6))."' opacity='.8'/>";}
  for($i=0;$i<90;$i++){$o.="<circle cx='".f(R(0,$w))."' cy='".f(R($h*.2,$h))."' r='".f(R(.8,3.4))."' fill='$c4' opacity='".f(R(.3,1))."'/>";}break;
 case 'toon':
  $d.=lg('bg',[[$c1],[$c2,1,.65],[$c4]]).rg('sun',$c4,1,0);$o.="<rect width='$w' height='$h' fill='url(#bg)'/><circle cx='".f($w*.3)."' cy='".f($h*.28)."' r='".f($u*.3)."' fill='url(#sun)'/>";
  for($i=0;$i<3;$i++)$o.="<ellipse cx='".f(R(0,$w))."' cy='".f(R($h*.1,$h*.4))."' rx='".f($u*.14)."' ry='".f($u*.05)."' fill='#fff' opacity='.55'/>";
  $x=0;while($x<$w){$bw=R($u*.1,$u*.2);$bh=R($h*.12,$h*.4);$col=[$c2,$c3,$c4,mix($c1,$c3,.4)][mt_rand(0,3)];$o.="<rect x='".f($x)."' y='".f($h-$bh)."' width='".f($bw)."' height='".f($bh)."' rx='".f($bw*.3)."' fill='$col' opacity='.92'/>";for($k=0;$k<3;$k++)$o.="<circle cx='".f($x+$bw/2)."' cy='".f($h-$bh+$bw*.4+$k*$bw*.5)."' r='".f($bw*.12)."' fill='#fff' opacity='.7'/>";$x+=$bw+R(2,10);}break;
 case 'bokeh':
  $o.="<rect width='$w' height='$h' fill='url(#bg)'/>";foreach([$c3,$c4,'#38bdf8','#a78bfa'] as $i=>$c)$d.=rg("k$i",$c,.9,.1);
  for($i=0;$i<26;$i++){$r=R($u*.04,$u*.18);$o.="<circle cx='".f(R(0,$w))."' cy='".f(R(0,$h))."' r='".f($r)."' fill='url(#k".($i%4).")' opacity='".f(R(.25,.7))."'/>";}
  for($i=0;$i<8;$i++)$o.="<line x1='".f(R(0,$w))."' y1='".f(R($h*.5,$h))."' x2='".f(R(0,$w))."' y2='".f(R(0,$h*.4))."' stroke='$c4' stroke-width='".f(R(1,3))."' opacity='.5'/>";break;
 default: $o.="<rect width='$w' height='$h' fill='url(#bg)'/>";
 }
 return "<defs>$d</defs>$o";}

function wrap_lines($txt,$maxc){$words=preg_split('/\s+/u',trim($txt));$lines=[];$cur='';foreach($words as $wd){if($cur!==''&&mb_strlen($cur.' '.$wd)>$maxc){$lines[]=$cur;$cur=$wd;}else $cur=$cur===''?$wd:$cur.' '.$wd;}if($cur!=='')$lines[]=$cur;return $lines;}
function esc($s){return htmlspecialchars($s,ENT_QUOTES|ENT_XML1,'UTF-8');}

function poster_svg($e){global $GENRES;mt_srand(crc32($e['k']));[$m,$P]=$e['th'];$w=600;$h=900;$tt=explode('|',$e['n']);$title=$tt[1]??$tt[0];
 $gr=explode('|',$GENRES[$e['g']]??'');$sub=mb_strtoupper(($gr[0]??$e['g']).'  /  '.$e['y']);
 $parts=explode(':',$title,2);$big=mb_strtoupper(trim($parts[0]));$small=isset($parts[1])?mb_strtoupper(trim($parts[1])):'';
 $fs=88;do{$lines=wrap_lines($big,max(6,(int)floor(500/($fs*.8))));$ok=count($lines)<=3;foreach($lines as $l)if(mb_strlen($l)*$fs*.8>520)$ok=false;if(!$ok)$fs-=4;}while(!$ok&&$fs>34);
 $y0=$h-(isset($parts[1])?190:150)-(count($lines)-1)*$fs*1.02;
 $s='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$w.' '.$h.'" width="'.$w.'" height="'.$h.'">'.motif($m,$w,$h,$P);
 $s.="<defs><linearGradient id='sc' x1='0' y1='0' x2='0' y2='1'><stop offset='0' stop-color='#000' stop-opacity='0'/><stop offset='1' stop-color='#000' stop-opacity='.82'/></linearGradient><filter id='sh' x='-10%' y='-10%' width='120%' height='130%'><feDropShadow dx='0' dy='3' stdDeviation='4' flood-color='#000' flood-opacity='.6'/></filter></defs>";
 $s.="<rect y='".f($h*.5)."' width='$w' height='".f($h*.5)."' fill='url(#sc)'/>";
 $ff="font-family=\"'Arial Black','Segoe UI Black','Helvetica Neue',Arial,sans-serif\" font-weight='900'";
 $s.="<rect x='40' y='".f($y0-$fs*.95)."' width='64' height='6' rx='3' fill='{$P[3]}'/>";
 foreach($lines as $i=>$l)$s.="<text x='40' y='".f($y0+$i*$fs*1.02)."' $ff font-size='$fs' fill='#fff' filter='url(#sh)'>".esc($l)."</text>";
 $yy=$y0+(count($lines)-1)*$fs*1.02;
 if($small){$sf=min(40,floor(520/(max(1,mb_strlen($small))*.8)));$s.="<text x='42' y='".f($yy+$sf*1.35)."' $ff font-size='$sf' fill='{$P[3]}' letter-spacing='2' filter='url(#sh)'>".esc($small)."</text>";}
 $s.="<text x='42' y='".f($h-46)."' font-family='Arial,sans-serif' font-weight='700' font-size='20' letter-spacing='4' fill='#fff' opacity='.78'>".esc($sub)."</text></svg>";return $s;}
function banner_svg($e){mt_srand(crc32($e['k'].'bg'));[$m,$P]=$e['th'];$w=1600;$h=900;
 return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$w.' '.$h.'" width="'.$w.'" height="'.$h.'" preserveAspectRatio="xMidYMid slice">'.motif($m,$w,$h,$P).'</svg>';}
if(PHP_SAPI==='cli'&&realpath($argv[0]??'')===__FILE__){foreach($CATALOG as $e){file_put_contents(__DIR__.'/posters/'.$e['k'].'.svg',poster_svg($e));file_put_contents(__DIR__.'/posters/'.$e['k'].'-bg.svg',banner_svg($e));}echo count($CATALOG)." events: posters/*.svg written\n";}
