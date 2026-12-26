<?php
require_once __DIR__.'/design.php';
require_once __DIR__.'/phase2.php';
require_once __DIR__.'/sample-responses.php';

function baseExampleCatalog(): array {
    static $examples;
    return $examples ??= require __DIR__.'/example-data.php';
}
function exampleCatalog(): array {
    static $examples;
    if ($examples!==null) return $examples;
    require_once __DIR__.'/sequences.php';
    $examples=baseExampleCatalog()+spanishSequences();
    foreach($examples as $key=>$entry) {
        $examples[$key]['content']=sampleDocumentDesign(array_replace($entry['content'],[
            'theme'=>'lagoon','font'=>'modern','illustration_style'=>'editorial'
        ]),$entry['brief'],true);
    }
    foreach(['en','es'] as $language) foreach(waterSampleResponses($language) as $type=>$content) {
        $brief=['type'=>$type,'language'=>$language,'topic'=>$language==='es'?'Ciclo del agua':'Water cycle',
            'subject'=>'Science','grade'=>'Grade 3','objective'=>'','source'=>''];
        $examples[$language.'/water-'.$type]=['title'=>$content['title'],'brief'=>$brief,
            'content'=>sampleDocumentDesign($content,$brief,true)];
    }
    $homeBriefs=[
        'solar-system'=>['subject'=>'Science','grade'=>'Grade 4','topic'=>'Solar system'],
        'fox'=>['subject'=>'Language arts','grade'=>'Grade 3','topic'=>'The fox on the forest trail'],
        'whale'=>['subject'=>'Science','grade'=>'Grade 2','topic'=>'Whales']
    ];
    foreach(homepageSampleResponses() as $topic=>$resources) foreach($resources as $type=>$content) {
        $brief=$homeBriefs[$topic]+['type'=>$type,'language'=>'en','objective'=>'','source'=>''];
        $examples['en/'.$topic.'-'.$type]=['title'=>$content['title'],'brief'=>$brief,
            'content'=>sampleDocumentDesign($content,$brief,true)];
    }
    return $examples;
}
function exampleRow(string $lang,string $slug): array|false {
    $entry=exampleCatalog()[$lang.'/'.$slug]??null;
    if (!$entry) return false;
    return ['id'=>0,'title'=>$entry['title'],'brief'=>encode($entry['brief']),
        'content'=>encode($entry['content']),'version'=>1];
}
