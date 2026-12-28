<?php
declare(strict_types=1);
require_once __DIR__.'/figures.php';
require_once __DIR__.'/responses.php';
require_once __DIR__.'/student.php';

function aulaIllustration(array $item, bool $print, string $alt='', int $width=0): string {
    $file='assets/aula/'.$item['slug'].'.jpg';
    $src=$print?'data:image/jpeg;base64,'.base64_encode(file_get_contents(dirname(__DIR__,2).'/'.$file)):url($file);
    return '<img class="aula-illustration" '.($width?'style="width:'.$width.'pt"':'').' alt="'.e($alt).'" src="'.e($src).'">';
}

function aulaDiagram(string $name, string $alt, array $data=[]): string {
    return '<img class="aula-figure" alt="'.e($alt).'" src="data:image/svg+xml;base64,'.base64_encode(aulaFigure($name,$data)).'">';
}

function aulaMedia(array $item): string {
    $media=$item['media'];
    if (!$media) return '';
    if (in_array($item['format'],['diagram','studio'],true)) {
        return aulaDiagram($media[0],$media[1]);
    }
    $cards=$item['format']==='cards';
    $short=$cards && max(array_map('mb_strlen',$media))<=12;
    $cols=$short?(count($media)===6?3:4):2;
    $out=$cards?'<div class="aula-cut">✂ &nbsp; Recorta por las líneas punteadas</div>':'';
    $out.='<table class="'.($cards?'aula-cards'.($short?' aula-short':''):'aula-data').'">';
    foreach ($cards?array_chunk($media,$cols):$media as $i=>$row) {
        $cell=$i===0&&!$cards?'th':'td';
        $out.='<tr>';
        foreach($row as $value) $out.='<'.$cell.($cards?' style="width:'.(100/$cols).'%"':'').'>'.e($value).'</'.$cell.'>';
        $out.='</tr>';
    }
    $out.='</table>';
    if ($item['slug']==='pistas') {
        $out.=aulaDiagram('distance','Gráfica de las mediciones de la tabla. Círculos para A y cuadrados para B.',$media);
    }
    return $out;
}

function aulaClass(array $item): string {
    return 'aula-paper grade-'.$item['level'].' subject-'.$item['subject'].' format-'.$item['format'].' topic-'.$item['slug'];
}

function aulaSheet(array $item, bool $guide, bool $print=true): string {
    if (!$guide) return aulaStudent($item,$print);
    $minutes=$item['minutes'];
    ob_start();
    ?>
    <div lang="es" class="<?=aulaClass($item)?> aula-guide">
    <div class="aula-kicker"><span><?=e(mb_strtoupper(AULA_SUBJECTS[$item['subject']]))?></span> &nbsp; <small><?=e(AULA_LEVELS[$item['level']])?> · <?=$minutes?> min</small></div>
    <table class="aula-mast"><tr><td>
    <div class="aula-section">GUÍA DOCENTE</div>
    <h1><?=e($item['title'])?></h1>
    </td><td class="aula-art-cell"><?=aulaIllustration($item,$print)?></td></tr></table>
    <div class="aula-stimulus"><b>Propósito</b> &nbsp; <?=e($item['goal'])?></div>
    <h2>Preparación e inicio <span>· 5 min</span></h2><p><?=e($item['start'])?></p>
    <h2>Trabajo en clase <span>· <?=$minutes-10?> min</span></h2>
    <div class="aula-section">RESPUESTAS Y CRITERIOS</div>
    <?php foreach ($item['tasks'] as $i=>[$prompt,$key]): ?>
    <div class="aula-task"><span class="aula-num"><?=$i+1?></span> <?=e($key)?></div>
    <?php endforeach ?>
    <div class="aula-hint"><b>Si necesitan apoyo</b> &nbsp; <?=e($item['support'])?></div>
    <h2>Cierre <span>· 5 min</span></h2>
    <p>Reparte un boleto o lee la pregunta en voz alta. <?=e($item['exit'][0])?></p>
    <p><b>Evidencia esperada.</b> <?=e($item['exit'][1])?></p>
    <h2>Para profundizar</h2><p><?=e($item['challenge'])?></p>
    </div>
    <?php
    return ob_get_clean();
}

function aulaTickets(array $item): string {
    $ticket='<div class="aula-ticket"><div class="aula-section">Boleto de salida &nbsp; / &nbsp; '.e(AULA_SUBJECTS[$item['subject']]).'</div>'.
        '<strong>'.e($item['title']).'</strong><div class="aula-student">Nombre ________________________________________</div>'.
        e($item['exit'][0]).str_repeat('<div class="aula-line"></div>',2).'</div>';
    return '<div class="'.aulaClass($item).' aula-tickets">'.str_repeat($ticket,4).'</div>';
}

function aulaDownload(array $item, string $kind, ?callable $onReady=null): never {
    $label=match($kind) {
        'guia'=>'Guía docente',
        'alumno'=>'Ficha del alumno',
        'salida'=>'Boletos de salida'
    };
    require_once dirname(__DIR__).'/pdf.php';
    $style=file_get_contents(dirname(__DIR__,2).'/assets/aula-paper.css').file_get_contents(dirname(__DIR__,2).'/assets/aula-activities.css');
    $html='<!doctype html><html lang="es"><head><meta charset="utf-8"><style>@page{margin:29pt 35pt 46pt}'.$style.
        '</style></head><body>'.($kind==='salida'?aulaTickets($item):aulaSheet($item,$kind==='guia')).'</body></html>';
    sendDocumentPdf($html,$item['slug'].'-'.$kind,$item['title'],$label,onReady:$onReady);
}
