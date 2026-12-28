<?php
switch ($slug) {
    case 'texturas':
        $style='studio';
        return $pair($art('Arroyo entre hierba y piedras',212),$intro.$data.$cue('Une cada muestra con una parte del paisaje.'),44).
            $ask(1).$grid(['Agua'.$draw(30),'Hierba'.$draw(30)],2,'bare').
            $task(2).$task(3);
    case 'ritmo-visual':
        $style='workshop';
        return $pair($art('Tazón con cenefa de triángulos',153),$cue('Repasa en el tazón una figura repetida. Compara su ritmo con el de la tira.').$intro,31).
            $pair($data,$answer(1),68).$ask(1).$ask(2).
            $grid(array_fill(0,12,''),12,'slots').$cap('Pasa tu diseño a esta banda').$draw(105).$task(3);
    case 'perspectiva':
        $style='studio';
        return $intro.$pair($plate($art('Calle que se estrecha hacia el horizonte',234),'Apoya la regla en dos bordes de la calle y traza sus prolongaciones.'),$data.$task(1),49).
            $task(2).$task(3);
    case 'contraste':
        $style='stage';
        return $pair($data,$plate($art('Dos carteles con formas y tamaños distintos',154),'Señala la forma que viste primero. ¿Qué la hizo destacar?'),63).
            $task(1).$note($intro).$ask(2).$grid(['A'.$draw(145),'B'.$draw(145)],2,'bare').$task(3);
    case 'simetria':
        $style='play';
        return $pair($art('Mariposa con dos alas y manchas',164),$intro.$cue('Une con una línea dos manchas del modelo que se reflejen entre sí.'),35).
            $ask(1).$data.$ask(2).$task(3);
    case 'negativo':
        $style='studio';
        return $intro.$pair($data,$art('Río visto desde arriba entre dos laderas',201),50).
            $cue('Recorre también el río azul. Marca con una flecha el paso más estrecho en cada imagen.').
            $task(1).$task(2).$task(3);
    case 'valores':
        $style='workshop';
        return $pair($intro.$ask(1).$data,$plate($art('Esfera a lápiz con brillo y sombra proyectada',171),'Une el brillo y la sombra de la esfera con los tonos que más se les parecen.'),62).
            $task(2).$task(3);
    case 'secuencia':
        $style='comic';
        return $pair($art('Tira de película con distintos encuadres de una llave',185),$intro.$cue('Encuadra la llave más cercana al espectador. ¿Cuánto espacio ocupa en su viñeta?'),40).
            $ask(1).$grid([$field('Plano general',2),$field('Detalle',2),$field('Plano medio',2)],3).
            $data.$ask(2).$pair($picture('llave','Llave',95),$task(3),22);
}
