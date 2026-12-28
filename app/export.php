<?php
declare(strict_types=1);
require_once __DIR__.'/design.php';
require_once __DIR__.'/phase2.php';
$lang=$brief['language'];
$data=separateSlideFields($data,$lang==='es');
$keys=($_GET['keys']??'')==='1';
$notes=($_GET['notes']??'')==='1';
$format=$_GET['format']??'print';
if (in_array($format,['print','pdf','pptx','html','docx','copy'],true)) planEvent('export');
$deck=$format==='pptx';
$scope=is_string($_GET['scope']??null)?$_GET['scope']:'all';
$paper=match($_GET['paper']??''){'letter'=>'letter','a4'=>'A4',default=>'auto'};
$orientation=($_GET['orientation']??'')==='landscape'?'landscape':'portrait';
$nameDate=($_GET['name_date']??'1')==='1';
$fontSize=match($_GET['font_size']??''){'small'=>9,'large'=>13,'huge'=>16,default=>10.5};
$spacing=filter_var($_GET['line_spacing']??1.45,FILTER_VALIDATE_FLOAT);
$spacing=$spacing!==false&&$spacing>=1&&$spacing<=2?$spacing:1.45;
$margins=[43,43,48,43];
if(is_string($_GET['margins']??null)) {
    $candidate=array_map(fn($item)=>filter_var($item,FILTER_VALIDATE_INT),explode(',',$_GET['margins']));
    if(count($candidate)===4&&!array_filter($candidate,fn($v)=>$v===false||$v<18||$v>90))$margins=$candidate;
}
$allowed=['all'];
foreach (['worksheet','quiz'] as $part) if (isset($data[$part])) $allowed[]=$part;
if (!empty($data['lessons'])) {
    array_push($allowed,'lessons','slides','activity','exit');
    if (empty($publicView)) $allowed[]='notes';
    foreach ($data['lessons'] as $index=>$unit) {
        $allowed[]='lesson-'.$index;
        if (!isset($unit['activities'])) $allowed[]='vocabulary';
    }
}
if (!in_array($scope,$allowed,true)) { http_response_code(400); exit(t('Unknown section','Sección desconocida')); }
$includeTests=in_array($scope,['worksheet','quiz'],true) ||
    ($scope==='all' && (!$deck || empty($data['lessons']) || ($_GET['appendix']??'')==='1'));
$inkFriendly=($_GET['ink']??'')==='1';
$palette=$inkFriendly?['25312D','41504A','FFFFFF','E5E9E7']:resourcePalette($data);
$themeId=$inkFriendly?'':resourceThemeKey($data);
$themeProfile=RESOURCE_DESIGNS[resourceThemeKey($data)];
$headingFont=resourceFont($data);
$bodyFont=resourceBodyFont($data);
$cardStyle=in_array($data['card_style']??'',['tint','outline','plain'],true)?$data['card_style']:$themeProfile[8];
$cardAlign=in_array($data['card_align']??'',['left','center','right'],true)?$data['card_align']:$themeProfile[7];
[$tone,$accent,$sheet,$pop]=$palette;
$subject=subjectName($brief['subject']);
$context=$subject.'  ·  '.gradeLabel($brief['grade']);
$icon=subjectSvg($subject,$accent);
$blocks=[['title',$data['title'],[$context],['icon'=>$icon,'font'=>$headingFont,'bodyFont'=>$bodyFont,'theme'=>$themeId,'paper'=>$paper,'orientation'=>$orientation,'fontSize'=>$fontSize,'spacing'=>$spacing,'margins'=>$margins]]];
if (in_array($format,['pdf','docx'],true) && $_SERVER['REQUEST_METHOD']==='POST') {
    $header=[];
    foreach(['school'=>t('School','Escuela'),'cct'=>'CCT','cycle'=>t('School year','Ciclo escolar'),
             'teacher'=>t('Teacher','Docente'),'signature'=>t('Signature','Firma')] as $key=>$label) {
        $value=$_POST[$key]??'';
        if (!is_string($value)||mb_strlen($value)>90) throw new RequestFailure('invalid');
        if (trim($value)!=='') $header[]=$label.' · '.trim($value);
    }
    if ($header) $blocks[0][2][]=implode('  |  ',$header);
    $criteria=$_POST['criterion']??'';
    if (!is_string($criteria)) throw new RequestFailure('invalid');
    $criteria=str_replace("\r\n","\n",$criteria);
    if (mb_strlen($criteria)>800) throw new RequestFailure('invalid');
    if (trim($criteria)!=='') {
        $lines=[];
        foreach (preg_split('/\R/u',trim($criteria)) as $line) {
            if (trim($line)!=='') $lines[]=trim($line).t('    [ ] Yes    [ ] No','    [ ] Sí    [ ] No');
        }
        $checklistBlock=['objectives',t('Checklist','Lista de cotejo').' · '.$data['title'],$lines,[]];
    }
}
$singleAssessment=in_array($scope,['worksheet','quiz'],true) ||
    ($scope==='all' && empty($data['lessons']) && in_array($brief['type'],['worksheet','quiz'],true));
if (!$deck && $nameDate && ($singleAssessment || ($scope==='all' && in_array($brief['type'],['booklet','reading'],true)))) $blocks[0][3]['identity']=true;
if ($deck && !privateResourceType($brief['type']) && !$singleAssessment) {
    $blocks[0][3]['art']=documentArt($brief,$data);
}
$coverArt=documentArt($brief,$data);
$usedArt=$coverArt?[$coverArt=>1]:[];
$answers=[];
if ($scope==='all') array_push($blocks,...phase2Blocks($data,$keys,$brief));
foreach ($data['lessons']??[] as $i=>$lesson) {
    if (in_array($scope,['worksheet','quiz'],true) || (str_starts_with($scope,'lesson-') && $scope!=='lesson-'.$i)) continue;
    $whole=in_array($scope,['all','lessons','lesson-'.$i],true);
    $heading=t('Lesson ','Clase ').($i+1).' · '.$lesson['title'];
    $targets=array_map(fn($v)=>'• '.$v,$lesson['objectives']);
    $structured=!isset($lesson['activities']);
    if ($structured && $deck) $targets[]=t('Start here','Para empezar').' — '.$lesson['hook'];
    if ($whole) $blocks[]=['objectives',$heading,array_merge([t('Objectives','Objetivos')],$targets),[]];
    if ($whole && $structured && !$deck) $blocks[]=['hook',t('Opening hook','Para empezar'),[$lesson['hook']],[]];
    if ($scope==='notes') {
        foreach ($lesson['slides'] as $j=>$slide) {
            $blocks[]=['slide',($i+1).'.'.($j+1).'  '.$slide['title'],explode("\n",$slide['notes']),[]];
        }
        continue;
    }
    if ($whole || $scope==='slides') foreach ($lesson['slides'] as $slide) {
        if (!empty($slide['skip'])) continue;
        $lines=[];
        foreach ($slide['bullets'] as $j=>$line) {
            $prefix=in_array($slide['format']??'',['steps','timeline'],true)?($j+1).'. ':'• ';
            $lines[]=$prefix.$line;
        }
        $layout=$slide['layout']??'standard';
        $meta=['layout'=>$layout,'emphasis'=>$slide['emphasis']??null,'break'=>$slide['page_before']??false,
            'badge'=>subjectSvg($subject,$layout==='contrast'?$pop:$accent,$slide['icon']??null)];
        if (isset($slide['video_id']) && preg_match('/^[a-zA-Z0-9_-]{11}$/D',$slide['video_id'])) {
            $meta['video']='https://youtu.be/'.$slide['video_id'];
        }
        if (isset($slide['diagram'])) {
            $meta['svg']=diagramSvg($slide['diagram'],$palette);
            $meta['alt']=array_map(fn($node,$label)=>$node.($label!==null?' — '.$label:''),$slide['diagram']['nodes'],$slide['diagram']['labels']);
        }
        if (!isset($meta['svg'])) {
            if (isset($slide['shape'])) {
                $meta['svg']=lessonShape($slide['shape'],$accent);
                $meta['alt']=[$slide['shape']];
            } elseif (isset($slide['photo'])) $meta['photo']=$slide['photo'];
            elseif (!$deck && isset(LESSON_ART[$slide['art']??''])) {
                $meta['photo']=base64_encode(file_get_contents(__DIR__.'/../assets/lesson-art/'.$slide['art'].'.jpg'));
            }
        }
        if(!empty($slide['free_canvas'])){
            $lines=[];$meta=['free_canvas'=>true];
            unset($slide['check_question']);
        }
        $meta['layers']=$slide['layers']??[];
        if (!$deck)foreach ($meta['layers'] as $layer) {
            if(in_array($layer['type'],['text','table'],true))$lines[]=$layer['value'];
            if($layer['type']==='image')$meta['pictures'][]=$layer['value'];
            if($layer['type']==='art'&&isset(LESSON_ART[$layer['value']]))$meta['pictures'][]=base64_encode(file_get_contents(__DIR__.'/../assets/lesson-art/'.$layer['value'].'.jpg'));
            if(in_array($layer['type'],['audio','video','gif'],true))$lines[]=t('Play in Planea tu Clase','Reproducir en Planea tu Clase').' · '.strtoupper($layer['type']);
        }
        if (isset($slide['transition'])) $meta['transition']=$slide['transition'];
        if (empty($meta['free_canvas']) && !isset($meta['svg']) && !isset($meta['photo']) && (!isset($slide['activity_type']) || isset($slide['art']))) {
            $key=lessonArt($brief,$data,$slide,$usedArt);
            if ($key!=='') $meta[$deck?'art':'paperArt']=$key;
        }
        if (visibleSlideArt($slide)) countLessonArt($usedArt,lessonArt($brief,$data,$slide,$usedArt));
        if (($slide['activity_type']??'')==='image_match') {
            $meta['quizImages']=array_values(array_filter($slide['bullets'],fn($key)=>isset(LESSON_ART[$key])));
            if ($meta['quizImages']) $lines=array_values(array_filter($lines,fn($v)=>!isset(LESSON_ART[mb_substr($v,2)])));
        }
        if(isset($slide['bank'])) $lines[]=implode('   ·   ',$slide['bank']);
        if (isset($slide['check_question'])) {
            $meta['check']=count($lines);
            $lines[]=t('Quick check','Comprueba').' — '.$slide['check_question'];
        }
        if ($notes) {
            $teacher=[];
            if (isset($slide['visual_suggestion'])) $teacher[]=t('Suggested visual','Imagen sugerida').' — '.$slide['visual_suggestion'];
            $teacher[]=t('Speaker notes','Notas del docente').' — '.$slide['notes'];
            if ($deck) $meta['notes']=$teacher;
            else array_push($lines,...$teacher);
        }
        $blocks[]=['slide',$slide['title'],$lines,$meta];
        if ($keys && isset($slide['solution'])) {
            $blocks[]=['slide',t('Answer','Respuesta').' · '.$slide['title'],explode("\n",$slide['solution']),['break'=>true]];
        }
    }
    if ($structured) {
        $terms=$lesson['vocabulary'];
        if ($whole || $scope==='vocabulary') $blocks[]=['vocabulary',t('Vocabulary','Vocabulario'),array_map(fn($v)=>$v['term'].' — '.$v['definition'],$terms),['terms'=>$terms,'style'=>$cardStyle,'align'=>$cardAlign]];
        $a=$lesson['activity'];
        $lines=[t('Materials','Materiales').' — '.implode(', ',$a['materials'])];
        foreach ($a['steps'] as $j=>$step) $lines[]=($j+1).'. '.$step;
        $lines[]=t('Support','Apoyo').' — '.$a['support'];
        $lines[]=t('Extension','Para profundizar').' — '.$a['extension'];
        if ($whole || $scope==='activity') $blocks[]=['activity',t('Hands-on activity','Actividad práctica'),$lines,[]];
    } else {
        if ($whole || $scope==='activity') $blocks[]=['activity',t('Activities','Actividades'),$lesson['activities'],[]];
    }
    if ($whole && !empty($lesson['song'])) array_push($blocks,...songBlocks($lesson['song']));
    if ($whole || $scope==='exit') {
        $exit=exitLines($lesson,'prompt');
        $answerLines=exitLines($lesson,'answer');
        $exitMeta=[];
        if ($deck && $keys) $exitMeta['notes']=array_merge([t('Answer key','Clave de respuestas')],$answerLines);
        if (!$deck && $scope==='exit') {
            $lined=[t('Name ______________________   Date __________','Nombre ______________________   Fecha __________')];
            foreach ($exit as $prompt) array_push($lined,$prompt,'________________________________________','________________________________________');
            $exit=$lined;
        }
        $blocks[]=['exit',t('Exit ticket','Preguntas de cierre'),$exit,$exitMeta];
        if (!$deck) $answers[]=[$heading,$answerLines];
    }
}
if ($includeTests) foreach (['worksheet'=>t('Worksheet','Hoja de trabajo'),'quiz'=>t('Quiz','Evaluación')] as $part=>$title) {
    if (!isset($data[$part]) || ($scope!=='all' && $scope!==$part)) continue;
    $test=$data[$part];
    if ($part==='worksheet' && ($brief['template']??'mixed')!=='mixed') $title.=' · '.(worksheetTemplates()[$brief['template']]??'');
    $name=t('Name __________________________    Date ____________','Nombre __________________________    Fecha ____________');
    $story=$part==='worksheet' && ($brief['template']??'')==='reading_comprehension';
    $heading=$story?t('Read the story','Lee el cuento'):t('Instructions','Indicaciones');
    if (!$singleAssessment) $heading=$title.' · '.$heading;
    $assessmentMeta=['passage'=>true];
    if ($story) $assessmentMeta['vocabulary']=documentVocabulary($data,$brief);
    if ($part==='worksheet' && ($key=documentArt($brief,$data))) $assessmentMeta['paperArt']=$key;
    $lines=$deck||!$nameDate||$singleAssessment?[$test['instructions']]:[$name,$test['instructions']];
    $blocks[]=[$part,$heading,$lines,$assessmentMeta];
    $list=[];
    foreach ($test['questions'] as $i=>$q) {
        $lines=[];
        foreach ($q['choices'] as $j=>$choice) $lines[]='☐  '.chr(65+$j).') '.$choice;
        if ($q['kind']==='image_match' && !empty($q['task_targets'])) $lines[]=implode('    ·    ',$q['task_targets']);
        if ($q['kind']==='tf') $lines[]='☐ '.t('True','Verdadero').'      ☐ '.t('False','Falso');
        $ruled=!in_array($q['kind'],['choice','multi','poll'],true) && !$deck;
        $ruledFrom=count($lines);
        if ($ruled) array_push($lines,...array_fill(0,$q['response_lines']??($q['kind']==='short'?3:1),'________________________________________________'));
        $meta=['section'=>$part,'ruled'=>$ruled,'ruledFrom'=>$ruledFrom,'break'=>$i>0 && !empty($q['page_before'])];
        if ($part==='worksheet' && isset($q['section'])) {
            $blocks[]=['directions',$q['section']['title'],[$q['section']['instructions']],['section'=>$part,'break'=>$meta['break']]];
            $meta['break']=false;
        }
        if ($part==='worksheet' && !in_array($q['kind'],['image_match','label'],true) && isset(LESSON_ART[$q['art']??''])) $meta['paperArt']=$q['art'];
        if($q['kind']==='label') {
            $meta['alt']=$q['task_items'];
            $meta['svg']=diagramSvg(['type'=>'labeled-parts','nodes'=>array_map(fn($i)=>(string)($i+1),array_keys($q['task_items'])),'labels'=>$q['task_items']],$palette);
        }
        if($q['kind']==='image_match') {
            $meta['quizImages']=array_values(array_intersect($q['task_items'],array_keys(LESSON_ART)));
            $meta['wordBank']=true;
        }
        $taskLines=$q['kind']==='image_match'?[]:worksheetTaskLines($q);
        $blocks[]=['question',($i+1).'. '.$q['prompt'].($taskLines?"\n".implode("\n",$taskLines):''),$lines,$meta];
        $list[]=($i+1).'. '.$q['answer'];
    }
    $blocks[]=['footer',$context.'  ·  '.$title,[],['section'=>$part]];
    $answers[]=[$title,$list];
}
if ($keys) foreach ($answers as [$title,$lines]) {
    $blocks[]=['answers',t('Answer key','Clave de respuestas').' · '.$title,$lines,[]];
}
if (isset($checklistBlock)) $blocks[]=$checklistBlock;
$filename='chalkraft-'.(int)$resource['id'].($scope==='all'?'':'-'.$scope);
if ($format==='pdf') {
    require __DIR__.'/pdf.php';
    sendPdf($blocks,$filename,$palette,$lang,$cardStyle,$cardAlign);
}
if (in_array($format,['docx','pptx'],true)) {
    require __DIR__.'/office.php';
    if (($_SERVER['HTTP_X_CHALKRAFT_DESTINATION']??'')==='drive') {
        cloudRequire($user);
        if (isset($_POST['version']) && (int)$_POST['version']!==(int)($resource['version']??0)) cloudReply(['error'=>'conflict'],409);
        $access=cloudGrant('drive');
        if (!$access) cloudReply(['error'=>'consent'],403);
        unset($_SESSION['cloud_grants']['drive']);
        session_write_close();
        try {
            sendOffice($blocks,$format,$filename,$palette,
                function($path,$mime)use($access,$format,$data,&$link){
                    $link=driveImport($access,$path,$mime,$data['title'],$format==='pptx');
                });
            cloudReply(['url'=>$link]);
        } catch (CloudFailure $e) { cloudReply(['error'=>$e->getMessage()],422); }
        catch (Throwable) { cloudReply(['error'=>'drive'],502); }
    }
    sendOffice($blocks,$format,$filename,$palette);
    exit;
}
if ($format==='html') header('Content-Disposition: attachment; filename="'.$filename.'.html"');
if ($format!=='copy'): ?>
<!doctype html><html lang="<?=$lang?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($data['title'])?></title>
<style>
:root{--tone:#<?=$tone?>;--accent:#<?=$accent?>;--sheet:#<?=$sheet?>;--pop:#<?=$pop?>}
*{box-sizing:border-box;print-color-adjust:exact;-webkit-print-color-adjust:exact}
body{font:12pt/1.5 '<?=e($bodyFont)?>',Arial,sans-serif;max-width:850px;margin:2rem auto;padding:0 4%;color:var(--tone);overflow-wrap:anywhere}
h1,h2,h3{line-height:1.18;margin:0 0 .55em;color:var(--section)}
h1,h2{font-family:'<?=e($headingFont)?>',Arial,sans-serif}h1{font-size:27pt}h2{font-size:18pt}h3{font-size:13pt}
p{margin:.4em 0;white-space:pre-wrap}
section{margin:1.4em 0;padding:.75em 1em;border-radius:14px}h1,h2,h3{color:var(--accent)}
.poster-panel,.knowledge-panel,.flashcard{background:var(--sheet);border:2px solid var(--accent);border-radius:12px;padding:1em 1.3em}.rubric-criterion{border-left:4px solid var(--accent)}.reading-level{border-top:4px solid var(--accent)}
.title,.slide{border-radius:14px;border:none;padding:1.6em}.slide{background:var(--sheet)}
.title{text-align:center;padding:1.4em 1em 0}.title svg{display:none}.title p{font-size:10pt;color:var(--accent)}.paper-name{text-align:right;font-weight:bold;font-size:10pt;margin-bottom:1.5em}
.slide{border-bottom:6px solid var(--pop)}
.slide .diagram svg{width:min(100%,460px);height:auto;display:block;margin:1em auto 0}
.check{background:white;border-radius:8px;padding:.7em;color:var(--accent);font-weight:650}
.terms{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.65em}
.term{background:var(--sheet);padding:1em;border-radius:10px;break-inside:avoid}
.term b{color:var(--section);font-size:1.1em}
.worksheet,.quiz,.answers{padding:0;border:0}
.worksheet h2,.quiz h2,.answers h2{color:var(--accent);font-weight:800}.paper-passage-export{display:flow-root;background:var(--sheet);padding:1.1em;border:1px solid var(--accent);border-radius:14px}.paper-passage-export p{white-space:pre-wrap}.paper-export-art{float:right;width:30%;max-width:225px;margin:0 0 12px 16px;border-radius:13px}.paper-export-pictures{display:flex;flex-wrap:wrap;gap:12px}.paper-export-pictures figure{flex:0 1 30%;min-width:100px;text-align:center;margin:0}.paper-export-pictures img{width:100%;border-radius:10px}
.worksheet p,.quiz p{margin:1em .4em;white-space:pre-line}.worksheet{display:flow-root;background:var(--sheet);padding:1em;border-radius:14px}
.question{padding:.45em 0;border:none;margin:1em 0}
.question p{padding-left:1.4em}
.word-bank-export{background:var(--sheet);padding:.7em;border-radius:8px;text-align:center;font-weight:650}.question .ruled{border-bottom:1px dashed #8196a3;margin:.35em 0;height:1.8em;font-size:inherit;color:transparent;white-space:nowrap;overflow:hidden}
.footer{border:0;border-top:2px solid var(--section);border-radius:0;text-align:right;font-size:10pt;padding:.7em 0}
nav{display:flex;justify-content:space-between;align-items:center}button,nav a{background:var(--tone);color:white;border:0;border-radius:6px;padding:.75em 1em;font:inherit;text-decoration:none;cursor:pointer}
@page{margin:<?=implode('pt ',$margins)?>pt;size:<?=$paper==='auto'?'':$paper?> <?=$orientation?>}
body{font-size:<?=$fontSize?>pt;line-height:<?=$spacing?>}
.term{text-align:<?=$cardAlign?>}
<?php if ($cardStyle!=='tint'): ?>.term{background:white;border:<?=$cardStyle==='outline'?'1px solid var(--accent)':'0'?>}<?php endif ?>
mark{background:var(--pop);color:var(--tone)}
<?php if ($themeId): ?>
.title{background:var(--sheet) url('<?=resourceThemeDataUri($themeId,'band')?>') center top/100% auto no-repeat;border-radius:<?=$themeProfile[6]==='square'?'2px':'14px'?>;padding:1.3em 1em}
.title h1{text-align:<?=$themeProfile[7]?>}
.slide,.poster-panel,.knowledge-panel,.flashcard{background:var(--sheet) url('<?=resourceThemeDataUri($themeId,'light')?>') center/100% 100% no-repeat;border-bottom:none;border-radius:<?=$themeProfile[6]==='square'?'2px':'14px'?>}
.slide.contrast{background:var(--tone) url('<?=resourceThemeDataUri($themeId,'dark')?>') center/100% 100% no-repeat}
<?php if ($themeProfile[9]): ?>.slide:not(.contrast){background:var(--tone) url('<?=resourceThemeDataUri($themeId,'dark')?>') center/100% 100% no-repeat;color:white!important}.slide:not(.contrast) h2{color:var(--pop)!important}.slide .check{color:var(--tone)}<?php endif ?>
.paper-passage-export,.reading-level,.booklet-page{border-radius:<?=$themeProfile[6]==='square'?'2px':'14px'?>;border-left:3px solid var(--accent)}
<?php endif ?>
.slide a{color:inherit;text-decoration:underline}.slide>.badge{float:right;margin:0 0 .4em 1em}
.slide.reverse .copy{display:flex;flex-direction:column}
.slide.reverse .copy h2{order:1;margin:1em 0 0}
.slide.reverse .diagram{grid-row:1}
.slide.reverse:has(.diagram){display:grid;grid-template-columns:40% 1fr;gap:1em;align-items:center}
.slide.reverse:has(.diagram) .diagram{grid-column:1;grid-row:1/span 2}
.slide.reverse:has(.diagram) .badge{grid-column:2;margin:0}
.slide.contrast{background:var(--tone);color:white}
.slide.contrast h2{color:var(--pop)}
.slide.contrast .diagram{background:var(--sheet);border-radius:10px}
.slide.split h2{background:var(--tone);color:white;padding:.65em;border-radius:8px}
.slide.split .badge{background:white;padding:3px;border-radius:8px;margin:.45em}
@media print{.break-page{break-before:page}}
@media screen and (max-width:560px){.terms{grid-template-columns:1fr}section{padding:.75em}.title,.slide{padding:1em}}
@media print{body{padding:0;margin:0;max-width:none}nav{display:none}section{break-inside:avoid}.paper-passage-export,.reading-level,.booklet-page{break-inside:auto}.worksheet,.quiz,.answers,.objectives{break-before:page;break-after:avoid}.title+.objectives,.title+.worksheet,.title+.quiz{break-before:auto}.footer{break-before:avoid}h1,h2,h3{break-after:avoid}.vocabulary{break-inside:auto}.slide .diagram svg{max-height:72mm}}
</style></head><body>
<?php if ($format==='print'): ?><nav><a href="<?=e(url($returnRoute??('edit/'.$resource['id'])))?>"><?=t('Back to editor','Volver al editor')?></a><button id="print"><?=t('Print / Save PDF','Imprimir / Guardar PDF')?></button></nav><script defer src="<?=e(url('assets/print.js'))?>"></script><?php endif ?>
<?php endif;
foreach ($blocks as [$kind,$heading,$lines,$meta]):
    $color=$accent;
    $tag=match($kind){'title'=>'h1','question'=>'h3','footer'=>'small',default=>'h2'};
?>
<section class="<?=$kind?> <?=!empty($meta['passage'])?'paper-passage-export':''?> <?=e($meta['layout']??'')?> <?=!empty($meta['break'])?'break-page':''?>" style="--section:#<?=$color?>;color:#<?=($meta['layout']??'')==='contrast'?'FFFFFF':$tone?>;font-family:<?=e($bodyFont)?>,Arial,sans-serif;line-height:<?=$spacing?>;<?=!empty($meta['passage'])?'background:#'.$sheet.';border:1px solid #'.$accent.';border-radius:14px;padding:16px;':''?>">
<?php if (!empty($meta['identity'])): ?><p class="paper-name" style="text-align:right"><?=t('Name _______________________   Date __________','Nombre _______________________   Fecha __________')?></p><?php endif ?>
<?php if ($kind==='slide'): ?><div class="badge"><?=$meta['badge']??''?></div><div class="copy"><?php endif ?>
<<?=$tag?> style="font-family:<?=e($headingFont)?>,Arial,sans-serif;color:#<?=($meta['layout']??'')==='contrast'?$pop:$accent?>;<?=$kind==='title'?'text-align:'.$themeProfile[7].';':''?>"><?=nl2br(e($heading))?></<?=$tag?>>
<?php if(isset($meta['paperArt'])): ?><img class="paper-export-art" style="float:right;width:30%;max-width:225px;margin:0 0 12px 16px;border-radius:12px" alt="" src="data:image/jpeg;base64,<?=base64_encode(file_get_contents(__DIR__.'/../assets/lesson-art/'.$meta['paperArt'].'.jpg'))?>"><?php endif ?>
<?php if (!empty($meta['quizImages'])): ?><div class="paper-export-pictures" style="display:flex;flex-wrap:wrap;gap:12px"><?php foreach($meta['quizImages'] as $number=>$key): ?><figure style="width:29%;min-width:92px;margin:4px;text-align:center"><img src="data:image/jpeg;base64,<?=base64_encode(file_get_contents(__DIR__.'/../assets/lesson-art/'.$key.'.jpg'))?>" alt="<?=e(t('Illustration ','Ilustración ').($number+1))?>" style="width:100%;height:auto;border-radius:10px"><figcaption><?=$number+1?></figcaption></figure><?php endforeach ?></div><?php endif ?>
<?php if (isset($meta['terms'])): ?>
<div class="terms"><?php foreach ($meta['terms'] as $term): ?>
<div class="term"><b><?=e($term['term'])?></b><p><?=nl2br(e($term['definition']))?></p></div>
<?php endforeach ?></div>
<?php else: foreach ($lines as $j=>$line): ?>
<?php $rule=($meta['ruled']??false)&&$j>=($meta['ruledFrom']??0); ?>
<p class="<?=$rule?'ruled':(!empty($meta['wordBank'])&&$j===0?'word-bank-export':(($meta['check']??-1)===$j?'check':''))?>" <?=$rule?'style="border-bottom:1px dashed #8196a3;min-height:24px;color:transparent"':''?>><?=$rule?'&nbsp;':documentLine($line,$meta)?></p>
<?php endforeach; endif ?>
<?php if (isset($meta['video'])): ?><p><a rel="noreferrer noopener" target="_blank" href="<?=e($meta['video'])?>">Video · <?=e($meta['video'])?></a></p><?php endif ?>
<?php if ($kind==='slide'): ?></div><?php endif ?>
<?php foreach ($meta['pictures']??[] as $picture): ?><img src="data:image/jpeg;base64,<?=e($picture)?>" alt="" style="max-width:100%;width:260px"><?php endforeach ?>
<?php if (isset($meta['photo'])): ?><div class="diagram"><img src="data:image/jpeg;base64,<?=e($meta['photo'])?>" alt="" style="max-width:100%;width:330px"></div><?php endif ?>
<?php if (isset($meta['svg'])): ?><div class="diagram"><?=$meta['svg']?></div><?php endif ?>

</section>
<?php endforeach;
if ($format!=='copy'): ?></body></html><?php endif ?>
