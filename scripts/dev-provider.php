<?php
declare(strict_types=1);

// Local completion fixture builder. It is called by the loopback provider from
// scripts/dev.mjs and has no access to API credentials or production data.
if (PHP_SAPI !== 'cli') exit(1);
require_once dirname(__DIR__).'/app/ai.php';
require_once dirname(__DIR__).'/app/examples.php';
require_once __DIR__.'/fixtures/resource-fixtures.php';
require_once __DIR__.'/fixtures/editor-replay.php';

function encode(mixed $value): string {
    return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
}
function fixtureFile(string $name): array {
    return json_decode(file_get_contents(__DIR__.'/fixtures/'.$name.'.json'), true, 512, JSON_THROW_ON_ERROR);
}
function fixtureMissing(): never {
    throw new RuntimeException('No matching saved response');
}
function fitOptions(array $question, int $count, string $extra): array {
    if (!empty($question['choices'])) {
        $options=$question['choices'];
        if (count($options)>$count) {
            $options=array_values(array_filter($options, fn($option)=>$option!==$question['answer']));
            $options=array_merge([$question['answer']], array_slice($options,0,$count-1));
        }
        if (count($options)<$count) {
            if (count($options)!==$count-1 || in_array($extra,$options,true)) fixtureMissing();
            $options[]=$extra;
        }
        $question['choices']=$options;
    }
    return $question+['task_items'=>[],'task_targets'=>[]];
}
function fixtureContent(array $brief): array {
    $lang=$brief['language']??'en';
    $topic=$brief['topic']??'';
    if (fixtureTopic($topic)==='water') {
        $extra=$lang==='es'?'El agua se convierte en arena.':'Water changes into sand.';
        if ($lang==='es') $data=baseExampleCatalog()['es/water-cycle']['content'];
        else {
            $grade=(gradeNumber($brief['grade']??'Grade 2')??2)<=2?2:3;
            $data=fixtureFile('water-cycle-grade-'.$grade);
        }
    } elseif (fixtureTopic($topic)==='fractions') {
        $data=baseExampleCatalog()[$lang.'/fractions']['content'];
        $extra='0/1';
    } elseif (fixtureTopic($topic)==='wwi') {
        $data=baseExampleCatalog()[$lang.'/world-war-i']['content'];
        $extra=$lang==='es'?'La llegada de la era espacial.':'The beginning of the Space Age.';
    } elseif (fixtureTopic($topic)==='egypt' && $lang==='en') {
        $data=['title'=>'Secrets of ancient Egypt'];$extra='';
    } else fixtureMissing();

    unset($data['theme']);
    $data['alignment']=[];
    foreach ($data['lessons']??[] as $i=>$unit) {
        $unit['song']??=null;
        foreach ($unit['slides'] as &$slide) $slide['diagram']??=null;
        unset($slide);
        $data['lessons'][$i]=$unit;
    }
    $count=choiceCount($brief['grade']??'Grade 2');
    foreach (['quiz','worksheet'] as $part) {
        if (!isset($data[$part])) continue;
        foreach ($data[$part]['questions'] as $i=>$question)
            $data[$part]['questions'][$i]=fitOptions($question,$count,$extra);
    }
    return $data;
}
function fixtureQuizBank(array $data,array $brief): array {
    $bank=[];
    // Reuse previously generated assessment text before the extra local cases.
    foreach (['quiz','worksheet'] as $part) foreach ($data[$part]['questions']??[] as $q) {
        $kind=$q['kind'];
        $item=['prompt'=>$q['prompt']];
        if ($kind==='choice') {
            $item+=['options'=>$q['choices'],'correct_index'=>array_search($q['answer'],$q['choices'],true)];
        } elseif ($kind==='short'||$kind==='blank') {
            $item['solution']=$q['answer'];
            if ($kind==='blank'&&!str_contains($q['prompt'],'___')) continue;
        } else continue;
        $bank[$kind][]=$item;
    }
    $key=($brief['language']??'en').'/'.fixtureTopic($brief['topic']??'');
    $additional=require __DIR__.'/fixtures/supplemental-quizzes.php';
    $extra=$key==='en/water'?fixtureFile('water-cycle-quiz'):($additional[$key]??[]);
    $choices=choiceCount($brief['grade']??'Grade 2');
    foreach ($extra as $kind=>$items) foreach ($items as $item) {
        if (isset($item['options'])) $item['options']=array_slice($item['options'],0,$choices);
        $bank[$kind][]=$item;
    }
    return $bank;
}
function typedFixtureQuiz(array $data,array $brief): array {
    $bank=fixtureQuizBank($data,$brief);
    $groups=[];
    foreach (quizPlan($brief) as $kind=>$count) {
        if (count($bank[$kind]??[])<$count) fixtureMissing();
        $groups[$kind]=array_slice($bank[$kind],0,$count);
    }
    return ['title'=>$data['title'].' – Quiz','instructions'=>($brief['language']??'en')==='es'?'Lee y responde cada pregunta.':'Read and answer each question.','groups'=>$groups,'alignment'=>[]];
}
function fixtureResult(array $request): array|string {
    $message=$request['messages'][1]['content']??'';
    $input=json_decode($message,true);
    $schema=$request['response_format']['json_schema']??null;
    if (!$schema) return 'OK'; // Local health check.
    $brief=$input['brief']??$input;
    if (!is_array($brief)||empty($brief['topic'])) fixtureMissing();
    // Local samples are source-free. Never imply that imported text or a
    // teacher's revision instruction was processed by an actual model.
    if(isset($input['current_resource'])) return replayRevision($input,$schema['schema']);
    if (!empty($brief['source'])&&!isset($input['replace'])&&!isset($input['after'])) fixtureMissing();
    $type=$brief['type'];
    $topic=fixtureTopic($brief['topic']);
    $language=$brief['language']??'en';
    $water=waterSampleResponses($language);
    if ($topic==='water' && in_array($type,['email','comment'],true)) return privateWaterSample($type,$language);
    if ($schema['name']==='class_material' && isset($schema['schema']['properties']['title']) && !isset($schema['schema']['properties']['bullets']) && !isset($schema['schema']['properties']['kind']) && isset($water[$type]) && $topic==='water') return $water[$type];
    if ($language==='en' && isset(homepageSampleResponses()[$topic][$type]) && !isset($input['replace'])) return homepageSampleResponses()[$topic][$type];
    $data=$language==='en' && isset(homepageSampleResponses()[$topic][$type])?homepageSampleResponses()[$topic][$type]:fixtureContent($brief);
    if ($schema['name']==='teaching_outline') {
        $unit=$data['lessons'][0]??null;
        if ($unit) return ['outline'=>implode("\n",array_column($unit['slides'],'title')),
            'key_terms'=>implode(', ',array_column($unit['vocabulary'],'term'))];
        $questions=($data['quiz']??$data['worksheet']??[])['questions']??[];
        if (!$questions) foreach(fixtureQuizBank($data,$brief) as $items)array_push($questions,...$items);
        if (!$questions)fixtureMissing();
        return ['outline'=>implode("\n",array_column(array_slice($questions,0,6),'prompt')),
            'key_terms'=>$data['title']];
    }
    if ($schema['name']==='typed_quiz') return typedFixtureQuiz($data,$brief);
    $properties=$schema['schema']['properties'];
    if (isset($properties['bullets']) && $topic==='water') return replaySlide($input,$data);
    if (isset($properties['kind']) && isset($input['replace']['kind'])) {
        $kind=$input['replace']['kind'];
        $avoid=array_merge($input['avoid']??[],[$input['replace']['prompt']??'']);
        $candidates=fixtureQuizBank($data,$brief)[$kind]??[];
        foreach ($candidates as $candidate) {
            if (!in_array($candidate['prompt'],$avoid,true) && ($question=convertTypedQuestion($kind,$candidate))) return $question;
        }
        if($candidates){
            $question=convertTypedQuestion($kind,$candidates[0]);
            if($question){
                $prefix=$language==='es'?'Revisa esta idea: ':'Revisit this idea: ';
                $question['prompt']=$prefix.$question['prompt'];
                return $question;
            }
        }
        fixtureMissing();
    }
    if ($type==='lesson' && $topic==='water') {
        $unit=$data['lessons'][0];
        $desired=$brief['slide_count']??5;
        $slides=fixtureWaterSlides($data,$language);
        if ($desired>count($slides)) fixtureMissing();
        $unit['slides']=array_slice($slides,0,$desired);
        $song=$water['song'];unset($song['alignment']);
        $unit['song']=($brief['song']??'no')==='yes'?$song:null;
        $data['lessons']=[$unit];
        return $data;
    }
    if ($type==='series' && $topic==='water') return fixtureWaterSeries($data,$brief);
    if ($type==='worksheet') return fixtureWorksheet($data,$brief,$topic);
    fixtureMissing();
}

if (realpath($_SERVER['SCRIPT_FILENAME']??'')!==__FILE__) return;
try {
    $request=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
    $data=fixtureResult($request);
    $schema=$request['response_format']['json_schema']['schema']??null;
    if ($schema && !valid($data,$schema)) fixtureMissing();
    echo encode(['choices'=>[['message'=>['content'=>is_string($data)?$data:encode($data)],'finish_reason'=>'stop']],
        'usage'=>['prompt_tokens'=>0,'completion_tokens'=>0,'total_tokens'=>0]]);
} catch (Throwable $error) {
    fwrite(STDERR,$error->getMessage()."\n");
    exit(1);
}
