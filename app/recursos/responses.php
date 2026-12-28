<?php
declare(strict_types=1);

// Print areas are tied to the action in each prompt. Integers represent ruled
// lines, negative numbers give the height of a drawing area in points.
function aulaResponse(array $item, int $index): string {
    $layouts=[
        'amigos-del-diez'=>['sums','ten','missing'],
        'silabas'=>['syllables','clap',-74],
        'simon'=>[0,0,-90],
        'sombra'=>[0,1,3],
        'juguete'=>[-65,1,-68],
        'colores'=>['share',1,3],
        'decenas-sueltas'=>[-95,-92,3],
        'rimas'=>[0,'yes',1],
        'materiales'=>[-68,2,2],
        'paisaje'=>[-56,1,-82],
        'pets'=>[-42,0,-82],
        'en-el-salon'=>[0,0,3],
        'escuchar'=>[-84,1,2],
        'calendario'=>[1,-112,2],
        'simetria'=>[0,0,2],
        'texturas'=>[-36,-163,1],
        'tiras-de-fracciones'=>['tie','eighths',4],
        'croquis'=>[1,'route',3],
        'charcos'=>['loss',2,3],
        'ritmo-visual'=>['repeat',-138,2],
        'recado'=>[0,5,3],
        'coordenadas'=>['coordinates',1,3],
        'conectores'=>[2,2,2],
        'participar'=>[3,4,'minutes'],
        'butaca'=>[0,'clues',5],
        'puente-papel'=>[-75,2,4],
        'asamblea'=>[1,'shifts',2],
        'independencia'=>['timeline',2,2],
        'lluvias'=>['rain',3,3],
        'agua-fresca'=>[2,3,3],
        'timetable'=>[1,2,3],
        'voces'=>[2,2,5],
        'circuitos'=>['switch',-67,2],
        'siglos'=>['centuries',2,2],
        'escala'=>[0,3,3],
        'valores'=>[0,-195,2],
        'weekend'=>[2,1,2],
        'red'=>[0,3,3],
        'pistas'=>['speed','intervals',3],
        'dos-tarifas'=>['rates',3,3],
        'patio'=>[2,3,4],
        'cancelled'=>[2,'practice',4],
        'contraste'=>[2,'posters',2],
        'rumor'=>[2,2,4],
        'densidad'=>[1,3,3],
        'titulares'=>[3,4,4],
        'secuencia'=>[2,0,3],
        'medidas-centro'=>['stats',2,2],
        'consulta'=>['survey',2,4]
    ];
    $plan=$layouts[$item['slug']]??match($item['format']) {
        'cards'=>[2,2,2], 'studio'=>[1,-150,2], 'reading'=>[2,3,4], default=>[2,3,3]
    };
    $area=$plan[$index];
    if (is_int($area)) {
        return $area<0?'<div class="aula-sketch" style="height:'.(-$area).'pt"></div>':
            str_repeat('<div class="aula-line"></div>',$area);
    }
    if ($area==='timeline') {
        return aulaDiagram('timeline','Eje de 1810 a 1821 dividido en once intervalos anuales.');
    }
    $columns=match ($area) {
        'sums'=>array_fill(0,4,'__ + __'),
        'ten'=>array_fill(0,10,''),
        'missing'=>['4 + ____ = 10','□ Sí     □ No'],
        'syllables'=>['SA',''],
        'clap'=>['MESA   ○  ○  ○','MAPA   ○  ○  ○'],
        'share'=>['Lía','Max'],
        'yes'=>['□ Sí','□ No'],
        'tie'=>['___________  y  ___________'],
        'eighths'=>['1/2  =  ____ / 8'],
        'route'=>array_fill(0,4,''),
        'loss'=>['A   _____ mL','B   _____ mL','C   _____ mL'],
        'coordinates'=>['Torre','Pino','Cueva'],
        'minutes'=>['Recibir','Conocer','Votar','Total'],
        'repeat'=>array_fill(0,3,''),
        'clues'=>['Antes de los golpes','Después de los golpes'],
        'shifts'=>['Día 1','Día 2','Día 3','Día 4'],
        'rain'=>['Pino   _____ mm','Palma   _____ mm'],
        'switch'=>['Enciende','No enciende'],
        'centuries'=>['XVIII','XIX','XX','XXI'],
        'speed'=>['Carrito A   _____ m/s','Carrito B   _____ m/s'],
        'intervals'=>['0–2 s','2–4 s','4–6 s','6–8 s'],
        'rates'=>['A(x) =','B(x) ='],
        'practice'=>['Time','Place','Bring'],
        'stats'=>['Media','Mediana'],
        'survey'=>['Total','Matutino','Vespertino'],
        'posters'=>['A','B'],
    };
    $depth=match($area) {
        'share','posters'=>90,'clues'=>62,'shifts','repeat'=>32,
        'syllables','ten','route','tie','eighths','missing','clap','sums','yes','rain','speed','loss'=>0,
        default=>19
    };
    $html='<table class="aula-work work-'.$area.'"><tr>';
    foreach ($columns as $label) {
        $html.='<td style="width:'.(100/count($columns)).'%">'.e($label).
            ($depth?'<div style="height:'.$depth.'pt"></div>':'').'</td>';
    }
    return $html.'</tr></table>';
}
