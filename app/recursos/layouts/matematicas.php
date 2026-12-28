<?php
switch ($slug) {
    case 'tiras-de-fracciones':
        $style='workshop';
        return $pair($note($intro).$ask(1),$plate($art('Chocolate con una pieza separada',158),'Encierra la pieza suelta. ¿Basta contar piezas si cambia su tamaño?'),64).
            $data.$pair($answer(1),$ask(2).$answer(2),47,'panels').
            $cap('Tu prueba').$ask(3).$pair($draw(84),$lines(4),47);
    case 'amigos-del-diez':
        $style='play';
        $deck=[];
        foreach ($media as $digit) {
            $deck[]='<b class="digit">'.$digit.'</b><br><span class="dots">'.str_repeat('● ',min(5,$digit)).'<br>'.str_repeat('● ',max(0,$digit-5)).'</span>';
        }
        return $pair($art('Dos niños frente a dos tarjetas sin números',180),$intro.$cue('Escribe sobre las tarjetas del dibujo dos números que juntos den diez.'),38).
            $task(1).$task(2).$task(3).$cut($deck,4);
    case 'agua-fresca':
        $style='recipe';
        return $pair($plate($art('Jarra, vaso y limones partidos',168),'Señala el vaso y dibuja al lado la porción de limón que le corresponde.'),$intro.$data,37).
            $task(1).$pair($task(2),$task(3),50,'panels').$field('Mi lista para 24 vasos',2);
    case 'dos-tarifas':
        $style='register';
        return $pair($art('Impresora, hojas y monedas',140),$intro.$cue('Marca el objeto que representa cada copia. Dibuja una flecha hacia el cobro que aumenta al imprimir otra hoja.'),30).
            $grid(['<b>TALLER A</b><br>$18 + $2 × ____','<b>TALLER B</b><br>$5 × ____'],2,'receipt').
            $ask(1).$data.$answer(1).$pair($task(2),$task(3),47,'panels').$field('Comprobación con un pedido de 7 copias',2);
    case 'decenas-sueltas':
        $style='workshop';
        return $intro.$pair($plate($art('Un estuche abierto y lápices',145),'Usa el estuche como símbolo de 10. Ponle el número que representa.'),$task(1),33).
            $cap('Entran ocho').$task(2).$cap('Salen siete').$task(3);
    case 'huertos':
        $style='map';
        return $intro.$pair($plate($art('Huerto cercado con tablones y plantas',157),'Repasa la cerca y marca con una cruz el espacio de cultivo.'),$data,33).
            $ask(1).$grid([$field('Huerto A · lados y suma',2),$field('Huerto B · lados y suma',2)],2).
            $pair($task(2),$task(3),44);
    case 'bolsa-azar':
        $style='lab';
        return $pair($art('Bolsa con papeles doblados',139),$intro.$cue('Traza dos flechas entre la bolsa y un papel para mostrar la extracción y la devolución.'),30).
            $task(1).$data.$pair($task(2),$task(3),49).$cut(['A','B','C','A','A','B'],6);
    case 'medidas-centro':
        $style='register';
        return $pair($intro.$cue('En el reloj del dibujo, señala cómo avanzarían las manecillas en el viaje más corto.'),$art('Autobús y reloj analógico',144),67).
            $cap('Orden de los viajes · de menor a mayor').$grid(['','','','Centro','','',''],7,'slots').
            $task(1).$pair($task(2),$task(3),44).$cut(array_map(fn($t)=>'<b>BOLETO</b><br>'.e($t).' min',$media),4);
}
