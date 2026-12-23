<?php
declare(strict_types=1);

function normalized(string $s): string {
    return trim(preg_replace('/[^\pL\pN+−×÷*=<>\/-]+/u',' ',mb_strtolower($s)));
}
function contentWords(string $s): array {
    static $skip=null;
    $skip??=explode(' ','the an a is it for from with into this that then and when where what why how who which are was were would should could does do did can you your its they their these those about some more most has have had not all only one two three than our will after before first next of by to on at in or as if be so we he she i el los las un una unos unas por para del que qué cuál cómo cuándo dónde quién con sin entre sobre más menos hay es fue son sus una este esta estas estos ese esa todo todos porque pero se al como cuando tiene puede en de la le si tu te lo no y o a u');
    return array_unique(array_diff(array_filter(explode(' ',normalized($s)),fn($w)=>mb_strlen($w)>=3 && !is_numeric($w)),$skip));
}

// Compare within and across sections without comparing a slide with its own title.
// Keep meaningful operators, and normalize numeric substitutions in longer problems.
function repetition(array &$seen,string $text,string $group=''): bool {
    $plain=normalized($text);
    if ($plain==='') return false;
    $words=array_values(array_diff(contentWords($plain),['please','porfavor','describe','explain','explica','define','identifica','identify','name','nombra']));
    $numbers=preg_match('/[0-9]/',$plain);
    $frame=preg_replace('/[0-9]+/u','#',$plain);
    $signature=[$plain,$words,$frame,$group];
    if ($group==='previous') {
        $seen[]=$signature;
        return false;
    }
    $duplicate=false;
    foreach ($seen as [$other,$tokens,$pattern,$id]) {
        if ($id!=='' && $id===$group) continue;
        if ($plain===$other || ($frame===$pattern && (count($words)>=3 ||
            preg_match('/#\s*[-+−×÷*=<>\/]\s*#/u',$frame)))) {
            $duplicate=true;
            break;
        }
        $min=min(count($words),count($tokens));
        $max=max(count($words),count($tokens));
        if ($min===$max && $min>0 && $min<3 && !$numbers && !preg_match('/[0-9]/',$other)
            && !array_diff($words,$tokens) && ($min===2 || ($id==='' && $group===''))) {
            $duplicate=true;
            break;
        }
        if ($min<3 || $min<.65*$max) continue;
        $common=count(array_intersect($words,$tokens));
        if (($common===$min && $min>=3 && $common>=.75*$max) || ($common>=4 && 2*$common>=.82*($min+$max))) {
            $duplicate=true;
            break;
        }
    }
    $seen[]=$signature;
    return $duplicate;
}
function slideIdeas(array $slide): array {
    $ideas=[$slide['title'],implode(' ',$slide['bullets'])];
    foreach ($slide['bullets'] as $line) if (count(contentWords($line))>=2 || preg_match('/[0-9]/',$line)) $ideas[]=$line;
    return $ideas;
}

// Recompute warnings from the saved copy. Return only editor anchors, never teacher text.
// Keep the scan bounded even on hand-edited documents with hundreds of long bullet lists.
function reviewLocations(array $data): array {
    $seen=$flags=[];
    $check=static function(string $text,string $anchor,string $group='') use (&$seen,&$flags): void {
        if (count($seen)>=420 || count($flags)>=12) return;
        if (repetition($seen,mb_substr($text,0,600),$group)) $flags[$anchor]=true;
    };
    foreach ($data['lessons']??[] as $i=>$unit) {
        foreach ($unit['slides'] as $j=>$slide) {
            if (!empty($slide['skip']) || isset($slide['activity_type'])) continue;
            $anchor="slide-$i-$j";
            foreach (array_slice(slideIdeas($slide),0,7) as $text) $check($text,$anchor,$anchor);
            if (isset($slide['check_question'])) $check($slide['check_question'],$anchor);
        }
        foreach (exitLines($unit,'prompt') as $text) $check(preg_replace('/^\d+\.\s*/u','',$text),"exit-$i");
    }
    foreach (['worksheet','quiz'] as $part) foreach ($data[$part]['questions']??[] as $i=>$q) {
        $check($q['prompt'],"$part-$i");
    }
    return array_keys($flags);
}

// Do not discard paraphrases or a sole question of a given kind. Remove only literal
// repeats from fresh generations, while preserving any different mathematical operators.
function removeRepeatedPrompts(array $data): array {
    $seen=[];
    $key=static fn(string $s)=>mb_strtolower(trim(preg_replace('/\s+/u',' ',$s)));
    foreach ($data['lessons']??[] as $unit) {
        foreach ($unit['slides'] as $slide) $seen[$key($slide['check_question'])]=true;
        foreach ($unit['exit_ticket'] as $q) $seen[$key($q['prompt'])]=true;
    }
    foreach (['quiz','worksheet'] as $part) {
        if (!isset($data[$part])) continue;
        $questions=$data[$part]['questions'];
        $counts=array_count_values(array_column($questions,'kind'));
        foreach ($questions as $i=>$q) {
            $id=$key($q['prompt']);
            if (isset($seen[$id]) && $counts[$q['kind']]>1) {
                unset($questions[$i]);
                --$counts[$q['kind']];
            } else $seen[$id]=true;
        }
        $data[$part]['questions']=array_values($questions);
    }
    return $data;
}
