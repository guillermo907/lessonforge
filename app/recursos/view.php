<?php
$choices=[
    'subject'=>[t('Subject','Materia'),t('All','Todas'),AULA_SUBJECTS],
    'level'=>[t('Grade','Grado'),t('All','Todos'),AULA_LEVELS],
    'format'=>[t('Format','Formato'),t('All','Todos'),AULA_FORMATS],
    'access'=>[t('Access','Acceso'),t('All','Todos'),['free'=>t('Free','Gratis'),'premium'=>'Premium']]
];
$paid=in_array($user['plan']??null,['pro','max'],true);
$freeCount=count(array_filter($aulaItems,fn($item)=>$item['free']));
$moreCount=$freeCount-1;
?>
<section class="aula">
<script defer src="<?=e(url('assets/aula.js?v=2'))?>"></script>
<?php if ($aulaCurrent):
    $item=$aulaCurrent;
    $href='recursos/'.$item['slug'];
?>
<a class="aula-back" href="<?=e(url('recursos'.$aulaQuery.'#'.$item['slug']))?>">← <?=t('Back to resources','Volver a recursos')?></a>
<?php if (aulaAllowed($item,$user)):
    $needsAccount=aulaNeedsAccount($item,$user);
    $files=['alumno'=>t('Student PDF','PDF del alumno'),'guia'=>t('Teacher PDF','PDF del docente'),'salida'=>t('Exit slips · PDF','Boletos de salida · PDF')];
    $resume=$user && in_array($_GET['descarga']??null,AULA_PDFS,true)?$_GET['descarga']:null;
    $pending=$needsAccount && in_array($_GET['unirse']??null,AULA_PDFS,true)?$_GET['unirse']:null;
    if ($resume) $files=[$resume=>$files[$resume]]+$files;
    $registerUrl=url('register?next='.rawurlencode($href.($pending?'?descarga='.$pending:'')));
?>
<?php if (!$user): ?>
<div class="aula-intro">
<strong lang="es"><?=e($item['title'])?></strong>
<span lang="es"><?=e(AULA_LEVELS[$item['level']])?> · <?=$item['minutes']?> min</span>
</div>
<?php if ($needsAccount): ?>
<div class="aula-unlock">
<p><strong><?=t('Download this activity','Descarga esta actividad')?></strong>
<?=t("A free account includes $freeCount activities. No card needed.","Tu cuenta gratis incluye $freeCount actividades. Sin tarjeta.")?></p>
<a class="primary" href="<?=e($registerUrl)?>"><?=t('Create my free account','Crear mi cuenta gratis')?></a>
</div>
<?php else: ?>
<p class="aula-hint"><?=t('Download all three PDFs for this activity without signing up.','Descarga los tres PDF de esta actividad sin registrarte.')?></p>
<?php endif ?>
<?php elseif ($item['free']): ?>
<p class="aula-hint"><?php if ($resume): ?><span role="status"><?=icon('check').t('Your file is ready to download.','Tu archivo está listo para descargar.')?></span> <?php endif ?>
<a class="aula-join-link" href="<?=e(url('recursos?access=free'))?>"><?=t("Browse all $freeCount free activities","Ver las $freeCount actividades gratuitas")?></a></p>
<?php elseif ($resume): ?>
<p role="status" class="aula-hint"><?=icon('check').t('Your file is ready to download.','Tu archivo está listo para descargar.')?></p>
<?php endif ?>
<div class="aula-actions">
<?php foreach ($files as $kind=>$file): ?>
<a class="<?=$kind===($resume??'alumno')?'primary':'soft'?>" href="<?=e(url($href.'?pdf='.$kind))?>" data-pdf="<?=$kind?>" <?php if ($needsAccount): ?>aria-haspopup="dialog" data-next="<?=e($href.'?descarga='.$kind)?>"<?php endif ?>><?=($kind===($resume??'alumno')?icon('download'):'').$file?></a>
<?php endforeach ?>
<button type="button" class="soft" id="aula-show" hidden><?=icon('slide').t('Project','Proyectar')?></button>
<a href="#guia"><?=t('View teaching guide','Ver guía docente')?> ↓</a>
</div>
<?php if (!$user && !$needsAccount): ?>
<div class="aula-unlock">
<p><strong><?=t("$moreCount more printable activities","Otras $moreCount actividades para imprimir")?></strong>
<?=t('Includes answer keys and exit slips. No card needed.','Incluyen respuestas y boletos de salida. Sin tarjeta.')?></p>
<a class="primary" href="<?=e($registerUrl)?>"><?=t('Create my free account','Crear mi cuenta gratis')?></a>
</div>
<?php endif ?>
<div class="aula-page"><?=aulaSheet($item,false,false)?></div>
<dialog id="aula-projection" aria-label="<?=t('Student view','Vista del alumno')?>"><form method="dialog"><button class="soft"><?=t('Close','Cerrar')?> ×</button></form></dialog>

<details id="guia"><summary><?=icon('book').t('Teaching guide and answers','Guía docente y respuestas')?> <?=icon('down')?></summary>
<div class="aula-page"><?=aulaSheet($item,true,false)?></div>
</details>
<?php else: ?>
<div class="aula-locked">
<strong><?=icon('crown')?> Premium · <?=e(AULA_SUBJECTS[$item['subject']])?></strong>
<h1 lang="es"><?=e($item['title'])?></h1>
<p lang="es"><?=e(AULA_LEVELS[$item['level']].' · '.AULA_FORMATS[$item['format']].' · '.$item['minutes'].' min')?></p>
<p lang="es"><?=e($item['goal'])?></p>
<p><?=t('Pro and Max include the student sheet, teacher’s guide with answers and exit slips in Spanish.','Pro y Max incluyen la ficha del alumno, la guía con respuestas y los boletos de salida.')?></p>
<div class="aula-actions"><a class="primary" href="<?=e(url('upgrade'))?>"><?=t('View plans','Ver planes')?></a>
<a href="<?=e(url('recursos?subject='.$item['subject'].'&access=free'))?>"><?=t('Free resources in this subject','Recursos gratuitos de esta materia')?></a></div>
</div>
<?php endif ?>
<?php else:
    $results=aulaFilter($aulaItems,$aulaFilters);
?>
<div class="aula-head">
<div><h1><?=t('Resources','Recursos')?></h1>
<p><?=t('Spanish classroom materials with a printable student sheet and a separate teacher’s guide.','Fichas para imprimir, guías docentes y boletos de salida para evaluar al final de la clase.')?></p></div>
<a class="aula-free" href="<?=e(url('recursos?access=free'))?>"><?=icon('download').$freeCount.t(' free resources',' recursos gratuitos')?></a>
</div>
<?php if (!$user && !empty($aulaItems[aulaSample()]['free'])): ?>
<div class="aula-unlock">
<p><strong><?=t("Get the other $moreCount activities","Descarga las otras $moreCount actividades")?></strong>
<?=t('Create a free account. No card needed.','Incluye la guía docente de cada actividad. Sin tarjeta.')?></p>
<a class="primary" href="<?=e(url('register?next='.rawurlencode('recursos/'.aulaSample())))?>"><?=t('Create my free account','Crear mi cuenta gratis')?></a>
</div>
<?php elseif (!$user): ?>
<p class="aula-hint"><?=t("Download one free activity without signing up. Get all $freeCount with a free account.","Descarga una actividad gratuita sin registro. Con tu cuenta gratis puedes descargar las $freeCount.")?></p>
<?php endif ?>
<form class="aula-filters"  method="get" role="search" action="<?=e(url('recursos'))?>">
<label><?=t('Search','Buscar')?><input name="q" type="search" maxlength="100" value="<?=e($aulaFilters['q']??'')?>" placeholder="<?=t('Topic in Spanish…','Fracciones…')?>"></label>
<?php foreach ($choices as $key=>[$label,$all,$options]): ?>
<label><?=$label?><select name="<?=$key?>"><option value=""><?=$all?></option>
<?php foreach ($options as $value=>$option): ?>
<option value="<?=e($value)?>" <?=($aulaFilters[$key]??'')===(string)$value?'selected':''?>><?=e($option)?></option>
<?php endforeach ?>
</select></label>
<?php endforeach ?>
<button class="primary"><?=t('Filter','Filtrar')?></button>
</form>
<div class="aula-count"><strong><?=count($results)?> <?=count($results)===1?t('resource','recurso'):t('resources','recursos')?></strong>
<?php if ($aulaFilters): ?><a href="<?=e(url('recursos'))?>"><?=t('Clear filters','Limpiar filtros')?></a><?php endif ?>
</div>
<?php if (!$results): ?><p><?=t('Try another subject or a shorter search in Spanish.','Prueba otra materia o busca con menos palabras.')?></p><?php endif ?>
<div class="aula-grid">
<?php foreach ($results as $item):
    $subject=$item['subject'];
?>
<a class="aula-card" <?php if (!$paid && !$item['free']): ?>aria-haspopup="dialog" data-free="<?=e(url('recursos?access=free&subject='.$subject))?>"<?php endif ?> id="<?=e($item['slug'])?>" data-subject="<?=$subject?>" href="<?=e(url('recursos/'.$item['slug'].$aulaQuery))?>">
<div class="aula-cover" aria-hidden="true">
<img class="aula-art" width="384" height="256" loading="lazy" src="<?=e(url('assets/aula/'.$item['slug'].'.jpg'))?>" alt="">
<span class="aula-badge <?=$item['free']?'':'aula-premium'?>"><?=$item['free']?t('Free','Gratis'):icon('crown').' Premium'?></span>
</div>
<div class="aula-card-body" lang="es">
<div class="aula-subject"><?=e(AULA_SUBJECTS[$subject])?> · <?=$item['minutes']?> min</div>
<h2><?=e($item['title'])?></h2>
<p><?=e($item['goal'])?></p>
<div class="aula-info"><?=e(AULA_LEVELS[$item['level']])?><br><?=e(AULA_FORMATS[$item['format']])?> <?=icon('arrow')?></div>
</div>
</a>
<?php endforeach ?>
</div>
<?php endif ?>
<?php if (!empty($needsAccount)): ?>
<dialog id="aula-join" class="aula-invite" aria-labelledby="join-title" aria-describedby="join-text join-cost" data-pending="<?=e($pending)?>">
<form method="dialog"><button class="aula-dismiss" aria-label="<?=t('Close','Cerrar')?>">×</button></form>
<img class="invite-art" src="<?=e(url('assets/aula/'.$aulaCurrent['slug'].'.jpg'))?>" alt="">
<h2 id="join-title"><?=t('Take this activity to class, too','Lleva también esta actividad a tu clase')?></h2>
<p id="join-text"><?=t('Create a free account to download','Crea una cuenta gratis para descargar')?> <b lang="es">«<?=e($aulaCurrent['title'])?>»</b> <?=t('and the rest of the 30 free resources.','y el resto de los 30 recursos gratuitos.')?></p>
<p id="join-cost"><?=icon('check').t('No card required. No charges.','Sin tarjeta y sin cargos.')?></p>
<a class="invite-main" href="<?=e(url('register'))?>"><?=t('Create my free account','Crear mi cuenta gratis')?></a>
<a class="invite-signin" href="<?=e(url('signin'))?>"><?=t('Already a member? Sign in','Ya tengo cuenta · Iniciar sesión')?></a>
<form method="dialog"><button class="invite-later"><?=t('Keep browsing','Seguir explorando')?></button></form>
</dialog>
<?php elseif (!$paid && !$aulaCurrent): ?>
<dialog id="aula-paid" class="aula-invite" aria-labelledby="paid-title" aria-describedby="paid-text">
<form method="dialog"><button class="aula-dismiss" aria-label="<?=t('Close','Cerrar')?>">×</button></form>
<img class="invite-art" alt="">
<strong><?=icon('crown')?> Premium</strong>
<h2 id="paid-title" lang="es"></h2>
<p id="paid-text"><?=t('Pro and Max include all 64 activities, with student sheets, answer guides and exit slips.','Con Pro o Max tienes las 64 actividades con fichas, guías con respuestas y boletos de salida.')?></p>
<a class="invite-main" href="<?=e(url('upgrade'))?>"><?=t('Compare plans','Ver planes y precios')?></a>
<a class="invite-free" href="<?=e(url('recursos?access=free'))?>"><?=t('See free activities in this subject','Ver actividades gratis de esta materia')?></a>
<?php if (!$user): ?><a class="invite-signin" href="<?=e(url('signin'))?>"><?=t('Already have a plan? Sign in','Ya tengo un plan · Iniciar sesión')?></a><?php endif ?>
</dialog>
<?php endif ?>
</section>
