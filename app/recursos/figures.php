<?php
declare(strict_types=1);

// Print-safe diagrams use the same coordinates in the browser and in Dompdf.
function aulaFigure(string $name, array $data=[]): string {
    $body='';
    $height=144;
    $line=static fn($x,$y,$x2,$y2,$color='#203952')=>"<line x1='$x' y1='$y' x2='$x2' y2='$y2' stroke='$color' stroke-width='1.5'/>";
    $box=static fn($x,$y,$w,$h,$fill='white')=>"<rect x='$x' y='$y' width='$w' height='$h' fill='$fill' stroke='#203952' stroke-width='2'/>";
    $text=static fn($x,$y,$s)=>"<text x='$x' y='$y' font-family='DejaVu Sans' font-size='15' text-anchor='middle' fill='#162b40'>$s</text>";
    $point=static fn($x,$y,$r=4)=>"<circle cx='$x' cy='$y' r='$r' fill='#203952'/>";
    $arrow=static function($x,$y,$x2,$y2) use($line) {
        $angle=atan2($y2-$y,$x2-$x);
        $out=$line($x,$y,$x2,$y2);
        foreach ([-0.44,0.44] as $offset) $out.=$line($x2,$y2,$x2-10*cos($angle+$offset),$y2-10*sin($angle+$offset));
        return $out;
    };
    switch ($name) {
        case 'lake':
            $height=300;
            $body="<path d='M30 191 Q110 150 190 63 L232 110 L340 18 L545 191Z' fill='#41896c'/>
                   <path d='M242 101 L340 18 L435 99 L376 75 L340 96 L312 69Z' fill='#e8f5fd'/>
                   <path d='M21 193 Q95 131 245 157 T530 161 Q600 202 465 232 T136 267 Q2 247 21 193Z' fill='#5ec8df' stroke='#286b93' stroke-width='6'/>";
            foreach ([130,260,390] as $x) $body.=$line($x,202,$x+70,202,'white');
            break;
        case 'rain-grid':
            $height=139;
            foreach (['Pino','Palma'] as $i=>$town) {
                $x=80+300*$i;
                $body.=$text($x-39,57,$town);
                for ($j=0;$j<10;$j++) $body.=$line($x,6+12*$j,$x+192,6+12*$j,'#7990a6');
                for ($j=0;$j<5;$j++) $body.=$line($x+48*$j,6,$x+48*$j,114,'#7990a6');
                foreach (['Jun','Jul','Ago','Sep'] as $k=>$month) $body.=$text($x+24+48*$k,134,$month);
            }
            break;
        case 'water-levels':
            $height=91;
            foreach (['A','B','C'] as $i=>$label) {
                $x=65+$i*188;
                $body.=$text($x-24,48,$label).$box($x,7,94,78);
                foreach (range(1,5) as $j) $body.=$line($x,7+$j*13,$x+94,7+$j*13,'#7093a6');
                $body.=$text($x+110,17,'60').$text($x+110,85,'0');
            }
            break;
        case 'sample-grid':
            $height=45;
            for($i=0;$i<10;$i++) $body.=$box(10+58*$i,4,54,36);
            break;
        case 'wire-0':
        case 'wire-1':
        case 'wire-2':
        case 'wire-3':
            $height=148;
            $body=$box(30,33,105,82,'#ffe5ad').$text(82,80,'PILA').
                $text(161,39,$name==='wire-2'?'N':'P').$text(161,122,$name==='wire-2'?'P':'N').
                $text(408,37,'X').$text(408,125,'Y').
                "<circle cx='490' cy='75' r='58' stroke='#18354c' stroke-width='4' fill='#fef9ec'/>
                 <path d='M135 49 H470 L512 62 L470 74 L512 90 L470 102 H370' stroke='#18354c' stroke-width='4' fill='none'/>";
            $body.="<path d='M135 102 H250 ".match($name){'wire-1'=>'','wire-3'=>'L320 65 M320 102 H370',default=>'H370'}."' stroke='#18354c' stroke-width='4' fill='none'/>";
            $body=str_replace("font-size='15'","font-size='28'",$body);
            break;
        case 'book-blue':
        case 'book-red':
        case 'bag-blue':
        case 'bag-red':
        case 'pencil-red':
        case 'pencil-blue':
            [$object,$ink]=explode('-',$name);
            $paint=$ink==='blue'?'#346bc7':'#cd3c39';
            $height=210;
            $body="<g stroke='#172d44' stroke-width='7' fill='$paint'>".match($object){
                'book'=>"<rect x='211' y='12' width='178' height='182' rx='16'/><path d='M240 12 V193 M266 58 H361'/>".
                    "<rect x='224' y='159' width='161' height='22' rx='8' fill='white'/>",
                'bag'=>"<rect x='262' y='9' width='76' height='40' rx='16'/><rect x='206' y='30' width='188' height='168' rx='55'/>".
                    "<rect x='222' y='107' width='156' height='72' rx='19'/><path d='M225 130 H375 M356 130 v15'/>",
                'pencil'=>"<g transform='rotate(-16 300 105)'><rect x='127' y='69' width='277' height='72' rx='6'/>".
                    "<path d='M404 69 L480 105 L404 141 Z' fill='#fde5b0'/><path d='M450 93 L480 105 L450 117 Z' fill='#223344'/><path d='M165 69 V141 M165 105 H403'/></g>"
            }."</g>";
            break;
        case 'timeline':
            $height=72;
            $body=$line(25,44,575,44,'#744224');
            for ($i=0;$i<=11;$i++) {
                $x=25+50*$i;
                $body.=$line($x,36,$x,51,'#744224');
            }
            $body.=$text(25,69,'1810').$text(575,69,'1821');
            break;
        case 'distance':
            // Use the table's measured points. Segments between observations
            // are not drawn, since the motion between two readings is unknown.
            $height=157;
            $body=$text(480,19,'Distancia (m)').$text(480,144,'Tiempo (s)');
            foreach ([0,4,8,12,16] as $meters) {
                $y=121-6.5*$meters;
                $body.=$line(40,$y,395,$y,'#c3d4d9').$text(22,$y+5,$meters);
            }
            $body.=$line(40,8,40,121).$line(40,121,404,121);
            foreach (array_slice($data[0],1) as $i=>$seconds) {
                $x=40+43*$seconds;
                $body.=$text($x,146,$seconds);
                foreach ([1,2] as $k) {
                    $y=121-6.5*$data[$k][$i+1];
                    $body.=$k===1?"<circle cx='$x' cy='$y' r='7' stroke='#007262' stroke-width='2.8' fill='white'/>":$box($x-3,$y-3,6,6,'#203952');
                }
            }
            $body.="<circle cx='440' cy='57' r='7' stroke='#007262' stroke-width='2.8' fill='white'/>".
                $text(497,62,'Carrito A').$box(437,83,6,6,'#203952').$text(497,91,'Carrito B');
            break;
        case 'bars':
            foreach (['Luz','Beto','Sol'] as $i=>$who) {
                $y=8+48*$i;
                $body.=$box(7,$y,68,30,['#ffedbb','#d7f2ec','#f8dfdb'][$i]).$text(41,$y+20,$who);
                $n=2**($i+1);
                for($j=0;$j<$n;$j++) {
                    $x=84+$j*480/$n;
                    $body.=$box($x,$y,480/$n,30);
                    $body.="<rect x='".($x+4)."' y='".($y+4)."' width='".(480/$n-8)."' height='22' rx='4' stroke='#b28b6c' fill='none'/>";
                }
            }
            break;
        case 'grid':
        case 'wing':
            $height=$name==='wing'?216:168;
            for ($i=0;$i<=12;$i++) $body.=$line(144+$i*26,6,144+$i*26,162,'#97a6ae');
            for ($i=0;$i<=6;$i++) $body.=$line(144,6+$i*26,456,6+$i*26,'#97a6ae');
            if ($name==='wing') $body.=$line(300,2,300,166)."<path d='M300 58 L196 6 L170 58 L222 84 L196 136 L248 162 L300 110' stroke='#152c45' stroke-width='3' fill='none'/>";
            if ($name==='wing') $body="<g transform='translate(-90 0) scale(1.3)'>".$body."</g>";
            break;
        case 'map':
            $height=212;
            $body="<rect x='0' y='2' width='506' height='208' rx='14' fill='#f0f6e7'/>";
            foreach ([0,1,2] as $i) {
                $x=80+172*$i; $y=30+76*$i;
                $body.="<rect x='80' y='".($y-7)."' width='344' height='14' fill='#b4c4cb'/>".
                    "<rect x='".($x-7)."' y='30' width='14' height='152' fill='#b4c4cb'/>";
            }
            foreach ([0,1,2] as $i) {
                $x=80+172*$i; $y=30+76*$i;
                $body.=$line(80,$y,424,$y,'white').$line($x,30,$x,182,'white');
            }
            foreach (['Parque','Cine','Biblioteca','Banco','Plaza','Tienda','Escuela','Mercado','Museo'] as $i=>$place) {
                $x=80+172*($i%3); $y=30+76*intdiv($i,3);
                $body.=$box($x-55,$y-16,110,32,match($i){0=>'#d0eaca',2=>'#ffe3ac',6=>'#d5eafa',default=>'white'}).$text($x,$y+5,$place);
            }
            foreach ([146,181,318,355] as $x) foreach ([65,140] as $y) {
                $body.=$line($x,$y,$x,$y+14,'#65512c')."<circle cx='$x' cy='$y' r='9' fill='#6aa47c' stroke='#29765f'/>";
            }
            $body.="<circle cx='556' cy='76' r='31' stroke='#396579' stroke-width='1.5' fill='#eff8fb'/>".
                "<path d='M556 47 L568 92 L556 84 L544 92 Z' fill='#bd452c' stroke='#722e16'/>".$text(556,36,'N').$text(555,148,'1 paso').$text(555,171,'= 100 m');
            break;
        case 'room':
            $height=226;
            $body=$box(36,4,528,218,'#fff7e8').$box(220,10,160,29,'#cff1dd').$text(300,30,'Pizarrón');
            for($i=0;$i<6;$i++) {
                $x=89+155*($i%3); $y=48+71*intdiv($i,3);
                $body.=$box($x+30,$y+43,52,17,'#f6c062').$box($x,$y,112,47);
            }
            $body.=$box(39,190,102,30,'#d2ecff').$text(90,210,'Puerta').$box(456,190,104,30,'#f4d2b4').$text(508,210,'Estante');
            break;
        case 'web':
            $body=$box(18,55,70,35,'#e2f4c6').$box(177,10,79,35,'#ffe8c7').$box(153,100,121,35,'#ebf6d7').
                $box(361,100,62,35,'#c7f2e3').$box(497,55,78,35,'#deeafb').$text(54,78,'Pasto').$text(214,33,'Conejo').$text(213,124,'Saltamontes').$text(393,124,'Rana').$text(534,78,'Halcón')
                .$arrow(88,66,177,30).$arrow(88,80,151,115).$arrow(256,29,493,65).$arrow(274,118,361,118).$arrow(422,115,498,82);
            break;
        case 'river':
            $body=$box(52,4,87,34,'#daeffc').$box(52,108,87,34,'#ffedcc').
                $box(257,55,102,35,'#def7f2').$box(469,55,97,35,'#def7f2').$text(96,26,'Norte 4').$text(96,130,'Sur 18').$text(309,78,'Unión 11').$text(516,78,'Valle 12')
                .$arrow(138,25,257,66).$arrow(138,125,257,82).$arrow(360,73,468,73);
            break;
        case 'lines':
            $height=96;
            for($i=0;$i<4;$i++){
                $y=16+20*$i;
                $body.="<path d='M20 $y q20 -20 40 0 t40 0 t40 0 t40 0' fill='none' stroke='#203952' stroke-width='2'/>";
                for($j=0;$j<8;$j++) $body.=$line(218+$j*21,$y+7,229+$j*21,$y-7).$point(430+19*$j+($i%2)*8,$y,3);
            }
            break;
        case 'pattern':
            $height=80;
            foreach ([70,240,410] as $x) $body.="<path d='M$x 59 l20 -40 l20 40 z' fill='#203952'/>".$point($x+70,40,18).$point($x+116,40,18);
            break;
        case 'perspective':
            $body="<path d='M98 142 L260 62 L340 62 L502 142 Z' fill='#e3ebf1'/>".
                $line(18,42,582,42).$point(300,42).$text(300,29,'P').$line(100,142,260,62).$line(500,142,340,62);
            foreach ([62,92,126] as $y) $body.=$line(300,$y,300,$y+9,'#728693');
            break;
        case 'poster':
            $body=$box(86,5,180,130).$box(334,5,180,130);
            foreach([0,1,2] as $i) $body.=$box(110,24+$i*29,132,11,'#203952');
            $body.=$box(352,18,144,44,'#203952').$box(352,74,92,6,'#203952').$box(352,90,62,6,'#203952').$text(176,123,'A').$text(424,123,'B');
            break;
        case 'space':
            $body="<path fill='#203952' d='M66 6 H200 Q365 72 196 138 H66 Z M534 6 H400 Q235 72 404 138 H534 Z'/>";
            break;
        case 'tones':
            $height=86;
            for ($i=0;$i<5;$i++) $body.=$box(80+$i*92,6,76,74,$i===4?'#142538':'white');
            break;
        case 'frames':
            foreach ([1,2,3] as $i) $body.=$box(10+196*($i-1),4,186,130).$text(26+196*($i-1),26,$i);
            break;
        default: throw new InvalidArgumentException('Unknown classroom diagram');
    }
    return "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 600 $height' width='600' height='$height'>$body</svg>";
}
