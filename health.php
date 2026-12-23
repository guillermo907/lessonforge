<?php
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/ai.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD']!=='POST' || !csrfValid() ||
    !isset($_SESSION['uid']) || !admin(account($_SESSION['uid']))) {
    http_response_code(403);
    exit('{"error":"Forbidden"}');
}
$checks=['config'=>true,'database'=>false,'zip'=>class_exists('ZipArchive'),'openai'=>false];
try {
    sql('SELECT u.id FROM users u JOIN plans p ON p.code=u.plan, resources r, generations g, prompt_cache c, auth_attempts a LIMIT 0');
    $checks['database']=true;
} catch(Throwable) {}
try {
    $reply=completion(['messages'=>[['role'=>'user','content'=>'Reply OK']],'max_completion_tokens'=>8],12);
    $checks['openai']=isset($reply['choices'][0]);
} catch(RequestFailure $e) {
    $checks['error']=$e->getMessage();
} catch(Throwable) {
    $checks['error']='extension';
}
if (in_array(false,$checks,true)) http_response_code(503);
echo encode($checks);
