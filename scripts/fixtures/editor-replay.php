<?php
declare(strict_types=1);

// The mock provider returns schema-shaped content derived from the current
// resource and saved classroom prompts. It does not execute free-form AI.
function replayInstruction(string $instruction,string $language): array {
    $es=$language==='es';
    $mode=match(true){
        (bool)preg_match('/easier|simple|simplif|scaffold|english language|support|special needs|fácil|apoyo|lenguaje sencillo/iu',$instruction)=>'guided',
        (bool)preg_match('/harder|advanced|challenge|gifted|reto|difícil|avanzad/iu',$instruction)=>'challenge',
        (bool)preg_match('/practice|activit|exercise|práctica|ejercicio/iu',$instruction)=>'practice',
        (bool)preg_match('/answer key|accuracy|correct|respuestas|precisión/iu',$instruction)=>'review',
        default=>'clarity'
    };
    $cue=match($mode){
        'guided'=>$es?'Trabaja paso a paso. Señala una pista o dibuja un ejemplo antes de responder.':'Work one step at a time. Point to a clue or draw an example before answering.',
        'challenge'=>$es?'Compara dos ejemplos y justifica tu conclusión con evidencia.':'Compare two examples and justify your conclusion with evidence.',
        'practice'=>$es?'Practica con un compañero: dibuja un ejemplo, etiquétalo y explica tu razonamiento.':'Practice with a partner: draw an example, label it, and explain your reasoning.',
        'review'=>$es?'Comprueba la respuesta con el material de clase y explica por qué es correcta.':'Check the answer against the lesson material and explain why it is correct.',
        default=>$es?'Explica la idea principal con tus propias palabras y ofrece un ejemplo cotidiano.':'Explain the main idea in your own words and give an everyday example.'
    };
    return [$mode,$cue];
}
function replayAppend(string $text,string $cue,int $max=3000): string {
    if(str_contains($text,$cue))return $text;
    return mb_substr($text,0,max(0,$max-mb_strlen($cue)-2))."\n".$cue;
}
// Strip presentation-only fields to match the actual structured output contract.
function replaySchemaValue(mixed $value,array $schema,string $field=''): mixed {
    if(isset($schema['anyOf'])) {
        foreach($schema['anyOf'] as $alternative){
            $candidate=replaySchemaValue($value,$alternative,$field);
            if(valid($candidate,$alternative,$field))return $candidate;
        }
        return $value;
    }
    if(($schema['type']??'')==='object' && is_array($value)){
        $result=[];
        foreach($schema['properties'] as $key=>$child){
            if(array_key_exists($key,$value))$result[$key]=replaySchemaValue($value[$key],$child,$key);
            elseif(in_array($key,$schema['required']??[],true)){
                $result[$key]=match($key){
                    'alignment','task_items','task_targets','labels'=>[],
                    'diagram','song'=>null,
                    'visual_suggestion'=>'Use the classroom illustration to discuss the idea.',
                    'check_question'=>'What is the main idea?',
                    default=>null
                };
            }
        }
        return $result;
    }
    if(($schema['type']??'')==='array'&&is_array($value))
        return array_map(fn($v)=>replaySchemaValue($v,$schema['items']),$value);
    return $value;
}
function replayFitQuestion(array $question,int $count,string $language): array {
    if(!in_array($question['kind'],['choice','multi','poll'],true)||count($question['choices'])===$count)return $question;
    $correct=$question['kind']==='choice'?[$question['answer']]:($question['kind']==='multi'?answerLines($question):[]);
    $options=array_merge($correct,array_values(array_diff($question['choices'],$correct)));
    $options=array_slice($options,0,$count);
    $fallback=$language==='es'?['Otra etapa del proceso','Un cambio diferente','Ninguna de estas opciones']:['Another stage of the process','A different change','None of these options'];
    foreach($fallback as $option)if(count($options)<$count&&!in_array($option,$options,true))$options[]=$option;
    $question['choices']=$options;
    return $question;
}
function replayRevision(array $input,array $spec): array {
    $brief=$input['brief'];$language=$brief['language']??'en';
    $current=$input['current_resource'];
    [$mode,$cue]=replayInstruction($input['teacher_request']??'',$language);
    $es=$language==='es';
    $data=$current;
    // The production revision prompt has already removed manually placed
    // activity and free-canvas slides. Production design restoration retains them.
    foreach($data['lessons']??[] as $i=>$unit){
        if(empty($unit['slides'])&&fixtureTopic($brief['topic'])==='water')
            $unit['slides']=[fixtureWaterSlides(fixtureContent($brief),$language)[0]];
        foreach($unit['slides'] as &$slide)$slide['notes']=replayAppend($slide['notes'],$cue);
        unset($slide);
        if(isset($unit['activity']['steps'])){
            if(!in_array($cue,$unit['activity']['steps'],true)&&count($unit['activity']['steps'])<40)
                $unit['activity']['steps'][]=$cue;
        }
        $data['lessons'][$i]=$unit;
    }
    foreach(['worksheet','quiz'] as $part)if(isset($data[$part])){
        foreach($data[$part]['questions'] as &$question)$question=replayFitQuestion($question,choiceCount($brief['grade']),$language);
        unset($question);
        $data[$part]['instructions']=replayAppend($data[$part]['instructions'],$cue);
        if($mode==='practice' && $part==='worksheet' && count($data[$part]['questions'])<60){
            $question=sampleQuestion($es?'Dibuja un ejemplo de lo aprendido y explica tu dibujo.':'Draw an example of what you learned and explain your drawing.',
                $es?'Incluye una idea correcta del recurso y una explicación.':'Include an accurate idea from the resource and an explanation.');
            if(!in_array($question['prompt'],array_column($data[$part]['questions'],'prompt'),true))$data[$part]['questions'][]=$question;
        }
    }
    foreach(['pages','sections','panels','levels'] as $group)if(isset($data[$group][0])){
        if(isset($data[$group][0]['points'])&&!in_array($cue,$data[$group][0]['points'],true))$data[$group][0]['points'][]=$cue;
        elseif($mode!=='review')$data[$group][0]['text']=replayAppend($data[$group][0]['text'],$cue);
    }
    if(isset($data['criteria'][0]))$data['criteria'][0]['advanced']=replayAppend($data['criteria'][0]['advanced'],$cue);
    if(isset($data['cards'][0])){
        $data['cards'][0]['back']=replayAppend($data['cards'][0]['back'],$cue);
    }
    if(isset($data['verses'])&&count($data['verses'])<4&&in_array($mode,['practice','guided','challenge'],true)){
        $data['verses'][]=['heading'=>$es?'Repite con un compañero':'Repeat together',
            'lines'=>$es?['Escucha y canta otra vez','Comparte lo que aprendiste']:['Listen and sing it again','Share what you learned with a friend']];
    }
    if(isset($data['verses'])&&count($data['verses'])>=4&&$mode==='guided'){
        $last=count($data['verses'])-1;
        $data['verses'][$last]['heading']=$es?'Canta despacio':'Sing slowly';
    }
    $suffix=match($mode){
        'guided'=>$es?'Con apoyo':'Guided','challenge'=>$es?'Reto':'Challenge',
        'practice'=>$es?'Práctica':'Practice','review'=>$es?'Revisión':'Review',default=>$es?'Versión clara':'Clearer version'
    };
    if(!str_ends_with($data['title'],' · '.$suffix))$data['title']=mb_substr($data['title'],0,220).' · '.$suffix;
    return replaySchemaValue($data,$spec);
}
function replaySlide(array $input,array $data): array {
    $b=$input['brief'];$es=$b['language']==='es';
    $avoid=array_merge($input['existing_titles']??[],[$input['replace']['title']??$input['after']??'']);
    $slides=fixtureWaterSlides($data,$b['language']);
    $extra=[
        ['title'=>$es?'Prueba con un vaso frío':'Try a cold glass','bullets'=>$es?['Llena un vaso con agua fría.','Observa gotitas por fuera.','El vapor del aire se condensa.']:['Fill a glass with cold water.','Watch for droplets on the outside.','Water vapor in the air condenses.'],
            'notes'=>$es?'Observa el vaso sin beber el agua.':'Observe the glass and discuss the evidence that droplets came from the air.','check_question'=>$es?'¿De dónde vienen las gotitas?':'Where did the drops come from?','visual_suggestion'=>$es?'Vaso frío con gotitas.':'A cold glass with droplets.','diagram'=>null],
        ['title'=>$es?'Investiga una tela mojada':'Investigate a wet cloth','bullets'=>$es?['Moja dos telas iguales.','Pon una en un sitio cálido.','Compara cuánto tardan en secarse.']:['Wet two matching cloths.','Put one in a warm place.','Compare how long each takes to dry.'],
            'notes'=>$es?'Compara las telas y explica la evaporación.':'Compare the cloths and explain how warmth affects evaporation.','check_question'=>$es?'¿Qué tela se seca antes?':'Which cloth dries sooner?','visual_suggestion'=>$es?'Dos telas mojadas.':'Two wet cloths in different locations.','diagram'=>null],
        ['title'=>$es?'Dibuja el viaje de una gota':'Draw a drop’s journey','bullets'=>$es?['Dibuja un lago.','Traza flechas hacia una nube.','Añade lluvia que regresa al suelo.']:['Draw a lake.','Trace arrows toward a cloud.','Add rain returning to the ground.'],
            'notes'=>$es?'Pide que etiqueten cada cambio de estado.':'Ask learners to label changes and explain the role of sunlight and gravity.','check_question'=>$es?'¿Qué representan las flechas?':'What do the arrows show?','visual_suggestion'=>$es?'Un ciclo con flechas.':'Water cycle arrows.','diagram'=>null]
    ];
    array_push($slides,...$extra);
    $request=$b['edit_request']??'';
    [$mode,$cue]=replayInstruction($request,$b['language']);
    $eligible=array_values(array_filter($slides,fn($s)=>!in_array($s['title'],$avoid,true)));
    if(!$eligible){
        $slide=$extra[count($avoid)%count($extra)];
        $slide['title'].=' · '.(count($avoid)+1);
    }else{
        $words=contentWords($request);
        usort($eligible,fn($a,$b)=>count(array_intersect($words,contentWords($b['title'].' '.implode(' ',$b['bullets']))))<=>count(array_intersect($words,contentWords($a['title'].' '.implode(' ',$a['bullets'])))));
        $slide=$eligible[0];
    }
    if($request!=='')$slide['notes']=replayAppend($slide['notes'],$cue);
    return $slide;
}
