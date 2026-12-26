<?php
declare(strict_types=1);
require_once __DIR__.'/lesson-art.php';

// The only source of presentation styles. None of these values come from the model.
const THEMES=[
    'grove'=>['143F36','19715C','EFF7EF','C9F58C'],
    'tide'=>['123554','146A94','EFF8FC','85E5ED'],
    'clay'=>['562B27','A74427','FFF5EA','FFD08C'],
    'iris'=>['352453','6942AB','F7F3FF','D8C2FF'],
    'lagoon'=>['18334A','096CAA','E8F6FE','FCD46C'],
    'berry'=>['482042','A03367','FFF1F6','FFCFAB'],
    'meadow'=>['21402C','40702C','F5FAE7','FFE783'],
    'cosmos'=>['272955','514BB1','F0F2FF','9BEADF'],
    'sunrise'=>['442D24','A54813','FFFAE9','FFCF71'],
    'ink'=>['1F2938','425B76','F2F5F7','FFDC62'],
    'blueprint'=>['173A59','245A96','EAF3FF','C9DFFF'],
    'notebook'=>['493B2C','8F4929','FFF9EF','F5D89C'],
    'deepsea'=>['102C46','166582','EEF8FA','A4F2EE'],
    'laboratory'=>['162C3C','075D68','F0FAFA','A4F0D2'],
    'evergreens'=>['172F28','356449','F0F6EC','E5ECA4'],
    'canyon'=>['422820','963E29','FCF0E4','FFC780'],
    'museum'=>['302D3B','6B3C56','FBF7ED','EBCD86'],
    'aurora'=>['222340','6144A3','F6F3FF','B4F4C9'],
    'orchard'=>['363625','526122','FBFBE9','F4CF79'],
    'metro'=>['1C2F44','214F9F','F3F7FE','FFCA92'],
];
const SECTION_COLORS=['objectives'=>'196958','vocabulary'=>'664399','activity'=>'955013',
    'exit'=>'A33653','worksheet'=>'146184','quiz'=>'484AA0','hook'=>'8D3E21'];
const RESOURCE_FONTS=['classic'=>'Georgia','modern'=>'Arial','book'=>'Cambria','rounded'=>'Trebuchet MS','mono'=>'Courier New','humanist'=>'Verdana'];
// Names, typography and shape families form a saved resource theme, independently of the site's appearance.
const RESOURCE_DESIGNS=[
    'grove'=>['Forest field notes','Notas del bosque','Botanical corners · warm serif','Esquinas botánicas · serif cálida','classic','modern','soft','left','tint',false],
    'tide'=>['Coastal','Costa','Ocean ribbons · open typography','Ondas del mar · tipografía abierta','rounded','humanist','round','left','tint',false],
    'clay'=>['Terracotta studio','Taller de terracota','Geometric mosaics · editorial serif','Mosaicos geométricos · serif editorial','book','modern','square','left','outline',false],
    'iris'=>['Lavender orbit','Órbita lavanda','Soft circular forms · friendly type','Formas circulares suaves · tipografía amable','rounded','rounded','round','center','tint',false],
    'lagoon'=>['Sky classroom','Aula celeste','Airy gradient · structured headings','Degradado ligero · títulos estructurados','modern','humanist','soft','left','tint',false],
    'berry'=>['Paper collage','Collage de papel','Cut-paper shapes · playful lettering','Formas de papel · letras alegres','rounded','modern','round','center','tint',false],
    'meadow'=>['Science garden','Jardín científico','Nature-inspired grid · clear type','Retícula natural · tipografía clara','humanist','modern','square','left','outline',false],
    'cosmos'=>['Stargazer','Observatorio','Night-sky canvas · bright titles','Cielo nocturno · títulos luminosos','rounded','modern','soft','center','tint',true],
    'sunrise'=>['Daybreak','Amanecer','Mountain silhouettes · literary type','Siluetas de montañas · tipografía literaria','classic','rounded','soft','center','tint',false],
    'ink'=>['Editorial minimal','Editorial minimalista','Crisp borders · monochrome structure','Bordes limpios · estructura monocromática','modern','modern','square','left','plain',false],
    'blueprint'=>['Drafting board','Tablero de diseño','Engineering grid · technical type','Cuadrícula técnica · tipografía técnica','mono','modern','square','left','outline',false],
    'notebook'=>['Notebook','Cuaderno','Ruled paper · bookish headings','Papel rayado · títulos de libro','book','rounded','square','left','outline',false],
    'deepsea'=>['Ocean trenches','Fosas oceánicas','Bathymetric contours · luminous accents','Contornos submarinos · acentos luminosos','rounded','humanist','soft','left','tint',true],
    'laboratory'=>['Discovery lab','Laboratorio de descubrimientos','Instrument diagrams · crisp technical type','Diagramas de instrumentos · tipografía técnica','modern','humanist','square','left','outline',false],
    'evergreens'=>['Pine canopy','Dosel de pinos','Layered mountain forest · field-guide typography','Bosque de montaña por capas · estilo de guía de campo','book','modern','soft','left','tint',true],
    'canyon'=>['Canyon layers','Estratos del cañón','Sandstone strata · strong serif headings','Estratos de arenisca · títulos con serif','book','modern','square','left','outline',false],
    'museum'=>['Museum collection','Colección de museo','Archival mats · fine corner details','Marcos de archivo · esquinas ornamentadas','classic','modern','square','center','plain',false],
    'aurora'=>['Aurora ribbons','Cintas de aurora','Translucent ribbons · modern display type','Cintas translúcidas · títulos modernos','modern','rounded','round','center','tint',true],
    'orchard'=>['Orchard press','Grabados del huerto','Leaf prints · warm paper','Grabados de hojas · papel cálido','classic','humanist','round','center','tint',false],
    'metro'=>['Transit atlas','Atlas de transporte','Route maps · clear graphic labels','Mapas de rutas · etiquetas claras','humanist','modern','square','left','outline',false],
];
function resourceThemeKey(array $data): string {
    return isset(THEMES[$data['theme']??''])?$data['theme']:'grove';
}
function resourceDesigns(): array {
    $out=[];
    foreach (RESOURCE_DESIGNS as $id=>[$en,$es,$description,$descriptionEs,$font,$body,$frame,$align,$card,$dark]) {
        $out[$id]=['name'=>t($en,$es),'description'=>t($description,$descriptionEs),'font'=>$font,'body'=>$body,
            'frame'=>$frame,'align'=>$align,'card'=>$card,'dark'=>$dark];
    }
    return $out;
}
function resourceFont(array $data): string {
    return RESOURCE_FONTS[$data['font']??RESOURCE_DESIGNS[resourceThemeKey($data)][4]]??'Arial';
}
function resourceBodyFont(array $data): string {
    return RESOURCE_FONTS[RESOURCE_DESIGNS[resourceThemeKey($data)][5]];
}
function resourceThemeImage(string $theme,string $variant='light'): string {
    if (!isset(RESOURCE_DESIGNS[$theme]) || !in_array($variant,['light','dark','band'],true)) return '';
    return __DIR__.'/../assets/resource-themes/'.$theme.'-'.$variant.'.jpg';
}
function resourceThemeDataUri(string $theme,string $variant='light'): string {
    $path=resourceThemeImage($theme,$variant);
    return $path&&is_file($path)?'data:image/jpeg;base64,'.base64_encode(file_get_contents($path)):'';
}
const SLIDE_LAYOUTS=['standard','reverse','contrast','split'];
const SLIDE_ICONS=[
    'idea'=>'M9 17c0-4-4-4-4-9a7 7 0 0 1 14 0c0 5-4 5-4 9ZM9 20h6M11 23h2M12 17V9m-3-2 3 3 3-3',
    'ask'=>'M5 19 2 22V6q0-3 3-3h14q3 0 3 3v10q0 3-3 3ZM9 9a3 3 0 1 1 5 2l-2 1v1M12 16h.01',
    'explore'=>'M16 16l6 6M2 10a8 8 0 1 0 16 0 8 8 0 1 0-16 0M6 10a4 4 0 0 1 4-4',
    'practice'=>'M4 4h9M4 10h6M4 16h4M14 20l-5 1 1-5L20 6l4 4ZM17 9l4 4',
    'goal'=>'M19 11a8 8 0 1 1-6-6M15 13a4 4 0 1 1-4-4M11 13 21 3M17 7V2M17 7h5'
];
function resourcePalette(array $data): array {
    $palette=THEMES[$data['theme']??'grove']??THEMES['grove'];
    // Blend custom highlights toward white so dark text remains readable.
    if (preg_match('/^[a-f0-9]{6}$/iD',$data['highlight']??'')) {
        $palette[3]=implode('',array_map(fn($v)=>sprintf('%02X',round(hexdec($v)*.35+255*.65)),str_split($data['highlight'],2)));
    }
    return $palette;
}

const DIAGRAM_TYPES=['cycle','sequence','comparison','labeled-parts'];
const SUBJECTS=[
    'Art'=>'Arte','Biology'=>'Biología','Chemistry'=>'Química','Computer science'=>'Informática',
    'English'=>'Inglés','Geography'=>'Geografía','History'=>'Historia','Language arts'=>'Lengua y literatura',
    'Mathematics'=>'Matemáticas','Music'=>'Música','Physical education'=>'Educación física',
    'Physics'=>'Física','Science'=>'Ciencias','Social studies'=>'Ciencias sociales','Spanish'=>'Español'
];
function subjectName(string $subject): string {
    foreach (SUBJECTS as $en=>$es) {
        if (in_array(mb_strtolower(trim($subject)),[mb_strtolower($en),mb_strtolower($es)],true)) return t($en,$es);
    }
    return $subject;
}
function gradeNumber(string $grade): ?int {
    $g=mb_strtolower(trim($grade));
    if (preg_match('/preschool|preescolar|k[ií]nder|^(?:grade |grado )?k$|pre-?k$|^grade 0$|^kg$|^kindergarten$/u',$g)) return 0;
    if (preg_match('/secundaria|preparatoria|bachillerato/u',$g) && !preg_match('/[0-9]/',$g)) return 8;
    if (preg_match('/^(?:first|primer[oa]?)(?: grade| grado| de primaria)?$/u',$g)) return 1;
    if (preg_match('/^(?:second|segund[oa])(?: grade| grado| de primaria)?$/u',$g)) return 2;
    if (preg_match('/(?<!\d)(1[0-2]|[1-9])(?!\d)/u',$g,$m)) {
        $n=(int)$m[1];
        if ($n<=3 && str_contains($g,'secundaria')) return $n+6;
        if ($n<=3 && preg_match('/bachillerato|preparatoria/',$g)) return $n+9;
        return $n;
    }
    return match ($g) {'first grade','primer grado','primero de primaria'=>1,'second grade','segundo grado','segundo de primaria'=>2,'primaria'=>3,'secundaria'=>8,default=>null};
}
function choiceCount(string $grade): int {
    return (gradeNumber($grade)??12)<=2?3:4;
}

function gradeLabel(string $grade): string {
    foreach (['Preschool'=>'Preescolar','Kindergarten'=>'Kínder','College'=>'Universidad','Adult learners'=>'Adultos'] as $en=>$es)
        if ($grade===$en || $grade===$es) return t($en,$es);
    if (!preg_match('/^(?:Grade |Grado )?([0-9]+)(?:\.º de (Primaria|Secundaria|Bachillerato))?$/iu',$grade,$m)) return $grade;
    $n=(int)$m[1]+match($m[2]??''){'Secundaria'=>6,'Bachillerato'=>9,default=>0};
    return t('Grade '.$n, $n<=6?"$n.º de Primaria":($n<=9?($n-6).'.º de Secundaria':($n-9).'.º de Bachillerato'));
}

// Original subject icon paths dedicated to the public domain under CC0-1.0.
// https://creativecommons.org/publicdomain/zero/1.0/
function subjectPath(string $subject): string {
    $s=mb_strtolower($subject);
    return match(true) {
        (bool)preg_match('/math|matem|algebra|geometry|geometría/u',$s)=>'M3 7h8M7 3v8M14 7h7M4 15l6 6M4 21l6-6M14 16h7M14 20h7',
        (bool)preg_match('/biolog|natur|ecolog/',$s)=>'M4 20 16 8M8 16C-1 6 13 5 21 3c-1 9-2 20-13 13ZM11 13V9M11 13h5',
        (bool)preg_match('/histor|social|civic/',$s)=>'M2 8 12 2l10 6H2ZM5 11v7M12 11v7M19 11v7M2 21h20',
        (bool)preg_match('/geogra|earth|tierra/',$s)=>'M2 12a10 10 0 1 0 20 0 10 10 0 1 0-20 0M2 12h20M12 2q-9 10 0 20 9-10 0-20',
        (bool)preg_match('/comput|inform|prog|tech|tecn/',$s)=>'M8 6 2 12l6 6M16 6l6 6-6 6M14 3l-4 18',
        (bool)preg_match('/m[uú]sic/u',$s)=>'M9 17V6l12-3v11M9 10l12-3M9 17a3.5 3 0 1 1-7 0 3.5 3 0 1 1 7 0M21 14a3.5 3 0 1 1-7 0 3.5 3 0 1 1 7 0',
        (bool)preg_match('/physical|educación física|sport|deport/u',$s)=>'M2 12a10 10 0 1 0 20 0 10 10 0 1 0-20 0M5 5l14 14M5 19 19 5M2 10q11 1 12 12M10 2q1 11 12 12',
        (bool)preg_match('/scien|cien|chem|qu[ií]m|f[ií]sica|physics/u',$s)=>'M8 3h8M10 3v7L3 20q0 1 2 1h14q2 0 2-1l-7-10V3M7 15q3-2 5 0t5 0',
        (bool)preg_match('/^art|draw|dibujo/',$s)=>'M4 14 16 2l6 6-12 12-8 2ZM13 5l6 6M4 14l6 6',
        default=>'M12 6Q7 2 2 4v15q5-2 10 2 5-4 10-2V4q-5-2-10 2v15'
    };
}
function subjectSvg(string $subject,string $color,?string $icon=null): string {
    return '<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#'.$color.'" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="'.(SLIDE_ICONS[$icon??'']??subjectPath($subject)).'"/></svg>';
}

// A shared layout for browser, print and Office. Coordinates are in a 640 x 480 viewBox.
// Each entry contains center x/y, card width/height and the index of its successor.
function diagramLayout(string $type,int $n): array {
    $boxes=[];
    for ($i=0;$i<$n;$i++) {
        $angle=2*M_PI*$i/$n-M_PI/2+($n===6?M_PI/6:0);
        $boxes[]=match($type) {
            'cycle'=>[320+round(204*cos($angle)),240+round(175*sin($angle)),$n===6?176:202,78,($i+1)%$n],
            'sequence'=>[320,240+($i-($n-1)/2)*min(115,470/$n),510,min(82,340/$n),$i+1<$n?$i+1:null],
            'comparison'=>[($i%2)?474:166,240+(intdiv($i,2)-(ceil($n/2)-1)/2)*140,286,116,null],
            'labeled-parts'=>[($i%2)?487:153,240+(intdiv($i,2)-(ceil($n/2)-1)/2)*143,274,100,null]
        };
    }
    return $boxes;
}
function diagramTemplates(): array {
    $templates=[];
    foreach (DIAGRAM_TYPES as $type) for ($n=2;$n<=6;$n++) {
        $templates[$type][$n]=diagramSvg(['type'=>$type,'nodes'=>array_fill(0,$n,''),'labels'=>[]],['var(--tone)','var(--accent)','var(--sheet)','var(--pop)'],true);
    }
    return $templates;
}
function diagramSvg(array $diagram,array $palette,bool $template=false): string {
    [$ink,$accent,$paper,$pop]=array_map(fn($c)=>$template?$c:'#'.$c,$palette);
    $type=$diagram['type'];
    $boxes=diagramLayout($type,count($diagram['nodes']));
    $description=implode(' · ',array_map(fn($v,$l)=>$v.($l!==null?' — '.$l:''),$diagram['nodes'],$diagram['labels']));
    $xml='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 480" width="640" height="480" role="img" aria-label="'.e($description).'" font-family="Arial, sans-serif" text-anchor="middle">';
    $links=$cards='';
    foreach ($boxes as $i=>[$x,$y,$w,$h,$next]) {
        if ($next!==null) {
            [$tx,$ty]=$boxes[$next];
            $dx=$tx-$x; $dy=$ty-$y;
            $len=hypot($dx,$dy);
            $ux=$dx/$len; $uy=$dy/$len;
            $inset=min($w/2/max(.001,abs($ux)),$h/2/max(.001,abs($uy)))+3;
            $shift=($type==='cycle' && count($boxes)===2)?24:0;
            $a=$tx-$inset*$ux+$shift*$uy; $b=$ty-$inset*$uy-$shift*$ux;
            $links.='<path stroke="'.$accent.'" stroke-width="4" fill="none" d="M'.($x+$shift*$uy).' '.($y-$shift*$ux).' L'.$a.' '.$b.' m'.(-10*$ux+7*$uy).' '.(-10*$uy-7*$ux).' L'.$a.' '.$b.' l'.(-10*$ux-7*$uy).' '.(-10*$uy+7*$ux).'"/>';
        } elseif ($type==='labeled-parts') {
            $links.='<path stroke="'.$accent.'" stroke-width="4" fill="none" d="M320 240 V'.$y.' H'.$x.'"/>';
        }
        $fill=$type==='comparison' && $i%2?$pop:'#FFFFFF';
        $cards.='<rect x="'.($x-$w/2).'" y="'.($y-$h/2).'" width="'.$w.'" height="'.$h.'" rx="15" fill="'.$fill.'" stroke="'.$accent.'" stroke-width="3"/>';
        // A comparison of proper fractions can show equal-sized wholes without a new AI field.
        if ($type==='comparison' && preg_match('~^(\d{1,2})\s*/\s*(\d{1,2})$~D',$diagram['nodes'][$i],$m)
            && (int)$m[2]>0 && (int)$m[2]<=24 && (int)$m[1]<=(int)$m[2]) {
            $part=240/(int)$m[2];
            for ($j=0;$j<(int)$m[2];$j++) {
                $cards.='<rect x="'.($x-120+$j*$part).'" y="'.($y+30).'" width="'.$part.'" height="16" stroke="'.$ink.'" fill="'.($j<(int)$m[1]?$accent:'#FFFFFF').'"/>';
            }
        }
        foreach (['nodes','labels'] as $j=>$key) {
            $value=$diagram[$key][$i]??'';
            $size=min($j?22:25,floor(($w-16)/(.63*max(1,mb_strlen($value)))));
            $cards.='<text x="'.$x.'" y="'.($y+($j?19:-5)).'" font-weight="'.($j?400:700).'" fill="'.($j?$accent:$ink).'" font-size="'.$size.'">'.e($value).'</text>';
        }
    }
    if ($type==='labeled-parts') $links.='<circle cx="320" cy="240" r="10" fill="'.$accent.'"/>';
    return $xml.$links.$cards.'</svg>';
}

// Older slides stored a display copy of the check and visual inside editable text.
// Only unwrap exact copies. A manually edited line stays intact.
function separateSlideFields(array $data,bool $es): array {
    foreach ($data['lessons']??[] as $i=>$lesson) {
        // Some saved lessons contain both formats. Preserve free-form teacher edits
        // whenever they disagree with the previously generated numbered projection.
        if (isset($lesson['exit_ticket'],$lesson['exitTicket'],$lesson['exitAnswer'])) {
            if ($lesson['exitTicket']===implode("\n",exitLines($lesson,'prompt')) &&
                $lesson['exitAnswer']===implode("\n",exitLines($lesson,'answer'))) {
                unset($data['lessons'][$i]['exitTicket'],$data['lessons'][$i]['exitAnswer']);
            } else unset($data['lessons'][$i]['exit_ticket']);
        }
        foreach ($lesson['slides'] as $j=>$slide) {
            if (isset($slide['check_question'])) {
                $line=($es?'Comprueba — ':'Check — ').$slide['check_question'];
                $pos=array_search($line,$slide['bullets'],true);
                if ($pos!==false && count($slide['bullets'])>1) array_splice($slide['bullets'],$pos,1);
                elseif ($pos!==false) unset($slide['check_question']);
            }
            if (isset($slide['visual_suggestion'])) {
                $prefix=($es?'Imagen sugerida — ':'Suggested visual — ').$slide['visual_suggestion'];
                if (str_starts_with($slide['notes'],$prefix."\n") && trim(substr($slide['notes'],strlen($prefix)))!=='')
                    $slide['notes']=substr($slide['notes'],strlen($prefix)+1);
                elseif ($slide['notes']===$prefix) unset($slide['visual_suggestion']);
            }
            $data['lessons'][$i]['slides'][$j]=$slide;
        }
    }
    return $data;
}

function exitLines(array $unit,string $key): array {
    if (!isset($unit['exit_ticket'])) return explode("\n",$unit[$key==='prompt'?'exitTicket':'exitAnswer']);
    $items=[];
    foreach ($unit['exit_ticket'] as $i=>$q) $items[]=($i+1).'. '.$q[$key];
    return $items;
}

// Only bullet text participates. Odd runs contain a literal, teacher-selected phrase.
function emphasisRuns(string $line,?string $phrase): array {
    if ($phrase===null || $phrase==='' || !str_starts_with($line,'• ')) return [$line];
    return preg_split('~('.preg_quote($phrase,'~').')~iu',$line,-1,PREG_SPLIT_DELIM_CAPTURE)?:[$line];
}
function lessonLine(string $line,?string $phrase): string {
    $html='';
    foreach (emphasisRuns($line,$phrase) as $i=>$run) $html.=$i%2?'<mark>'.e($run).'</mark>':nl2br(e($run));
    return $html;
}

// The same vocabulary emphasis is available in editable pages and every export.
function documentVocabulary(array $data,array $brief): array {
    $terms=array_column($data['vocabulary']??[],'term');
    foreach ($data['lessons']??[] as $unit) array_push($terms,...array_column($unit['vocabulary']??[],'term'));
    if (preg_match('/water|agua/iu',$brief['topic']??$data['title']))
        array_push($terms,'evaporation','condensation','precipitation','evaporación','condensación','precipitación');
    return array_values(array_unique(array_filter($terms,fn($term)=>is_string($term)&&trim($term)!=='')));
}
function vocabularyRuns(string $text,array $terms): array {
    if (!$terms) return [$text];
    usort($terms,fn($a,$b)=>mb_strlen($b)<=>mb_strlen($a));
    $pattern=implode('|',array_map(fn($term)=>preg_quote($term,'~'),$terms));
    return preg_split('~(?<!\p{L})('.$pattern.')(?!\p{L})~iu',$text,-1,PREG_SPLIT_DELIM_CAPTURE)?:[$text];
}
function documentLine(string $text,array $meta): string {
    if (empty($meta['vocabulary'])) return lessonLine($text,$meta['emphasis']??null);
    $html='';
    foreach (vocabularyRuns($text,$meta['vocabulary']) as $i=>$run) {
        $safe=nl2br(e($run));
        $html.=$i%2?'<strong>'.$safe.'</strong>':$safe;
    }
    return $html;
}

// Only fixed paths can become vector images in the document exporters.
function lessonShape(string $key,string $color): string {
    $path=match($key) {
        'square'=>'M80 20H400V340H80Z',
        'round'=>'M65 50H415Q450 50 450 85V275Q450 310 415 310H65Q30 310 30 275V85Q30 50 65 50Z',
        'left'=>'M30 180L210 20V110H450V250H210V340Z',
        'right'=>'M450 180L270 20V110H30V250H270V340Z',
        'chevron'=>'M40 20H245L440 180L245 340H40L235 180Z',
        'triangle'=>'M240 20L415 340H65Z',
        'star'=>'M240 10L284 132H415L308 210L350 338L240 260L130 338L172 210L65 132H196Z',
        default=>'M240 20A160 160 0 1 1 239.9 20Z'
    };
    return '<svg xmlns="http://www.w3.org/2000/svg" width="480" height="360" viewBox="0 0 480 360"><path fill="#'.e($color).'" d="'.$path.'"/></svg>';
}
