<?php
declare(strict_types=1);
require_once __DIR__.'/live-model.php';
require_once __DIR__.'/themes.php';

function liveError(string $error,int $status=422): never {
    if (db()->inTransaction()) db()->rollBack();
    http_response_code($status);
    exit(encode(compact('error')));
}
function liveSend(array $data): never {
    if (db()->inTransaction()) db()->commit();
    exit(encode($data));
}
// Caller holds the room lock. Discard individual submissions once aggregated.
function liveClose(array $r): array {
    $id=(int)$r['id'];
    $report=liveSummary($id,json_decode($r['deck'],true),(int)$r['position_no']);
    sql("UPDATE live_rooms SET report=?,deck='[]',code=NULL,revision=revision+1 WHERE id=?",[encode($report),$id]);
    sql('DELETE FROM live_players WHERE room=?',[$id]);
    return $report;
}
function liveSweep(): void {
    sql('DELETE FROM live_throttle WHERE expires<=NOW()');
    foreach (sql('SELECT id FROM live_rooms WHERE expires<=NOW() AND code IS NOT NULL LIMIT 10')->fetchAll() as $old) {
        db()->beginTransaction();
        $room=sql('SELECT * FROM live_rooms WHERE id=? AND code IS NOT NULL FOR UPDATE',[$old['id']])->fetch();
        if ($room) liveClose($room);
        db()->commit();
    }
}
function liveThrottle(string $key,int $limit): void {
    $bucket=hash_hmac('sha256',$key,gmdate('YmdHi').CFG['DB_PASSWORD']);
    sql('INSERT INTO live_throttle(bucket,expires) VALUES(?,NOW()+INTERVAL 2 MINUTE) ON DUPLICATE KEY UPDATE attempts=attempts+1',[$bucket]);
    if (sql('SELECT attempts FROM live_throttle WHERE bucket=?',[$bucket])->fetchColumn()>$limit) liveError('limit',429);
}
function liveStart(array $in,int $uid): never {
    $row=resourceRow((int)($in['resource']??0),$uid);
    if (!$row || privateResourceType(json_decode($row['brief'],true)['type']) || (int)$row['version']!==($in['version']??null)) liveError('reload',409);
    $source=liveDeck($row);
    $deck=[];
    if (!is_array($in['selected']??null) || !is_array($in['custom']??null) || count($in['custom'])>20) liveError('invalid');
    foreach ($in['selected'] as $i) {
        if (!is_int($i) || !isset($source[$i])) liveError('invalid');
        $deck[]=$source[$i];
        unset($source[$i]);
    }
    foreach ($in['custom'] as $q) {
        if (!is_array($q)) liveError('invalid');
        $deck[]=liveCustom($q);
    }
    if (!$deck) liveError('invalid');
    liveSweep();
    $palette=resourcePalette(json_decode($row['content'],true));
    db()->beginTransaction();
    for ($attempt=0;$attempt<5;$attempt++) {
        try {
            sql('INSERT INTO live_rooms(teacher,code,title,deck,palette,expires) VALUES(?,?,?,?,?,NOW()+INTERVAL 2 HOUR)',
                [$uid,random_int(1000000,9999999),$row['title'],encode($deck),encode($palette)]);
            $room=(int)db()->lastInsertId();
            sql("INSERT IGNORE INTO forge_checklist(user_id,task) VALUES(?,'teach')",[$uid]);
            liveSend(compact('room'));
        } catch (PDOException $ex) {
            if (($ex->errorInfo[1]??0)!==1062) throw $ex;
        }
    }
    liveError('limit',429);
}
function liveJoin(array $in,string $token): never {
    liveThrottle('network'.$_SERVER['REMOTE_ADDR'],150);
    liveThrottle('browser'.$token,8);
    $code=$in['code']??'';
    if (!is_string($code) || !preg_match('/^[1-9][0-9]{6}$/D',$code)) liveError('code');
    db()->beginTransaction();
    $room=(int)sql('SELECT id FROM live_rooms WHERE code=? AND expires>NOW() FOR UPDATE',[$code])->fetchColumn();
    if (!$room) liveError('code',404);
    $token=hash('sha256',$token.'-'.$room);
    $seat=(int)sql('SELECT seat FROM live_players WHERE room=? AND token=?',[$room,$token])->fetchColumn();
    if (!$seat) {
        $seat=1+(int)sql('SELECT COUNT(*) FROM live_players WHERE room=?',[$room])->fetchColumn();
        if ($seat>100) liveError('full');
        sql('INSERT INTO live_players(room,seat,token) VALUES(?,?,?)',[$room,$seat,$token]);
    }
    $_SESSION['live_seat'][$room]=$seat;
    liveSend(compact('room','seat'));
}
if ($route==='live-api') {
    header('Content-Type: application/json');
    if ($_SERVER['REQUEST_METHOD']!=='POST' || !csrfValid()) liveError('reload',403);
    $in=json_decode(file_get_contents('php://input',false,null,0,200000),true,12);
    if (!is_array($in)) liveError('invalid');
    $action=$in['action']??'';
    $teacher=($in['teacher']??false)===true;
    $id=(int)($in['room']??0);
    if ($teacher && !$user) liveError('reload',403);
    if ($action==='join') {
        $_SESSION['live_token']??=bin2hex(random_bytes(24));
        liveJoin($in,$_SESSION['live_token']);
    }
    if ($teacher && $action==='start') liveStart($in,(int)$user['id']);
    $seat=$_SESSION['live_seat'][$id]??0;
    if (!$teacher && !$seat) liveError('reload',403);
    $revision=$in['revision']??null;
    // Most student polls only need the revision, even for long lesson series.
    if (!$teacher && $action==='state' && is_int($revision)) {
        $same=sql('SELECT 1 FROM live_rooms WHERE id=? AND revision=? AND code IS NOT NULL AND expires>NOW()',[$id,$revision])->fetchColumn();
        if ($same) liveSend(['same'=>true]);
    }
    db()->beginTransaction();
    $r=sql('SELECT *,expires<=NOW() AS expired FROM live_rooms WHERE id=? FOR UPDATE',[$id])->fetch();
    if (!$r || ($teacher && (int)$r['teacher']!==(int)$user['id'])) liveError('closed',403);
    $out=['title'=>$r['title']];
    if ($teacher && $action==='end' && !$r['expired'] && $r['report']===null && $revision!==(int)$r['revision']) liveError('changed',409);
    if ($r['report']!==null || $r['expired'] || ($teacher && $action==='end')) {
        $report=$r['report']!==null?json_decode($r['report'],true):liveClose($r);
        liveSend($out+['ended'=>true,'report'=>$teacher?$report:null]);
    }
    $deck=json_decode($r['deck'],true);
    $pos=(int)$r['position_no'];
    $card=$deck[$pos]??null;
    $rev=(int)$r['revision'];
    $shown=(bool)$r['revealed'];
    if ($action!=='state') {
        if ($revision!==$rev) liveError('changed',409);
        if ($teacher && $action==='next' && isset($deck[$pos+1])) {
            sql('UPDATE live_rooms SET position_no=position_no+1,revision=revision+1,revealed=0 WHERE id=?',[$id]);
        } elseif ($teacher && $action==='reveal' && $card && !$shown) {
            sql('UPDATE live_rooms SET revealed=1,revision=revision+1 WHERE id=?',[$id]);
        } elseif (!$teacher && $action==='answer' && $card && !$shown) {
            [$response,$score]=liveGrade($card,$in);
            sql('INSERT IGNORE INTO live_answers(room,seat,step_no,response,correct) VALUES(?,?,?,?,?)',[$id,$seat,$pos,$response,$score]);
        } else liveError('changed',409);
        liveSend(['ok'=>true]);
    }
    $out+=['pos'=>$pos,'total'=>count($deck),'revision'=>$rev,'shown'=>$shown,'palette'=>json_decode($r['palette'],true)];
    if ($card && $shown && $card['key']!=='') {
        $out['solution']=liveLabel($card,$card['key']);
        if(!empty($card['explanation'])) $out['solution'].=' — '.$card['explanation'];
    }
    unset($card['key'],$card['explanation']);
    $out['card']=$card;
    if ($teacher) {
        $out['code']=$r['code'];
        $out['participants']=(int)sql('SELECT COUNT(*) FROM live_players WHERE room=?',[$id])->fetchColumn();
    } else {
        $mine=sql('SELECT correct FROM live_answers WHERE room=? AND seat=? AND step_no=?',[$id,$seat,$pos])->fetch();
        $out['submitted']=(bool)$mine;
        if ($shown && $mine && $mine['correct']!==null) $out['correct']=(bool)$mine['correct'];
    }
    if ($teacher || ($shown && ($card['kind']??'')==='poll')) {
        $counts=$texts=[];
        $count=0;
        foreach (sql('SELECT response FROM live_answers WHERE room=? AND step_no=?',[$id,$pos]) as $a) {
            $count++;
            $label=liveLabel($card,$a['response']);
            if ($card['kind']==='tf') $texts[]=explode("\n",$a['response'],2)[1];
            if ($card['kind']==='cloud') $label=mb_strtolower($label);
            $counts[$label]=($counts[$label]??0)+1;
        }
        arsort($counts);
        $out+=compact('count','counts','texts');
    }
    if ($shown) {
        $out['leaders']=sql('SELECT p.seat,COALESCE(SUM(a.correct),0) AS points FROM live_players p LEFT JOIN live_answers a ON a.room=p.room AND a.seat=p.seat WHERE p.room=? GROUP BY p.seat ORDER BY points DESC,p.seat LIMIT 10',[$id])->fetchAll(PDO::FETCH_NUM);
    }
    liveSend($out);
}

$teacher=$route==='teach';
if ($teacher && !$user) go('signin');
if (!$teacher && random_int(1,10)===1) liveSweep();
if (in_array($_GET['lang']??null,['en','es'],true)) $lang=$_SESSION['lang']=$_GET['lang'];
$room=(int)($_GET['room']??0);
$code=preg_match('/^[0-9]{7}$/D',(string)($_GET['code']??''))?$_GET['code']:'';
$setup=null;
if ($teacher) {
    liveSweep();
    if ($room) {
        if (!sql('SELECT id FROM live_rooms WHERE id=? AND teacher=?',[$room,$user['id']])->fetchColumn()) {
            http_response_code(404); exit(t('Class not found.','Clase no encontrada.'));
        }
    } elseif (isset($_GET['resource'])) {
        $row=resourceRow((int)$_GET['resource'],(int)$user['id']);
        if (!$row || privateResourceType(json_decode($row['brief'],true)['type'])) go('library');
        $setup=['resource'=>(int)$row['id'],'title'=>$row['title'],'version'=>(int)$row['version'],
            'cards'=>array_map(fn($q)=>[$q['kind'],$q['prompt']],liveDeck($row))];
    }
}
?>
<!doctype html>
<html lang="<?=$lang?>" data-themes="<?=e(encode(enabledThemes()))?>" data-preference="<?=e(encode(themePreference($user)))?>" data-signed="<?=$user?1:0?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="csrf" content="<?=$_SESSION['csrf']?>">
<title><?=t('Live class','Clase en vivo')?> · <?=e(CFG['APP_NAME'])?></title>
<link rel="stylesheet" href="<?=e(url('assets/style.css'))?>">
<link rel="stylesheet" href="<?=e(url('assets/growth.css'))?>">
<link rel="stylesheet" href="<?=e(url('assets/live.css'))?>">
<?php if ($teacher): ?><script defer src="<?=e(url('assets/qr.js'))?>"></script><?php endif ?>
<link rel="stylesheet" href="<?=e(url('assets/phase5.css?v=2'))?>">
<link rel="stylesheet" href="<?=e(url('assets/themes.css?v=5'))?>">
<link rel="stylesheet" id="modern-theme-css" href="<?=e(url('assets/themes-modern.css?v=1'))?>">
<script src="<?=e(url('assets/theme-init.js?v=5'))?>"></script>
<?php if($teacher): ?><script defer src="<?=e(url('assets/music.js?v=5'))?>"></script><?php endif ?>
<script defer src="<?=e(url('assets/live.js?v=5'))?>"></script>
</head>
<body id="live" data-root="<?=e(url())?>" data-teacher="<?=$teacher?1:0?>" data-room="<?=$teacher?$room:0?>" data-code="<?=e($code)?>" data-setup="<?=e(encode($setup))?>">
<div class="livebar"><strong><?=e(CFG['APP_NAME'])?> · <?=t('Live class','Clase en vivo')?></strong>
<?php if ($teacher): ?><a href="<?=e(url('library'))?>"><?=t('Library','Biblioteca')?></a>
<?php else: ?><a href="?code=<?=e($code)?>&amp;lang=<?=$lang==='en'?'es':'en'?>"><?=$lang==='en'?'Español':'English'?></a><?php endif ?></div>
<main><div role="alert" id="live-error"></div><div id="stage">
<?php if ($teacher && !$room && !$setup): ?>
<h1><?=t('Live classes and reports','Clases en vivo e informes')?></h1>
<p><?=t('Choose Teach live on a saved resource to start a class.','Elige Clase en vivo en un recurso guardado para iniciar una clase.')?></p>
<?php foreach(sql('SELECT id,title,started,report IS NOT NULL AS finished FROM live_rooms WHERE teacher=? ORDER BY started DESC',[$user['id']]) as $item): ?>
<a class="panel live-row" href="?room=<?=$item['id']?>"><strong><?=e($item['title'])?></strong><span><?=e($item['started'])?> UTC · <?=$item['finished']?t('Report','Informe'):t('Resume','Continuar')?></span></a>
<?php endforeach; endif ?>
</div></main></body></html>
