<?php
declare(strict_types=1);

// Separate, on-demand consent. None of these grants can sign a teacher in.
const CLOUD_SCOPES=[
    'drive'=>'https://www.googleapis.com/auth/drive.file',
    'youtube'=>'https://www.googleapis.com/auth/youtube.force-ssl'
];
final class CloudFailure extends RuntimeException {}
function cloudReply(array $body,int $status=200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    exit(encode($body));
}
function cloudRequire(array|false $user): void {
    if (!$user || $_SERVER['REQUEST_METHOD']!=='POST' || !csrfValid()) cloudReply(['error'=>'session'],403);
}
function cloudGoogleEnabled(string $mode): bool {
    return isset(CLOUD_SCOPES[$mode]) && googleEnabled() && (CFG['GOOGLE_'.strtoupper($mode).'_ENABLED']??true);
}
function cloudGrant(string $mode): string {
    $grant=$_SESSION['cloud_grants'][$mode]??[];
    if (!cloudGoogleEnabled($mode) || ($grant['expires']??0)<=time() || ($grant['uid']??null)!==($_SESSION['uid']??null)) {
        unset($_SESSION['cloud_grants'][$mode]);
        return '';
    }
    return $grant['token'];
}
function cloudConsent(string $mode): array {
    if (!cloudGoogleEnabled($mode)) throw new CloudFailure('setup');
    if (cloudGrant($mode)!=='') return ['ready'=>true];
    $state='ck-'.bin2hex(random_bytes(32));
    $verifier=bin2hex(random_bytes(32));
    $_SESSION['cloud_pending'][$mode]=['state'=>$state,'verifier'=>$verifier,'uid'=>$_SESSION['uid'],'expires'=>time()+600];
    $params=['client_id'=>CFG['GOOGLE_CLIENT_ID'],'redirect_uri'=>url('auth/google/callback'),
        'response_type'=>'code','access_type'=>'online','scope'=>CLOUD_SCOPES[$mode],'state'=>$state,
        'prompt'=>'select_account','code_challenge_method'=>'S256',
        'code_challenge'=>rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'=')];
    return ['authorize'=>'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query($params)];
}
function cloudCallback(): never {
    header('Referrer-Policy: no-referrer');
    $ok=false;
    foreach ($_SESSION['cloud_pending']??[] as $mode=>$flow) {
        if (!hash_equals($flow['state'],$_GET['state'])) continue;
        unset($_SESSION['cloud_pending'][$mode]);
        if (!cloudGoogleEnabled($mode) || $flow['uid']!==($_SESSION['uid']??null) || $flow['expires']<time() ||
            empty($_GET['code']) || !is_string($_GET['code'])) break;
        try {
            $grant=googleRequest('https://oauth2.googleapis.com/token',[CURLOPT_POSTFIELDS=>http_build_query([
                'client_id'=>CFG['GOOGLE_CLIENT_ID'],'client_secret'=>CFG['GOOGLE_CLIENT_SECRET'],
                'redirect_uri'=>url('auth/google/callback'),'code'=>$_GET['code'],
                'grant_type'=>'authorization_code','code_verifier'=>$flow['verifier']])]);
            if (!empty($grant['access_token']) && in_array(CLOUD_SCOPES[$mode],explode(' ',$grant['scope']??''),true)) {
                $_SESSION['cloud_grants'][$mode]=['token'=>$grant['access_token'],'uid'=>$flow['uid'],
                    'expires'=>time()+min(600,(int)($grant['expires_in']??3600)-30)];
                $ok=true;
            }
        } catch (Throwable) { /* Never log token responses. */ }
        break;
    }
    session_write_close();
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Planea tu Clase</title><p>'.
        e($ok?t('Connected. Return to Planea tu Clase.','Conexión lista. Vuelve a Planea tu Clase.'):
        t('Authorization failed. Close this window and retry.','No se autorizó el acceso. Cierra esta ventana y vuelve a intentarlo.')).'</p>';
    if ($ok) echo '<script src="'.e(url('assets/connected.js')).'"></script>';
    exit;
}

// Endpoints are constructed locally. Never follow a redirect carrying a credential.
function cloudHttp(string $url,array $headers,string $method='GET',string $body=''): array {
    $ch=curl_init($url);
    $bytes=$location='';
    curl_setopt_array($ch,[CURLOPT_CONNECTTIMEOUT=>6,CURLOPT_TIMEOUT=>35,CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_HTTPHEADER=>$headers,CURLOPT_CUSTOMREQUEST=>$method,
        CURLOPT_HEADERFUNCTION=>static function($ch,$line)use(&$location){
            if (stripos($line,'Location:')===0) $location=trim(substr($line,9));
            return strlen($line);
        },CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$bytes){
            if (strlen($bytes)+strlen($chunk)>3000000) return 0;
            $bytes.=$chunk;return strlen($chunk);
        }]);
    if ($method!=='GET') curl_setopt($ch,CURLOPT_POSTFIELDS,$body);
    if (!curl_exec($ch)) throw new CloudFailure('connection');
    $status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
    if ($status===429) throw new CloudFailure('rate');
    if ($status===401 && str_starts_with($headers[0],'Authorization: Bearer ')) throw new CloudFailure('consent');
    if (!in_array($status,[200,201,202],true)) {
        $reason=json_decode($bytes,true)['error']['errors'][0]['reason']??'';
        if (in_array($reason,['accessNotConfigured','serviceDisabled'],true)) throw new CloudFailure('setup');
        if (in_array($reason,['quotaExceeded','dailyLimitExceeded','rateLimitExceeded'],true)) throw new CloudFailure('rate');
        throw new CloudFailure(match(true){
            str_contains($url,'/youtube/')=>'captions',
            str_starts_with($url,'https://api.supadata.ai/')=>'provider',
            default=>'drive'
        });
    }
    return [$bytes,$location];
}

function driveImport(string $token,string $path,string $mime,string $title,bool $slides): string {
    $size=filesize($path);
    if (!$size || $size>32000000) throw new CloudFailure('size');
    $target='application/vnd.google-apps.'.($slides?'presentation':'document');
    $auth='Authorization: Bearer '.$token;
    [, $upload]=cloudHttp('https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable&fields=id,mimeType',
        [$auth,'Content-Type: application/json; charset=UTF-8','X-Upload-Content-Type: '.$mime,'X-Upload-Content-Length: '.$size],
        'POST',encode(['name'=>$title,'mimeType'=>$target]));
    if (!preg_match('~^https://www[.]googleapis[.]com/upload/drive/v3/files[?]~D',$upload)) throw new CloudFailure('drive');
    [$json]=cloudHttp($upload,[$auth,'Content-Type: '.$mime,'Content-Length: '.$size,'Expect:'],'PUT',file_get_contents($path));
    $file=json_decode($json,true);
    if (($file['mimeType']??'')!==$target || !preg_match('/^[a-zA-Z0-9_-]+$/D',$file['id']??'')) throw new CloudFailure('drive');
    return 'https://docs.google.com/'.($slides?'presentation':'document').'/d/'.$file['id'].'/edit';
}

function captionText(string $text): array {
    $text=preg_replace('/^\xEF\xBB\xBF/','',$text);
    $text=str_replace(["\r\n","\r"],"\n",$text);
    $text=preg_replace('/^(?:WEBVTT[^\n]*|(?:NOTE|STYLE|REGION)\b[^\n]*(?:\n[^\n]+)*|\d+[ \t]*\n(?=\d{1,2}:)|(?:\d+:)?\d+:\d+[.,]\d+\s*-->[^\n]*)/m','',$text);
    $text=trim(preg_replace('/\s+/u',' ',html_entity_decode(strip_tags($text),ENT_QUOTES|ENT_HTML5,'UTF-8')));
    if ($text==='') throw new CloudFailure('captions');
    return ['text'=>mb_substr($text,0,10000),'truncated'=>mb_strlen($text)>10000];
}
function googleCaptions(string $token,string $video,string $lang): array {
    $headers=['Authorization: Bearer '.$token];
    $base='https://www.googleapis.com/youtube/v3/captions';
    [$json]=cloudHttp($base.'?part=snippet&videoId='.$video,$headers);
    $best=null;$score=-1;
    foreach (json_decode($json,true)['items']??[] as $track) {
        $meta=$track['snippet'];
        if (($meta['isDraft']??false) || ($meta['status']??'')!=='serving') continue;
        $rank=(strtolower(substr($meta['language'],0,2))===$lang?2:0)+($meta['trackKind']==='ASR'?0:1);
        if ($rank>$score) { $best=$track;$score=$rank; }
    }
    if (!$best) throw new CloudFailure('captions');
    [$srt]=cloudHttp($base.'/'.rawurlencode($best['id']).'?tfmt=srt',$headers);
    return captionText($srt)+['language'=>$best['snippet']['language']];
}

function transcriptEnabled(): bool {
    return trim(CFG['SUPADATA_API_KEY']??'')!=='';
}
function reserveTranscript(int $uid): void {
    // Row zero serializes site-wide reservations before sending a billable request.
    try {
        db()->beginTransaction();
        foreach ([0=>(int)(CFG['TRANSCRIPTS_DAILY_SITE']??30),$uid=>(int)(CFG['TRANSCRIPTS_DAILY_USER']??5)] as $account=>$limit) {
            sql('INSERT IGNORE INTO forge_transcript_usage(usage_day,account_id) VALUES(UTC_DATE(),?)',[$account]);
            if (!sql('UPDATE forge_transcript_usage SET requests=requests+1 WHERE usage_day=UTC_DATE() AND account_id=? AND requests<?',[$account,$limit])->rowCount())
                throw new CloudFailure('rate');
        }
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e instanceof CloudFailure?$e:new CloudFailure('setup');
    }
}
function publicTranscript(int $uid,string $video,string $language,string $action): array {
    if (!transcriptEnabled()) throw new CloudFailure('setup');
    $base='https://api.supadata.ai/v1/transcript';
    $headers=['x-api-key: '.CFG['SUPADATA_API_KEY']];
    $job=$_SESSION['transcript_job']??null;
    if ($action==='poll') {
        if (!$job || $job['video']!==$video || $job['uid']!==$uid || $job['until']<time()) throw new CloudFailure('expired');
        if ($job['next']>time()) return ['pending'=>true];
        $_SESSION['transcript_job']['next']=time()+3;
        [$body]=cloudHttp($base.'/'.rawurlencode($job['id']),$headers);
        $result=json_decode($body,true);
        if (in_array($result['status']??'',['queued','processing','pending','active'],true)) return ['pending'=>true];
        unset($_SESSION['transcript_job']);
    } else {
        $auto=$action==='transcribe';
        if ($auto && (CFG['SUPADATA_ALLOW_TRANSCRIPTION']??false)!==true) throw new CloudFailure('setup');
        if ($job && $job['video']===$video && $job['uid']===$uid && $job['until']>time()) return ['pending'=>true];
        reserveTranscript($uid);
        $query=http_build_query(['url'=>'https://www.youtube.com/watch?v='.$video,'text'=>'true',
            'lang'=>$language,'mode'=>$auto?'auto':'native']);
        [$body]=cloudHttp($base.'?'.$query,$headers);
        $result=json_decode($body,true);
        if (preg_match('/^[A-Za-z0-9_-]{1,160}$/D',$result['jobId']??'')) {
            $_SESSION['transcript_job']=['id'=>$result['jobId'],'uid'=>$uid,'video'=>$video,'until'=>time()+1800,'next'=>time()+3];
            return ['pending'=>true];
        }
    }
    if (!is_string($result['content']??null)) throw new CloudFailure('captions');
    return captionText($result['content'])+['language'=>$result['lang']??''];
}
function cloudEndpoint(array|false $user): never {
    cloudRequire($user);
    $mode=$_POST['mode']??'';
    $action=$_POST['action']??'';
    try {
        if (in_array($mode,['youtube','drive'],true)) {
            if ($action==='authorize') cloudReply(cloudConsent($mode));
            if ($action==='status') cloudReply(['ready'=>cloudGrant($mode)!=='','pending'=>($_SESSION['cloud_pending'][$mode]['expires']??0)>time()]);
        }
        $video=$_POST['video']??'';
        if (!is_string($video) || !preg_match('/^[a-zA-Z0-9_-]{11}$/D',$video)) throw new CloudFailure('video');
        $lang=($_POST['language']??'')==='es'?'es':'en';
        if ($mode==='youtube' && $action==='import') {
            $token=cloudGrant('youtube');
            if (!$token) throw new CloudFailure('consent');
            unset($_SESSION['cloud_grants']['youtube']);
            session_write_close();
            cloudReply(googleCaptions($token,$video,$lang));
        }
        if ($mode==='public' && in_array($action,['import','poll','transcribe'],true))
            cloudReply(publicTranscript((int)$user['id'],$video,$lang,$action));
        throw new CloudFailure('setup');
    } catch (CloudFailure $e) { cloudReply(['error'=>$e->getMessage()],422); }
}
