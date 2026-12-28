<?php
switch ($slug) {
    case 'asamblea':
        $style='register';
        return $pair($intro.$task(1),$plate($art('Equipo reunido en la cancha',150),'Elige a quien hablará primero. Señala en el dibujo quién escuchará y resumirá su petición.'),65).
            $ask(2).$grid(array_map(fn($d)=>$cap('Día '.$d).'<div>0–10 min ____</div><div>10–20 min ____</div>',[1,2,3,4]),4,'calendar').
            $task(3).$data;
    case 'colores':
        $style='comic';
        return $note($intro).$pair($plate($art('Dos niños comparten un lápiz',221),'Dibuja una flecha sobre el lápiz para mostrar quién se lo pasa a quién.'),$task(1),47).
            $ask(2).$grid([$field('Lía pide',2),$field('Max responde',2)],2,'talk').$task(3);
    case 'reglas':
        $style='workshop';
        return $pair($plate($art('Estudiante colocando un libro en un estante',150),'Localiza la tarjeta que muestra esta escena. Subraya la acción que puedes ver.'),$intro.$task(1),35).
            $pair($task(2),$task(3),50,'panels').$data;
    case 'rumor':
        $style='chat';
        return $cap($parts[0]).$pair($grid(explode("\n",$parts[1]),1,'messages'),$plate($art('Mensajes entre dos teléfonos y una lupa',176),'Numera dos globos de la imagen para representar el rumor original y su reenvío. ¿Se creó una segunda fuente?'),60).
            $pair($task(1),$task(2),48).$cap('Escribe tu respuesta al grupo').$task(3);
    case 'escuchar':
        $style='stage';
        return $pair($art('Dos niños hablando y escuchando',166),$intro.$cue('Marca a quien habla. ¿Qué gesto muestra que la otra persona escucha?'),36).
            $pair($task(1),$task(2),50,'panels').$task(3).$data;
    case 'participar':
        $style='comic';
        return $pair($intro,$plate($art('Tres niños comparten un dibujo, una nota y una idea oral',211),'Identifica a los tres participantes. Marca con una estrella a quienes la regla podría dejar fuera.'),55).
            $task(1).$ask(2).$grid([$field('Dibujo',3),$field('Nota',3),$field('Voz',3)],3).$task(3);
    case 'presupuesto':
        $style='register';
        return $intro.$pair($data,$plate($art('Libros, reglas y monedas',155),'Une los paquetes con los objetos que los representan. ¿Qué compra de la tabla falta en el dibujo?'),64).
            $ask(1).$grid([$field('Compra A · $600',2),$field('Compra B · $600',2)],2,'receipt').
            $pair($task(2),$task(3),44);
    case 'consulta':
        $style='report';
        return $pair($art('Dos estudiantes depositan papeletas en una urna',137),$intro.$cue('Junto a cada votante, escribe uno de los dos turnos. ¿La escena conserva la proporción de respuestas reales?'),32).
            $data.$task(1).aulaDiagram('sample-grid','Diez unidades, cada una representa diez respuestas.').
            $cue('Sombrea una casilla por cada diez respuestas matutinas.').$pair($task(2),$task(3),42);
}
