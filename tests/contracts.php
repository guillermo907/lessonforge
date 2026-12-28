<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require dirname(__DIR__).'/app/ai.php';
require dirname(__DIR__).'/app/examples.php';
function encode(mixed $value): string {return json_encode($value,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);}
function t(string $en,string $es): string {return $en;}
function check(bool $value,string $name): void {
    if (!$value) throw new RuntimeException($name);
}
foreach (exampleCatalog() as $slug=>$row) {
    check(wellFormed($row['content'],$row['brief']['type']),$slug);
}
foreach (resourceTypes() as $type=>$label) {
    $brief=brief(['type'=>$type,'subject'=>'Science','grade'=>'Grade 5','topic'=>'Water','language'=>'en']);
    check(count(prompt($brief,'create',null,[],$type))===2,$type);
    check(isset(creationSchema($type,4,$brief)['properties']['title']),$type);
}
echo "PASS saved examples and 13 creation contracts\n";

check(count(THEMES)>=20 && array_keys(THEMES)===array_keys(RESOURCE_DESIGNS),'resource themes');
$artwork=[];
foreach (RESOURCE_DESIGNS as $key=>$design) {
    check(isset(RESOURCE_FONTS[$design[4]],RESOURCE_FONTS[$design[5]]),'theme typography '.$key);
    $selection=brief(['type'=>'worksheet','topic'=>'Water','subject'=>'Science','grade'=>'Grade 3','language'=>'en','resource_theme'=>$key,'resource_font'=>$design[4]]);
    check($selection['resource_theme']===$key && $selection['resource_font']===$design[4],'theme choice '.$key);
    check(resourceFont(['theme'=>$key])===RESOURCE_FONTS[$design[4]],'default theme font '.$key);
    foreach (['light','dark','band'] as $variant) {
        $path=resourceThemeImage($key,$variant);
        check(is_file($path) && getimagesize($path)[2]===IMAGETYPE_JPEG,'theme asset '.$key.' '.$variant);
        $hash=hash_file('sha256',$path);
        check(!isset($artwork[$hash]),'distinct theme artwork '.$key.' '.$variant);
        $artwork[$hash]=true;
    }
}
echo "PASS twenty resource design profiles, font selection and unique background assets\n";

$parts=['{"title":"El agua ', 'y el río 🌧️"}'];
$wire=": keep-alive\r\n";
foreach ($parts as $text) $wire.='data: '.encode(['choices'=>[['delta'=>['content'=>$text]]]])."\r\n\r\n";
$wire.='data: '.encode(['choices'=>[['finish_reason'=>'stop']]])."\n\n";
$wire.='data: '.encode(['usage'=>['completion_tokens'=>291],'choices'=>[]])."\n\ndata: [DONE]";
foreach ([1,2,7,49,2048] as $size) {
    $reader=new CompletionReader();
    foreach (str_split($wire,$size) as $chunk) check($reader->write($chunk)===strlen($chunk),'length');
    $reply=$reader->result();
    check($reply['choices'][0]['message']['content']===implode('',$parts),'UTF-8');
    check($reply['usage']['completion_tokens']===291,'usage');
}
foreach (["data: {oops}\n", "data: [DONE]\n", "data: {\"error\":{}}\n", '{"error":{}}'] as $bad) {
    $reader=new CompletionReader();
    $reader->write($bad);
    try { $reader->result(); throw new RuntimeException('invalid response accepted'); }
    catch (RequestFailure $e) {check($e->getMessage()==='provider','stream error');}
}
echo "PASS fragmented UTF-8, usage and provider errors\n";
$old=[['title'=>'A','icon'=>'idea'],['title'=>'B','icon'=>'goal']];
$next=inheritDesign($old,[['title'=>'B'],['title'=>'A']],'title',['icon']);
check(array_column($next,'icon')===['goal','idea'],'reorder');
$next=inheritDesign($old,[['title'=>'A'],['title'=>'C']],'title',['icon']);
check($next[1]['icon']==='goal','rename');
$next=inheritDesign($old,[['title'=>'C'],['title'=>'A'],['title'=>'B']],'title',['icon']);
check(!isset($next[0]['icon']),'insert');
echo "PASS design retention and insertion\n";

$slide=['title'=>'A } "{ 🌧️','bullets'=>['a','b','c','d'],'diagram'=>null,'notes'=>'Private'];
$json=encode(['title'=>'{"slides":[]}', 'lessons'=>[['slides'=>[$slide]],['slides'=>[$slide]]],'other'=>['slides'=>[$slide]]]);
$scanner=new SlidePreviewReader();
$events=[];$buffer='';
foreach(str_split($json,1) as $c) {
    $buffer.=$c;
    array_push($events,...$scanner->read($buffer,9));
}
check(count($events)===2 && $events[1]===['number'=>2,'total'=>9,'title'=>$slide['title'],'bullets'=>['a','b','c']],'bounded slide previews');
$activity=$slide+['activity_type'=>'choice','solution'=>'b','transition'=>'fade','art'=>'book'];
check(wellFormed($activity,'slide'),'activity');
check(!wellFormed(array_replace($activity,['art'=>'../oops']),'slide'),'art allowlist');
check(!wellFormed(array_diff_key($activity,['solution'=>true]),'slide'),'required answer');
check(!wellFormed(array_replace($activity,['activity_type'=>'poll']),'slide'),'no poll key');
$before=['lessons'=>[['slides'=>[$slide,$activity]]]];
$after=preserveResourceDesign($before,['lessons'=>[['slides'=>[$slide]]]]);
check($after['lessons'][0]['slides'][1]===$activity,'retain teacher activities on revision');
require_once dirname(__DIR__).'/app/live-model.php';
$example=exampleCatalog()['en/water-cycle']['content'];
$example['lessons'][0]['slides']=[$slide+['skip'=>true],$activity];
$deck=liveDeck(['content'=>encode($example),'brief'=>encode(['language'=>'en'])]);
$cards=array_values(array_filter($deck,fn($card)=>$card['prompt']===$slide['title']));
check(count($cards)===1 && $cards[0]['kind']==='choice' && $cards[0]['key']==='1','live skip and quiz');
echo "PASS streamed slide boundaries, activity validation, AI retention, live projection\n";

// A typed short/blank "solution" is a question answer. Slide activity
// validation must not accidentally reject the provider's typed schema.
foreach ([2,3] as $grade) {
    $b=brief(['type'=>'quiz','subject'=>'Science','grade'=>"Grade $grade",'topic'=>'Water cycle','language'=>'en',
        'quiz_types'=>QUIZ_KINDS,'question_count'=>11]);
    $spec=typedQuizSchema($b,choiceCount($b['grade']));
    $body=['messages'=>typedQuizPrompt($b),'response_format'=>['json_schema'=>['name'=>'typed_quiz','schema'=>$spec]]];
    $process=proc_open([PHP_BINARY,dirname(__DIR__).'/scripts/dev-provider.php'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
    fwrite($pipes[0],encode($body));fclose($pipes[0]);
    $response=stream_get_contents($pipes[1]);fclose($pipes[1]);
    $error=stream_get_contents($pipes[2]);fclose($pipes[2]);
    check(proc_close($process)===0,'saved quiz response '.$error);
    $reply=json_decode($response,true);
    check($reply['usage']['total_tokens']===0,'offline tokens');
    $quiz=convertTypedQuiz(json_decode($reply['choices'][0]['message']['content'],true),$spec);
    check($quiz!==null && wellFormed($quiz,'quiz',true) && matchesPlan($quiz,'quiz',$b),'typed full quiz');
    check(count($quiz['quiz']['questions'])===11,'every type');
    check(!array_intersect(qualityIssues($quiz,'quiz',[],choiceCount($b['grade'])),['duplicate_option','missing_choice_key','missing_key','empty_option','choice_count']),'quiz answers');
    check(wellFormed(projectMaterial(shuffleChoices($quiz,'quiz'),'quiz',$b),'quiz'),'quiz stored projection');
}
$reader=new CompletionReader();
$reader->write("data: ".encode(['usage'=>['prompt_tokens'=>5,'completion_tokens'=>9],'choices'=>[]])."\n");
try {$reader->result();throw new RuntimeException('unfinished response accepted');}
catch (RequestFailure $error) {check($error->usage['completion_tokens']===9,'failed stream usage');}
echo "PASS saved grade 2/3 responses, all eleven quiz kinds and incomplete usage\n";

// Every creation type has a real schema-shaped, zero-token local response.
function replayFixture(array $b): array {
    $choices=choiceCount($b['grade']);
    $typed=$b['type']==='quiz';
    $spec=$typed?typedQuizSchema($b,$choices):creationSchema($b['type'],$choices,$b);
    $body=['messages'=>$typed?typedQuizPrompt($b):prompt($b,'create',null,[],$b['type']),
        'response_format'=>['json_schema'=>['name'=>$typed?'typed_quiz':'class_material','schema'=>$spec]]];
    $process=proc_open([PHP_BINARY,dirname(__DIR__).'/scripts/dev-provider.php'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
    fwrite($pipes[0],encode($body));fclose($pipes[0]);
    $raw=stream_get_contents($pipes[1]);fclose($pipes[1]);
    $error=stream_get_contents($pipes[2]);fclose($pipes[2]);
    check(proc_close($process)===0,$b['language'].'/'.$b['type'].' fixture: '.$error);
    $reply=json_decode($raw,true);
    check($reply['usage']['total_tokens']===0,'fixture token count');
    $data=json_decode($reply['choices'][0]['message']['content'],true);
    check(valid($data,$spec),'strict fixture shape');
    if($typed)$data=convertTypedQuiz($data,$spec);
    check($data!==null && wellFormed($data,$b['type'],true) && matchesPlan($data,$b['type'],$b),'fixture content');
    $fatal=array_intersect(qualityIssues($data,$b['type'],[],$choices),['missing_choice_key','duplicate_option','missing_key','empty_option','choice_count','output_limit']);
    check(!$fatal,$b['language'].'/'.$b['type'].' fixture quality: '.implode(',',$fatal));
    $projected=sampleDocumentDesign(projectMaterial(shuffleChoices($data,$b['type']),$b['type'],$b),$b);
    check(wellFormed($projected,$b['type']),$b['type'].' styled stored shape');
    return $projected;
}
foreach (['en','es'] as $language) foreach (array_keys(resourceTypes()) as $type) {
    $input=['type'=>$type,'subject'=>'Science','grade'=>'Grade 3','topic'=>$language==='es'?'Ciclo del agua':'Water cycle','language'=>$language,
        'resource_theme'=>'lagoon','resource_font'=>'modern','question_count'=>$type==='quiz'?11:5,'quiz_types'=>QUIZ_KINDS];
    if($type==='lesson')$input+=['slide_count'=>10,'activity_slides'=>'yes','song'=>'yes'];
    if($type==='series')$input+=['slide_count'=>3,'unit_count'=>3,'song'=>'yes'];
    if($type==='worksheet')$input['template']='reading_comprehension';
    replayFixture(brief($input));
}
foreach (WORKSHEET_TEMPLATES as $template) {
    replayFixture(brief(['type'=>'worksheet','subject'=>'Science','grade'=>'Grade 2','topic'=>'Water cycle','language'=>'en','question_count'=>5,'template'=>$template]));
}
foreach ([
    ['type'=>'worksheet','topic'=>'Pizza shop fractions','subject'=>'Mathematics','question_count'=>5],
    ['type'=>'quiz','topic'=>'Secrets of ancient Egypt','subject'=>'History','question_count'=>10,'quiz_types'=>array_values(array_diff(QUIZ_KINDS,['poll','short']))],
    ['type'=>'flashcards','topic'=>'A tour of the solar system'],['type'=>'reading','topic'=>'The fox on the forest trail'],
    ['type'=>'song','topic'=>'Sing like a whale']
] as $input) replayFixture(brief($input+['subject'=>'Science','language'=>'en','grade'=>'Grade 3']));
foreach (['en/water-cycle','es/water-cycle'] as $key) {
    $sample=exampleCatalog()[$key]['content'];
    $slides=$sample['lessons'][0]['slides'];
    check(count($slides)>count(baseExampleCatalog()[$key]['content']['lessons'][0]['slides']),'demonstration activities');
    check((bool)array_filter($slides,fn($slide)=>!empty($slide['free_canvas'])&&count($slide['layers'])>=5),'editable objects');
    check((bool)array_filter($slides,fn($slide)=>($slide['activity_type']??'')==='image_match'),'image activity');
    check(!empty($sample['lessons'][0]['song']),'original sample song');
}
echo "PASS saved English and Spanish responses for all 13 types, ten worksheet templates, homepage starters and styled example presentations\n";

// Test the saved editing response through the same provider process and
// generated-material schema. A sample has native objects and activities.
$entry=exampleCatalog()['en/water-cycle'];
$b=brief($entry['brief']);
$before=$entry['content'];
$spec=schema('lesson',false,choiceCount($b['grade']));
$body=['messages'=>revisionPrompt($b,$before,'Adapt this for easier language and support'),
    'response_format'=>['json_schema'=>['name'=>'class_material','schema'=>$spec]]];
$process=proc_open([PHP_BINARY,dirname(__DIR__).'/scripts/dev-provider.php'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
fwrite($pipes[0],encode($body));fclose($pipes[0]);
$response=stream_get_contents($pipes[1]);fclose($pipes[1]);
$error=stream_get_contents($pipes[2]);fclose($pipes[2]);
check(proc_close($process)===0,'saved editor revision '.$error);
$reply=json_decode($response,true);
check($reply['usage']['total_tokens']===0,'editor replay tokens');
$raw=json_decode($reply['choices'][0]['message']['content'],true);
check(valid($raw,$spec)&&wellFormed($raw,'lesson',true),'editor generated response');
$after=preserveResourceDesign($before,$raw);
check(wellFormed($after,'lesson')&&count($after['lessons'][0]['slides'])===count($before['lessons'][0]['slides']),'retained activity slides');
check($after['theme']===$before['theme']&&str_contains($after['title'],'Guided'),'edited copy retains theme');
check((bool)array_filter($after['lessons'][0]['slides'],fn($slide)=>!empty($slide['free_canvas'])&&!empty($slide['layers'])),'retained objects');
echo "PASS local saved editor revision, zero tokens, legacy choice counts and retained activity/object design\n";

foreach(bundledArtGroups() as $topic=>$keys){
    check(count(array_filter($keys,fn($id)=>artCollection($id)==='flat'))===0,'no flat illustration per subject '.$topic);
    foreach($keys as $key)check(is_file(dirname(__DIR__).'/assets/lesson-art/'.$key.'.jpg'),'matched asset '.$key);
}
foreach(['auto'=>5,'photo'=>4,'painted'=>1] as $style=>$limit){
    $seen=[];
    for($j=0;$j<$limit;$j++){
        $key=lessonArt(['topic'=>'Leones','subject'=>'Science'],['title'=>'Leones','illustration_style'=>$style],null,$seen);
        check(!isset($seen[$key]) && ($style==='auto'||artCollection($key)===$style),'lion variety '.$style);
        countLessonArt($seen,$key);
    }
}
echo "PASS no flat illustration per topic and same-subject rotation\n";
$usedArt=[];
foreach (exampleCatalog() as $slug=>$entry) {
    if (!str_starts_with($slug,'en/water-')) continue;
    $data=$entry['content'];
    $preferred=documentArt($entry['brief'],$data);
    $art=relatedLessonArt($preferred,$data,$usedArt,true);
    check(!isset($usedArt[$art]),'distinct water example cover '.$slug);
    check(is_file(dirname(__DIR__).'/assets/lesson-art/'.$art.'.jpg'),'cover exists');
    countLessonArt($usedArt,$art);
    check(documentArt($entry['brief'],$data)===$preferred,'saved paper art preserved');
}
check(count($usedArt)>=8,'water gallery variety');
$art=lessonArt(['subject'=>'Science'],['title'=>'Water cycle','illustration_style'=>'editorial'],['title'=>'Condensation'],['editorialcondensation'=>1]);
check($art==='editorialcondensation','stay in the chosen illustration style');
check(lessonArt(['subject'=>'Science'],['title'=>'Water cycle','illustration_style'=>'auto'],['title'=>'Condensation'],['editorialcondensation'=>1])==='condensation','automatic alternative');
check(lessonArt(['subject'=>'History','topic'=>'World War I'],['title'=>'World War I','illustration_style'=>'editorial'])==='','no mixed style');
check(lessonArt(['subject'=>'History','topic'=>'World War I'],['title'=>'World War I','illustration_style'=>'archive'])==='wwiverdun','historical collection');
check(lessonArt(['subject'=>'Science'],['title'=>'Water cycle'],['title'=>'Clouds','art'=>'editorialrain'],['editorialrain'=>5])==='editorialrain','manual slide art preserved');
echo "PASS diverse gallery covers, related process illustrations and explicit artwork retention\n";

foreach (['booklet'=>'pages','poster'=>'panels','organiser'=>'sections','reading'=>'levels','flashcards'=>'cards'] as $type=>$group) {
    $original=exampleCatalog()['en/water-'.$type]['content'];
    $edited=$original;
    $edited[$group][0]['art']='editorialrain';
    $edited[$group][1]['art']='none';
    check(wellFormed($edited,$type),'saved item art '.$type);
    $revised=preserveResourceDesign($edited,$original);
    check($revised[$group][0]['art']==='editorialrain' && $revised[$group][1]['art']==='none','revision preserves individual art '.$type);
    $edited[$group][0]['art']='unavailable';
    check(!wellFormed($edited,$type),'reject unknown art '.$type);
}
$worksheet=exampleCatalog()['en/fractions']['content'];
$selected=$worksheet;
$selected['worksheet']['questions'][0]['art']='editorialcondensation';
check(wellFormed($selected,'worksheet'),'saved question art');
check(preserveResourceDesign($selected,$worksheet)['worksheet']['questions'][0]['art']==='editorialcondensation','revision preserves question art');
echo "PASS stored document and question artwork, validation and revision retention\n";

$music=['melody'=>'twinkle','style'=>'calm','key'=>65,'tempo'=>84,'mix'=>'full'];
$song=exampleCatalog()['en/water-song']['content'];
$song['music']=$music;
check(wellFormed($song,'song'),'saved song arrangement');
check(preserveResourceDesign($song,exampleCatalog()['en/water-song']['content'])['music']===$music,'song revision keeps arrangement');
$lesson=exampleCatalog()['en/water-cycle']['content'];
$lesson['lessons'][0]['song']['music']=$music;
check(wellFormed($lesson,'lesson'),'lesson song arrangement');
$revision=exampleCatalog()['en/water-cycle']['content'];
check(preserveResourceDesign($lesson,$revision)['lessons'][0]['song']['music']===$music,'lesson revision keeps arrangement');
$lesson['lessons'][0]['song']['music']['melody']='unknown';
check(!wellFormed($lesson,'lesson'),'reject unknown melody');
echo "PASS saved song and lesson arrangements, validation and revision preservation\n";

$classroom=brief([
    'type'=>'lesson','subject'=>'Science','grade'=>'Grade 5','topic'=>'Water','language'=>'es',
    'nem_phase'=>'5','nem_field'=>'Saberes y pensamiento científico','pda'=>'Explica la evaporación',
    'class_size'=>'32','adhd'=>'yes','school_year'=>'2026-2027','class_group'=>'5 B'
]);
$payload=json_decode(prompt($classroom,'create',null,[],'lesson')[1]['content'],true)['brief'];
check($payload['pda']===$classroom['pda'] && $payload['adhd']==='yes' && $payload['class_size']===32,'classroom prompt');
check(!isset($payload['school_year']) && !isset($payload['class_group']) && $classroom['class_group']==='5 B','library metadata');
foreach (['class_size'=>'-1','nem_phase'=>'9','adhd'=>'maybe','pda'=>['unexpected']] as $key=>$value) {
    try {
        classroomContext([$key=>$value]);
        throw new RuntimeException('Accepted invalid '.$key);
    } catch (RequestFailure $failure) {
        check($failure->getMessage()==='invalid',$key);
    }
}
echo "PASS classroom context and library metadata\n";
