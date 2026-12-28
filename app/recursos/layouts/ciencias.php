<?php
switch ($slug) {
    case 'puente-papel':
        $style='lab';
        return $pair($plate($art('Dos libros sostienen un puente de papel con monedas',217),'Marca los apoyos y señala dónde pondrás las monedas. Dibuja la distancia de 12 cm entre los libros.'),$intro,44).
            $cap('Antes de medir').$ask(1).$grid(['Hoja lisa'.$draw(40),'Hoja plegada'.$draw(40)],2,'bare').
            $ask(2).$data.$lines(1).$cap('Resultados').$task(3);
    case 'sombra':
        $style='stage';
        return $pair($art('Linterna y silueta de un conejo',209),$intro,43).
            $cue('Marca lo que se mueve. Traza con el dedo el camino de la luz.').$ask(1).
            $grid(['☆ &nbsp; Cerca de la pared'.$draw(123),'☆ &nbsp; Cerca de la linterna'.$draw(123)],2,'windows').
            $ask(2).$task(3);
    case 'charcos':
        $style='lab';
        return $pair($intro,$plate($art('Botas, charco y sol',136),'Rodea la fuente de calor. Dibuja una flecha para indicar adónde va el agua.'),65).
            $data.$ask(1).aulaDiagram('water-levels','Tres medidores vacíos divididos en seis partes de 10 mL.').
            $cue('Marca el nivel inicial con una línea y sombrea lo que queda a las cuatro horas.').$answer(1).
            $pair($task(2),$task(3),48);
    case 'pistas':
        $style='report';
        return $pair($art('Dos autos en carriles distintos',140),$intro.$cue('Asigna el círculo al auto de la izquierda y el cuadrado al otro. Localiza en la gráfica dónde coinciden ambos símbolos.'),30).
            $data.$task(1).$task(2).$task(3);
    case 'materiales':
        $style='lab';
        return $intro.$pair($plate($art('Casa de cartón con ventana',157),'Señala el hueco de la ventana. Prueba allí los tres materiales con la letra de al lado.'),'<div class="big-letter">A</div>',49).
            $data.$pair($task(1),$task(2),46).$task(3);
    case 'red':
        $style='map';
        return $pair($art('Conejo y saltamontes entre hierbas',185),$intro.$cue('Localiza tres seres vivos en la escena. Une cada uno con su nombre debajo.'),40).
            $data.$ask(1).$pair($task(2),$task(3),50,'panels').$field('Si cambia una de las rutas…',2);
    case 'circuitos':
        $style='workshop';
        return $pair($art('Foco sin encender, pila y cable separados',140),$intro.$cue('Ubica los dos extremos de la pila y los contactos del foco. Escribe P, N, X e Y junto a ellos.'),30).
            $task(1).$pair($task(2),$task(3),55).
            $cut(array_map(fn($i)=>aulaDiagram('wire-'.$i,'Esquema de la tarjeta '.chr(65+$i)).e($media[$i]),range(0,3)),2);
    case 'densidad':
        $style='lab';
        return $pair($plate($art('Tres cubos de aspecto diferente',165),'Rodea el cubo que parece madera. ¿Qué medición pedirías para comprobar tu hipótesis?'),$intro,38).
            $ask(1).$data.$task(2).$cap('El fragmento').$task(3);
    default: throw new LogicException('Unknown science sheet');
}
