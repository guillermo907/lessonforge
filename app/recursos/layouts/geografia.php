<?php
switch ($slug) {
    case 'croquis':
        $style='map';
        return $intro.$data.$pair($picture('escuela','Escuela de salida',82),$pair($cue('Une los dibujos de salida y llegada con sus lugares en el croquis. Marca la plaza en tu recorrido.'),$art('Biblioteca junto a un mapa',110),66),18).
            $pair($task(1),$task(2),44,'panels').$task(3);
    case 'en-el-salon':
        $style='play';
        return $intro.$pair($art('Mochila con una estrella',116),$ask(1).$cue('Copia también la figura del bolsillo para reconocer tu mochila.'),26).
            $data.$ask(2).$task(3);
    case 'lluvias':
        $style='report';
        return $pair($intro.$data,$plate($art('Pueblo bajo lluvia intensa',155),'Marca dos techos que podrían captar agua. ¿Dónde colocarías un depósito?'),66).
            $task(1).$pair($task(2),$task(3),47,'panels').
            $cap('Dibuja una barra por mes · un cuadro vale 20 mm').aulaDiagram('rain-grid','Dos cuadrículas para los cuatro meses de cada localidad.');
    case 'densidad-urbana':
        $style='map';
        return $pair($plate($art('Torres y casas de baja altura',188),'Separa con una línea dos formas de ocupar el suelo. ¿Puedes saber cuántas personas viven aquí solo por la imagen?'),$intro.$data,40).
            $ask(1).$grid([$field('1 · Mayor densidad',2),$field('2',2),$field('3 · Menor densidad',2)],3).
            $task(2).$task(3);
    case 'paisaje':
        $style='play';
        $pictures=[];
        foreach(['rio','puente','monte','carretera','escuela','nube'] as $i=>$key)
            $pictures[]=$picture($key,$media[$i],85).'<br>'.e($media[$i]);
        return $pair($art('Un puente de piedra sobre un río entre montañas',135),$intro.$cue('Pon un punto sobre cada elemento del dibujo que encuentres en las tarjetas.'),30).
            $pair($task(1),$task(2),51,'panels').$task(3).$cut($pictures,3);
    case 'coordenadas':
        $style='map';
        return $pair($plate($art('Mapa con una cruz y una brújula',165),'Localiza la cruz. Copia esa señal en el tablero al resolver la última misión.'),$intro,37).
            $data.$task(1).$pair($task(2),$task(3),45);
    case 'escala':
        $style='workshop';
        return $pair($art('Mapa de excursión',128),$note($intro).$cue('Rodea la brújula. Marca con una bandera como la del mapa el punto donde comienza tu excursión.'),28).
            $grid([$picture('escuela','Escuela',85).'<div>Escuela</div>','',$picture('puente','Puente',85).'<div>Puente</div>',
                '',aulaDiagram('lake','Lago entre montañas').'<div>Lago</div>',''],3,'route-stop').
            $cue('Une las tres paradas y regresa a la escuela. Anota en cada tramo los centímetros de la tabla.').
            $data.$ask(1).$pair($task(2),$task(3),50,'panels');
    case 'cuenca':
        $style='lab';
        return $pair($plate($art('Dos ramas de un río que se unen',174),'Rodea la confluencia y enlázala con su estación en el esquema.'),$intro,36).
            $data.$pair($task(1),$task(2),45).$task(3);
}
