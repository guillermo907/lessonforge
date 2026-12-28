<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
$route=trim(substr((string)parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH),strlen($path)),'/');
require_once __DIR__.'/app/stripe.php';
if ($route==='billing/webhook') billingWebhook(billingSettings());
require_once __DIR__.'/app/seo.php';
require_once __DIR__.'/app/planning.php';
if (in_array($route,['robots.txt','sitemap.xml'],true)) serveSearchFile($route);
$promptLanguage=array_search($route,PROMPT_PATHS,true);
if ($promptLanguage!==false) $lang=$_SESSION['lang']=$promptLanguage;
if (in_array($route,['en','es'],true)) {
    $lang=$_SESSION['lang']=$route;
    $route='homepage';
}
$route=match($route){'pricing','plans'=>'upgrade','refunds','refund-policy'=>'refund','terms-of-service'=>'terms','privacy-policy'=>'privacy',default=>$route};
if (isset($_GET['format']) || preg_match('~^(guest|join|teach|export|admin|edit|api|live-api|workspace-api|studio-media|cloud|auth)(/|$)~',$route)) header('X-Robots-Tag: noindex, nofollow');
define('API_REQUEST',in_array($route,['api','live-api','source-import','cloud','workspace-api'],true));
$user=isset($_SESSION['uid'])?account($_SESSION['uid']):false;
if ($user && $user['plan']==='free') planningTables();
if ($route==='billing/cancel') cancelMonthly($user);
if ($route==='billing/checkout') billingRoute($user);
if ($route==='plan-word') {
    if (!$user) {http_response_code(403);exit;}
    require __DIR__.'/app/plan-word.php';
    wordEndpoint((int)$user['id']);
}
if ($route==='workspace-api' || preg_match('~^studio-media/([a-f0-9]{48})$~D',$route,$match)) {
    require __DIR__.'/app/workspace.php';
    if($route==='workspace-api') workspaceEndpoint($user);
    if(!$user){http_response_code(404);exit;}
    mediaPlayback((int)$user['id'],$match[1]);
}
require_once __DIR__.'/app/recursos/access.php';
require __DIR__.'/app/google.php';
require_once __DIR__.'/app/cloud.php';
if ($route==='cloud') cloudEndpoint($user);
if ($route==='auth/google/callback' && is_string($_GET['state']??null) && str_starts_with($_GET['state'],'ck-')) cloudCallback();
if (in_array($route,['auth/google','auth/google/callback'],true)) googleAuth($user);
if (in_array($route,['join','teach','live-api'],true)) {
    require __DIR__.'/app/live.php'; // Returns only for the teacher reports list.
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
$aulaReturn=$auth?aulaReturnPath($_GET['next']??null):'';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!csrfValid()) {
        http_response_code(403);
        exit(t('Session expired. Reload and try again.','La sesión expiró. Recarga la página.'));
    }
    if (isset($_POST['locale'])) {
        if (!in_array($_POST['locale'],['en','es'],true)) {
            http_response_code(400);
            exit;
        }
        $locale=$_SESSION['lang']=$_POST['locale'];
        if ($promptLanguage!==false) go(PROMPT_PATHS[$locale]);
        if (!$user && ($route==='' || $route==='homepage')) go(homePath($locale));
        // The gallery URL chooses the catalog as well as the page language.
        // A link to an individual resource, on the other hand, identifies that exact resource.
        if (in_array($route,['gallery','gallery/en','gallery/es'],true)) {
            $route='gallery/'.$locale;
        }
        $keep=match(true) {
            str_starts_with($route,'gallery/') => ['q','type'],
            str_starts_with($route,'recursos') => ['q','subject','level','access','format'],
            $route==='library' => ['q','type','order','folder','p'],
            $route==='admin/themes' => ['tab','theme'],
            $route==='schools'||str_starts_with($route,'edit/') => ['school','item'],
            $auth => ['next'],
            $route==='' => ['game'],
            default => []
        };
        $params=array_filter(array_intersect_key($_GET,array_flip($keep)),'is_string');
        go($route.($params?'?'.http_build_query($params):''));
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
                if(isset($_COOKIE['__Host-pulso_signup']) && is_file(__DIR__.'/pulso-entry.php')){
                    require_once __DIR__.'/pulso-entry.php';
                    PulsoSignup::account((bool)$register);
                }
                session_regenerate_id(true);
                $remix=$_SESSION['remix']??null;
                $claimed=claimGuest((int)$id);
                $_SESSION=['uid'=>$id,'lang'=>$lang];
                if ($aulaReturn!=='') go($aulaReturn);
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
// Keep / as the signed-in workspace. Locale POSTs above retain the requested URL.
$landing=$route==='homepage'||($route===''&&!$user);
if ($route==='homepage') $route='';
require __DIR__.'/app/growth-routes.php';
if ($route==='resources') go('recursos');
if ($route==='recursos' || str_starts_with($route,'recursos/')) require __DIR__.'/app/recursos/route.php';
if (!$user&&!in_array($route,[...PROMPT_PATHS,'','register','signin','upgrade','tools','recursos','gallery','gallery/en','gallery/es','terms','privacy','refund','contact']) && !$publicView) {
    if (in_array($route,['library','schools','games','teach','admin','preferences','checklist/teach'],true)
        || preg_match('~^(edit|export|share)/[0-9]+$~D',$route)) go('signin'.($route==='library'?'?next=library':''));
    http_response_code(404);
    exit(t('Page not found','Página no encontrada'));
}
if ($auth&&$user) go($aulaReturn);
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
} else $page=in_array($route,[...PROMPT_PATHS,'','schools','games','teach','library','upgrade','admin','admin/ai','signin','register','tools','recursos','gallery','gallery/en','gallery/es','terms','privacy','refund','contact','admin/growth','admin/themes'])?$route:'404';
if ($page==='404') http_response_code(404);
$planInfo=$user?:sql("SELECT allowance,period FROM plans WHERE code='free'")->fetch();
$left=$user?max(0,$user['allowance']-used($user)):0;
if ($page!=='404' && ($_SESSION['usage_day_seen']??'')!==gmdate('Y-m-d')) {
    planEvent('visit');
    $_SESSION['usage_day_seen']=gmdate('Y-m-d');
}
require __DIR__.'/app/views.php';
