<?php
declare(strict_types=1);

ini_set('display_errors', '0');
date_default_timezone_set('UTC');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://*.googleusercontent.com https://upload.wikimedia.org; connect-src 'self' https://upload.wikimedia.org; style-src 'self' 'unsafe-inline'; base-uri 'none'; object-src 'none'; frame-ancestors 'none'; form-action 'self' https://accounts.google.com https://checkout.stripe.com");

set_exception_handler(function(Throwable $error) {
    $offline=$error instanceof DatabaseUnavailable;
    $code=$error instanceof PDOException ? ' driver='.(int)($error->errorInfo[1]??0) : '';
    error_log('Planea tu Clase: '.get_class($error).' at '.basename($error->getFile()).'#'.$error->getLine().$code);
    if (class_exists('GenerationStream',false) && GenerationStream::$active) {
        GenerationStream::send('error',['error'=>'server']);
        return;
    }
    http_response_code($offline?503:500);
    if ($offline) header('Retry-After: 5');
    if (defined('API_REQUEST') && API_REQUEST) {
        header('Content-Type: application/json');
        echo '{"error":"server"}';
    } elseif ($offline) {
        echo t('Database temporarily busy. Please try again in a few seconds.',
            'La base de datos está ocupada. Vuelve a intentarlo en unos segundos.');
    } else {
        echo 'Service unavailable. Check runtime configuration and database. / Servicio no disponible. Revisa la configuración y la base de datos.';
    }
});
$configFile = dirname(rtrim($_SERVER['DOCUMENT_ROOT'], '/')).'/lesson-forge/config/runtime.php';
if (!is_file($configFile)) $configFile = dirname(__DIR__).'/config/runtime.php';
// The loopback development server uses an isolated private configuration.
if (PHP_SAPI==='cli-server' && getenv('CHALKRAFT_DEV_CONFIG')) $configFile=getenv('CHALKRAFT_DEV_CONFIG');
if (!is_file($configFile)) {
    http_response_code(503);
    exit('Installation incomplete. See README.md / Instalación incompleta. Consulta README.md');
}
$runtime = require $configFile;
// Existing deployments used either spelling of the former product name.
$oldName = trim((string)($runtime['APP_NAME']??''));
if ($oldName==='' || preg_match('/^(?:lesson[ _-]*forge|chalkraft|chalkrat)$/iD',$oldName)) $runtime['APP_NAME']='Planea tu Clase';
define('CFG', $runtime);
define('BASE', rtrim(CFG['BASE_URL'], '/'));
if (!preg_match('~^https://|^http://(localhost|127\.0\.0\.1)([:/]|$)~', BASE)) {
    http_response_code(503);
    exit('Set BASE_URL to your HTTPS address.');
}
$path = rtrim((string)parse_url(BASE, PHP_URL_PATH), '/').'/';
session_name('forge'.substr(hash('sha256',BASE),0,10));
session_set_cookie_params(['path'=>$path, 'secure'=>str_starts_with(BASE,'https:'),'httponly'=>true,'samesite'=>'Lax']);
ini_set('session.use_strict_mode','1');
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
define('DEFAULT_LANGUAGE',str_ends_with(strtolower((string)parse_url(BASE,PHP_URL_HOST)),'.mx')?'es':'en');
$lang = $_SESSION['lang'] ?? DEFAULT_LANGUAGE;
require_once __DIR__.'/growth.php';
if (!isset($_COOKIE['forge_device']) && !preg_match('~/(join|live-api)/?$~',parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH))) {
    $_COOKIE['forge_device']=bin2hex(random_bytes(24));
    setcookie('forge_device',$_COOKIE['forge_device'],['expires'=>time()+31536000,'path'=>$path,'secure'=>str_starts_with(BASE,'https:'),'httponly'=>true,'samesite'=>'Lax']);
}

final class DatabaseUnavailable extends RuntimeException {}

// Retry connection setup only. A failed query may already have committed.
function openDatabase(callable $connect): PDO {
    $delays=[120000,350000,800000];
    for ($attempt=0; ; $attempt++) {
        try {
            return $connect();
        } catch (PDOException $error) {
            $driver=(int)($error->errorInfo[1]??$error->getCode());
            $temporary=in_array($driver,[1040,1053,1158,1159,1160,1161,1203,2002,2003,2006,2013,2055],true)
                || ($driver===1226 && stripos($error->getMessage(),'max_user_connections')!==false);
            if (!$temporary) throw $error;
            if (!isset($delays[$attempt])) {
                error_log('Planea tu Clase: MySQL connection unavailable driver='.$driver.' attempts='.($attempt+1));
                throw new DatabaseUnavailable('Connection unavailable',0,$error);
            }
            usleep($delays[$attempt]+random_int(0,60000));
        }
    }
}
function db(): PDO {
    static $db;
    return $db ??= openDatabase(static function(): PDO {
        $connection = new PDO('mysql:host='.CFG['DB_HOST'].';dbname='.CFG['DB_NAME'].';charset=utf8mb4', CFG['DB_USER'], CFG['DB_PASSWORD'], [
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES=>false, PDO::ATTR_TIMEOUT=>3
        ]);
        $connection->exec("SET time_zone = '+00:00'");
        return $connection;
    });
}
function sql(string $query, array $args=[]): PDOStatement {
    $s=db()->prepare($query);
    $s->execute($args);
    return $s;
}
function account(int $id, bool $lock=false): array|false {
    if (function_exists('billingSettings') && !empty(billingSettings()['secret'])) {
        if (!db()->inTransaction()) billingSchema();
        sql("UPDATE users u JOIN planea_orders o ON o.user_id=u.id AND BINARY o.plan=BINARY u.plan
            SET u.plan='free' WHERE u.id=? AND o.paid_at IS NOT NULL AND o.expires_at<=UTC_TIMESTAMP()
            AND NOT EXISTS (SELECT 1 FROM planea_orders active_order WHERE active_order.user_id=u.id
            AND active_order.paid_at IS NOT NULL AND active_order.expires_at>UTC_TIMESTAMP())",[$id]);
    }
    return sql('SELECT u.id,email,u.`role`,u.created_at,plan,
        CASE WHEN u.plan=\'free\' THEN IF(UTC_TIMESTAMP() >= u.created_at + INTERVAL 7 DAY,10,5)
             ELSE p.allowance END AS allowance,period FROM users u JOIN plans p ON p.code=u.plan WHERE u.id=?'.($lock?' FOR UPDATE':''),[$id])->fetch();
}
function used(array $user): int {
    if ($user['plan']==='free') {
        // Count historical welcome credits too. Paid jobs are marked during reservation.
        planningTables();
        return (int)sql("SELECT COUNT(*) FROM generations g
            LEFT JOIN paid_generations paid ON paid.generation_id=g.id
            WHERE g.user_id=? AND paid.generation_id IS NULL AND COALESCE(g.cache_hit,0)=0
            AND (g.status='done' OR (g.status='pending' AND g.created_at>UTC_TIMESTAMP()-INTERVAL 5 MINUTE))",
            [$user['id']])->fetchColumn();
    }
    $start=gmdate('Y-m-d',strtotime($user['period']==='week'?'monday this week':'first day of this month'));
    return (int)sql("SELECT COUNT(*) FROM generations WHERE user_id=? AND created_at>=? AND COALESCE(cache_hit,0)=0 AND
        (status='done' OR (status='pending' AND created_at>NOW()-INTERVAL 5 MINUTE))",[$user['id'],$start])->fetchColumn();
}
function markPaidGeneration(array $user,int $job): void {
    if ($user['plan']!=='free') sql('INSERT INTO paid_generations(generation_id) VALUES(?)',[$job]);
}
function admin(array|false $user): bool {
    return $user && in_array($user['role'], ['admin','master_admin'], true);
}
function csrfValid(): bool {
    return hash_equals($_SESSION['csrf'],(string)($_SERVER['HTTP_X_CSRF_TOKEN']??$_POST['csrf']??''));
}
function e(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES|ENT_SUBSTITUTE|ENT_XML1,'UTF-8');
}
function t(string $en,string $es): string {
    return $GLOBALS['lang']==='es'?$es:$en;
}
function url(string $route=''): string {
    return BASE.'/'.$route;
}
function go(string $route=''): never {
    header('Location: '.url($route),true,303);
    exit;
}
function encode(mixed $value): string {
    return json_encode($value,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
}
function resourceRow(int $id,int $uid): array|false {
    return sql('SELECT * FROM resources WHERE id=? AND user_id=?',[$id,$uid])->fetch();
}
function insertResource(int $uid,array $brief,array $data): int {
    sql('INSERT INTO resources(user_id,title,brief,content) VALUES(?,?,?,?)',[$uid,$data['title'],encode($brief),encode($data)]);
    return (int)db()->lastInsertId();
}
