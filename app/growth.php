<?php
declare(strict_types=1);
function growthSettings(): array {
    return sql('SELECT * FROM forge_growth_settings WHERE id=1')->fetch();
}
function guestOwner(): string {
    return $_SESSION['guest_owner'] ??= bin2hex(random_bytes(32));
}
function guestFingerprint(): string {
    return hash('sha256',($_COOKIE['forge_device']??'')."|".($_SERVER['HTTP_USER_AGENT']??''));
}
function guestIP(): string { return hash('sha256',$_SERVER['REMOTE_ADDR']??''); }
function guestRemaining(): int {
    $count=sql("SELECT COUNT(*) FROM forge_guests WHERE (ip_hash=? OR fingerprint=?) AND status IN ('pending','done') AND created_at>=NOW()-INTERVAL 7 DAY",[guestIP(),guestFingerprint()])->fetchColumn();
    return max(0,5-(int)$count);
}
function guestRow(int $id): array|false {
    return sql("SELECT id,brief,content FROM forge_guests WHERE id=? AND owner=? AND status='done' AND claimed IS NULL AND created_at>NOW()-INTERVAL 7 DAY",[$id,guestOwner()])->fetch();
}
// Opaque URL identifiers are derived with the private session owner as key.
function guestToken(int $id): string {
    return hash_hmac('sha256', 'guest-resource:'.$id, guestOwner());
}
function guestRowByToken(string $token): array|false {
    if (!isset($_SESSION['guest_owner'])) return false;
    foreach (sql("SELECT id FROM forge_guests WHERE owner=? AND status='done' AND claimed IS NULL AND created_at>NOW()-INTERVAL 7 DAY", [guestOwner()]) as $row) {
        if (hash_equals(guestToken((int)$row['id']), $token)) return guestRow((int)$row['id']);
    }
    return false;
}
function claimGuest(int $uid): ?int {
    $owner=$_SESSION['guest_owner']??null;
    if (!$owner) return null;
    db()->beginTransaction();
    try {
        $rows=sql("SELECT * FROM forge_guests WHERE owner=? AND status='done' AND claimed IS NULL AND created_at>NOW()-INTERVAL 7 DAY FOR UPDATE",[$owner])->fetchAll();
        $last=null;
        foreach ($rows as $row) {
            $last=insertResource($uid,json_decode($row['brief'],true),json_decode($row['content'],true));
            sql('UPDATE forge_guests SET claimed=?,brief=NULL,content=NULL WHERE id=?',[$uid,$row['id']]);
        }
        db()->commit();
        if ($last && function_exists('planEvent')) planEvent('saved');
        return $last;
    } catch(Throwable $e) { db()->rollBack(); throw $e; }
}
function guestChallenge(): bool {
    return (int)sql('SELECT COUNT(*) FROM forge_guests WHERE ip_hash=? AND created_at>NOW()-INTERVAL 10 MINUTE',[guestIP()])->fetchColumn()>=2;
}
function guestCreate(array $in): array {
    if (($in['action']??'')!=='create') throw new RequestFailure('session');
    $b=brief($in); if(privateResourceType($b['type'])) throw new RequestFailure('session'); $b['grade']=localGrade($b);
    $owner=guestOwner();
    sql("UPDATE forge_guests SET brief=NULL,content=NULL WHERE created_at<NOW()-INTERVAL 7 DAY AND brief IS NOT NULL");
    sql('DELETE FROM forge_cache WHERE created_at<NOW()-INTERVAL 30 DAY LIMIT 100');
    $snapshot=aiSettings(); $values=$snapshot['values'];
    $settings=resolveAI($values,'create',$b['type']);
    $share=($b['source']??'')==='' && $values['GLOBAL_CACHE']==='1';
    $hash=hash('sha256',encode([materialPromptVersion($b),CFG['OPENAI_BASE_URL'],$snapshot['revision'],$settings,(int)$values['CACHE_TTL_HOURS'],$b]));
    $messages=prompt($b,'create',null,[],$b['type']);
    // Reserve against the largest possible output and conservative byte-based input bound.
    $choices=choiceCount($b['grade']);
    $providerMessages=$b['type']==='quiz'?typedQuizPrompt($b):$messages;
    $providerSchema=$b['type']==='quiz'?typedQuizSchema($b,$choices):creationSchema($b['type'],$choices,$b);
    $inputBound=strlen(encode($providerMessages))+strlen(encode($providerSchema))+4096;
    $reserve=estimatedUSD($settings['model'],$inputBound*GENERATION_ATTEMPTS,$settings['max_completion_tokens']*GENERATION_ATTEMPTS,0,0);
    db()->beginTransaction();
    $policy=sql('SELECT * FROM forge_growth_settings WHERE id=1 FOR UPDATE')->fetch();
    if (!guestRemaining()) throw new RequestFailure('limit');
    if (sql("SELECT COUNT(*) FROM forge_guests WHERE (ip_hash=? OR fingerprint=?) AND created_at>NOW()-INTERVAL 30 SECOND",[guestIP(),guestFingerprint()])->fetchColumn()) throw new RequestFailure('rate');
    if (guestChallenge() && (!isset($_SESSION['guest_challenge']) || (string)($in['challenge']??'')!==(string)$_SESSION['guest_challenge'])) throw new RequestFailure('captcha');
    unset($_SESSION['guest_challenge'],$_SESSION['guest_question']);
    $raw=$share?sql('SELECT content FROM forge_cache WHERE hash=? AND created_at>=NOW()-INTERVAL ? HOUR',[$hash,(int)$values['CACHE_TTL_HOURS']])->fetchColumn():false;
    $spent=(float)sql("SELECT COALESCE(SUM(COALESCE(cost,reserved)),0) FROM forge_guests WHERE created_at>=UTC_DATE()")->fetchColumn();
    if (!$raw && ($reserve===null || (float)$policy['daily_guest_usd']<=0 || $spent+$reserve>(float)$policy['daily_guest_usd'])) throw new RequestFailure('budget');
    sql("INSERT INTO forge_guests(owner,ip_hash,fingerprint,status,reserved,model) VALUES(?,?,?,'pending',?,?)",[$owner,guestIP(),guestFingerprint(),$raw?0:$reserve,$settings['model']]);
    $id=(int)db()->lastInsertId(); db()->commit();
    try {
        $cacheData=null;
        if ($raw) { $data=json_decode($raw,true); }
        else {
            $passed=false;
            $input=$output=0;
            $knownUsage=true;
            $data=generateValidatedMaterial($messages,$b['type'],null,$passed,$settings,[],$choices,$b,false,
                function(array $usage,int $attempt,array $issues) use($id,&$input,&$output,&$knownUsage,$settings): void {
                    $knownUsage=$knownUsage&&isset($usage['prompt_tokens'],$usage['completion_tokens']);
                    $input+=(int)($usage['prompt_tokens']??0);$output+=(int)($usage['completion_tokens']??0);
                    sql('UPDATE forge_guests SET input_tokens=?,output_tokens=? WHERE id=?',[$input,$output,$id]);
                    error_log('Planea tu Clase guest generation '.encode(['job'=>$id,'attempt'=>$attempt,'model'=>$settings['model'],'issues'=>$issues]));
                });
            $cost=$knownUsage?estimatedUSD($settings['model'],$input,$output,0,0):null;
            sql('UPDATE forge_guests SET cost=? WHERE id=?',[$cost,$id]);
            if($passed&&$share)$cacheData=$data;
        }
        $data=projectMaterial(shuffleChoices($data,$b['type']),$b['type'],$b);
        if(!wellFormed($data,$b['type'])) throw new RequestFailure('format');
        GenerationStream::send('saving');
        sql("UPDATE forge_guests SET status='done',brief=?,content=? WHERE id=?",[encode($b),encode($data),$id]);
        if($cacheData!==null) sql('REPLACE INTO forge_cache(hash,content) VALUES(?,?)',[$hash,encode($cacheData)]);
        return ['id'=>guestToken($id),'guest'=>true,'cached'=>(bool)$raw];
    } catch(Throwable $e) {
        sql("UPDATE forge_guests SET status='failed' WHERE id=?",[$id]); throw $e;
    }
}
function shareRow(string $token): array|false {
    return sql('SELECT r.*,s.token,s.listed,s.keys_visible FROM forge_shares s JOIN resources r ON r.id=s.resource_id WHERE s.token=?',[$token])->fetch();
}
