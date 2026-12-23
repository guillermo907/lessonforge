<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/sample-responses.php';

function fixtureTopic(string $topic): string {
    return match(true) {
        (bool)preg_match('/water|puddle|agua|pond|estanque|evaporation|condensation|precipitation|evaporación|condensación|precipitación|rainfall|rain|lluvia/iu',$topic)=>'water',
        (bool)preg_match('/fraction|fracci[oó]n|pizza/iu',$topic)=>'fractions',
        (bool)preg_match('/world war i|primera guerra mundial/iu',$topic)=>'wwi',
        (bool)preg_match('/egypt|egipto|pyramids|pirámides/iu',$topic)=>'egypt',
        (bool)preg_match('/solar system|sistema solar|planets?|planetas?/iu',$topic)=>'solar-system',
        (bool)preg_match('/fox|zorro|woodland trail|sendero del bosque/iu',$topic)=>'fox',
        (bool)preg_match('/whale|ballena/iu',$topic)=>'whale',
        default=>''
    };
}
function privateWaterSample(string $type,string $language): array {
    // Fictional drafts are generic and make no claims about an actual student.
    if ($language==='es') return $type==='email'?
        ['title'=>'Mensaje de ejemplo a familias','messages'=>[['subject_line'=>'Práctica sobre el ciclo del agua','body'=>"Estimada familia:\n\nEsta semana, una actividad de ejemplo consiste en observar el agua en casa. Pueden señalar una nube, observar un charco o dibujar el viaje del agua. Pidan a su hija o hijo que explique una etapa con sus propias palabras. No es necesario traer materiales ni compartir información personal.\n\nGracias por acompañar el aprendizaje.\nEl equipo docente"]],'alignment'=>[]]:
        ['title'=>'Comentario de ejemplo','comments'=>[['heading'=>'Ciencias · Ciclo del agua','strengths'=>'Identificar una etapa a partir de un dibujo.','next_steps'=>'Explicar el papel del Sol y la gravedad con un ejemplo.','body'=>'Este borrador de práctica ilustra cómo combinar una fortaleza observada con un siguiente paso. Sustituye estas frases por evidencia del trabajo real. Una meta posible es explicar el movimiento del agua usando flechas y vocabulario científico.']],'alignment'=>[]];
    return $type==='email'?
        ['title'=>'Sample family email','messages'=>[['subject_line'=>'Water cycle practice at home','body'=>"Dear family,\n\nFor this sample science activity, students can observe water in familiar places. Invite your child to notice a cloud, look at a puddle, or draw a water cycle. Ask them to explain one stage in their own words and connect it to something they have seen. There is no need to buy materials or share personal information.\n\nThank you for supporting curiosity and learning.\nThe teaching team"]],'alignment'=>[]]:
        ['title'=>'Sample report comment','comments'=>[['heading'=>'Science · Water cycle','strengths'=>'Identifying a stage using a simple drawing.','next_steps'=>'Explaining how sunlight and gravity affect water movement.','body'=>'This practice draft models a constructive comment with an observed strength and a next step. Replace these sample phrases with evidence from the actual student work. A possible goal is to explain the water cycle using scientific vocabulary, arrows and one everyday observation.']],'alignment'=>[]];
}
function spanishExtraWaterSlides(): array {
    $rows=[
        ['Agua bajo nuestros pies',['Parte de la lluvia se filtra en el suelo.','El agua se mueve entre las pequeñas grietas.','Las plantas absorben agua por sus raíces.'],'¿Adónde puede ir la lluvia que llega al suelo?','Explica que parte del agua se filtra.'],
        ['El agua fluye cuesta abajo',['La gravedad atrae el agua hacia abajo.','Los arroyos pueden unirse y formar ríos.','Los ríos transportan agua a lagos y mares.'],'¿Qué hace que un arroyo fluya hacia abajo?','La gravedad hace que el agua fluya cuesta abajo.'],
        ['Hielo que se derrite',['El hielo es agua en estado sólido.','Con el calor el hielo se convierte en líquido.','El agua líquida puede volver a congelarse.'],'¿Qué cambio ocurre cuando se derrite un cubo de hielo?','El sólido se convierte en líquido.'],
        ['Medimos la lluvia',['Un pluviómetro permite medir la lluvia.','Observamos el nivel del agua.','Comparamos lo que llueve en días diferentes.'],'¿Qué herramienta permite medir la lluvia?','El pluviómetro.'],
        ['Protegemos los ríos',['El agua limpia es importante para la vida.','La basura puede contaminar el agua.','Podemos cuidar el agua y evitar desperdiciarla.'],'¿Cómo puedes cuidar un río?','Evitar tirar basura y proteger su entorno.']
    ];
    return array_map(fn($r)=>['title'=>$r[0],'bullets'=>$r[1],'check_question'=>$r[2],'notes'=>$r[3],
        'visual_suggestion'=>'Dibuja una escena que represente el proceso descrito.','diagram'=>null],$rows);
}
function fixtureWaterSlides(array $data,string $language): array {
    return array_merge($data['lessons'][0]['slides'],$language==='es'?spanishExtraWaterSlides():fixtureFile('water-cycle-extra-slides'));
}
function fixtureWaterSeries(array $data,array $brief): array {
    $language=$brief['language'];
    $units=$brief['unit_count']??3;
    $count=$brief['slide_count']??3;
    $slides=fixtureWaterSlides($data,$language);
    if($units*$count>count($slides)||$units>3)fixtureMissing();
    $base=$data['lessons'][0];
    $themes=$language==='es'?['Agua y energía','Agua en movimiento','Observamos y cuidamos el agua']:
        ['Water and energy','Water on the move','Observing and protecting water'];
    $data['title']=$language==='es'?'Exploramos el ciclo del agua':'Explore the water cycle · Lesson series';
    $data['lessons']=[];
    $song=waterSampleResponses($language)['song'];
    unset($song['alignment']);
    for($i=0;$i<$units;$i++){
        $unit=$base;
        $unit['title']=$themes[$i];
        $unit['slides']=array_slice($slides,$i*$count,$count);
        $unit['objectives']=array_map(fn($slide)=>($language==='es'?'Explicar: ':'Explain: ').$slide['title'],$unit['slides']);
        $unit['hook']=$unit['slides'][0]['check_question'];
        $last=$unit['slides'][count($unit['slides'])-1];
        $unit['exit_ticket']=[['prompt'=>($language==='es'?'Reflexiona: ':'Reflect: ').$last['check_question'],
            'answer'=>$last['notes']]];
        $unit['song']=($brief['song']??'no')==='yes'?$song:null;
        $data['lessons'][]=$unit;
    }
    return $data;
}
function fixtureWorksheet(array $data,array $brief,string $topic): array {
    $count=$brief['question_count']??5;
    $template=$brief['template']??'mixed';
    $language=$brief['language']??'en';
    if($template==='mixed'){
        $work=$data['worksheet']??null;
        if(!$work)fixtureMissing();
        if($topic==='water' && $language==='en' && $count>count($work['questions'])){
            foreach(fixtureFile('water-cycle-quiz')['short'] as $q)
                $work['questions'][]=sampleQuestion($q['prompt'],$q['solution']);
        }
    } elseif($template==='reading_comprehension' && $topic==='water'){
        if($language==='en')return fixtureStoryWorksheet($count);
        $reading=waterSampleResponses('es')['reading'];
        $work=$reading['worksheet'];
        $work['instructions']=$reading['levels'][1]['text']."\n\n".$work['instructions'];
    } elseif($topic==='water'&&$language==='en'){
        $work=fixtureWaterWorksheetTemplate($template);
    } else fixtureMissing();
    if($count>count($work['questions']))fixtureMissing();
    $work['questions']=array_slice($work['questions'],0,$count);
    return ['title'=>$data['title'].' · '.($language==='es'?'Práctica':'Practice'),'worksheet'=>$work,'alignment'=>[]];
}
function fixtureStoryWorksheet(int $count): array {
    $story=require __DIR__.'/water-story.php';
    if($count>count($story['worksheet']['questions']))fixtureMissing();
    $story['worksheet']['questions']=array_slice($story['worksheet']['questions'],0,$count);
    return $story;
}
function fixtureWaterWorksheetTemplate(string $template): array {
    $bank=fixtureFile('water-cycle-quiz');
    $group=match($template){'sorting'=>'sort','matching'=>'match','sequencing'=>'order','labeling'=>'label','cloze'=>'blank','true_false'=>'tf',default=>null};
    $questions=[];
    if($group){
        $extras=[
            'sort'=>['prompt'=>'Sort these places by whether water collects above or below ground.','pairs'=>[['item'=>'Ocean','target'=>'Above ground'],['item'=>'Aquifer','target'=>'Below ground'],['item'=>'Pond','target'=>'Above ground']]],
            'match'=>['prompt'=>'Join each water change to an example.','pairs'=>[['item'=>'Freezing','target'=>'Water becomes ice'],['item'=>'Melting','target'=>'Ice becomes liquid'],['item'=>'Condensing','target'=>'Drops form on glass']]],
            'order'=>['prompt'=>'Put the steps for measuring evaporation in order.','ordered_steps'=>['Fill a cup','Mark the water level','Wait in a warm place','Compare the water level']],
            'label'=>['prompt'=>'Name the parts of a water investigation.','pairs'=>[['item'=>'Cup with droplets','target'=>'Condensation'],['item'=>'Warm wet cloth','target'=>'Evaporation'],['item'=>'Rain gauge','target'=>'Rainfall']]],
            'blank'=>['prompt'=>'Water held below the surface is called ___.','solution'=>'groundwater'],
            'tf'=>['prompt'=>'Water disappears forever when a puddle evaporates.','is_true'=>false,'explanation'=>'It changes into water vapor.']
        ];
        foreach(array_merge($bank[$group],[$extras[$group]]) as $item){
            $q=convertTypedQuestion($group,$item);
            if(!$q)fixtureMissing();
            if($group==='blank'){
                $questions[]=sampleQuestion($q['prompt'],$q['answer'],'blank',[],[],['evaporation','condensation','precipitation','runoff','groundwater','ice','Sun']);
            } elseif($group==='tf'){
                $questions[]=sampleQuestion('True or false? Explain: '.$q['prompt'],$q['answer']);
            } else {
                $key=$group==='order'?$q['answer']:implode("\n",array_map(fn($pair)=>$pair['item'].' — '.$pair['target'],$item['pairs']));
                $questions[]=sampleQuestion($q['prompt'],$key,'short',[],$q['task_items'],$q['task_targets']);
            }
        }
    } elseif($template==='mystery'){
        $mysteries=[
            ['Which process am I?',['A wet towel dries','Water enters the air'],'Evaporation'],
            ['Which process caused these drops?',['A cold glass','Tiny drops outside'],'Condensation'],
            ['Which stage brings me to the ground?',['Clouds','Falling raindrops'],'Precipitation'],
            ['Which movement is described here?',['Downhill','Water flows over land'],'Runoff'],
            ['Where is this water?',['Below the surface','Between layers of rock'],'Groundwater']
        ];
        foreach($mysteries as [$prompt,$clues,$solution])$questions[]=sampleQuestion($prompt,$solution,'short',[],$clues);
    } elseif(in_array($template,['exam','fluency'],true)){
        foreach($bank['short'] as $q)$questions[]=sampleQuestion($q['prompt'],$q['solution']);
    } else fixtureMissing();
    return ['instructions'=>'Complete each water-cycle task. Use the listed words or clues where provided.','questions'=>$questions];
}
