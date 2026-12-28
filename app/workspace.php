<?php
declare(strict_types=1);
require_once __DIR__.'/ai.php';

function workspaceReply(array $data,int $code=200): never {
    if(db()->inTransaction()) {
        if ($code>=400) db()->rollBack(); else db()->commit();
    }
    http_response_code($code);
    header('Content-Type: application/json');
    exit(encode($data));
}
function denyWorkspace(string $reason='missing',int $code=403): never {
    workspaceReply(['error'=>$reason],$code);
}
function workspaceText(array $input,string $field,int $length): string {
    $v=$input[$field]??null;
    if (!is_string($v)||!trim($v)||mb_strlen($v)>$length) denyWorkspace('invalid',422);
    return trim($v);
}
function schoolRevision(int $item,int $revision,int $uid,string $brief,string $content): void {
    sql('INSERT INTO school_versions (item,revision,author,brief,content) VALUES(?,?,?,?,?)',[$item,$revision,$uid,$brief,$content]);
    sql('UPDATE school_items SET version=?,updated=NOW() WHERE id=?',[$revision,$item]);
}
function schoolAction(array $user,array $in): never {
    $uid=(int)$user['id'];
    $action=$in['action']??'';
    $school=(int)($in['school']??0);
    $item=(int)($in['item']??0);
    $invite=(int)($in['invite']??0);
    $role=$in['level']??'viewer';
    if(!in_array($role,['editor','viewer'],true))denyWorkspace('invalid',422);
    db()->beginTransaction();
    if($action==='create'){
        sql('INSERT INTO schools(name,owner) VALUES(?,?)',[workspaceText($in,'name',100),$uid]);
        $school=(int)db()->lastInsertId();
        sql("INSERT INTO school_members VALUES(?,?,'owner')",[$school,$uid]);
    }
    if(in_array($action,['accept','decline'],true)){
        $row=sql('SELECT * FROM school_invites WHERE id=? AND email=? AND expires>NOW() FOR UPDATE',[$invite,$user['email']])->fetch();
        if(!$row)denyWorkspace();
        if($action==='accept'&&!hash_equals($row['invite_hash'],hash('sha256',workspaceText($in,'code',64))))denyWorkspace('code');
        if($action==='accept')sql('INSERT IGNORE INTO school_members VALUES(?,?,?)',[$row['school'],$uid,$row['access_level']]);
        sql('DELETE FROM school_invites WHERE id=?',[$invite]);
    }
    if(in_array($action,['home','create','accept','decline','library'],true)){
        $spaces=sql('SELECT s.id,s.name,m.access_level FROM schools s JOIN school_members m ON s.id=m.school WHERE m.member=? ORDER BY s.name',[$uid])->fetchAll();
        $invites=sql('SELECT i.id,s.name,i.access_level FROM school_invites i JOIN schools s ON s.id=i.school WHERE i.email=? AND expires>NOW()',[$user['email']])->fetchAll();
        $resources=sql("SELECT id,title,JSON_UNQUOTE(JSON_EXTRACT(brief,'$.type')) AS kind FROM resources WHERE user_id=? AND JSON_UNQUOTE(JSON_EXTRACT(brief,'$.type')) NOT IN ('email','comment') ORDER BY updated_at DESC",[$uid])->fetchAll();
        workspaceReply(compact('spaces','invites','resources','school'));
    }
    $access=sql('SELECT access_level FROM school_members WHERE school=? AND member=? FOR UPDATE',[$school,$uid])->fetchColumn();
    if(!$access)denyWorkspace();
    $owner=$access==='owner';
    $canEdit=$owner||$access==='editor';
    if(in_array($action,['invite','cancel','role','remove'],true)){
        if(!$owner)denyWorkspace();
        $member=(int)($in['member']??0);
        if($action==='invite'){
            $email=strtolower(workspaceText($in,'email',254));
            if(!filter_var($email,FILTER_VALIDATE_EMAIL)||$email===strtolower($user['email']))denyWorkspace('invalid',422);
            $code=bin2hex(random_bytes(12));
            $hash=hash('sha256',$code);
            sql('INSERT INTO school_invites(school,email,access_level,invite_hash,expires) VALUES(?,?,?,?,NOW()+INTERVAL 7 DAY) ON DUPLICATE KEY UPDATE access_level=?,invite_hash=?,expires=NOW()+INTERVAL 7 DAY',[$school,$email,$role,$hash,$role,$hash]);
        }
        if($action==='cancel')sql('DELETE FROM school_invites WHERE school=? AND id=?',[$school,$invite]);
        if($action==='remove'||$action==='role'){
            $email=sql('SELECT email FROM users WHERE id=?',[$member])->fetchColumn();
            sql('DELETE FROM school_invites WHERE school=? AND email=?',[$school,$email]);
            if($action==='role')sql("UPDATE school_members SET access_level=? WHERE school=? AND member=? AND access_level!='owner'",[$role,$school,$member]);
            else sql("DELETE FROM school_members WHERE school=? AND member=? AND access_level!='owner'",[$school,$member]);
        }
    }
    if($action==='leave'){
        if($owner)denyWorkspace();
        sql('DELETE FROM school_members WHERE school=? AND member=?',[$school,$uid]);
        workspaceReply(['ok'=>true]);
    }
    if($action==='publish'||$action==='push'){
        if(!$canEdit)denyWorkspace();
        $rid=(int)($in['resource']??0);
        $row=sql('SELECT * FROM resources WHERE id=? AND user_id=? FOR UPDATE',[$rid,$uid])->fetch();
        if(!$row)denyWorkspace();
        $brief=json_decode($row['brief'],true);
        if(privateResourceType($brief['type']))denyWorkspace();
        $brief['source']='';
        unset($brief['source_resource'],$brief['reference'],$brief['outline']);
        if($action==='publish'){
            sql('INSERT INTO school_items(school) VALUES(?)',[$school]);
            $item=(int)db()->lastInsertId();
            schoolRevision($item,1,$uid,encode($brief),$row['content']);
        }
    }
    if($item){
        $entry=sql('SELECT * FROM school_items WHERE id=? AND school=? FOR UPDATE',[$item,$school])->fetch();
        if(!$entry)denyWorkspace();
        $version=(int)$entry['version'];
        if($action==='push'){
            $base=sql('SELECT base_version FROM school_drafts WHERE resource=? AND item=?',[$rid,$item])->fetchColumn();
            if(!$base||(int)$base!==$version)denyWorkspace('conflict',409);
            schoolRevision($item,++$version,$uid,encode($brief),$row['content']);
            sql('UPDATE school_drafts SET base_version=? WHERE resource=?',[$version,$rid]);
        }
        if($action==='withdraw'){
            if(!$owner)denyWorkspace();
            sql('DELETE FROM school_items WHERE id=?',[$item]);
            workspaceReply(['ok'=>true]);
        }
        if(in_array($action,['checkout','restore'],true)){
            $rev=(int)($in['revision']??$version);
            $v=sql('SELECT * FROM school_versions WHERE item=? AND revision=?',[$item,$rev])->fetch();
            if(!$v)denyWorkspace();
            if($action==='restore'){
                if(!$owner)denyWorkspace();
                if((int)($in['version']??0)!==$version)denyWorkspace('conflict',409);
                schoolRevision($item,++$version,$uid,$v['brief'],$v['content']);
            }else{
                $doc=json_decode($v['content'],true);
                $id=insertResource($uid,json_decode($v['brief'],true),$doc);
                foreach(mediaReferences($doc) as $file) sql('INSERT IGNORE INTO studio_access VALUES(?,?)',[$uid,$file]);
                if($canEdit&&$rev===$version)sql('INSERT INTO school_drafts VALUES(?,?,?)',[$id,$item,$version]);
                workspaceReply(['id'=>$id]);
            }
        }
        if($action==='comment'){
            sql('INSERT INTO school_comments(item,revision,author,message) VALUES(?,?,?,?)',[$item,$version,$uid,workspaceText($in,'message',1200)]);
        }
        if($action==='resolve'){
            if(!$canEdit)denyWorkspace();
            sql('UPDATE school_comments SET resolved=1-resolved WHERE id=? AND item=?',[(int)($in['comment']??0),$item]);
        }
        $versions=sql('SELECT v.revision,v.created,u.email FROM school_versions v LEFT JOIN users u ON u.id=v.author WHERE v.item=? ORDER BY revision DESC',[$item])->fetchAll();
        $comments=sql('SELECT c.*,u.email FROM school_comments c LEFT JOIN users u ON u.id=c.author WHERE c.item=? ORDER BY c.id',[$item])->fetchAll();
        $drafts=sql('SELECT d.resource,d.base_version,r.title FROM school_drafts d JOIN resources r ON d.resource=r.id WHERE d.item=? AND r.user_id=? ORDER BY r.updated_at DESC',[$item,$uid])->fetchAll();
        $preview=json_decode(sql('SELECT content FROM school_versions WHERE item=? AND revision=?',[$item,$version])->fetchColumn(),true);
        workspaceReply(compact('versions','comments','drafts','version','preview','item','access'));
    }
    $members=sql('SELECT m.member,m.access_level,u.email FROM school_members m JOIN users u ON u.id=m.member WHERE m.school=? ORDER BY u.email',[$school])->fetchAll();
    $pending=$owner?sql('SELECT id,email,access_level FROM school_invites WHERE school=? AND expires>NOW()',[$school])->fetchAll():[];
    $items=sql("SELECT i.id,i.version,i.updated,JSON_UNQUOTE(JSON_EXTRACT(v.content,'$.title')) AS title,u.email FROM school_items i JOIN school_versions v ON v.item=i.id AND v.revision=i.version LEFT JOIN users u ON u.id=v.author WHERE i.school=? ORDER BY i.updated DESC",[$school])->fetchAll();
    workspaceReply(compact('members','pending','items','access')+['code'=>$code??null]);
}

function fileMime(string $bytes): string {
    if(substr($bytes,4,4)==='ftyp')return str_contains(substr($bytes,8,12),'M4A')?'audio/mp4':'video/mp4';
    if(str_starts_with($bytes,'GIF')){
        $info=@getimagesizefromstring($bytes);
        return $info&&$info[0]*$info[1]<=4000000?'image/gif':'';
    }
    $type=(new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
    return match($type){
        'audio/mpeg','audio/wav','audio/ogg','video/mp4','video/webm','audio/webm','video/ogg'=>$type,
        'audio/x-wav'=>'audio/wav','application/ogg'=>'audio/ogg',
        default=>''
    };
}
function mediaPlayback(int $uid,string $id): never {
    session_write_close();
    $row=sql('SELECT f.mime,LENGTH(f.bytes) AS size FROM studio_files f JOIN studio_access a ON f.id=a.file_id WHERE a.user_id=? AND f.id=?',[$uid,$id])->fetch();
    if(!$row){http_response_code(404);exit;}
    $size=(int)$row['size'];$start=0;$end=$size-1;
    header('Accept-Ranges: bytes');
    if(isset($_SERVER['HTTP_RANGE'])){
        if(!preg_match('/^bytes=([0-9]*)-([0-9]*)$/D',$_SERVER['HTTP_RANGE'],$m)||($m[1]===''&&$m[2]==='')){http_response_code(416);exit;}
        $start=$m[1]===''?max(0,$size-(int)$m[2]):(int)$m[1];
        if($m[2]!==''&&$m[1]!=='')$end=min($end,(int)$m[2]);
        if($start>$end){http_response_code(416);header("Content-Range: bytes */$size");exit;}
        header("Content-Range: bytes $start-$end/$size",true,206);
    }
    header('Content-Type: '.$row['mime']);
    header('Content-Length: '.($end-$start+1));
    if($_SERVER['REQUEST_METHOD']!=='HEAD')echo sql('SELECT SUBSTRING(bytes,?,?) FROM studio_files WHERE id=?',[$start+1,$end-$start+1,$id])->fetchColumn();
    exit;
}
function storeMedia(int $uid,string $bytes,string $label,string $hint): array {
    $mime=fileMime($bytes);
    if(in_array($mime,['video/webm','video/mp4'],true)&&$hint==='audio')$mime=str_replace('video/','audio/',$mime);
    if(!$mime||strlen($bytes)>12582912) denyWorkspace('media',422);
    $id=bin2hex(random_bytes(24));
    db()->beginTransaction();
    account($uid,true);
    $used=(int)sql('SELECT SUM(LENGTH(bytes)) FROM studio_files WHERE creator=?',[$uid])->fetchColumn();
    if($used+strlen($bytes)>125829120) throw new LengthException('storage');
    sql('INSERT INTO studio_files(id,creator,mime,label,bytes) VALUES(?,?,?,?,?)',[$id,$uid,$mime,mb_substr($label,0,160),$bytes]);
    sql('INSERT INTO studio_access VALUES(?,?)',[$uid,$id]);
    db()->commit();
    return compact('id','mime');
}
function mediaGenerate(int $uid,array $in): never {
    $image=$in['action']==='image';
    $model=CFG[$image?'STUDIO_IMAGE_MODEL':'STUDIO_SPEECH_MODEL']??'';
    if(!$model||empty(CFG['OPENAI_API_KEY']))denyWorkspace('disabled',422);
    $text=workspaceText($in,'prompt',$image?1200:2500);
    $voice=$in['voice']??'alloy';
    if(!in_array($voice,['alloy','nova','echo'],true))denyWorkspace('invalid',422);
    $base=rtrim(CFG['OPENAI_BASE_URL'],'/');
    if(!str_starts_with($base,'https://')&&!(PHP_SAPI==='cli-server'&&str_starts_with($base,'http://127.0.0.1:')))denyWorkspace('disabled');
    $body=$image?['model'=>$model,'prompt'=>'Classroom illustration. '.$text,'size'=>'1024x1024','n'=>1]:
        ['model'=>$model,'input'=>$text,'voice'=>$voice,'response_format'=>'mp3'];
    planningTables();
    $url=$base.($image?'/images/generations':'/audio/speech');
    db()->beginTransaction();
    $user=account($uid,true);
    if(used($user)>=$user['allowance'])denyWorkspace('limit',429);
    if(sql("SELECT COUNT(*) FROM generations WHERE user_id=? AND (created_at>NOW()-INTERVAL 15 SECOND OR (status='pending' AND created_at>NOW()-INTERVAL 5 MINUTE))",[$uid])->fetchColumn())denyWorkspace('rate',429);
    sql("INSERT INTO generations(user_id,action_name,model,prompt_hash,status) VALUES(?,?,?,?,'pending')",[$uid,$image?'studio_image':'studio_speech',$model,bin2hex(random_bytes(32))]);
    $job=(int)db()->lastInsertId();
    markPaidGeneration($user,$job);
    db()->commit();
    try{
        $response='';
        $ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>encode($body),CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>100,
            CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.CFG['OPENAI_API_KEY']],
            CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$response){
                if(strlen($response)+strlen($chunk)>12582912)return 0;
                $response.=$chunk;return strlen($chunk);
            }]);
        if(!curl_exec($ch)||curl_getinfo($ch,CURLINFO_RESPONSE_CODE)!==200)throw new RuntimeException();
        if($image){
            $encoded=json_decode($response,true)['data'][0]['b64_json']??'';
            $bytes=base64_decode($encoded,true);
            $info=$bytes?@getimagesizefromstring($bytes):false;
            if(!$info||$info[0]*$info[1]>16000000||!in_array($info[2],[IMAGETYPE_PNG,IMAGETYPE_JPEG,IMAGETYPE_WEBP],true))throw new RuntimeException();
            $out=['picture'=>'data:'.$info['mime'].';base64,'.base64_encode($bytes)];
        }else{
            if(!in_array(fileMime($response),['audio/wav','audio/mpeg','audio/ogg','audio/webm'],true))throw new RuntimeException();
            $out=storeMedia($uid,$response,t('Narration','Narración'),'audio');
        }
        sql("UPDATE generations SET status='done' WHERE id=?",[$job]);
        workspaceReply($out+['remaining'=>max(0,$user['allowance']-used($user))]);
    }catch(Throwable $err){
        if(db()->inTransaction())db()->rollBack();
        sql("UPDATE generations SET status='failed' WHERE id=?",[$job]);
        if($err instanceof LengthException)denyWorkspace('storage',422);
        denyWorkspace('provider',502);
    }
}
function workspaceEndpoint(array|false $user): never {
    if(!$user||$_SERVER['REQUEST_METHOD']!=='POST'||!csrfValid())denyWorkspace('session');
    $uid=(int)$user['id'];
    if(isset($_SERVER['HTTP_X_STUDIO_SEARCH'])){
        $window=(int)(time()/60);
        if(($_SESSION['studio_window']??0)!==$window){$_SESSION['studio_window']=$window;$_SESSION['studio_count']=0;}
        if(++$_SESSION['studio_count']>20)denyWorkspace('rate',429);
    }
    session_write_close();
    if(isset($_FILES['clip'])){
        $file=$_FILES['clip'];
        if($file['error']!==UPLOAD_ERR_OK||$file['size']>12582912)denyWorkspace('media',422);
        try{workspaceReply(storeMedia($uid,file_get_contents($file['tmp_name']),basename($file['name']),($_POST['kind']??'')==='audio'?'audio':'video'));}
        catch(LengthException $e){denyWorkspace('storage',422);}
    }
    $in=json_decode(file_get_contents('php://input',false,null,0,400001),true);
    if(!is_array($in)||!is_string($in['action']??null))denyWorkspace('invalid',422);
    $action=$in['action'];
    if($action==='search'&&isset($_SERVER['HTTP_X_STUDIO_SEARCH']))mediaSearch($in);
    if($action==='delete_file'){
        planningTables();
        $id=workspaceText($in,'id',48);
        db()->beginTransaction();
        $owned=sql('SELECT id FROM studio_files WHERE id=? AND creator=? FOR UPDATE',[$id,$uid])->fetchColumn();
        if(!$owned||!preg_match('/^[0-9a-f]{48}$/D',$id))denyWorkspace();
        $like='%'.$id.'%';
        if(sql('SELECT 1 FROM resources WHERE content LIKE ? LIMIT 1',[$like])->fetchColumn()||
            sql('SELECT 1 FROM plan_versions WHERE content LIKE ? LIMIT 1',[$like])->fetchColumn()||
            sql('SELECT 1 FROM school_versions WHERE content LIKE ? LIMIT 1',[$like])->fetchColumn()||
            sql('SELECT 1 FROM studio_access WHERE file_id=? AND user_id<>?',[$id,$uid])->fetchColumn())denyWorkspace('linked',409);
        sql('DELETE FROM studio_files WHERE id=? AND creator=?',[$id,$uid]);
        workspaceReply(['ok'=>true]);
    }
    if(in_array($action,['image','speech'],true))mediaGenerate($uid,$in);
    if($action==='files'){
        $files=sql('SELECT f.id,f.label,f.mime,LENGTH(f.bytes) AS size,(f.creator=a.user_id) AS owned FROM studio_files f JOIN studio_access a ON f.id=a.file_id WHERE a.user_id=? ORDER BY f.created DESC LIMIT 100',[$uid])->fetchAll();
        workspaceReply(compact('files'));
    }
    if($action==='play'){
        $row=resourceRow((int)($in['resource']??0),$uid);
        if(!$row||privateResourceType(json_decode($row['brief'],true)['type']))denyWorkspace();
        $data=json_decode($row['content'],true);
        $cards=$data['cards']??[];
        foreach($data['lessons']??[] as $unit)foreach($unit['vocabulary']??[] as $v)$cards[]=['front'=>$v['term'],'back'=>$v['definition']];
        foreach(['quiz','worksheet'] as $part)foreach($data[$part]['questions']??[] as $q){
            if($q['kind']==='poll')continue;
            $cards[]=['front'=>$q['prompt'],'back'=>$q['answer'],'choices'=>$q['choices']];
        }
        workspaceReply(['cards'=>$cards,'title'=>$data['title']]);
    }
    if($action==='game'){
        $title=workspaceText($in,'title',250);
        $content=['title'=>$title,'cards'=>$in['cards']??null];
        if(!wellFormed($content,'flashcards')||count($content['cards'])<2)denyWorkspace('invalid',422);
        $b=brief(['type'=>'flashcards','topic'=>$title,'grade'=>t('Mixed grades','Multigrado'),'subject'=>'General','language'=>$GLOBALS['lang']]);
        workspaceReply(['id'=>insertResource($uid,$b,$content)]);
    }
    schoolAction($user,$in);
}

// Search only a fixed catalog. Imported thumbnails come from its image host.
function catalogRead(string $url,int $max=1000000): string {
    $ch=curl_init($url);$body='';
    curl_setopt_array($ch,[CURLOPT_USERAGENT=>'Planea tu Clase/1.0 ('.BASE.')',
        CURLOPT_TIMEOUT=>12,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body,$max){
            if(strlen($body)+strlen($chunk)>$max)return 0;
            $body.=$chunk;return strlen($chunk);
        }]);
    if(!curl_exec($ch)||curl_getinfo($ch,CURLINFO_RESPONSE_CODE)!==200)denyWorkspace('catalog',502);
    return $body;
}
function mediaSearch(array $in): never {
    $q=workspaceText($in,'query',180);
    $kind=$in['kind']??'image';
    $results=[];
    if($kind==='youtube'){
        if(empty(CFG['STUDIO_YOUTUBE_KEY']))denyWorkspace('catalog',422);
        $url='https://www.googleapis.com/youtube/v3/search?'.http_build_query([
            'key'=>CFG['STUDIO_YOUTUBE_KEY'],'part'=>'snippet','type'=>'video','q'=>$q,'maxResults'=>8,'safeSearch'=>'strict',
            'relevanceLanguage'=>$GLOBALS['lang'],'videoDuration'=>in_array($in['length']??'',['short','medium','long'],true)?$in['length']:'any'
        ]);
        $response=json_decode(catalogRead($url),true);
        foreach($response['items']??[] as $item){
            $id=$item['id']['videoId']??'';
            if(preg_match('/^[A-Za-z0-9_-]{11}$/D',$id))$results[]=['title'=>html_entity_decode($item['snippet']['title']),'id'=>$id];
        }
    }else{
        $url='https://commons.wikimedia.org/w/api.php?'.http_build_query([
            'action'=>'query','format'=>'json','generator'=>'search','gsrnamespace'=>6,'gsrlimit'=>8,
            'gsrsearch'=>$q.' filetype:'.($kind==='gif'?'gif':'bitmap'),'prop'=>'imageinfo','iiprop'=>'url|mime|size','iiurlwidth'=>640
        ]);
        $response=json_decode(catalogRead($url),true);
        foreach($response['query']['pages']??[] as $page){
            $ii=$page['imageinfo'][0]??[];
            if(!in_array($ii['mime']??'',['image/gif','image/jpeg','image/png','image/webp'],true))continue;
            $src=$ii['thumburl']??$ii['url']??'';
            if(!str_starts_with($src,'https://upload.wikimedia.org/wikipedia/commons/'))continue;
            $results[]=['title'=>$page['title'],'source'=>'https://commons.wikimedia.org/?curid='.(int)$page['pageid'],'url'=>$src];
        }
    }
    workspaceReply(compact('results'));
}
