<?php
switch ($slug) {
    case 'independencia':
        $style='archive';
        return $pair($intro.$cue('Usa la campana como símbolo del inicio. Dibújala junto al año correspondiente.'),$art('Campana e iglesia de Dolores',140),69).
            $task(1).$pair($task(2),$task(3),48).$cut(array_map(function($s)use($cap){[$date,$event]=explode(' · ',$s);return $cap($date).$event;},$media),2);
    case 'juguete':
        $style='comic';
        return $intro.$cue('Numera las imágenes del 1 al 3 para ordenar los cambios.').
            $grid([$art('Trompo pintado con una estrella',117),$picture('madera','Trompo de madera sin pintar',106),$picture('azul','Trompo pintado sin estrella',106)],3,'sequence').
            $pair($task(1),$task(2),50,'panels').$task(3).$data;
    case 'mercado':
        $style='archive';
        return $cap($parts[0]).$pair($plate($art('Mercado de fruta bajo un toldo de rayas',185),'Señala dos detalles compatibles con A. ¿Qué parte de su descripción queda fuera de esta ilustración?'),$source('Registro visual',$parts[1]).$source('Decisión',$parts[2]),40).
            $note($parts[3]).$pair($task(1),$task(2),45).$task(3);
    case 'constituyente':
        $style='gazette';
        return $parts[0].$pair($note($parts[1]),$plate($art('Pluma, libro cerrado y bandera mexicana',158),'¿Qué objeto representa la redacción? ¿Qué parte del proceso sería imposible observar en esta imagen?'),60).
            $ask(1).$grid([$field('Debate',2),$field('Promulgación',2)],2).
            $source('Opinión',$parts[2]).$task(2).$task(3);
    case 'calendario':
        $style='register';
        return $cap($parts[0]).$grid(explode("\n",$parts[1]),3,'calendar').$task(1).
            $pair($plate($art('Niños pintando animales en un mural',201),'Señala los animales. ¿Entre qué dos fechas pudieron pintarlos?'),$task(2),45).
            $task(3);
    case 'telefonos':
        $style='letter';
        return $cap($parts[0]).$grid([$parts[1],$parts[2]],2,'talk').
            $pair($art('Teléfono de disco junto a un celular',185),$cue('Une cada relato con el teléfono que usarías para representarlo. ¿Qué detalle te ayudó?').$task(1),40).
            $pair($task(2),$task(3),46,'panels');
    case 'siglos':
        $style='archive';
        return $pair($art('Pergaminos y reloj de arena',139),$intro.$cue('Identifica el objeto que mide la duración. ¿Permite conocer el año de un documento?'),31).
            $task(1).$pair($task(2),$task(3),45).$data;
    case 'archivo':
        $style='gazette';
        return $cap($parts[0]).$pair($plate($art('Tren de vapor detenido en la estación',158),'Busca el listón y la fecha. ¿La ilustración por sí sola confirma quién inauguró la estación?'),$source('Convocatoria',$parts[1]),36).
            $grid([$parts[2],$parts[3]],2,'news').$pair($task(1),$task(2),45).
            $cap('Comprobación pendiente').$task(3);
}
