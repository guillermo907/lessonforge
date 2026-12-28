<?php
declare(strict_types=1);

const AULA_PDFS=['alumno','guia','salida'];

// Only allow local resource links. Untrusted query strings must never become
// arbitrary redirect destinations after password or Google authentication.
function aulaReturnPath(mixed $target): string {
    if (!is_string($target) || !preg_match('~^recursos/([a-z0-9-]{1,90})(?:\?descarga=(alumno|guia|salida))?$~D',$target,$match)) return '';
    require_once __DIR__.'/catalog.php';
    return isset(aulaCatalog()[$match[1]]) ? $target : '';
}

function aulaSample(): string {
    $slug=$_SESSION['aula_sample']??$_COOKIE['aula_sample']??'';
    return is_string($slug)?$slug:'';
}

function aulaNeedsAccount(array $item, array|false $user): bool {
    return !$user && $item['free'] && aulaSample()!=='' && aulaSample()!==$item['slug'];
}

// Keep the session lock until rendering succeeds. All three files, including
// retries, belong to the same activity. No shared school IP is used.
function aulaRememberSample(string $slug): void {
    $_SESSION['aula_sample']=$slug;
    setcookie('aula_sample',$slug,[
        'expires'=>time()+31536000, 'path'=>session_get_cookie_params()['path'],
        'secure'=>str_starts_with(BASE,'https:'), 'httponly'=>true, 'samesite'=>'Lax'
    ]);
    session_write_close();
}
