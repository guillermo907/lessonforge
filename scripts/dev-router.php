<?php
declare(strict_types=1);

$path=rawurldecode((string)parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH));
$root=dirname(__DIR__);
if ($path==='/showcase-preview') {
    header('Content-Type: text/html; charset=utf-8');
    readfile($root.'/showcase-preview.html');
    return true;
}

if (preg_match('~^/assets/music-samples/[A-Za-z0-9_-]+[.](?:mp3|txt)$~D',$path) && is_file($root.$path)) return false;
if (preg_match('~^/assets/resource-themes/[a-z]+-(?:light|dark|band)[.]jpg$~D',$path) && is_file($root.$path)) return false;
if (preg_match('~^/assets/aula/[a-z0-9-]+[.]jpg$~D',$path) && is_file($root.$path)) return false;
if (preg_match('~^/assets/lesson-art/[a-z][a-z0-9]*[.]jpg$~D',$path) && is_file($root.$path)) return false;
if (preg_match('~^/assets/[A-Za-z0-9_-]+\.(?:css|js|mjs|svg|webp|woff2|txt)$~D',$path) && is_file($root.$path)) {
    if(str_ends_with($path,'.mjs')) {
        header('Content-Type: text/javascript');
        readfile($root.$path);
        return true;
    }
    return false;
}
if ($path==='/health.php') {
    require $root.'/health.php';
    return true;
}
if (preg_match('~(?:^|/)[.]|^/(?:app|config|scripts)(?:/|$)|\.(?:php|sql|zip|md|log|json)$~i',$path)) {
    http_response_code(404);
    return true;
}
require $root.'/index.php';
