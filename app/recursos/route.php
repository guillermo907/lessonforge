<?php
declare(strict_types=1);
require_once __DIR__.'/catalog.php';
require_once __DIR__.'/sheet.php';

$aulaItems=aulaCatalog();
$aulaCurrent=null;
$aulaFilters=[];
foreach (['q','subject','level','access','format'] as $key) {
    if (isset($_GET[$key]) && is_string($_GET[$key]) && trim($_GET[$key])!=='') {
        $aulaFilters[$key]=mb_substr(trim($_GET[$key]),0,100);
    }
}
$aulaQuery=$aulaFilters?'?'.http_build_query($aulaFilters):'';
if ($route!=='recursos') {
    $aulaCurrent=$aulaItems[substr($route,strlen('recursos/'))]??null;
    if (!$aulaCurrent) {
        http_response_code(404);
        exit(t('Resource not found','Recurso no encontrado'));
    }
}
if (isset($_GET['pdf'])) {
    header('X-Robots-Tag: noindex');
    if (!$aulaCurrent || !in_array($_GET['pdf'],AULA_PDFS,true)) {
        http_response_code(404);
        exit;
    }
    if (!aulaAllowed($aulaCurrent,$user)) {
        http_response_code(403);
        exit(t('Pro or Max required.','Se requiere un plan Pro o Max.'));
    }
    if (aulaNeedsAccount($aulaCurrent,$user)) {
        go('recursos/'.$aulaCurrent['slug'].'?unirse='.$_GET['pdf']);
    }
    if ($_SERVER['REQUEST_METHOD']==='HEAD' || in_array('prefetch',[$_SERVER['HTTP_PURPOSE']??'',$_SERVER['HTTP_SEC_PURPOSE']??''],true)) {
        http_response_code(204);
        exit;
    }
    $first=!$user && aulaSample()==='';
    if (!$first) session_write_close();
    aulaDownload($aulaCurrent,$_GET['pdf'],$first?fn()=>aulaRememberSample($aulaCurrent['slug']):null);
}
$route='recursos';
