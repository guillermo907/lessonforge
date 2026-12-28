<?php
declare(strict_types=1);

const AULA_SUBJECTS = [
    'matematicas'=>'Matemáticas', 'espanol'=>'Español', 'ciencias'=>'Ciencias',
    'geografia'=>'Geografía', 'ingles'=>'Inglés', 'historia'=>'Historia',
    'artes'=>'Artes', 'civica'=>'Formación cívica'
];
const AULA_LEVELS = [1=>'1.º y 2.º de primaria', 2=>'3.º y 4.º de primaria', 3=>'5.º y 6.º de primaria', 4=>'Secundaria'];
const AULA_FORMATS = [
    'cards'=>'Tarjetas recortables', 'table'=>'Tabla de datos', 'reading'=>'Lectura',
    'diagram'=>'Lámina', 'case'=>'Estudio de caso', 'lab'=>'Experimento', 'studio'=>'Taller de dibujo'
];

// Each prompt is paired with its marking guidance. The slug and access level
// remain stable when a collection is reordered or expanded.
function aulaItem(string $slug, bool $free, int $level, int $minutes, string $title, string $goal,
    string $format, string $intro, array $media, array $tasks, string $start, string $support, string $challenge): array {
    return compact('slug','free','level','minutes','title','goal','format','intro','media','tasks','start','support','challenge');
}

function aulaCatalog(): array {
    $catalog=[];
    $exit=require __DIR__.'/exit.php';
    foreach (AULA_SUBJECTS as $subject=>$label) {
        $items=require __DIR__.'/'.$subject.'.php';
        foreach ($items as $i=>$item) {
            $slug=$item['slug'];
            if (isset($catalog[$slug]) || !isset($exit[$slug])) throw new LogicException('Invalid classroom item '.$slug);
            $catalog[$slug]=$item+['subject'=>$subject,'position'=>$i,'exit'=>$exit[$slug]];
        }
    }
    uasort($catalog,fn($a,$b)=>$a['position']<=>$b['position']);
    return $catalog;
}

function aulaAllowed(array $item, array|false $user): bool {
    return $item['free'] || in_array($user['plan']??null,['pro','max'],true);
}

function aulaNormalize(string $text): string {
    return strtr(mb_strtolower($text),['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u']);
}

function aulaFilter(array $catalog, array $filters): array {
    $words=preg_split('/\s+/u',aulaNormalize($filters['q']??''),-1,PREG_SPLIT_NO_EMPTY);
    return array_filter($catalog,static function($item) use ($filters,$words) {
        foreach (['subject','level','format','access'] as $key) {
            $value=$key==='access'?($item['free']?'free':'premium'):$item[$key];
            if (($filters[$key]??'')!=='' && (string)$value!==$filters[$key]) return false;
        }
        $haystack=aulaNormalize(implode(' ',[$item['title'],$item['goal'],AULA_SUBJECTS[$item['subject']],
            AULA_FORMATS[$item['format']],AULA_LEVELS[$item['level']]]));
        foreach ($words as $word) if (!str_contains($haystack,$word)) return false;
        return true;
    });
}
