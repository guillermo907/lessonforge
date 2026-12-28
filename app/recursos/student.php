<?php
declare(strict_types=1);

// Only the shared folio is fixed. Each subject composes its own teaching
// sequence from the text, tasks, illustrations and response spaces.
function aulaStudent(array $item, bool $print): string {
    $slug=$item['slug'];
    $parts=array_map('e',preg_split('/\n\n/', $item['intro']));
    $intro=nl2br(e($item['intro']));
    $media=$item['media'];
    $picture=static fn(string $name,string $alt,int $size=90)=>aulaIllustration(
        ['slug'=>'pieza-'.$name],$print,$alt,$size);
    $art=static fn(string $alt,int $size=155)=>aulaIllustration($item,$print,$alt,$size);
    $ask=static fn(int $n)=>'<div class="do"><b>'.$n.'</b> '.e($item['tasks'][$n-1][0]).'</div>';
    $answer=static fn(int $n)=>aulaResponse($item,$n-1);
    $task=static fn(int $n)=>$ask($n).$answer($n);
    $draw=static fn(int $h)=>'<div class="aula-sketch" style="height:'.$h.'pt"></div>';
    $lines=static fn(int $n)=>str_repeat('<div class="aula-line"></div>',$n);
    $cap=static fn(string $title)=>'<div class="strip">'.e($title).'</div>';
    $note=static fn(string $text)=>'<div class="brief">'.$text.'</div>';
    $cue=static fn(string $text)=>'<div class="look">'.e($text).'</div>';
    $grid=static function(array $cells,int $columns,string $style='tiles'): string {
        $out='<table class="board '.$style.'">';
        foreach(array_chunk($cells,$columns) as $row) $out.='<tr><td>'.implode('</td><td>',$row).'</td></tr>';
        return $out.'</table>';
    };
    $pair=static fn(string $a,string $b,int $percent=50,string $style='')=>
        '<table class="spread '.$style.'"><tr><td style="width:'.$percent.'%">'.$a.'</td><td>'.$b.'</td></tr></table>';
    $cut=static fn(array $tiles,int $cols)=>'<div class="aula-cut">✂ &nbsp; Recorta por las líneas punteadas</div>'.$grid($tiles,$cols,'pieces');
    $source=static fn(string $label,string $copy)=>'<div class="source">'.$cap($label).$copy.'</div>';
    $field=static fn(string $label,int $n)=>$cap($label).$lines($n);
    $plate=static fn(string $img,string $instruction)=>'<div class="plate">'.$img.$cue($instruction).'</div>';
    $panel=static fn(string $img,string $instruction)=>$pair($img,$cue($instruction),31,'focus');
    $data=aulaMedia($item);
    $title=e($item['title']);
    $subject=e(AULA_SUBJECTS[$item['subject']]);
    $age=e(AULA_LEVELS[$item['level']]);
    $mins=$item['minutes'];
    $content=require __DIR__.'/layouts/'.$item['subject'].'.php';
    $name='<div class="folio-name">Nombre _____________________ &nbsp; Fecha _________</div>';
    $meta='<div class="folio-meta">'.$subject.' &nbsp; / &nbsp; '.$age.' &nbsp; · &nbsp; '.$mins.' min</div>';
    $h='<h1>'.$title.'</h1>';
    $header=match ($style) {
        'gazette','story','letter','archive'=>$meta.$h.$name,
        'studio','play','comic','stage'=>$h.$meta.$name,
        'lab','report','register','map'=>$pair($h,$meta.$name,56,'title-side'),
        default=>$meta.$name.$h
    };
    return '<div lang="es" class="'.aulaClass($item).' aula-student-sheet composition '.$style.'">'.
        '<div class="folio">'.$header.'</div><div class="lesson-body">'.$content.'</div></div>';
}
