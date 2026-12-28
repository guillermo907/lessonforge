<?php
switch ($slug) {
    case 'silabas':
        $style='play';
        $wagons=[];
        foreach ($media as $v) $wagons[]='<div class="wagon">'.$v.'</div><div class="wheels">● &nbsp; &nbsp; ●</div>';
        return $pair($art('Locomotora con dos vagones',135),$intro.$cue('Cada dibujo es una parada. Escribe una sílaba por vagón.'),30).
            $ask(1).$pair($picture('sapo','Sapo',74),$answer(1),20).
            $ask(2).$pair($grid([$picture('mesa','Mesa',68),$picture('mapa','Mapa',68)],2,'bare'),$answer(2),30).
            $ask(3).$pair($picture('pelota','Pelota de futbol',80).$grid(['','',''],3,'slots'),$draw(67),36).
            $cut($wagons,4);
    case 'rimas':
        $style='stage';
        $deck=[];
        foreach(['gato','campana','conejo','zapato','espejo','rana','cuna','luna'] as $i=>$img)
            $deck[]=$picture($img,$media[$i],84).'<br><b>'.$media[$i].'</b>';
        return $pair($art('Un gato dentro de un zapato',140),$cue('Di los nombres de las dos cosas que ves juntas. Escucha cómo terminan.').$intro,31).
            $ask(1).$pair($ask(2).$answer(2),$task(3),49,'panels').$cut($deck,4);
    case 'recado':
        $style='letter';
        return $parts[0].$pair($source('Nota de Sara',$parts[1]).$ask(1),$source('Agenda del salón',$parts[2]),48).
            $task(2).$pair($art('Sobre y nota sin destinatario',145),$cue('Rotula el sobre para que llegue al equipo correcto.').$task(3),33);
    case 'butaca':
        $style='story';
        return $pair('<div class="prose">'.$parts[0].'</div>',$plate($art('Butaca de teatro con una gorra sobre el asiento',193),'Rodea el objeto que reserva el lugar. ¿A quién pertenece?'),59).
            $ask(1).'<div class="prose second-act">'.$parts[1].'<br><i>'.$parts[2].'</i></div>'.
            $task(2).$cap('Tu desenlace').$task(3);
    case 'voces':
        $style='comic';
        return $pair($plate($art('Una persona con paraguas junto al autobús',187),'Señala dónde estaba cada personaje. ¿Desde qué lugar se cuenta la escena?'),'<div class="prose">'.$intro.'</div>',40).
            $pair($task(1),$task(2),50,'panels').$cap('Desde la voz de Tomás').$ask(3).
            $grid([$field('En la parada',5),$field('Al recibir el paraguas',5),$field('De vuelta a bordo',5)],3);
    case 'conectores':
        $style='strip-story';
        return $intro.$pair($ask(1).$answer(1),$plate($art('Puente plegado que sostiene monedas',150),'Pon una estrella en la tira que describe esta escena.'),63).
            $pair($task(2),$task(3),55,'panels').$cut(array_map(fn($line)=>'□ &nbsp; '.e($line),$media),1);
    case 'titulares':
        $style='gazette';
        return $pair($parts[0],$art('Lupa sobre un periódico',135),70).
            $cue('Imita la lupa. Encierra en cada titular la palabra o cifra que debes comprobar.').
            $grid(explode("\n",$parts[1]),3,'news').$pair($task(1),$task(2),42).
            $cap('Edición de mañana').$ask(3).$field('Titular',1).$field('Bajada',3);
    case 'patio':
        $style='report';
        return $cap($parts[0]).$pair($plate($art('Cancha, árbol y banca en el mismo patio',200),'Dibuja en la imagen qué espacio conservarías y dónde ubicarías tu propuesta.'),$source('01 / Club',$parts[1]).$source('02 / Guardia',$parts[2]),43).
            $note($parts[3]).$pair($task(1),$task(2),47,'panels').$cap('Recomendación al consejo').$task(3);
}
