<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../app/recursos/catalog.php';
require __DIR__.'/../app/recursos/sheet.php';
function e(string $value): string { return htmlspecialchars($value,ENT_QUOTES,'UTF-8'); }
function verify(bool $valid, string $message): void {
    if (!$valid) throw new RuntimeException($message);
}
$catalog=aulaCatalog();
verify(count($catalog)>=64 && count(aulaFilter($catalog,['access'=>'free']))===30,'Public selection');
foreach (array_keys(AULA_SUBJECTS) as $subject) {
    $items=aulaFilter($catalog,['subject'=>$subject]);
    verify(count($items)>=8 && aulaFilter($items,['access'=>'free']) && aulaFilter($items,['access'=>'premium']),$subject);
}
verify(isset(aulaFilter($catalog,['q'=>'MATEMATICAS fracciones','format'=>'diagram','level'=>'2'])['tiras-de-fracciones']),'Combined search');
verify(!aulaFilter($catalog,['q'=>'not-in-catalog']),'Empty result');
$art=[];
foreach ($catalog as $slug=>$row) {
    $image=__DIR__.'/../assets/aula/'.$slug.'.jpg';
    verify(is_file($image) && getimagesize($image)[0]>=350,'Missing or undersized illustration '.$slug);
    $hash=hash_file('sha256',$image);
    verify(!isset($art[$hash]),'Repeated illustration '.$slug);
    $art[$hash]=true;
    verify(preg_match('/^[a-z0-9-]+$/D',$slug)===1 && isset(AULA_FORMATS[$row['format']],AULA_LEVELS[$row['level']]),$slug);
    foreach ([false,['plan'=>'free'],['plan'=>'other']] as $user) verify(aulaAllowed($row,$user)===$row['free'],'Permission '.$slug);
    foreach (['pro','max'] as $plan) verify(aulaAllowed($row,compact('plan')),'Paid '.$slug);
    $student=aulaSheet($row,false);
    $teacher=aulaSheet($row,true);
    $tickets=aulaTickets($row);
    verify(str_contains($student,'data:image/jpeg;base64,') && str_contains($teacher,'data:image/jpeg;base64,'),'Embedded print illustration '.$slug);
    [$folio,$activity]=explode('<div class="lesson-body">',$student,2);
    verify(!str_contains($folio,'<img') && str_contains($activity,base64_encode(file_get_contents($image))),'Illustrated activity '.$slug);
    verify(!str_contains($activity,'alt=""') && substr_count($activity,'class="do"')===3,'Accessible prompts '.$slug);
    preg_match_all('~data:image/svg\+xml;base64,([^"]+)~',$activity,$diagrams);
    foreach ($diagrams[1] as $svg) verify(simplexml_load_string(base64_decode($svg,true))!==false,'Activity SVG '.$slug);
    verify(str_contains($student,'grade-'.$row['level']),'Age treatment '.$slug);
    if ($slug==='pistas' || $slug==='independencia') verify(str_contains($student,'data:image/svg+xml'),'Working diagram '.$slug);
    verify(count($row['tasks'])===3 && count($row['exit'])===2,$slug);
    foreach ($row['tasks'] as [$prompt,$key]) {
        verify(str_contains($student,e($prompt)) && str_contains($teacher,e($key)) && !str_contains($student,e($key)),'Student / teacher separation '.$slug);
    }
    verify(substr_count($tickets,e($row['exit'][0]))===4 && str_contains($teacher,e($row['exit'][1])) && !str_contains($tickets,e($row['exit'][1])),$slug);
    if (in_array($row['format'],['diagram','studio'],true)) {
        verify((bool)simplexml_load_string(aulaFigure($row['media'][0])),'Diagram '.$slug);
    }
}
echo "PASS classroom catalog, filters, permission matrix, keys, diagrams and exit slips\n";
require_once __DIR__.'/../app/recursos/access.php';
foreach (['https://other.test','//other.test','recursos/../admin','recursos/no-existe','recursos/silabas?pdf=guia','recursos/silabas?descarga=guia&extra=1',[],null] as $target) {
    verify(aulaReturnPath($target)==='', 'Untrusted return destination');
}
foreach (['recursos/silabas','recursos/silabas?descarga=alumno','recursos/decenas-sueltas'] as $target) {
    verify(aulaReturnPath($target)===$target,'Known activity');
}
verify(!aulaNeedsAccount($catalog['silabas'],false),'First activity');
$_COOKIE['aula_sample']='silabas';
verify(!aulaNeedsAccount($catalog['silabas'],false),'Same activity');
verify(aulaNeedsAccount($catalog['butaca'],false),'Another activity');
verify(!aulaNeedsAccount($catalog['butaca'],['plan'=>'free']),'Signed-in access');
echo "PASS sample scope and validated resource return paths\n";
