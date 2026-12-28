<?php
declare(strict_types=1);

function googleEnabled(): bool {
    return trim(CFG['GOOGLE_CLIENT_ID']??'')!=='' && trim(CFG['GOOGLE_CLIENT_SECRET']??'')!=='';
}

function googleRequest(string $endpoint, array $options): array {
    $ch=curl_init($endpoint);
    curl_setopt_array($ch,$options+[CURLOPT_TIMEOUT=>15,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5]);
    $response=curl_exec($ch);
    if (!$response || curl_getinfo($ch,CURLINFO_RESPONSE_CODE)!==200) throw new RuntimeException();
    return json_decode($response,true,16,JSON_THROW_ON_ERROR);
}

function validatedGooglePicture(mixed $picture): ?string {
    if(!is_string($picture)||strlen($picture)>2048||!filter_var($picture,FILTER_VALIDATE_URL)) return null;
    $parts=parse_url($picture);
    if(($parts['scheme']??'')!=='https'||!preg_match('/^lh[0-9]+\.googleusercontent\.com$/iD',$parts['host']??'')||isset($parts['user'])||isset($parts['pass'])||isset($parts['port'])&&$parts['port']!==443) return null;
    return $picture;
}
function rememberGooglePicture(int $uid,?string $picture): void {
    if($picture===null) return;
    try {
        sql('INSERT INTO forge_google_profiles(user_id,picture_url) VALUES(?,?) ON DUPLICATE KEY UPDATE picture_url=VALUES(picture_url)',[$uid,$picture]);
    } catch(PDOException $error) {
        // An absent optional profile migration must never prevent a verified Google sign-in.
        if((int)($error->errorInfo[1]??0)!==1146) error_log('Planea tu Clase: unable to persist Google profile picture');
    }
}
function googleProfilePicture(array $user): ?string {
    try {
        $picture=validatedGooglePicture(sql('SELECT picture_url FROM forge_google_profiles WHERE user_id=?',[(int)$user['id']])->fetchColumn());
        if($picture!==null) return $picture;
    } catch(PDOException $error) {
        if((int)($error->errorInfo[1]??0)!==1146) error_log('Planea tu Clase: unable to load Google profile picture');
    }
    return (int)($_SESSION['uid']??0)===(int)$user['id']?validatedGooglePicture($_SESSION['google_picture']??null):null;
}

function googleAuth(array|false $user): never {
    global $route, $lang;
    header('Referrer-Policy: no-referrer');
    if (!googleEnabled()) { http_response_code(404); exit; }
    $callback=url('auth/google/callback');
    if ($route==='auth/google') {
        if ($_SERVER['REQUEST_METHOD']!=='POST'||!csrfValid()) { http_response_code(403); exit; }
        $state=bin2hex(random_bytes(32));
        $verifier=bin2hex(random_bytes(32));
        $_SESSION['google']=['state'=>$state,'verifier'=>$verifier,'uid'=>$user['id']??null,
            'aula'=>aulaReturnPath($_GET['next']??null),
            'expires'=>time()+600,'library'=>($_GET['next']??'')==='library'];
        $params=['client_id'=>CFG['GOOGLE_CLIENT_ID'],'redirect_uri'=>$callback,'response_type'=>'code',
            'scope'=>'openid email profile','state'=>$state,'prompt'=>'select_account','code_challenge_method'=>'S256',
            'code_challenge'=>rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'=')];
        header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; form-action https://accounts.google.com");
        header('Location: https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query($params),true,303);
        exit;
    }
    $flow=$_SESSION['google']??null;
    unset($_SESSION['google']);
    $failed=t('Google sign-in failed. Try again.','Falló el acceso con Google. Inténtalo de nuevo.');
    try {
        if (!$flow || $flow['expires']<time() || $flow['uid']!==($user['id']??null) ||
            !hash_equals($flow['state'],(string)($_GET['state']??'')) || empty($_GET['code'])) throw new RuntimeException();
        $tokens=googleRequest('https://oauth2.googleapis.com/token',[
            CURLOPT_POSTFIELDS=>http_build_query(['client_id'=>CFG['GOOGLE_CLIENT_ID'],
            'client_secret'=>CFG['GOOGLE_CLIENT_SECRET'],'code'=>$_GET['code'],'redirect_uri'=>$callback,
            'grant_type'=>'authorization_code','code_verifier'=>$flow['verifier']])]);
        if (empty($tokens['access_token'])) throw new RuntimeException();
        $info=googleRequest('https://openidconnect.googleapis.com/v1/userinfo',[
            CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$tokens['access_token']]]);
        $email=strtolower($info['email']??'');
        $subject=$info['sub']??'';
        if (($info['email_verified']??false)!==true || !$subject || strlen($subject)>255 ||
            strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) throw new RuntimeException();
        $created=false;
        db()->beginTransaction();
        $id=sql('SELECT user_id FROM google_accounts WHERE subject=?',[$subject])->fetchColumn();
        if ($user) {
            if ($user['email']!==$email || ($id && $id!=$user['id'])) {
                $failed=t('Choose the Google account matching your email.','Usa la cuenta de Google con el mismo correo.');
                throw new RuntimeException();
            }
            if (!$id) sql('INSERT INTO google_accounts(subject,user_id) VALUES (?,?)',[$subject,$user['id']]);
            $id=$user['id'];
        } elseif (!$id) {
            if (sql('SELECT id FROM users WHERE email=?',[$email])->fetchColumn()) {
                $failed=t('Sign in with your password first, then select Link Google in your account menu.',
                    'Entra con tu contraseña y elige Vincular Google en tu cuenta.');
                throw new RuntimeException();
            }
            sql('INSERT INTO users(email,password_hash) VALUES (?,?)',[$email,password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT)]);
            $id=(int)db()->lastInsertId();
            $created=true;
            sql('INSERT INTO google_accounts(subject,user_id) VALUES (?,?)',[$subject,$id]);
        }
        db()->commit();
        if(isset($_COOKIE['__Host-pulso_signup']) && is_file(dirname(__DIR__).'/pulso-entry.php')){
            require_once dirname(__DIR__).'/pulso-entry.php';
            PulsoSignup::account($created);
        }
        $picture=validatedGooglePicture($info['picture']??null);
        rememberGooglePicture((int)$id,$picture);
        session_regenerate_id(true);
        $remix=$_SESSION['remix']??null;
                $claimed=claimGuest((int)$id);
        $_SESSION=['uid'=>(int)$id,'lang'=>$lang,'google_picture'=>$picture];
        if (!empty($flow['aula'])) go($flow['aula']);
        if ($claimed) go('edit/'.$claimed);
                if ($remix) go($remix);
        if ($user) $_SESSION['notice']=t('Google linked.','Google vinculado.');
        go($flow['library']?'library':'');
    } catch(Throwable) {
        if (db()->inTransaction()) db()->rollBack();
        $_SESSION['notice']=$failed;
        go($user?'':'signin'.(!empty($flow['aula'])?'?next='.rawurlencode($flow['aula']):''));
    }
}
