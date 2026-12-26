<?php
declare(strict_types=1);

// Each session includes a model, guided practice and an independent exit question.
function spanishSequences(): array {
    $units=[
        'fracciones-equivalentes'=>['Fracciones equivalentes en la cocina','Mathematics','Grade 4',[
            ['Repartimos tortillas','¿Es igual media tortilla grande que media tortilla chica?',
             'Comparar fracciones de enteros del mismo tamaño','Entero','Unidad completa que sirve de referencia.',
             'Traza dos círculos iguales. Divide uno en dos partes iguales y el otro en cuatro.',
             'Colorea media tortilla y dos cuartos de la otra. Superpón los círculos para comparar.',
             '¿Cuántos cuartos cubren la mitad de un entero?','Dos cuartos.','Recorta piezas iguales antes de comparar.','Explica qué cambia con dos tortillas de distinto tamaño.'],
            ['De medias tazas a octavos','¿Cómo medirías media taza si solo tienes una medida de un octavo?',
             'Justificar una equivalencia con una recta numérica','Equivalencia','Dos expresiones distintas representan la misma cantidad.',
             'Marca 0 y 1 en una recta. A mitad de camino escribe 1/2.',
             'Divide cada mitad en cuatro intervalos. Cuenta los saltos desde cero hasta 1/2 y etiqueta el punto con octavos.',
             '¿Cuántos octavos necesitas para medir tres cuartos de taza?','Seis octavos, dos por cada cuarto.','Marca primero los cuartos.','Propón otra medida equivalente a tres cuartos.']
        ]],
        'sombras-y-luz'=>['Laboratorio de luz y sombras','Science','Grade 3',[
            ['La sombra del títere','¿Qué hace falta para que el títere proyecte una sombra?',
             'Identificar cómo se forma una sombra','Opaco','Material que impide el paso de la luz.',
             'Dirige una linterna hacia una pared y coloca una figura de cartón entre ambas.',
             'Retira la figura y vuelve a colocarla. Dibuja la posición de la linterna, la figura y la sombra.',
             '¿Por qué desaparece la sombra al retirar la figura?','La luz vuelve a llegar a esa parte de la pared.','Marca con flechas la trayectoria de la luz.','Compara el cartón con una lámina transparente.'],
            ['Un gigante en la pared','¿Podemos agrandar la sombra sin cambiar el títere?',
             'Comparar tamaños de sombra al mover el objeto','Predicción','Resultado que anticipamos antes de probar una idea.',
             'Mantén fijas la linterna y la pantalla. Acerca la figura a la linterna y observa su sombra.',
             'Mueve la figura hacia la pantalla. Mide el ancho de las dos sombras y registra los resultados.',
             'Con la pantalla fija, ¿cómo logras una sombra mayor?','Acercando la figura a la fuente de luz.','Compara los contornos en papel.','Prueba una tercera distancia y explica el patrón.']
        ]],
        'noticia-escolar'=>['De la entrevista a la noticia escolar','Language arts','Grade 5',[
            ['Preguntas para el huerto escolar','¿Qué preguntarías para saber cómo empezó el huerto?',
             'Formular preguntas abiertas para una entrevista','Fuente','Persona o documento que aporta información.',
             'Compara «¿Te gusta el huerto?» con «¿Qué cambió desde que sembraron?». Identifica cuál invita a explicar.',
             'En parejas, simulen una entrevista. Anoten una respuesta literal y redacten una pregunta de seguimiento.',
             'Convierte «¿Fue difícil?» en una pregunta abierta.','¿Qué dificultades encontraron al preparar la tierra?','Empieza con cómo, qué o por qué.','Pide una cifra que permita comprobar una afirmación.'],
            ['El primer párrafo','¿Qué necesita saber primero alguien que no estuvo allí?',
             'Redactar una entrada informativa con datos comprobables','Entrada','Párrafo inicial que resume los datos principales.',
             'Usa estos datos ficticios: el viernes, quinto grado cosechó doce rábanos en el huerto escolar.',
             'Escribe una entrada que responda quién, qué, cuándo y dónde. Intercambia el texto y subraya cada dato.',
             '¿Qué dato falta en «El viernes, quinto grado cosechó doce rábanos»?','El lugar: en el huerto escolar.','Organiza los cuatro datos en columnas.','Escribe un titular de ocho palabras o menos.']
        ]]
    ];
    $catalog=[];
    foreach ($units as $slug=>[$title,$subject,$grade,$sessions]) {
        $lessons=$practice=$quiz=[];
        foreach ($sessions as [$name,$hook,$goal,$term,$meaning,$model,$task,$question,$answer,$help,$extension]) {
            $slides=[];
            foreach ([
                ['Para empezar',$hook,$goal,'¿Cómo podríamos comprobar tu primera idea?'],
                [$term,$meaning,$model,'¿Dónde reconoces este concepto en el ejemplo?'],
                ['En equipo',$task,$extension,$question]
            ] as [$heading,$text,$note,$check]) {
                $slides[]=['title'=>$heading,'bullets'=>[$text],'notes'=>$note,
                    'visual_suggestion'=>'Representa con un esquema: '.$name,'check_question'=>$check];
            }
            $materials=['Cuaderno','Lápiz'];
            if ($subject==='Science') array_push($materials,'Linterna','Figura de cartón','Regla','Papel para la pantalla');
            if ($subject==='Mathematics') array_push($materials,'Papel','Tijeras escolares','Regla');
            $lessons[]=['title'=>$name,'objectives'=>[$goal],'slides'=>$slides,'hook'=>$hook,
                'vocabulary'=>[['term'=>$term,'definition'=>$meaning]],
                'activity'=>['materials'=>$materials,'steps'=>['5 min · Conversen sobre la pregunta inicial.',
                    '10 min · '.$model,'20 min · '.$task,'5 min · Compartan sus resultados.','5 min · Respondan individualmente la pregunta de salida.'],
                    'support'=>$help,'extension'=>$extension],
                'exit_ticket'=>[['prompt'=>$question,'answer'=>$answer]]];
            $practice[]=['kind'=>'short','prompt'=>'Explica con tus palabras qué significa «'.$term.'».','choices'=>[],'answer'=>$meaning];
            $quiz[]=['kind'=>'short','prompt'=>$question,'choices'=>[],'answer'=>$answer];
        }
        $brief=['type'=>'series','language'=>'es','topic'=>$title,'subject'=>$subject,'grade'=>$grade,
            'source'=>'','objective'=>'','unit_count'=>2,'slide_count'=>3,'duration'=>45];
        $content=['title'=>$title,'lessons'=>$lessons,
            'worksheet'=>['instructions'=>'Escribe una definición y agrega un ejemplo.','questions'=>$practice],
            'quiz'=>['instructions'=>'Responde y explica tu razonamiento.','questions'=>$quiz]];
        $catalog['es/'.$slug]=compact('title','brief','content');
    }
    return $catalog;
}
