<?php
require_once __DIR__.'/themes.php';
require_once __DIR__.'/phase5.php';
require_once __DIR__.'/examples.php';
$publicView=false; $publicBase=''; $keysAllowed=false;
if (in_array($route,['admin/growth','admin/themes'],true) && (!$user || $user['role']!=='master_admin')) { http_response_code(403); exit; }
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if ($route==='preferences') {
        if (!$user) { http_response_code(403); exit; }
        $theme=(string)($_POST['theme']??'');
        if (!isset(APP_THEMES[$theme])) { http_response_code(400); exit; }
        $mode=APP_THEMES[$theme]['dark']?'dark':'light';
        sql('REPLACE INTO forge_preferences VALUES(?,?,?)',[$user['id'],$theme,$mode]); exit;
    }
    if ($route==='admin/growth') {
        if (($_POST['intent'] ?? '') === 'purchases') {
            if (!csrfValid() || !in_array($_POST['purchases_enabled'] ?? '0', ['0','1'], true)) {
                http_response_code(403);
                exit;
            }
            savePurchasesEnabled(($_POST['purchases_enabled'] ?? '0') === '1');
            go('admin/growth?purchase_saved=1');
        }
        $daily=filter_var($_POST['daily']??null,FILTER_VALIDATE_FLOAT);
        if ($daily===false || $daily<0 || $daily>100) { http_response_code(422); exit(t('Invalid settings','Ajustes inválidos')); }
        if(isset($_POST['showcase_layout'])) {
            $layout=$_POST['showcase_layout'];
            if(!in_array($layout,['carousel','grid'],true)) {
                http_response_code(422);
                exit(t('Invalid layout','Diseño no válido'));
            }
            sql('UPDATE forge_growth_settings SET daily_guest_usd=?,showcase_layout=? WHERE id=1',[$daily,$layout]);
        } else {
            sql('UPDATE forge_growth_settings SET daily_guest_usd=? WHERE id=1',[$daily]);
        }
        go('admin/growth');
    }
    if($route==='admin/themes') {
        try {
            if (($_POST['intent']??'')==='appearance') {
                saveSiteAppearance(is_array($_POST['appearance']??null)?$_POST['appearance']:[]);
                go('admin/themes?tab=appearance&saved=1');
            }
            $id=(string)($_POST['theme']??'');
            if(!isset(APP_THEMES[$id])) throw new InvalidArgumentException(t('Unknown theme.','Tema desconocido.'));
            if(($_POST['intent']??'')==='default') {
                sql("UPDATE forge_growth_settings SET default_theme=?,enabled_themes='' WHERE id=1",[$id]);
            } else {
                $revision=filter_var($_POST['revision']??null,FILTER_VALIDATE_INT);
                if($revision===false||$revision===null||$revision<0||!is_array($_POST['colors']??null)) throw new InvalidArgumentException(t('Invalid palette submission.','Paleta no válida.'));
                $gradient=$_POST['gradients']??null;
                if(!in_array($gradient,['0','1'],true)) throw new InvalidArgumentException(t('Invalid background setting.','Fondo no válido.'));
                $pattern=$_POST['background_shapes']??null;
                if(!is_string($pattern)) throw new InvalidArgumentException(t('Choose a valid background pattern.','Elige un patrón de fondo válido.'));
                saveThemePalette($id,$_POST['colors'],$revision,(int)$user['id'],$gradient==='1',$pattern,$_POST['wash_colors']??[],$_POST['pattern_opacity']??100);
            }
            go('admin/themes?theme='.rawurlencode($id).'&saved=1');
        } catch(InvalidArgumentException $exception) {
            http_response_code(422);$error=$exception->getMessage();
        }
    }
    if (preg_match('~^share/(\d+)$~',$route,$m) && $user) {
        $row=resourceRow((int)$m[1],$user['id']);
        if (!$row || privateResourceType(json_decode($row['brief'],true)['type'])) { http_response_code(404); exit; }
        if (isset($_POST['revoke'])) sql('DELETE FROM forge_shares WHERE resource_id=?',[$row['id']]);
        else {
            if (trim(json_decode($row['brief'],true)['source']??'')!=='' && isset($_POST['listed'])) { http_response_code(422); exit(t('Source-based resources cannot be listed publicly.','Los recursos con fuentes privadas no se pueden publicar.')); }
            sql('INSERT INTO forge_shares(token,resource_id,listed,keys_visible) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE listed=VALUES(listed),keys_visible=VALUES(keys_visible)',[bin2hex(random_bytes(24)),$row['id'],isset($_POST['listed'])?1:0,isset($_POST['keys'])?1:0]);
        }
        go('edit/'.$row['id']);
    }
    if ($route==='checklist/teach' && $user) {
        sql("INSERT IGNORE INTO forge_checklist VALUES(?,'teach')",[$user['id']]); exit;
    }
}
if (preg_match('~^guest/([a-f0-9]{64})$~D',$route,$m)) {
    $resource=guestRowByToken($m[1]); $publicBase=$route; $keysAllowed=true;
} elseif (str_starts_with($route,'guest/')) {
    http_response_code(404); exit(t('Resource unavailable','Recurso no disponible'));
} elseif (preg_match('~^shared/([a-f0-9]{48})$~D',$route,$m)) {
    $resource=shareRow($m[1]); $publicBase=$route; $keysAllowed=(bool)($resource['keys_visible']??false);
} elseif (preg_match('~^example/(en|es)/([a-z-]+)$~D',$route,$m)) {
    $resource=exampleRow($m[1],$m[2]); $publicBase=$route; $keysAllowed=true;
    // Direct links can supply the initial UI language without overriding a teacher's choice.
    $lang=$_SESSION['lang']??$m[1];
}
if ($publicBase!=='') {
    if (!$resource || privateResourceType(json_decode($resource['brief'],true)['type'])) { http_response_code(404); exit(t('Resource unavailable','Recurso no disponible')); }
    $publicView=true; $data=json_decode($resource['content'],true); $brief=json_decode($resource['brief'],true);
    if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['remix'])) {
        if (!$user) { $_SESSION['remix']=$publicBase; go('register'); }
        if (!$keysAllowed) { http_response_code(403); exit(t('The owner has disabled answer keys and copying.','El propietario ha desactivado las respuestas y las copias.')); }
        $brief['source']='';
        $copyId=insertResource($user['id'],$brief,$data);
        planEvent('saved');
        go('edit/'.$copyId);
    }
    if (isset($_GET['format'])) {
        if (!$keysAllowed) { $_GET['keys']='0'; $_GET['notes']='0'; }
        $returnRoute=$publicBase; require __DIR__.'/export.php'; exit;
    }
}
if ($user && isset($_SESSION['remix']) && !$publicView) { $pending=$_SESSION['remix']; unset($_SESSION['remix']); go($pending); }
if (in_array($route,['gallery/en','gallery/es'],true)) {
    $lang=$_SESSION['lang']=substr($route,-2);
}
