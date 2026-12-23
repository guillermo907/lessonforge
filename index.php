<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
$route=trim(substr((string)parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH),strlen($path)),'/');
$route=match($route){'pricing','plans'=>'upgrade','refunds','refund-policy'=>'refund','terms-of-service'=>'terms','privacy-policy'=>'privacy',default=>$route};
define('API_REQUEST',in_array($route,['api','live-api','source-import','cloud','workspace-api'],true));
$user=isset($_SESSION['uid'])?account($_SESSION['uid']):false;
if ($route==='workspace-api' || preg_match('~^studio-media/([a-f0-9]{48})$~D',$route,$match)) {
    require __DIR__.'/app/workspace.php';
    if($route==='workspace-api') workspaceEndpoint($user);
    if(!$user){http_response_code(404);exit;}
    mediaPlayback((int)$user['id'],$match[1]);
}
require __DIR__.'/app/google.php';
require_once __DIR__.'/app/cloud.php';
if ($route==='cloud') cloudEndpoint($user);
if ($route==='auth/google/callback' && is_string($_GET['state']??null) && str_starts_with($_GET['state'],'ck-')) cloudCallback();
if (in_array($route,['auth/google','auth/google/callback'],true)) googleAuth($user);
if (in_array($route,['join','teach','live-api'],true)) {
    require __DIR__.'/app/live.php';
    exit;
}
if ($route==='source-import') { require __DIR__.'/app/source.php'; exit; }
if (API_REQUEST) require __DIR__.'/app/api.php';
$error='';
if ($route==='admin/ai') {
    if (!$user || $user['role']!=='master_admin') {
        http_response_code(403);
        exit(t('Master administrator access required.', 'Se requiere acceso de administrador principal.'));
    }
    require_once __DIR__.'/app/ai-settings.php';
}
$auth=in_array($route,['signin','register'],true);
$register=$route==='register';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!csrfValid()) {
        http_response_code(403);
        exit(t('Session expired. Reload and try again.','La sesión expiró. Recarga la página.'));
    }
    if (isset($_POST['locale'])) {
        $_SESSION['lang']=$_POST['locale']==='es'?'es':'en';
        go($route);
    }
    if ($route==='admin/ai') {
        try {
            $input = is_array($_POST['settings']??null) ? $_POST['settings'] : [];
            $revision = is_string($_POST['revision']??null) ? $_POST['revision'] : '';
            saveAISettings($user,$input,$revision);
            $_SESSION['notice']=t('AI settings saved. New requests use these values.',
                'Ajustes de IA guardados. Se aplican a las nuevas solicitudes.');
            go('admin/ai');
        } catch (InvalidArgumentException $exception) {
            http_response_code(422);
            $error=$exception->getMessage();
        }
    }
    if ($route==='logout') {
        $_SESSION=['lang'=>$lang];
        session_regenerate_id(true);
        go();
    }
    if ($auth && !$user) {
        $email=strtolower(trim((string)($_POST['email']??'')));
        $password=(string)($_POST['password']??'');
        $ip=hash('sha256',$_SERVER['REMOTE_ADDR']);
        sql('DELETE FROM auth_attempts WHERE attempted_at<NOW()-INTERVAL 15 MINUTE');
        if (sql('SELECT COUNT(*) FROM auth_attempts WHERE fingerprint=?',[$ip])->fetchColumn()>=20) {
            $error=t('Too many attempts. Try again in 15 minutes.','Demasiados intentos. Vuelve en 15 minutos.');
        } elseif (!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||mb_strlen($password)<10||strlen($password)>72||str_contains($password,"\0")) {
            $error=t('Use a valid email and at least 10 characters (max 72 bytes).','Usa un correo válido y al menos 10 caracteres (máx. 72 bytes).');
        } else {
            sql('INSERT INTO auth_attempts(fingerprint) VALUES(?)',[$ip]);
            $entry=sql('SELECT id,password_hash FROM users WHERE email=?',[$email])->fetch();
            $id=null;
            if ($register) {
                if (!$entry) {
                    try {
                        sql('INSERT INTO users(email,password_hash) VALUES(?,?)',[$email,password_hash($password,PASSWORD_DEFAULT)]);
                        $id=(int)db()->lastInsertId();
                    } catch(PDOException $ex) {
                        if ($ex->getCode()!=='23000') throw $ex;
                    }
                }
                if (!$id) $error=t('Account already registered. Sign in instead.','La cuenta ya existe. Inicia sesión.');
            } elseif ($entry&&password_verify($password,$entry['password_hash'])) {
                $id=$entry['id'];
            } else $error=t('Check your email and password.','Revisa tu correo y contraseña.');
            if ($id) {
                session_regenerate_id(true);
                $remix=$_SESSION['remix']??null;
                $claimed=claimGuest((int)$id);
                $_SESSION=['uid'=>$id,'lang'=>$lang];
                if ($claimed) go('edit/'.$claimed);
                if ($remix) go($remix);
                go(($_GET['next']??'')==='library'?'library':'');
            }
        }
    }
    if ($route==='admin' && admin($user)) {
        $uid=(int)($_POST['uid']??0);
        $plan=$_POST['plan']??'';
        if (!sql('SELECT code FROM plans WHERE code=?',[$plan])->fetch()) {
            http_response_code(400);
            exit;
        }
        db()->beginTransaction();
        $actor=account($user['id'],true);
        $target=account($uid,true);
        if (!admin($actor) || !$target || ($actor['role']!=='master_admin' &&
            ($target['role']!=='teacher' || isset($_POST['role'])))) {
            db()->rollBack();
            http_response_code(403);
            exit;
        }
        $role=$_POST['role']??$target['role'];
        if ($role!==$target['role'] && ($target['role']==='master_admin' ||
            !in_array($role,['teacher','admin'],true))) {
            db()->rollBack();
            http_response_code(403);
            exit;
        }
        sql('UPDATE users SET plan=?, `role`=? WHERE id=?',[$plan,$role,$uid]);
        db()->commit();
        go('admin?saved=1');
    }
}
require __DIR__.'/app/growth-routes.php';
if (!$user&&!in_array($route,['','register','signin','upgrade','tools','gallery','gallery/en','gallery/es','terms','privacy','refund','contact']) && !$publicView) go('signin'.($route==='library'?'?next=library':''));
if ($auth&&$user) go();
if ($route==='admin'&&!admin($user)) {
    http_response_code(403);
    exit(t('Administrator access required.','Se requiere acceso de administrador.'));
}
if ($publicView) { $page='public'; } elseif (preg_match('~^(edit|export)/(\d+)$~',$route,$matches)) {
    $resource=resourceRow((int)$matches[2],$user['id']);
    if ($resource) {
        $data=json_decode($resource['content'],true);
        $brief=json_decode($resource['brief'],true);
        if ($matches[1]==='export') {
            require __DIR__.'/app/export.php';
            exit;
        }
        $page='edit';
    } else $page='404';
} else $page=in_array($route,['','schools','games','library','upgrade','admin','admin/ai','signin','register','tools','gallery','gallery/en','gallery/es','terms','privacy','refund','contact','admin/growth','admin/themes'])?$route:'404';
if ($page==='404') http_response_code(404);
$planInfo=$user?:sql("SELECT allowance,period FROM plans WHERE code='free'")->fetch();
$left=$user?max(0,$user['allowance']-used($user)):guestRemaining();
require __DIR__.'/app/views.php';
