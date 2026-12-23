<?php
declare(strict_types=1);
require_once __DIR__.'/design.php';
require_once __DIR__.'/phase2.php';

function liveCard(string $kind,string $prompt,array $options=[],string $key='',array $left=[]): array {
    return compact('kind','prompt','options','key','left');
}

function livePairs(string $kind,string $prompt,array $items,array $left=[]): array {
    $options=$items;
    shuffle($options);
    if ($items===$options) {
        $first=array_shift($options);
        $options[]=$first;
    }
    $key=implode(',',array_map(fn($item)=>array_search($item,$options,true),$items));
    return liveCard($kind,$prompt,$options,$key,$left);
}

function liveSongCard(array $song): array {
    $lines=[];
    foreach($song['verses'] as $verse) array_push($lines,$verse['heading'],...$verse['lines']);
    return liveCard('slide',$song['title'],$lines)+['song'=>$song];
}
function liveQuizCard(array $q,array $palette): array {
    $kind=$q['kind'];
    $answers=answerLines($q);
    $items=$q['task_items']??[];
    $targets=$q['task_targets']??[];
    if($kind==='multi') {
        $indices=array_map(fn($answer)=>array_search($answer,$q['choices'],true),$answers);
        sort($indices);
        return liveCard($kind,$q['prompt'],$q['choices'],implode(',',$indices));
    }
    if($kind==='tf') return liveCard($kind,$q['prompt'],[],strtolower($answers[0])==='true'?'0':'1')+['explanation'=>implode("\n",array_slice($answers,1))];
    if($kind==='poll') return liveCard($kind,$q['prompt'],$q['choices']);
    if($kind==='order') return livePairs('order',$q['prompt'],$answers);
    if($kind==='sort') {
        $indices=array_map(fn($answer)=>array_search($answer,$targets,true),$answers);
        return liveCard($kind,$q['prompt'],$targets,implode(',',$indices),$items);
    }
    if(in_array($kind,['match','image_match','label'],true)) {
        $left=$kind==='match'?$items:array_map(fn($i)=>(string)($i+1),array_keys($items));
        $card=livePairs('match',$q['prompt'],$answers,$left);
        if($kind==='image_match') $card['images']=$items;
        if($kind==='label') $card['svg']=diagramSvg(['type'=>'labeled-parts','nodes'=>$left,'labels'=>$items],$palette);
        return $card;
    }
    $index=array_search($q['answer'],$q['choices'],true);
    if($kind==='choice' && ($index===false||count(array_unique($q['choices']))!==count($q['choices'])))
        return liveCard('short',$q['prompt'],$q['choices'],$q['answer']);
    return liveCard($kind,$q['prompt'],$q['choices'],$index===false?$q['answer']:(string)$index);
}
function liveDeck(array $resource): array {
    $b=json_decode($resource['brief'],true);
    $es=$b['language']==='es';
    $data=separateSlideFields(json_decode($resource['content'],true),$es);
    $palette=resourcePalette($data);
    $deck=[];
    foreach(phase2Blocks(array_diff_key($data,['cards'=>true,'verses'=>true]),false) as [$kind,$heading,$lines]) $deck[]=liveCard('slide',$heading,$lines);
    if(isset($data['verses'])) $deck[]=liveSongCard(array_intersect_key($data,array_flip(['title','verses','music']))+['language'=>$b['language']]);
    $backs=array_unique(array_column($data['cards']??[],'back'));
    foreach($data['cards']??[] as $card) {
        if(count($backs)<2){$deck[]=liveCard('short',$card['front'],[],$card['back']);continue;}
        $wrong=array_values(array_diff($backs,[$card['back']]));
        shuffle($wrong);
        $opts=array_merge([$card['back']],array_slice($wrong,0,3));
        shuffle($opts);
        $deck[]=liveCard('choice',$card['front'],$opts,(string)array_search($card['back'],$opts,true));
    }
    foreach ($data['lessons']??[] as $unit) {
        $deck[]=liveCard('slide',$unit['title'],$unit['objectives']);
        if (!empty($unit['hook'])) $deck[]=liveCard('short',$unit['hook']);
        foreach ($unit['slides'] as $s) {
            if (!empty($s['skip'])) continue;
            $type=$s['activity_type']??null;
            $options=!empty($s['free_canvas'])?[]:$s['bullets'];
            foreach($s['layers']??[] as $o) if(in_array($o['type'],['text','table'],true)&&!$type)$options[]=$o['value'];
            $key=$s['solution']??'';
            $card=$type===null?liveCard('slide',$s['title'],$options):liveCard('short',$s['title'],$options,$key);
            if(isset($s['bank'])){
                $card=liveQuizCard(['kind'=>$type,'prompt'=>$s['title'],'answer'=>$key,'task_items'=>$options,'task_targets'=>$s['bank'],'choices'=>[]],$palette);
            } elseif($type==='tf' && in_array(strtolower(answerLines(['answer'=>$key])[0]??''),['true','false'],true)){
                $card=liveQuizCard(['kind'=>'tf','prompt'=>$s['title'],'answer'=>$key,'choices'=>[]],$palette);
            } elseif ($type==='blank'){
                $card=liveCard('blank',$s['title']."\n".implode("\n",$options),[],$key);
            } elseif (in_array($type,['choice','multi','poll'],true) && count($options)>=2 && count($options)<=6
                && count(array_unique($options))===count($options)) {
                $q=['kind'=>$type,'prompt'=>$s['title'],'choices'=>$options,'answer'=>$key];
                if ($type!=='multi' || !array_diff(answerLines($q),$options)) $card=liveQuizCard($q,$palette);
            } elseif ($type==='order') {
                $steps=array_map(fn($v)=>preg_replace('/^\d+\.\s+/u','',$v),answerLines(['answer'=>$key]));
                if(count($steps)>=2 && count($steps)===count($options) && count(array_unique($steps))===count($steps)
                    && !array_diff($steps,$options)) $card=livePairs('order',$s['title'],$steps);
            } elseif ($type==='image_match') {
                $card['images']=array_values(array_filter($options,fn($key)=>isset(LESSON_ART[$key])));
                $card['options']=array_values(array_diff($options,$card['images']));
            }
            if (empty($s['free_canvas'])&&isset($s['diagram'])) $card['svg']=diagramSvg($s['diagram'],$palette);
            $deck[]=$card;
            if (empty($s['free_canvas'])&&!empty($s['check_question'])) $deck[]=liveCard('short',$s['check_question']);
        }
        foreach (array_chunk($unit['vocabulary']??[],6) as $words) {
            $defs=array_column($words,'definition');
            if (count($words)>1 && count(array_unique($defs))===count($words))
                $deck[]=livePairs('match',$es?'Relaciona cada término con su definición.':'Match each term to its definition.',$defs,array_column($words,'term'));
        }
        $steps=$unit['activities']??$unit['activity']['steps']??[];
        if ($steps) {
            $materials=$unit['activity']['materials']??[];
            if ($materials) array_unshift($steps,($es?'Materiales':'Materials').' · '.implode(', ',$materials));
            $deck[]=liveCard('short',$es?'Realiza la actividad. ¿Qué observaste?':'Try the activity. What did you notice?',$steps);
        }
        if (!empty($unit['song'])) $deck[]=liveSongCard($unit['song']+['language'=>$b['language']]);
        if (isset($unit['exit_ticket'])) {
            foreach ($unit['exit_ticket'] as $q) $deck[]=liveCard('short',$q['prompt'],[],$q['answer']);
        } elseif (!empty($unit['exitTicket'])) $deck[]=liveCard('short',$unit['exitTicket'],[],$unit['exitAnswer']??'');
    }
    foreach (['worksheet','quiz'] as $part) {
        foreach ($data[$part]['questions']??[] as $q) {
            if(!structuredQuizKind($q['kind'])) $q['prompt'].=worksheetTaskLines($q)?"\n".implode("\n",worksheetTaskLines($q)):'';
            $deck[]=liveQuizCard($q,$palette);
        }
    }
    return $deck;
}

function liveText(mixed $value,int $max=500): string {
    if (!is_string($value) || trim($value)==='' || mb_strlen($value)>$max) liveError('invalid');
    return trim($value);
}
function liveCustom(array $q): array {
    $kind=$q['kind']??'';
    $prompt=liveText($q['prompt']??null,1000);
    if ($kind==='cloud') return liveCard($kind,$prompt);
    if ($kind==='short' || $kind==='blank') {
        $key=$q['key']??'';
        return liveCard($kind,$prompt,[],($kind==='short' && $key==='')?'':liveText($key));
    }
    $key=$q['key']??'';
    if ($kind==='tf') {
        if (!in_array($key,['0','1'],true)) liveError('invalid');
        return liveCard($kind,$prompt,[],$key);
    }
    if (!in_array($kind,['poll','choice','multi','match','order'],true)) liveError('invalid');
    $items=preg_split('/\R/u',liveText($q['items']??'',4000));
    if (count($items)<2 || count($items)>10) liveError('invalid');
    $items=array_map('liveText',$items);
    if (count(array_unique($items))!==count($items)) liveError('invalid');
    if ($kind==='order') return livePairs($kind,$prompt,$items);
    if ($kind==='match') {
        $left=$right=[];
        foreach ($items as $item) {
            $pair=explode('=', $item,2);
            $left[]=liveText($pair[0]);
            $right[]=liveText($pair[1]??'');
        }
        if (count(array_unique($right))!==count($items) || count(array_unique($left))!==count($items)) liveError('invalid');
        return livePairs($kind,$prompt,$right,$left);
    }
    if ($kind==='poll') return liveCard($kind,$prompt,$items);
    $ids=array_map('trim',explode(',',liveText($key,40)));
    foreach ($ids as $n) if (!ctype_digit($n) || (int)$n<1 || (int)$n>count($items)) liveError('invalid');
    $ids=array_unique(array_map(fn($n)=>(int)$n-1,$ids));
    sort($ids);
    if (($kind==='choice')!==(count($ids)===1)) liveError('invalid');
    return liveCard($kind,$prompt,$items,implode(',',$ids));
}

function liveGrade(array $card,array $in): array {
    $kind=$card['kind'];
    $value=$in['value']??null;
    $key=$card['key'];
    if ($kind==='slide') liveError('closed');
    if (in_array($kind,['short','blank','cloud'],true)) {
        $value=liveText($value,$kind==='cloud'?32:500);
        if (preg_match('/https?:|@|\d{7,}/iu',$value)) liveError('invalid');
        if ($kind==='cloud' && preg_match('/\s/u',$value)) liveError('invalid');
        $score=$kind==='blank'?(int)(mb_strtolower($value)===mb_strtolower(trim($key))):null;
        return [$value,$score];
    }
    if ($kind==='tf') {
        $reason=liveText($in['reason']??null);
        if (!in_array($value,['0','1'],true) || preg_match('/https?:|@|\d{7,}/iu',$reason)) liveError('invalid');
        return [$value."\n".$reason,(int)($value===$key)];
    }
    if (!is_array($value) || !array_is_list($value) || !$value) liveError('invalid');
    foreach ($value as $index) if (!is_int($index) || !isset($card['options'][$index])) liveError('invalid');
    if ($kind!=='sort' && count(array_unique($value))!==count($value)) liveError('invalid');
    if (in_array($kind,['choice','poll'],true) && count($value)!==1) liveError('invalid');
    if (in_array($kind,['match','order'],true) && count($value)!==count($card['options'])) liveError('invalid');
    if ($kind==='sort' && count($value)!==count($card['left'])) liveError('invalid');
    if ($kind==='multi') sort($value);
    $answer=implode(',',$value);
    return [$answer,$kind==='poll'?null:(int)($answer===$key)];
}

function liveLabel(array $q,string $answer): string {
    if ($q['kind']==='tf') return explode("\n",$answer)[0]==='0'?t('True','Verdadero'):t('False','Falso');
    if (!in_array($q['kind'],['match','order','choice','multi','poll','sort'],true)) return $answer;
    $labels=[];
    foreach (explode(',',$answer) as $i=>$index) {
        $labels[]=(isset($q['left'][$i])?$q['left'][$i].' → ':'').$q['options'][(int)$index];
    }
    return implode(' · ',$labels);
}
function liveSummary(int $room,array $deck,int $through): array {
    $items=$scores=[];
    foreach (sql('SELECT seat FROM live_players WHERE room=?',[$room]) as $row) $scores[$row['seat']]=0;
    foreach ($deck as $i=>$q) {
        if ($i>$through || $q['kind']==='slide') continue;
        $items[$i]=['prompt'=>$q['prompt'],'count'=>0,'graded'=>0,'right'=>0,'wrong'=>[]];
    }
    foreach (sql('SELECT * FROM live_answers WHERE room=?',[$room]) as $a) {
        $i=$a['step_no'];
        if (!isset($items[$i])) continue;
        $items[$i]['count']++;
        if ($a['correct']===null) continue;
        $items[$i]['graded']++;
        if ($a['correct']) {
            $items[$i]['right']++;
            $scores[$a['seat']]++;
        } else {
            // Don't retain student-authored text in saved reports.
            $label=liveLabel($deck[$i],$a['response']);
            if ($deck[$i]['kind']==='blank' && !preg_match('~^[0-9.+*/%(), −-]{1,12}$~uD',$label)) {
                $label=t('Other written answers','Otras respuestas escritas');
            }
            $items[$i]['wrong'][$label]=($items[$i]['wrong'][$label]??0)+1;
        }
    }
    foreach ($items as &$item) {
        arsort($item['wrong']);
        $item['wrong']=array_slice($item['wrong'],0,3,true);
    }
    arsort($scores);
    $leaders=[];
    foreach (array_slice($scores,0,10,true) as $seat=>$score) $leaders[]=[$seat,$score];
    return ['participants'=>count($scores),'leaders'=>$leaders,'items'=>array_values($items)];
}
