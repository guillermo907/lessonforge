<?php
declare(strict_types=1);
require_once __DIR__.'/ai.php';

function respond(array $payload,int $status=200): never {
    if (GenerationStream::$active) {
        GenerationStream::send(isset($payload['error'])?'error':'result',$payload);
        exit;
    }
    http_response_code($status);
    header('Content-Type: application/json');
    exit(encode($payload));
}
function updateResource(array $row,array $data): void {
    $style=$data['illustration_style']??'auto';
    if(!is_string($style)||(!isset(artStyleChoices()[$style])&&$style!==(json_decode($row['content'],true)['illustration_style']??null))) throw new RequestFailure('invalid');
    if (!wellFormed($data,json_decode($row['brief'],true)['type'])) throw new RequestFailure('invalid');
    $ownTransaction=!db()->inTransaction();
    if ($ownTransaction) db()->beginTransaction();
    $change=sql('UPDATE resources SET title=?, content=?,updated_at=NOW(),version=version+1 WHERE id=? AND user_id=? AND version=?',
        [$data['title'],encode($data),$row['id'],$row['user_id'],$row['version']]);
    if (!$change->rowCount()) throw new RequestFailure('conflict');
    sql('INSERT INTO plan_versions VALUES (?,?,?,?)',[$row['id'],$row['version'],$row['content'],$row['updated_at']]);
    sql('DELETE FROM plan_versions WHERE resource_id=? AND version<=?',[$row['id'],$row['version']-10]);
    if ($ownTransaction) db()->commit();
}
function runApi(array $in,int $uid): array {
    $action=$in['action']??'';
    $id=(int)($in['id']??0);
    $target=[];
    $avoid=[];
    $current=$kind=null;
    if ($action==='folder') {
        $name=$in['name']??null;
        if (!is_string($name)||!trim($name)||mb_strlen($name)>80) throw new RequestFailure('invalid');
        sql('INSERT INTO forge_folders(user_id,name) VALUES(?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)',[$uid,trim($name)]);
        return ['folder'=>(int)db()->lastInsertId()];
    }
    if ($action==='move') {
        $folder=$in['folder']??null;
        if (!is_int($folder)||$folder<0) throw new RequestFailure('invalid');
        db()->beginTransaction();
        if (!sql('SELECT id FROM resources WHERE id=? AND user_id=? FOR UPDATE',[$id,$uid])->fetchColumn()) throw new RequestFailure('missing');
        if ($folder && !sql('SELECT id FROM forge_folders WHERE id=? AND user_id=? FOR UPDATE',[$folder,$uid])->fetchColumn()) throw new RequestFailure('missing');
        sql('DELETE FROM forge_filing WHERE resource_id=?',[$id]);
        if ($folder) sql('INSERT INTO forge_filing(resource_id,folder_id) VALUES(?,?)',[$id,$folder]);
        db()->commit();
        return ['ok'=>true];
    }
    if ($action==='assemble') {
        $ids=$in['ids']??null;
        $title=$in['title']??null;
        if (!is_array($ids)||!array_is_list($ids)||count($ids)<2||count($ids)>25||
            !is_string($title)||!trim($title)||mb_strlen($title)>250) throw new RequestFailure('invalid');
        $units=[];
        $length=0;
        foreach ($ids as $key) {
            if (!is_int($key)||isset($units[$key])) throw new RequestFailure('invalid');
            $row=resourceRow($key,$uid);
            if (!$row) throw new RequestFailure('missing');
            $meta=json_decode($row['brief'],true);
            if ($meta['type']!=='lesson') throw new RequestFailure('invalid');
            $part=json_decode($row['content'],true);
            if (!$units) {
                $b=$meta;
                $b['type']='series';
                $b['topic']=trim($title);
                $b['source']=$b['objective']=$b['standard']='';
                unset($b['slide_count'],$b['video_id']);
                $b['unit_count']=count($ids);
                $copy=array_intersect_key($part,array_flip(['theme','highlight','font','card_align','card_style','illustration_style','paper_art']));
                $copy['title']=trim($title);
            }
            if ($meta['language']!==$b['language']) throw new RequestFailure('language');
            $units[$key]=$part['lessons'][0];
            $length+=strlen(encode($units[$key]));
            if ($length>400000) throw new RequestFailure('seriesSize');
        }
        $copy['lessons']=array_values($units);
        $copy['worksheet']=$part['worksheet'];
        $copy['quiz']=$part['quiz'];
        $b['template']=$meta['template']??'mixed';
        if (!wellFormed($copy,'series')) throw new RequestFailure('seriesSize');
        $new=insertResource($uid,$b,$copy);
        sql("INSERT IGNORE INTO forge_checklist VALUES(?,'series')",[$uid]);
        return ['id'=>$new];
    }
    if (in_array($action,['create','outline'],true)) {
        if(($in['source_resource']??'')!=='') {
            $sourceId=filter_var($in['source_resource'],FILTER_VALIDATE_INT);
            if($sourceId===false||$sourceId<1) throw new RequestFailure('invalid');
            $sourceRow=resourceRow($sourceId,$uid);
            if(!$sourceRow) throw new RequestFailure('missing');
            $sourceMeta=json_decode($sourceRow['brief'],true);
            if(!in_array($sourceMeta['type'],['lesson','series'],true)) throw new RequestFailure('invalid');
            $sourceDoc=json_decode($sourceRow['content'],true);
            $lines=[$sourceDoc['title']];
            $followUp=($in['follow_up']??false)===true;
            $units=$followUp?array_reverse($sourceDoc['lessons']):$sourceDoc['lessons'];
            foreach($units as $unit) {
                array_push($lines,$unit['title'],...$unit['objectives']);
                if(isset($unit['hook'])) $lines[]=$unit['hook'];
                foreach($unit['slides'] as $slide) array_push($lines,$slide['title'],...$slide['bullets']);
                foreach($unit['vocabulary']??[] as $term) $lines[]=$term['term'].' — '.$term['definition'];
            }
            if(!is_string($in['source']??'')) throw new RequestFailure('invalid');
            $in['source']=mb_substr(trim(($in['source']??'')."\n".implode("\n",$lines)),0,10000);
            if(empty($in['standard'])) $in['standard']=$sourceMeta['standard']??'';
        }
        $b=brief($in);
        if (!empty($followUp) && $b['type']==='lesson') $b['follow_up']=true;
        if ($action==='outline'&&!in_array($b['type'],['lesson','series','quiz'],true)) throw new RequestFailure('invalid');
        $b['grade']=localGrade($b);
    } else {
        $row=resourceRow($id,$uid);
        if (!$row) throw new RequestFailure('missing');
        $b=json_decode($row['brief'],true);
        $current=separateSlideFields(json_decode($row['content'],true),$b['language']==='es');
        if ($action==='delete') {
            sql('DELETE FROM resources WHERE id=? AND user_id=?',[$id,$uid]);
            return ['ok'=>true];
        }
        if ($action==='duplicate') {
            $current['title']=mb_substr(t('Copy of ','Copia de ').$current['title'],0,250);
            return ['id'=>insertResource($uid,$b,$current)];
        }
        if ((int)$row['version']!==($in['version']??0)) throw new RequestFailure('conflict');
        if ($action==='versions') {
            $versions=sql('SELECT version,saved_at FROM plan_versions WHERE resource_id=? ORDER BY version DESC',[$id])->fetchAll();
            return ['versions'=>$versions];
        }
        if ($action==='restore') {
            $snapshot=sql('SELECT content FROM plan_versions WHERE resource_id=? AND version=?',[$id,(int)($in['snapshot']??0)])->fetchColumn();
            if (!$snapshot) throw new RequestFailure('missing');
            $in['content']=json_decode($snapshot,true);
            $action='save';
        }
        if ($action==='rename') {
            $name=$in['name']??null;
            if (!is_string($name)||!trim($name)||mb_strlen($name)>250) throw new RequestFailure('invalid');
            $current['title']=trim($name);
            updateResource($row,$current);
            return ['ok'=>true];
        }
        if ($action==='extract') {
            $part=$in['part']??'';
            if (!in_array($part,['worksheet','quiz','flashcards'],true) || empty($current['lessons'])) throw new RequestFailure('invalid');
            $copy=array_intersect_key($current,array_flip(['title','theme','highlight','font','alignment','illustration_style','paper_art']));
            $copy['title']=mb_substr(resourceTypes()[$part].' · '.$copy['title'],0,250);
            if ($part==='flashcards') {
                $cards=[];
                foreach ($current['lessons'] as $lesson) foreach ($lesson['vocabulary']??[] as $term) {
                    $cards[mb_strtolower($term['term'])]=['front'=>$term['term'],'back'=>$term['definition']];
                }
                $copy['cards']=array_slice(array_values($cards),0,60);
            } else $copy[$part]=$current[$part];
            if (!wellFormed($copy,$part)) throw new RequestFailure('invalid');
            $b['type']=$part;
            unset($b['source'],$b['video_id'],$b['slide_count'],$b['unit_count']);
            $b['source']='';
            return ['id'=>insertResource($uid,$b,$copy)];
        }
        if ($action==='save') {
            if (!wellFormed($in['content']??null,$b['type'])) throw new RequestFailure('invalid');
            // Keep legacy choice counts editable, but require the current grade count for new items.
            foreach (['quiz','worksheet'] as $part) {
                $existing=array_count_values(array_map(fn($q)=>count($q['choices']),$current[$part]['questions']??[]));
                foreach ($in['content'][$part]['questions']??[] as $question) {
                    $n=count($question['choices']);
                    if (!$n || $n===choiceCount($b['grade'])) continue;
                    if (empty($existing[$n])) throw new RequestFailure('invalid');
                    $existing[$n]--;
                }
            }
            foreach(mediaReferences($in['content']) as $file) {
                if(!sql('SELECT 1 FROM studio_access WHERE user_id=? AND file_id=?',[$uid,$file])->fetchColumn()) throw new RequestFailure('invalid');
            }
            $updated=separateSlideFields($in['content'],$b['language']==='es');
            updateResource($row,$updated);
            return ['version'=>$row['version']+1,'review'=>reviewLocations($updated)];
        }
    }
    $shape=$b['type'];
    $generationBrief=$b;
    if($action==='add_song') {
        $target=$in['target']??[];
        if(!is_array($target)||!array_is_list($target)||count($target)!==1||!is_int($target[0])||!isset($current['lessons'][$target[0]])) throw new RequestFailure('invalid');
        $unit=$current['lessons'][$target[0]];
        $shape='song';
        $generationBrief=array_replace($b,['type'=>'song','topic'=>$unit['title'],'objective'=>mb_substr(implode(' · ',$unit['objectives']),0,800),'source'=>'','standard'=>'','song'=>'no']);
    } elseif ($action==='replace') {
        $target=$in['target']??[];
        if (!is_array($target)||!array_is_list($target)) throw new RequestFailure('invalid');
        if (count($target)===4 && $target[0]==='lessons' && is_int($target[1]) && $target[2]==='slides' && is_int($target[3])) {
            $shape='slide';
        } elseif (count($target)===3 && in_array($target[0],['quiz','worksheet'],true) && $target[1]==='questions' && is_int($target[2])) {
            $shape='question';
        } else throw new RequestFailure('invalid');
        $item=&$current;
        foreach ($target as $step) {
            if (!isset($item[$step])) throw new RequestFailure('invalid');
            $item=&$item[$step];
        }
        $insert=($in['insert']??false)===true;
        if (!$insert && (isset($item['activity_type'])||!empty($item['free_canvas']))) throw new RequestFailure('invalid');
        if ($insert && ($shape!=='slide' || count($current['lessons'][$target[1]]['slides'])>=60 ||
            !in_array($in['layout']??'standard',SLIDE_LAYOUTS,true) ||
            !in_array($in['format']??'list',['list','steps','columns','timeline','cards','table'],true))) throw new RequestFailure('invalid');
        $kind=$item['kind']??null;
        $instruction=$in['instruction']??'';
        if (!is_string($instruction) || mb_strlen($instruction)>500) throw new RequestFailure('invalid');
        if (trim($instruction)!=='') $generationBrief['edit_request']=trim($instruction);
        // Check the whole resource locally without sending it to the provider.
        foreach (['worksheet','quiz'] as $part) {
            array_push($avoid,...array_column($current[$part]['questions']??[],'prompt'));
        }
        foreach ($current['lessons']??[] as $unit) {
            foreach ($unit['slides'] as $slide) array_push($avoid,...slideIdeas($slide));
            array_push($avoid,...array_column($unit['slides'],'check_question'));
            if (!isset($unit['exit_ticket'])) array_push($avoid,...explode("\n",$unit['exitTicket']));
            array_push($avoid,...array_column($unit['exit_ticket']??[],'prompt'));
        }
    } elseif($action==='revise') {
        $reference=$in['reference']??'';
        if (!is_string($reference)||mb_strlen($reference)>10000) throw new RequestFailure('invalid');
        $instruction=$in['instruction']??'';
        if(!is_string($instruction)||trim($instruction)===''||mb_strlen($instruction)>1000)
            throw new RequestFailure('invalid');
    } elseif (!in_array($action,['create','outline','easier','harder','ell','special_needs','gifted'],true)) throw new RequestFailure('invalid');
    if (privateResourceType($b['type']) && $action!=='create') throw new RequestFailure('invalid');
    $local=in_array($action,['easier','harder','ell','special_needs','gifted'],true);
    // Resolve once so the cache key, usage row and provider call describe the same request.
    $snapshot=aiSettings();
    $values=$snapshot['values'];
    $settings=resolveAI($values,match($action){'outline'=>'create','add_song','revise'=>'replace',default=>$action},$shape);
    if ($action==='outline') $settings['max_completion_tokens']=min(2000,$settings['max_completion_tokens']);
    $share=$action==='create' && !privateResourceType($b['type']) && ($b['source']??'')==='' && $values['GLOBAL_CACHE']==='1';
    $ttl=(int)$values['CACHE_TTL_HOURS'];
    $hash=$share ? hash('sha256',encode([materialPromptVersion($b),CFG['OPENAI_BASE_URL'],$snapshot['revision'],$settings,$ttl,$b]))
                 : bin2hex(random_bytes(32));
    $label=match($action) {
        'create','replace'=>$action.'_'.$shape,
        default=>$action,
    };
    db()->beginTransaction();
    $user=account($uid,true);
    $cache=false;
    $bonus=$action==='create' && !privateResourceType($b['type']) && (int)sql("SELECT COUNT(*) FROM forge_bonus b JOIN generations g ON g.id=b.generation_id WHERE b.user_id=? AND (g.status='done' OR (g.status='pending' AND g.created_at>NOW()-INTERVAL 5 MINUTE))",[$uid])->fetchColumn()<5;
    if ($share) {
        // Bucket zero contains only unedited, source-free provider results.
        $cache=sql('SELECT content FROM forge_cache WHERE hash=? AND created_at>=NOW()-INTERVAL ? HOUR',[$hash,$ttl])->fetchColumn();
    }
    if (!$cache) {
        // Replay requests hit the private loopback fixture provider and consume
        // zero provider tokens. Allow repeated manual tests on local accounts.
        $replay=PHP_SAPI==='cli-server' && !empty(CFG['DEV_AI_REPLAY']);
        if (!$replay && !$bonus && used($user)>=$user['allowance']) throw new RequestFailure('limit');
        if ((!$replay && sql("SELECT COUNT(*) FROM generations WHERE user_id=? AND COALESCE(cache_hit,0)=0 AND created_at>NOW()-INTERVAL 1 MINUTE",[$uid])->fetchColumn()>=6) ||
            sql("SELECT id FROM generations WHERE user_id=? AND status='pending' AND created_at>NOW()-INTERVAL 5 MINUTE",[$uid])->fetchColumn()) {
            throw new RequestFailure('rate');
        }
    }
    sql("INSERT INTO generations (user_id,action_name,model,reasoning_effort,max_output_tokens,cache_hit,prompt_hash,status)
        VALUES(?,?,?,?,?,?,?,'pending')",[$uid,$label,$settings['model'],$settings['reasoning_effort'],
        $settings['max_completion_tokens'],$share?(int)(bool)$cache:null,$hash]);
    $job=(int)db()->lastInsertId();
    if ($bonus && !$cache) sql("INSERT INTO forge_bonus VALUES(?,?)",[$job,$uid]);
    // A cache hit and the saved copy commit together. Release locks before a provider call.
    if (!$cache) db()->commit();
    try {
        $passed=false;
        if ($action==='outline') {
            $plan=requestOutline($job,$b,$settings);
            sql("UPDATE generations SET status='done' WHERE id=?",[$job]);
            return $plan+['remaining'=>max(0,$user['allowance']-used($user))];
        }
        if ($local) {
            $out=differentiate($current,$b,in_array($action,['easier','ell','special_needs'],true));
            $out=addProfileSupport($out,$b,$action);
            $b['profile']=$action;
        } elseif($action==='revise') {
            $raw=requestOutput($job,revisionPrompt($b,$current,$instruction,$reference),$shape,null,$passed,$settings,[],choiceCount($b['grade']),$generationBrief,true);
            $out=preserveResourceDesign($current,$raw);
        } else {
            $raw=$cache?json_decode($cache,true)
                :requestOutput($job,prompt($generationBrief,($insert??false)?'insert':$action,$current,$target,$shape),$shape,$kind,$passed,$settings,$avoid,choiceCount($b['grade']),$generationBrief);
            $out=projectMaterial(shuffleChoices($raw,$shape),$shape,$generationBrief);
        }
        if (!wellFormed($out,$shape)) throw new RequestFailure('format');
        GenerationStream::send('saving');
        if (!db()->inTransaction()) db()->beginTransaction();
        if ($action==='add_song') {
            $oldMusic=$current['lessons'][$target[0]]['song']['music']??null;
            $current['lessons'][$target[0]]['song']=['title'=>$out['title'],'verses'=>$out['verses']];
            if ($oldMusic) $current['lessons'][$target[0]]['song']['music']=$oldMusic;
            updateResource($row,$current);
        } elseif ($action==='replace') {
            if ($insert) {
                $out['layout']=$in['layout']??'standard';
                if (($in['format']??'list')!=='list') $out['format']=$in['format'];
                unset($item);
                array_splice($current['lessons'][$target[1]]['slides'],$target[3]+1,0,[$out]);
            } else {
                $item=$out+array_intersect_key($item,array_flip(['icon','layout','page_before','response_lines','video_id','emphasis','section','art','skip','transition','shape','format','photo','layers']));
            }
            updateResource($row,$current);
        } elseif($action==='revise' && ($in['as_copy']??false)===true) {
            $id=insertResource($uid,$b,$out);
        } elseif($action==='revise') {
            $current=$out;
            updateResource($row,$current);
        } else {
            $id=insertResource($uid,$b,$out);
        }
        sql("UPDATE generations SET status='done',resource_id=? WHERE id=?",[$id,$job]);
        if ($share && $passed) {
            sql('REPLACE INTO forge_cache(hash,content) VALUES(?,?)',[$hash,encode($raw)]);
        }
        if ($action==='create') sql('INSERT IGNORE INTO forge_checklist VALUES(?,?)',[$uid,$b['type']]);
        db()->commit();
        return ['id'=>$id,'cached'=>(bool)$cache,'remaining'=>max(0,$user['allowance']-used($user))]
            +(in_array($action,['replace','add_song','revise'],true)&&!($action==='revise'&&($in['as_copy']??false)===true)?['content'=>$current,'version'=>$row['version']+1,'review'=>reviewLocations($current)]:[]);
    } catch (Throwable $err) {
        if (db()->inTransaction()) db()->rollBack();
        if (!$cache) sql("UPDATE generations SET status='failed' WHERE id=? AND status='pending'",[$job]);
        throw $err;
    }
}
if (!csrfValid()||$_SERVER['REQUEST_METHOD']!=='POST') respond(['error'=>'session'],403);
if ($user) session_write_close();
$in=json_decode(file_get_contents('php://input',false,null,0,500001),true);
if (!is_array($in)) respond(['error'=>'invalid'],400);
if (str_contains($_SERVER['HTTP_ACCEPT']??'','application/x-ndjson') &&
    in_array($in['action']??'',['create','outline','replace','revise','add_song'],true)) GenerationStream::start();
try {
    $operation=$in['action']??'';
    if ($operation==='plan-start') {
        planEvent('start');
        respond(['ok'=>true]);
    }
    if ($user) planningTables();
    $result=$user?runApi($in,$user['id']):guestCreate($in);
    if ($operation==='create') planEvent('created');
    if ($user && in_array($operation,['create','save','restore'],true)) planEvent('saved');
    respond($result);
} catch (RequestFailure $err) {
    if (db()->inTransaction()) db()->rollBack();
    respond(['error'=>$err->getMessage()],422);
}
