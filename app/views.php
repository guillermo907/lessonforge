<?php
require_once __DIR__.'/design.php';
require_once __DIR__.'/phase2.php';
require_once __DIR__.'/growth-views.php';
function token(): string {
    return '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">';
}
function icon(string $name): string {
    return '<svg class="icon" aria-hidden="true"><use href="'.e(url('assets/icons.svg?v=3#'.$name)).'"/></svg>';
}
function quota(): string {
    global $planInfo,$left,$user;
    if (!$user) return '<a class="quota" data-keep-draft href="'.e(url('register')).'">'.t('Create a free account · 5 AI credits today','Crear cuenta gratis · 5 créditos de IA hoy').'</a>';
    $max=$planInfo['allowance'];
    if ($planInfo['plan']==='free') {
        $note=$max===5
            ?t('5 more on '.gmdate('Y-m-d',strtotime($user['created_at'].' UTC +7 days')) . ' UTC','5 más el '.gmdate('d/m/Y',strtotime($user['created_at'].' UTC +7 days')).' UTC')
            :t('10 total · No expiry','10 en total · Sin vencimiento');
        return '<span class="quota">'.icon('bolt').'<span title="'.e(freeOffer()).'"><strong data-left>'.$left.'</strong> '.t('available','disponibles').' · '.e($note).'</span></span>';
    }
    $period=$planInfo['period']==='week'?t('this week','esta semana'):t('this month','este mes');
    return '<span class="quota">'.icon('bolt').'<span title="'.e(quotaGuide()).'"><strong data-left>'.$left.'</strong> '.t("of $max generations left","de $max generaciones disponibles").' '.$period.'</span></span>';
}
$types=resourceTypes();
$workspace=$user&&!$landing;
$appearance=siteAppearance();
$adminPage=$page==='admin'||str_starts_with($page,'admin/');
$appearanceTab=($_GET['tab']??'')==='appearance';
$preference=themePreference($user);
$paletteSelection=$page==='admin/themes'&&!$appearanceTab
    ?themeId($_POST['theme']??$_GET['theme']??$preference['theme'])
    :null;
$subtitles=resourceSubtitles();
$nav=[''=>['plus',t('Create resource','Crear recurso')],'library'=>['library',t('My library','Mi biblioteca')]];
$nav[PROMPT_PATHS[$lang]]=['spark',t('One-prompt lesson','Clase en una frase')];
$nav['recursos']=['book',t('Resources','Recursos')];
$nav['gallery']=['gallery',t('Examples','Ejemplos')];
$nav['tools']=['timer',t('Class tools','Herramientas')];
if($user){
    $nav['games']=['game',t('Games','Juegos')];
    $nav['teach']=['broadcast',t('Live classes','Clases en vivo')];
    $nav['schools']=['school',t('Schools','Escuelas')];
}
$nav['join']=['arrow',t('Join class','Unirse a clase')];

$next=($_GET['next']??'')==='library'?'?next=library':'';
if (!empty($aulaReturn)) $next='?next='.rawurlencode($aulaReturn);
if ($page==='recursos' && $aulaCurrent) $next='?next='.rawurlencode('recursos/'.$aulaCurrent['slug']);
$signin=t('Sign in','Iniciar sesión');
$signup=t('Create my free account','Crear mi cuenta gratis');
$title=$nav[$page][1]??($auth?($register?$signup:$signin):($resource['title']??'404'));
if (str_starts_with($page,'gallery')) $title=t('Resource gallery','Galería de recursos');
if (in_array($page,['terms','privacy','refund','contact'],true)) $title=match($page){'terms'=>t('Terms','Condiciones'),'privacy'=>t('Privacy','Privacidad'),'refund'=>t('Refunds','Reembolsos'),default=>t('Contact','Contacto')};
if ($page==='recursos' && $aulaCurrent) $title=$aulaCurrent['title'];
if ($page==='public') $title=$data['title'];
if ($page==='upgrade') $title=t('Upgrade','Mejorar plan');
if ($page==='admin') $title=t('Administration','Administración');
if ($page==='admin/themes') $title=t('Theme studio','Estudio de temas');
if ($page==='admin/growth') $title=t('Growth settings','Ajustes de crecimiento');
if ($page==='admin/ai') $title=t('AI settings','Ajustes de IA');
?>
<!doctype html>
<html lang="<?=$lang?>" data-themes="<?=e(encode(enabledThemes()))?>" data-preference="<?=e(encode($preference))?>" data-signed="<?=$user?1:0?>"<?php if($paletteSelection!==null): ?> data-theme-preview="<?=e($paletteSelection)?>"<?php endif ?>>
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?=$_SESSION['csrf']?>">
<?php searchHead($page,$landing,$title,$publicBase,$brief??[],!empty($resource['listed'])); ?>
<link rel="icon" href="<?=e(url('assets/planea-vector.svg?v=6'))?>">
<link rel="stylesheet" href="<?=e(url('assets/style.css?v=6'))?>">
<link rel="stylesheet" href="<?=e(url('assets/growth.css?v=24'))?>">
<script defer src="<?=e(url('assets/growth.js?v=8'))?>"></script>
<link rel="stylesheet" href="<?=e(url('assets/phase5.css?v=2'))?>">
<link rel="stylesheet" href="<?=e(url('assets/themes.css?v=10'))?>">
<link rel="stylesheet" id="modern-theme-css" href="<?=e(url('assets/themes-modern.css?v=3'))?>">
<script src="<?=e(url('assets/theme-init.js?v=15'))?>"></script>
<?php if($page==='admin/themes'): ?><script defer src="<?=e(url('assets/theme-studio.js?v=8'))?>"></script><?php endif ?>
<script defer src="<?=e(url('assets/music.js?v=5'))?>"></script>
<script defer src="<?=e(url('assets/class-tools.js?v=2'))?>"></script>
<link rel="stylesheet" href="<?=e(url('assets/create-ui.css?v=26'))?>">
<link rel="stylesheet" href="<?=e(url('assets/resource-themes.css?v=2'))?>">
<script defer src="<?=e(url('assets/cloud.js?v=2'))?>"></script>
<script defer src="<?=e(url('assets/editor-state.js?v=1'))?>"></script>
<script defer src="<?=e(url('assets/slide-studio.js?v=5'))?>"></script>
<link rel="stylesheet" href="<?=e(url('assets/workspace.css?v=1'))?>">
<script defer src="<?=e(url('assets/layers.js?v=1'))?>"></script>
<script defer src="<?=e(url('assets/app.js?v=49'))?>"></script>
<script defer src="<?=e(url('assets/workspace.js?v=2'))?>"></script>
<?php if($workspace): ?><link rel="stylesheet" href="<?=e(url('assets/teacher.css?v=8'))?>"><?php endif ?>
<?php if($landing): ?>
<link rel="stylesheet" href="<?=e(url('assets/homepage.css?v=8'))?>">
<script defer src="<?=e(url('assets/homepage.js?v=5'))?>"></script>
<?php endif ?>
<link rel="stylesheet" href="<?=e(url('assets/site-appearance.css?v=4'))?>">
<link rel="stylesheet" href="<?=e(url('assets/light-themes.css?v=10'))?>">
<link rel="stylesheet" href="<?=e(url('assets/interface.css?v=sky11'))?>">
<?php if ($page==='recursos'): ?>
<link rel="stylesheet" href="<?=e(url('assets/aula-paper.css?v=3'))?>">
<link rel="stylesheet" href="<?=e(url('assets/aula.css?v=5'))?>">
<link rel="stylesheet" href="<?=e(url('assets/aula-activities.css?v=1'))?>">
<?php endif ?>
</head>
<body data-drive="<?=$user && cloudGoogleEnabled('drive')?'1':'0'?>" data-root="<?=e(url())?>" data-page="<?=e($page)?>" data-user="<?=$user?(int)$user['id']:0?>"
 data-navigation="<?=$workspace?e($appearance['navigation']):'public'?>"
 data-shadow="<?=e($appearance['shadow'])?>" style="--site-panel-border:<?=$appearance['panel_border']?>px;--site-control-border:<?=$appearance['control_border']?>px;--site-radius:<?=$appearance['radius']?>px">
<a class="skip-main" href="#main-content"><?=t('Skip to content','Saltar al contenido')?></a>
<header><div class="bar">
<?php if(!$landing): ?><button class="nav-toggle" type="button" aria-label="<?=t('Navigation','Navegación')?>" aria-controls="teacher-nav" aria-expanded="false"><?=icon('menu')?></button><?php endif ?>
<a class="brand planea-brand" aria-label="<?=e(CFG['APP_NAME'])?>" href="<?=e(url())?>"><?php readfile(__DIR__.'/../assets/planea-vector.svg'); ?><span class="planea-name">planea<span>tu</span>clase</span></a>
<?php if ($user && $page==='edit'): ?><span class="open-resource"><?=e($resource['title'])?></span><?php endif ?>
<?php if($landing): ?>
<nav class="site-links" aria-label="<?=t('Main navigation','Navegación principal')?>">
<a href="#create"><?=t('Create','Crear')?></a>
<a href="<?=e(url(PROMPT_PATHS[$lang]))?>"><?=t('One prompt','En una frase')?></a>
<a href="<?=e(url('recursos'))?>"><?=t('Resources','Recursos')?></a>
<a href="<?=e(url('gallery/'.$lang))?>"><?=t('Examples','Ejemplos')?></a>
<a href="#pricing"><?=t('Pricing','Precios')?></a>
</nav>
<?php else: ?>
<nav id="teacher-nav"  aria-label="<?=t('Main navigation','Navegación principal')?>"><?php foreach ($nav as $link=>[$symbol,$label]): ?>
<?php if($user && $link===''): ?><span class="nav-section"><?=t('Workspace','Espacio de trabajo')?></span><?php endif ?>
<?php if($user && $link==='tools'): ?><span class="nav-section"><?=t('Classroom','Aula')?></span><?php endif ?>
<a href="<?=e(url($link))?>" <?=($page===$link||($link==='gallery'&&str_starts_with($page,'gallery/')))?'aria-current="page"':''?>><?=icon($symbol).$label?></a>
<?php endforeach ?></nav>
<?php endif ?>
<div class="account">
<?php if($landing): ?>
<details class="site-more"><summary aria-label="<?=t('More links','Más enlaces')?>"><?=icon('menu')?></summary>
<div class="menu"><a href="#tour"><?=icon('slide').t('Product tour','Recorrido')?></a><?php foreach($nav as $link=>[$symbol,$label]): ?><a href="<?=e(url($link))?>"><?=icon($symbol).$label?></a><?php endforeach ?></div></details>
<?php else: ?><a class="upgrade-pill"  aria-label="<?=t('Upgrade','Mejorar plan')?>" href="<?=e(url('upgrade'))?>" <?=$page==='upgrade'?'aria-current="page"':''?>><?=icon('crown').t('Upgrade','Mejorar plan')?></a><?php endif ?>
<details class="theme-menu"><summary aria-label="<?=t('Appearance','Apariencia')?>"><?=icon('sliders')?></summary><form id="theme-form" class="panel theme-picker" action="<?=e(url('preferences'))?>"><?=token()?>
<h3><?=t('Choose your theme','Elige tu tema')?></h3>
<?php foreach([false,true] as $dark): ?><small><?= $dark?t('Dark themes','Temas oscuros'):t('Light themes','Temas claros') ?></small><div class="theme-picker-grid"><?php foreach(enabledThemes() as $key=>$palette): if($palette['dark']!==$dark)continue; ?>
<button type="button" data-theme-choice="<?=e($key)?>" data-swatch-gradients="<?=themeGradients($palette)?1:0?>" class="theme-choice" style="--swatch-bg:<?=e($palette['bg'])?>;--swatch-surface:<?=e($palette['surface'])?>;--swatch-a:<?=e($palette['accent'])?>;--swatch-b:<?=e($palette['section'])?>;--swatch-c:<?=e($palette['highlight'])?>"><span class="theme-swatch"><i></i><i></i><i></i></span><strong><?=e($palette['name'])?></strong></button>
<?php endforeach ?></div><?php endforeach ?><p role="status"></p></form></details>
<form class="locale" role="group" aria-label="<?=t('Site language','Idioma del sitio')?>" method="post">
<?=token()?>
<?php foreach (['en'=>'English','es'=>'Español'] as $code=>$name): ?>
<button type="submit" name="locale" lang="<?=$code?>" aria-label="<?=$name?>" title="<?=$name?>" value="<?=$code?>" aria-pressed="<?=$lang===$code?'true':'false'?>"><?=strtoupper($code)?></button>
<?php endforeach ?>
</form>
<?php if ($user): $picture=googleProfilePicture($user); ?>
<details class="profile"><summary class="profile-avatar" aria-label="<?=t('Account','Cuenta')?>"><span><?=e(strtoupper(substr($user['email'],0,1)))?></span><?php if($picture!==null): ?><img class="google-avatar" src="<?=e($picture)?>" alt="" referrerpolicy="no-referrer"><?php endif ?></summary>
<div class="menu"><strong><?=e($user['email'])?></strong><p><?=ucfirst($user['plan'])?></p><?=quota()?>
<a class="soft profile-admin" href="<?=e(url($landing?'':'homepage'))?>"><?=icon('book').($landing?t('My workspace','Mi espacio'):t('Homepage','Página de inicio'))?></a>
<?php if(admin($user)): ?><a class="soft profile-admin" href="<?=e(url('admin'))?>"><?=icon('admin').t('Admin','Administración')?></a><?php endif ?>
<?php if (googleEnabled()): ?>
<form action="<?=e(url('auth/google'.$next))?>" method="post"><?=token()?><button class="soft"><?=t('Link Google','Vincular Google')?></button></form>
<?php endif ?>
<form method="post" action="<?=e(url('logout'))?>"><?=token()?><button class="soft"><?=t('Sign out','Cerrar sesión')?></button></form></div></details>
<?php else: ?><a class="signin" href="<?=e(url('signin'.$next))?>"><?=$signin?> <?=icon('arrow')?></a><?php endif ?>
</div></div></header>
<main id="main-content" tabindex="-1">
<?php if ($adminPage && $user && $user['role']==='master_admin'): ?>
<nav class="admin-sections" aria-label="<?=t('Administration','Administración')?>">
<?php foreach ([
    'admin'=>['admin',t('Accounts','Cuentas')],
    'admin/themes?tab=appearance'=>['sliders',t('Appearance','Apariencia')],
    'admin/themes'=>['palette',t('Palettes','Paletas')],
    'admin/growth'=>['bolt',t('Growth','Crecimiento')],
    'admin/ai'=>['spark',t('AI settings','Ajustes de IA')],
] as $path=>[$symbol,$label]):
    $active=$path===$page || ($page==='admin/themes'&&$appearanceTab&&str_contains($path,'?'));
    if ($path==='admin/themes'&&$appearanceTab) $active=false;
?>
<a href="<?=e(url($path))?>" <?=$active?'aria-current="page"':''?>><?=icon($symbol)?><?=e($label)?></a>
<?php endforeach ?>
</nav>
<?php endif ?>
<?php if(isset($_SESSION['notice'])): ?><p class="panel" role="status"><?=e($_SESSION['notice'])?></p><?php unset($_SESSION['notice']); endif ?>
<?php if(in_array($page,['games','schools'],true)): ?>
<section id="workspace" data-page="<?=$page?>"><h1><?=e($title)?></h1><p role="status"><?=t('Loading…','Cargando…')?></p></section>
<?php elseif (in_array($page,PROMPT_PATHS,true)): ?>
<?php require __DIR__.'/prompt-view.php'; ?>
<?php elseif ($page===''): ?>
<?php if ($landing): ?>
<section class="growth-hero">
  <div class="hero-copy">
    <div class="home-label"><?=icon('spark').t('Teaching resources','Recursos para docentes')?></div>
    <h1><?=t('Plan your next lesson <em>with AI</em>','Planea tu próxima clase <em>con IA</em>')?></h1>
    <p><?=t('Start with a topic and a grade. Get editable slides, a printable worksheet and a quiz with answer keys in minutes.','Elige un tema y un grado. En minutos tendrás diapositivas editables, una hoja de trabajo para imprimir y una evaluación con respuestas.')?></p>
    <form class="lesson-starter" action="#create">
      <label for="hero-topic"><?=t('What are you teaching next?','¿Qué vas a enseñar en tu próxima clase?')?></label>
      <div class="hero-entry">
        <input id="hero-topic" maxlength="500" placeholder="<?=t('Enter a topic','Escribe un tema')?>">
        <button type="submit" class="primary"><?=t('Get started','Empezar')?><?=icon('arrow')?></button>
      </div>
      <div class="hero-ideas">
        <?php foreach([t('Water cycle','Ciclo del agua'),t('Fractions','Fracciones'),t('Ancient Egypt','Antiguo Egipto')] as $i=>$idea): ?>
        <button type="button" data-idea="<?=$i?>"><?=icon(['globe','book','cap'][$i])?><?=e($idea)?></button>
        <?php endforeach ?>
      </div>
    </form>
    <div class="hero-note">
      <?php if($user): ?><a href="<?=e(url())?>"><?=t('Back to workspace','Volver a mi espacio')?></a>
      <?php else: ?><small><?=e(freeOffer())?></small><?php endif ?>
    </div>
  </div>
  <div class="hero-carousel" role="region" aria-label="<?=t('Classroom highlights','En el aula')?>">
    <div class="hero-switch" hidden>
      <button class="hero-motion" type="button" data-play="<?=t('Play slideshow','Reproducir presentación')?>" data-pause="<?=t('Pause slideshow','Pausar presentación')?>"></button>
      <button type="button" aria-label="<?=t('Show teacher illustration','Mostrar ilustración de la maestra')?>" aria-pressed="true"></button>
      <button type="button" aria-label="<?=t('Show one-sentence planner','Mostrar Crea tu clase en una frase')?>" aria-pressed="false"></button>
      <button type="button" aria-label="<?=t('Show interactive lesson','Mostrar clase interactiva')?>" aria-pressed="false"></button>
    </div>
    <img class="hero-teacher" src="<?=e(url('assets/classroom.svg?v=2'))?>" width="900" height="800" fetchpriority="high" alt="<?=t('A teacher reads to students as a colorful sky unfolds from her book.','Una maestra lee a su clase mientras un cielo de colores se despliega desde su libro.')?>">
    <?php require __DIR__.'/prompt-view.php'; ?>
    <?php homepageDemo(); ?>
  </div>
</section>
<?php homepageTour($lang); ?>
<?php else: ?>
<form id="create" method="post"><?=token()?>
<div class="creation-heading">
<?php endif ?>
<section class="intro create-intro">
<div><?php if ($landing): ?><h2><?=t('Create a resource','Crea un recurso')?></h2><?php else: ?><h1><?=t('Create a resource','Crea un recurso')?></h1><?php endif ?>
<a class="phrase-link" href="<?=e(url(PROMPT_PATHS[$lang]))?>"><?=icon('spark').t('Create a lesson in one sentence','Crear una clase en una frase')?></a>
<?php if(!$user): ?><p><?=t('Turn a topic into classroom-ready materials in minutes.','Convierte un tema en materiales para tu clase en minutos.')?></p><?php endif ?></div>

</section>
<?php if (!$user && PHP_SAPI==='cli-server'&&!empty(CFG['DEV_AI_REPLAY'])): ?>
<p class="notice" role="status"><?=t('Local testing · Saved AI responses for all 13 resource types · No API tokens used. Select a type and use the Water cycle sample.','Pruebas locales · Respuestas guardadas para los 13 tipos · Sin consumo de tokens. Selecciona un tipo y usa el ejemplo del ciclo del agua.')?></p>
<?php endif ?>
<?php if ($landing): ?><form id="create" method="post"><?=token()?><?php endif ?>
<nav class="create-progress" aria-label="<?=t('Creation progress','Progreso de creación')?>" hidden>
<?php foreach([t('Topic','Tema'),t('Refine','Ajustes'),t('Theme','Diseño')] as $i=>$step): ?>
<button type="button" data-create-go="<?=$i+1?>"><span><?=$i+1?></span> <b><?=e($step)?></b></button>
<?php endforeach ?></nav>
<?php if ($workspace): ?></div><?php endif ?>
<?php $continuation=$workspace && isset($_GET['continue']) ? nextLesson((int)$_GET['continue'],(int)$user['id']) : null; ?>
<?php if ($continuation): ?><p class="notice" id="continue-plan" data-plan="<?=e(encode($continuation))?>"><?=t('Following','A continuación de')?> <strong><?=e($continuation['title'])?></strong></p><?php endif ?>
<fieldset data-create-stage="1"><legend><?=t('Resource type','Tipo de recurso')?></legend>
<button id="type-switch" type="button" hidden aria-expanded="false" aria-controls="resource-types">
<span></span><small><?=t('Change type','Cambiar tipo')?></small><?=icon('down')?></button>
<div class="types" id="resource-types">
<?php foreach ($types as $code=>$name): if(!$user && privateResourceType($code)) continue; ?>
<label class="type <?=$code?>"><input type="radio" name="type" value="<?=$code?>" <?=$code==='lesson'?'checked':''?>>
<img alt="" src="<?=e(url("assets/".resourceIcon($code).".svg"))?>"><div class="type-copy"><b><?=e($name)?></b><small><?=e($subtitles[$code])?></small></div><span class="type-check"><?=icon('check')?></span></label>
<?php endforeach ?>
</div></fieldset>
<section class="panel create">
<div data-create-stage="1">
<div class="topic-head"><label id="topic-label" for="topic"><?=t('Topic','Tema')?></label>
<button class="idea" type="button" id="idea"><?=icon('shuffle').t('Suggest a topic','Sugerir tema')?></button></div>
<div class="topic-box"><textarea id="topic" name="topic" rows="2" required maxlength="500" placeholder="<?=t('What would you like to teach? e.g. The water cycle','¿Qué quieres enseñar? Por ejemplo, el ciclo del agua')?>"></textarea>
<?php if (PHP_SAPI==='cli-server'&&!empty(CFG['DEV_AI_REPLAY'])): ?>
<div class="actions local-sample-actions"><button type="button" id="local-use-sample" class="soft" data-science="<?=array_search('Science',array_keys(SUBJECTS),true)?>"><?=t('Use a saved Water cycle sample','Usar un ejemplo guardado del ciclo del agua')?></button><small><?=$user?t('Local replay · 0 tokens','Prueba local · 0 tokens'):t('Reading, posters, cards, quizzes, series and more.','Lectura, pósteres, tarjetas, evaluaciones, series y más.')?></small></div>
<?php endif ?>
<div class="topic-examples" aria-label="<?=t('Example topics','Temas de ejemplo')?>">
<?php foreach([t('Water cycle for 3rd grade','Ciclo del agua para 3.º de primaria'),t('Introduction to fractions','Introducción a las fracciones'),t('Parts of a plant','Partes de una planta')] as $example): ?><button type="button" data-topic-example="<?=e($example)?>"><?=e($example)?></button><?php endforeach ?>
</div></div>
<div class="columns">
<?php
$subjects=$lang==='es'?array_values(SUBJECTS):array_keys(SUBJECTS);
$grades=[t('Preschool','Preescolar'),t('Kindergarten','Kínder')];
for ($i=1;$i<=12;$i++) $grades[]=t("Grade $i","Grado $i");
$grades[]=t('College','Universidad');
$grades[]=t('Adult learners','Adultos');
foreach (['subject'=>['book',t('Subject','Asignatura'),t('Select subject','Elige asignatura'),$subjects],
    'grade'=>['cap',t('Grade / level','Grado / nivel'),t('Select grade','Elige grado'),$grades],
    'language'=>['globe',t('Resource language','Idioma del recurso'),'', ['en'=>t('English','Inglés'),'es'=>t('Spanish','Español')]]] as $key=>[$symbol,$label,$hint,$options]): ?>
<label><?=$label?><span class="select"><?=icon($symbol)?><select name="<?=$key?>" required>
<?php if ($hint): ?><option disabled selected value=""><?=$hint?></option><?php endif ?>
<?php foreach ($options as $v=>$text): ?><option value="<?=$v?>" <?=$v===$lang?'selected':''?>><?=$text?></option><?php endforeach ?>
<?php if ($hint): ?><option value="other"><?=t('Other','Otro')?></option><?php endif ?>
</select><?=icon('down')?></span>
<?php if ($hint): ?><input name="<?=$key?>Text" hidden maxlength="60" aria-label="<?=$label?>"><?php endif ?></label>
<?php endforeach ?>
<label data-for-types="lesson series"><?=t('Duration (minutes)','Duración (minutos)')?><input type="number" name="duration" value="45" min="10" max="180" required></label>
<?php if ($landing): ?></div><?php endif ?>
<label data-for-types="lesson series worksheet quiz reading"><?=t('Reading level','Nivel de lectura')?><select name="reading_level">
<option value=""><?=t('Same as grade','Igual al grado')?></option>
<?php foreach($grades as $grade): ?><option value="<?=e($grade)?>"><?=e($grade)?></option><?php endforeach ?>
</select></label>
<?php if ($workspace): ?></div><div class="level-options"><?php endif ?>
<div class="plan-options">
<label data-for-types="series"><?=t('Lessons in series','Clases de la serie')?><input name="unit_count" type="number" min="2" max="25" value="3"></label>
<label data-for-types="lesson series"><?=t('Teaching slides per lesson','Diapositivas por clase')?><input name="slide_count" required type="number" min="1" max="35" value="10"></label></div>
<?php if ($workspace): ?></div><details class="extra objectives"><summary><?=icon('target').t('Instructions and objectives','Instrucciones y objetivos')?><?=icon('down')?></summary><?php endif ?>
<label><?=t('Additional instructions or learning objectives','Instrucciones adicionales u objetivos de aprendizaje')?><textarea name="objective" rows="2" maxlength="800"></textarea></label>
<?php if ($workspace): ?></details><?php endif ?>
<p id="communication-hint" hidden><?=t('Describe the situation and evidence without names or student identifiers. This creates a private editable draft. Review it before sending.','Describe la situación y las evidencias sin nombres ni identificadores de estudiantes. Se crea un borrador privado y editable. Revísalo antes de enviarlo.')?></p>
<details class="extra sources"><summary><?=icon('sliders').t('Add source material','Añadir material de referencia')?><?=icon('down')?></summary>
<?php if($user): ?>
<?php $sourceLessons=sql("SELECT id,title,brief FROM resources WHERE user_id=? AND JSON_UNQUOTE(JSON_EXTRACT(brief,'$.type')) IN ('lesson','series') ORDER BY (id=?) DESC, updated_at DESC,id DESC LIMIT 250",[$user['id'],$continuation['id']??0])->fetchAll(); ?>
<?php if($sourceLessons): ?><label><?=t('Use an existing lesson or series','Usar una clase o serie existente')?><select name="source_resource"><option value=""><?=t('Start from a topic','Empezar con un tema')?></option>
<?php foreach($sourceLessons as $saved): $meta=json_decode($saved['brief'],true); ?>
<option value="<?=(int)$saved['id']?>" data-topic="<?=e(mb_substr($saved['title'],0,500))?>" data-subject="<?=e($meta['subject'])?>" data-grade="<?=e($meta['grade'])?>" data-language="<?=e($meta['language'])?>" data-standard="<?=e($meta['standard']??'')?>"><?=e($saved['title'])?></option>
<?php endforeach ?></select></label><?php endif ?>
<?php endif ?>
<div class="video-import" data-for-types="lesson series worksheet quiz booklet organiser poster rubric flashcards reading song">
<label>YouTube<input type="url" name="video_url" placeholder="https://youtu.be/…" autocomplete="off"></label>
<small><?=t('A link alone adds a video to the first lesson slide. Import or paste the transcript to teach from the video.','El enlace solo añade el video a la primera diapositiva. Importa o pega la transcripción para usar su contenido.')?></small>
<div class="actions">
<?php if ($user && transcriptEnabled()): ?><button class="soft" type="button" data-captions="public"><?=t('Import public captions','Importar subtítulos públicos')?></button>
<?php if ((CFG['SUPADATA_ALLOW_TRANSCRIPTION']??false)===true): ?><button class="soft" type="button" data-captions="transcribe"><?=t('Transcribe video','Transcribir video')?></button><?php endif ?>
<small><?=t('Public imports send the video link to Supadata. Only import material you have permission to use.','La importación pública envía el enlace a Supadata. Importa solo material que tengas permiso de usar.')?></small>
<?php endif ?>
<?php if ($user && cloudGoogleEnabled('youtube')): ?><button class="soft" type="button" data-captions="youtube"><?=t('Import from my YouTube channel','Importar de mi canal de YouTube')?></button>
<small><?=t('Requires caption editing access. Google requests channel permissions. Planea tu Clase only reads captions.','Requiere permiso para editar subtítulos. Google pide acceso al canal. Planea tu Clase solo lee los subtítulos.')?></small><?php endif ?>
</div><p role="status" id="caption-status"></p></div>
<label><?=t('Import PDF, Word, PowerPoint, text or subtitles (SRT/VTT)','Importar PDF, Word, PowerPoint, texto o subtítulos (SRT/VTT)')?><input id="source-file" type="file" accept=".pdf,.docx,.pptx,.txt,.vtt,.srt"></label>
<label><?=t('Import article URL','Importar URL de artículo')?><input id="source-url" type="url"><button id="source-fetch" type="button" class="soft"><?=t('Extract text','Extraer texto')?></button></label>
<label><?=t('Source text','Texto de referencia')?><textarea name="source" rows="5" maxlength="10000"></textarea></label>
<p><?=t('Only include material you may share with the AI provider. Leave out student information.','Incluye solo contenido que puedas compartir con el proveedor de IA. Omite los datos de estudiantes.')?></p>
</details></div>
<section data-create-stage="2">
<h2 id="create-refine-title"><?=t('Refine your resource','Ajusta tu recurso')?></h2>
<div class="plan-options"><label data-for-types="worksheet"><?=t('Number of questions','Número de preguntas')?><input name="worksheet_count" type="number" min="1" max="30" value="5"></label>
<label data-for-types="quiz"><?=t('Number of questions','Número de preguntas')?><select name="question_count"><?php foreach(range(5,35,5) as $n): ?><option value="<?=$n?>" <?=$n===10?'selected':''?>><?=$n?> <?=t('questions','preguntas')?></option><?php endforeach ?></select></label>

<label data-for-types="lesson series"><?=t('Class activity','Actividad en clase')?><select name="activity_format">
<?php foreach(['auto'=>t('Choose automatically','Elegir automáticamente'),'starter'=>t('Starter','Actividad inicial'),'debate'=>t('Debate','Debate'),'ranking'=>t('Ranking','Jerarquización'),'creative writing'=>t('Creative writing','Escritura creativa'),'think pair share'=>t('Think, pair, share','Piensa, conversa y comparte'),'group investigation'=>t('Group investigation','Investigación en equipo'),'matching'=>t('Matching','Relacionar'),'plenary'=>t('Plenary','Puesta en común')] as $value=>$name): ?><option value="<?=e($value)?>"><?=e($name)?></option><?php endforeach ?>
</select></label></div>
<small data-for-types="lesson series"><?=t('Long lessons may exceed the configured output limit.','Las clases largas pueden superar el límite de generación configurado.')?></small>

<div class="lesson-planning" data-for-types="lesson series quiz">
<label data-for-types="lesson series"><?=t('Lesson framework','Modelo de enseñanza')?>
<select name="framework">
<option value="auto"><?=t('Choose automatically','Elegir automáticamente')?></option>
<option value="gradual_release"><?=t('I do, we do, you do','Yo hago, hacemos, tú haces')?></option>
<option value="5e"><?=t('5E learning cycle','Ciclo de aprendizaje 5E')?></option>
<option value="inquiry"><?=t('Inquiry and evidence','Indagación y evidencias')?></option>
</select></label>
<label><?=t('Key vocabulary','Vocabulario clave')?><input name="key_terms" maxlength="500" placeholder="<?=t('Separate terms with commas','Separa los términos con comas')?>"></label>
<label><?=t('Outline (optional)','Esquema (opcional)')?><textarea name="outline" maxlength="2400" rows="4" placeholder="<?=t('List the ideas you want to cover in order','Anota en orden las ideas que quieres abordar')?>"></textarea></label>
<?php if($user): ?><button class="soft" type="button" id="draft-outline"><?=t('Draft outline with AI · 1 generation','Crear esquema con IA · 1 generación')?></button><?php endif ?>
<small data-for-types="lesson series"><?=t('Each lesson includes objectives and vocabulary. You also get a worksheet and quiz.','Cada clase incluye objetivos y vocabulario. También recibirás una hoja de trabajo y una evaluación.')?></small>
</div>
<fieldset class="quiz-types" data-for-types="quiz"><legend><?=t('Question types','Tipos de preguntas')?></legend>
<div class="quiz-type-grid">
<?php foreach(quizQuestionTypes() as $kind=>$label): ?>
<label><input type="checkbox" name="quiz_types[]" value="<?=e($kind)?>" <?=in_array($kind,['poll','short'],true)?'':'checked'?>><?=e($label)?></label>
<?php endforeach ?></div><small id="quiz-type-message" role="status"></small></fieldset>
<label class="toggle" data-for-types="lesson series"><input type="checkbox" name="activity_slides" value="yes"><?=t('Add two activity slides per lesson after the teaching slides','Agregar dos diapositivas de actividades después de cada clase')?></label>
<label class="toggle" id="include-song"><input type="checkbox" name="song" value="yes"><?=t('Include a song or chant for each lesson','Incluir una canción o canto en cada clase')?></label>
<label data-for-types="worksheet"><?=t('Worksheet template','Plantilla de hoja de trabajo')?><select name="template"><?php foreach(worksheetTemplates() as $value=>$label): ?><option value="<?=e($value)?>"><?=e($label)?></option><?php endforeach ?></select></label>
<label><?=t('Differentiation profile','Perfil de diferenciación')?><select name="profile"><?php foreach(differentiationProfiles() as $value=>$label): ?><option value="<?=e($value)?>"><?=e($label)?></option><?php endforeach ?></select></label>
<label><?=t('Curriculum standard','Estándar curricular')?><select name="standard"><option value=""><?=t('None','Ninguno')?></option><?php foreach(curriculumStandards() as $value=>$entry): ?><option value="<?=e($value)?>"><?=e($entry[0])?></option><?php endforeach ?></select></label>
<details class="panel"><summary><?=t('SEP / NEM and classroom context','SEP / NEM y contexto del aula (opcional)')?></summary>
<div class="plan-options">
<?php
$contextLabels=[
    'Fase'=>t('Phase','Fase'),
    'Campo formativo'=>t('Learning field','Campo formativo'),
    'Metodología didáctica'=>t('Teaching method','Metodología didáctica'),
    'Aprendizaje basado en proyectos (ABP)'=>t('Project-based learning (PBL)','Aprendizaje basado en proyectos (ABP)'),
    'Aprendizaje Servicio'=>t('Service learning','Aprendizaje Servicio'),
    'Clase tradicional'=>t('Traditional lesson','Clase tradicional'),
    'Pizarrón y cuaderno'=>t('Board and notebook','Pizarrón y cuaderno'),
    'Proyector o TV'=>t('Projector or TV','Proyector o TV'),
    'Internet y tabletas'=>t('Internet and tablets','Internet y tabletas'),
    'Rezago'=>t('Learning gaps','Rezago'),
    'TDAH'=>t('ADHD','TDAH'),
    'Discapacidad visual'=>t('Visual impairment','Discapacidad visual'),
    'Discapacidad motriz'=>t('Motor impairment','Discapacidad motriz'),
    'Altas capacidades'=>t('High ability','Altas capacidades'),
    'Lenguajes'=>t('Languages','Lenguajes'),
    'Saberes y pensamiento científico'=>t('Scientific knowledge and thinking','Saberes y pensamiento científico'),
    'Ética, naturaleza y sociedades'=>t('Ethics, nature and societies','Ética, naturaleza y sociedades'),
    'De lo humano y lo comunitario'=>t('Human and community development','De lo humano y lo comunitario'),
];
foreach(classroomOptions() as $key=>[$label]): ?>
<label><?=e($contextLabels[$label])?><select name="<?=$key?>"><option value="">—</option>
<?php foreach(array_slice(classroomOptions()[$key],1) as $option): ?><option value="<?=e($option)?>"><?=e($contextLabels[$option]??$option)?></option><?php endforeach ?>
</select></label>
<?php endforeach ?>
<label><?=t('Content','Contenido')?> <textarea name="nem_content" maxlength="500"></textarea></label>
<label><?=t('PDA · Learning development process','PDA · Proceso de desarrollo de aprendizaje')?><textarea name="pda" maxlength="800"></textarea></label>
<label><?=t('Class size','Tamaño del grupo')?><input type="number" name="class_size" min="1" max="999"></label>
<label><?=t('School year','Ciclo escolar')?><input name="school_year" maxlength="24" placeholder="2026-2027"></label>
<label><?=t('Group','Grupo')?><input name="class_group" maxlength="40" placeholder="3° B"></label>
</div>
<?php foreach(classroomSupports() as $key=>$label): ?>
<?php if($key==='board_notebook' || $key==='learning_gap'): ?><h3><?=$key==='board_notebook'?t('Available resources','Recursos disponibles'):t('Adaptations / UDL','Adecuaciones / DUA')?></h3><?php endif ?>
<label class="toggle"><input type="checkbox" name="<?=$key?>" value="yes"><?=e($contextLabels[$label])?></label>
<?php endforeach ?>
</details>

</section>
<section data-create-stage="3">
<h2><?=t('Choose a theme','Elige un diseño')?></h2>
<div class="resource-art-style">
<label for="resource-image-style"><?=t('Image style','Estilo de imágenes')?></label>
<div class="art-style-controls">
<select id="resource-image-style" name="illustration_style" aria-describedby="image-style-hint"><?php foreach(artStyleChoices() as $id=>$label): ?><option value="<?=e($id)?>"><?=e($label)?></option><?php endforeach ?></select>
<div class="art-style-samples">
<?php foreach(allowedArtStyles() as $style): $sample=ART_COLLECTIONS[$style]; ?>
<img data-style-example="<?=$style?>" width="64" height="48" style="border-radius:8px;object-fit:cover" src="<?=e(url('assets/lesson-art/'.$sample[2].'.jpg'))?>" alt="<?=e(t($sample[0],$sample[1]))?>" title="<?=e(t($sample[0],$sample[1]))?>">
<?php endforeach ?>
</div></div>
<small id="image-style-hint"><?=t('Automatic uses any available style. With a specific style, topics without a match have no image.','En automático se usa cualquier estilo disponible. Si eliges uno, los temas sin coincidencias quedan sin imagen.')?></small>
</div>
<div class="resource-theme-options" role="group" aria-label="<?=t('Resource theme','Diseño del recurso')?>">
<?php $resourceDesigns=resourceDesigns(); foreach(THEMES as $key=>$colors): $design=$resourceDesigns[$key]; ?>
<label class="resource-theme-choice" data-resource-design="<?=e($key)?>" style="--theme-ink:#<?=$colors[0]?>;--theme-accent:#<?=$colors[1]?>;--theme-paper:#<?=$colors[2]?>;--theme-highlight:#<?=$colors[3]?>">
<input type="radio" name="resource_theme" aria-label="<?=e($design['name'])?>" value="<?=e($key)?>" data-theme-font="<?=e($design['font'])?>" <?=$key==='grove'?'checked':''?>>
<span class="resource-theme-preview"><b><?=e($design['name'])?></b><span><?=t('Sample text','Texto de ejemplo')?></span><i><?=t('Key idea','Idea clave')?></i></span>
<small><?=e($design['description'])?></small></label>
<?php endforeach ?></div>
<fieldset class="font-picker"><legend><?=t('Font','Tipografía')?></legend><div class="font-preview-grid">
<?php foreach(RESOURCE_FONTS as $key=>$font): ?><label>
<input type="radio" name="resource_font" value="<?=e($key)?>" <?=$key===RESOURCE_DESIGNS['grove'][4]?'checked':''?>>
<span class="font-sample" style="font-family:<?=e($font)?>">Aa Bb 123</span><span><?=e($font)?></span>
</label><?php endforeach ?></div></fieldset>
</section>


<details><summary><?=t('What counts as a generation?','¿Qué consume una generación?')?></summary><p><?=e(quotaGuide())?></p></details>
<div class="bottom create-bottom">
<button class="soft" type="button" id="create-back" hidden><?=t('Back','Atrás')?></button>
<?=quota()?>
<button class="soft" type="button" hidden id="plan-settings"><?=icon('sliders').t('Advanced options','Ajustes avanzados')?></button>
<button class="primary" type="submit" hidden id="quick-plan"><?=icon('spark').t('Generate lesson','Generar clase')?></button>
<button class="primary" type="button" id="create-next" hidden><?=t('Continue','Continuar')?><?=icon('arrow')?></button>
<button class="primary" type="submit" id="create-generate"><?=icon('spark').t('Generate','Generar')?></button>
</div>
</section>
</form>
<?php
if ($workspace) onboarding($user);
resourceShowcase();
if ($workspace) homepageExamples($lang,$appearance);
if ($landing): ?>
<section id="pricing">
<div class="home-label"><?=icon('crown').t('Pricing','Precios')?></div>
<h2><?=t('Choose your plan','Elige tu plan')?></h2>
<?php pricingCards($user); ?>
</section>
<?php endif;
?>
<?php elseif ($auth): ?>
<section class="panel auth">
<img src="<?=e(url('assets/lesson.svg'))?>" alt="" width="76"><h1><?=$register?$signup:t('Welcome back','Te damos la bienvenida')?></h1>
<?php if (!empty($aulaReturn)):
    $returnActivity=aulaCatalog()[explode('?',substr($aulaReturn,strlen('recursos/')),2)[0]];
?>
<p><?=t('You’ll return to','Volverás a')?> <strong lang="es">«<?=e($returnActivity['title'])?>»</strong>.</p>
<p><?=$returnActivity['free']?t('Download all 30 free activities without using AI credits. No card needed.','Descarga las 30 actividades gratuitas sin gastar créditos de IA. Sin tarjeta.'):t('This activity requires Pro or Max.','Esta actividad requiere Pro o Max.')?></p>
<?php else: ?>
<p><?=$register?freeOffer().' '.t('No card needed.','Sin tarjeta.'):t('Sign in to access your saved resources and continue creating.','Inicia sesión para acceder a tus recursos guardados y seguir creando.')?></p>
<?php endif ?>
<?php if (googleEnabled()): ?>
<form action="<?=e(url('auth/google'.$next))?>" method="post"><?=token()?><button class="soft"><?=t('Continue with Google','Continuar con Google')?></button></form>
<?php endif ?>
<?php if ($error): ?><p role="alert"><?=e($error)?></p><?php endif ?>
<form method="post"><?=token()?>
<label><?=t('Email','Correo electrónico')?><input type="email" autocomplete="email" required name="email" maxlength="254" value="<?=e($_POST['email']??'')?>"></label>
<label><?=t('Password','Contraseña')?><?php if($register): ?><small><?=t('10+ characters · max 72 bytes','10+ caracteres · máx. 72 bytes')?></small><?php endif ?><input type="password" required minlength="10" maxlength="72" name="password" autocomplete="<?=$register?'new':'current'?>-password"></label>
<button class="primary"><?=$register?$signup:$signin?></button>
</form>
<a href="<?=e(url(($register?'signin':'register').$next))?>"><?=$register?t('Already registered? Sign in','¿Ya tienes cuenta? Inicia sesión'):t('New here? Create a free account','¿Primera vez? Crea una cuenta gratis')?></a>
</section>
<?php elseif ($page==='teach'): ?>
<section class="intro"><div><h1><?=t('Live classes and reports','Clases en vivo e informes')?></h1>
<p><?=t('Choose a saved resource and select Teach live to start a class.','Elige un recurso guardado y selecciona Clase en vivo para comenzar.')?></p></div>
<a class="primary" href="<?=e(url('library'))?>"><?=icon('library').t('Choose a resource','Elegir recurso')?></a></section>
<div class="class-reports">
<?php $rooms=sql('SELECT id,title,started,report IS NOT NULL AS finished FROM live_rooms WHERE teacher=? ORDER BY started DESC',[$user['id']]);
$hasRooms=false;
foreach ($rooms as $item): $hasRooms=true; ?>
<a class="panel live-row" href="?room=<?=(int)$item['id']?>">
<div><strong><?=e($item['title'])?></strong><small><?=e($item['started'])?> UTC</small></div>
<span><?=($item['finished']?t('Report','Informe'):t('Resume','Continuar')).icon('arrow')?></span></a>
<?php endforeach ?>
</div>
<?php if (!$hasRooms): ?><section class="panel empty"><img width="84" src="<?=e(url('assets/lesson.svg'))?>" alt="">
<h2><?=t('No classes yet','Aún no hay clases')?></h2>
<p><?=t('Your class reports will appear here after you teach live.','Aquí verás los informes de tus clases en vivo.')?></p></section><?php endif ?>
<?php elseif ($page==='recursos'): require __DIR__.'/recursos/view.php'; ?>
<?php elseif ($page==='tools'): require __DIR__.'/class-tools.php'; ?>
<?php elseif ($page==='library'):
$q=mb_substr(trim((string)($_GET['q']??'')),0,150);
$pg=max(1,min(100000,(int)($_GET['p']??1)));
$filter=is_string($_GET['type']??null) && isset($types[$_GET['type']])?$_GET['type']:'';
$order=($_GET['order']??'')==='title'?'title':'updated_at DESC';
$selectedFacets=[];
$facets=['school_year'=>t('School year','Ciclo escolar'),'class_group'=>t('Group','Grupo'),'subject'=>t('Subject','Asignatura')];
$where="user_id=? AND (LOCATE(?,title)>0 OR LOCATE(?,JSON_EXTRACT(brief,'$.topic','$.subject'))>0)";
$args=[$user['id'],$q,$q];
if ($filter!=='') {
    $where.=" AND JSON_UNQUOTE(JSON_EXTRACT(brief,'$.type'))=?";
    $args[]=$filter;
}
foreach($facets as $field=>$label) {
    $selection=is_string($_GET[$field]??null)?trim($_GET[$field]):'';
    if ($selection==='') continue;
    $where.=" AND JSON_UNQUOTE(JSON_EXTRACT(brief,'$.$field'))=?";
    $selectedFacets[$field]=$selection;
    $args[]=$selection;
}
// Keep the library available during an upgrade before folders.sql is applied.
$folders=null;
try {
    $folders=sql('SELECT id,name FROM forge_folders WHERE user_id=? ORDER BY name',[$user['id']])->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $error) {
    if ((int)($error->errorInfo[1]??0)!==1146) throw $error;
}
$folder=(int)($_GET['folder']??0);
if (!isset($folders[$folder])) $folder=0;
if ($folder) {
    $where.=' AND id IN (SELECT resource_id FROM forge_filing WHERE folder_id=?)';
    $args[]=$folder;
}
$filing=$folders?'(SELECT folder_id FROM forge_filing WHERE resource_id=resources.id)':'NULL';
$rows=sql("SELECT id,title,brief,updated_at,version,$filing AS folder_id FROM resources WHERE $where ORDER BY $order,id DESC LIMIT 25 OFFSET ".(($pg-1)*24),$args)->fetchAll(); ?>
<div class="intro"><h1><?=$title?></h1><div class="actions"><a class="soft" href="<?=e(url('teach'))?>"><?=icon('broadcast').t('Live classes and reports','Clases en vivo e informes')?></a><a class="primary" href="<?=e(url())?>"><?=icon('plus').$nav[''][1]?></a></div></div>
<?php $units=sql("SELECT id,title,JSON_UNQUOTE(JSON_EXTRACT(brief,'$.language')) AS lang FROM resources WHERE user_id=? AND JSON_UNQUOTE(JSON_EXTRACT(brief,'$.type'))='lesson' ORDER BY updated_at DESC,id DESC LIMIT 250",[$user['id']])->fetchAll();
if(count($units)>1): ?>
<details class="panel series-builder"><summary><?=icon('library')?><?=t('Build a series from saved lessons','Crear una serie con clases guardadas')?></summary>
<p><?=t('Add 2–25 lessons in the same language, in teaching order. The first sets the grade, subject and design. The last supplies the worksheet and quiz. Originals stay intact. No credits used.','Añade de 2 a 25 clases en el mismo idioma, en el orden deseado. La primera define el grado, la asignatura y el diseño. La última aporta la hoja de trabajo y la evaluación. Conservas los originales y no gastas créditos.')?></p>
<form id="assemble">
<label><?=t('Series title','Título de la serie')?><input name="title" required maxlength="250"></label>
<label><?=t('Choose a lesson','Elige una clase')?><select name="lesson"><option value=""><?=t('Recently edited lessons','Clases recientes')?></option>
<?php foreach($units as $unit): ?><option value="<?=intval($unit['id'])?>"><?=e(strtoupper($unit['lang']).' · '.$unit['title'])?></option><?php endforeach ?></select></label>
<ol aria-live="polite"></ol><button class="primary" disabled><?=t('Save new series','Guardar nueva serie')?></button>
</form></details>
<?php endif ?>
<?php if($folders!==null): ?>
<div class="actions folder-strip">
<a class="soft" href="?<?=e(http_build_query(array_diff_key($_GET,['folder'=>1,'p'=>1])))?>" <?=$folder===0?'aria-current="page"':''?>><?=t('All resources','Todos los recursos')?></a>
<?php foreach($folders as $key=>$name): ?>
<a class="soft" href="?<?=e(http_build_query(['folder'=>$key]+array_diff_key($_GET,['p'=>1])))?>" <?=$key===$folder?'aria-current="page"':''?>><?=icon('folder').e($name)?></a>
<?php endforeach ?>
<button type="button" class="soft" id="new-folder"><?=t('+ New folder','+ Nueva carpeta')?></button>
</div>
<dialog id="filing">
<form method="dialog">
<h2><?=t('Move to folder','Mover a carpeta')?></h2>
<label><?=t('Folder','Carpeta')?><select name="folder">
<option value="0"><?=t('No folder','Sin carpeta')?></option>
<?php foreach($folders as $key=>$name): ?><option value="<?=$key?>"><?=e($name)?></option><?php endforeach ?>
</select></label>
<div class="actions"><button class="soft" value="cancel"><?=t('Cancel','Cancelar')?></button><button class="primary" value="move"><?=t('Move','Mover')?></button></div>
</form>
</dialog>
<?php endif ?>
<form class="search library-search" role="search">
<div class="plan-options" style="grid-column:1/-1">
<?php foreach($facets as $field=>$label): ?>
<label><?=e($label)?><input name="<?=$field?>" maxlength="90" value="<?=e(is_string($_GET[$field]??null)?$_GET[$field]:'')?>"></label>
<?php endforeach ?>
</div>
<input type="hidden" name="folder" value="<?=$folder?>">
<div class="query-field"><?=icon("search")?><input type="search" name="q" aria-label="<?=t('Search','Buscar')?>" value="<?=e($q)?>" placeholder="<?=t('Search library','Buscar en biblioteca')?>"></div><button class="soft"><?=t('Search','Buscar')?></button>
<select name="type" aria-label="<?=t('Resource type','Tipo de recurso')?>"><option value=""><?=t('All types','Todos los tipos')?></option><?php foreach($types as $code=>$name): ?><option value="<?=e($code)?>" <?=$filter===$code?'selected':''?>><?=e($name)?></option><?php endforeach ?></select>
<select name="order" aria-label="<?=t('Sort by','Ordenar por')?>"><option value="recent"><?=t('Recently edited','Edición reciente')?></option><option value="title" <?=$order==='title'?'selected':''?>><?=t('Title A–Z','Título A–Z')?></option></select>
</form>
<?php if (!$rows): ?>
<section class="empty panel"><img width="96" alt="" src="<?=e(url('assets/series.svg'))?>"><h2><?=($q||$filter||$folder||$selectedFacets)?t('No matching resources','Sin resultados'):t('Your first resource starts here','Aquí empieza tu primer recurso')?></h2><a href="<?=e(url(($q||$filter||$folder||$selectedFacets)?'library':''))?>"><?=($q||$filter||$folder||$selectedFacets)?t('Clear search','Borrar búsqueda'):$nav[''][1]?></a></section>
<?php endif ?>
<div class="cards library-cards"><?php $usedArt=[]; foreach (array_slice($rows,0,24) as $r):
$b=json_decode($r['brief'],true);
$coverData=['title'=>$r['title'],'illustration_style'=>'editorial'];
$cover=privateResourceType($b['type'])?null:documentArt($b,$coverData);
if ($cover) {
    $cover=relatedLessonArt($cover,$coverData,$usedArt,true);
    countLessonArt($usedArt,$cover);
}
$typeIcon=url('assets/'.resourceIcon($b['type']).'.svg');
?>
<article class="panel"><a class="library-open" href="<?=e(url('edit/'.$r['id']))?>">
<div class="library-cover"><?php if ($cover): ?><img loading="lazy" src="<?=e(url('assets/lesson-art/'.$cover.'.jpg'))?>" alt=""><?php else: ?><img class="cover-symbol" src="<?=e($typeIcon)?>" alt=""><?php endif ?></div>
<small><img src="<?=e($typeIcon)?>" alt="" width="24"><?=$types[$b['type']]?> · <?=e(strtoupper($b['language']))?></small><h2><?=e($r['title'])?></h2></a>
<p><?=e(implode(' · ',array_filter([subjectName($b['subject']),gradeLabel($b['grade']),$b['school_year']??'', $b['class_group']??''])))?></p>
<?php if(isset($r['folder_id'],$folders[$r['folder_id']])): ?><small><?=t('Folder','Carpeta')?> · <?=e($folders[$r['folder_id']])?></small><?php endif ?><time datetime="<?=e(substr($r['updated_at'],0,10))?>"><?=t('Edited','Edición')?> <?=e(substr($r['updated_at'],0,10))?></time>
<div class="actions" data-id="<?=$r['id']?>" data-version="<?=$r['version']?>" data-folder="<?=intval($r['folder_id'])?>">
<a class="soft" href="<?=e(url('edit/'.$r['id'].'#export'))?>"><?=icon('download').t('Export','Exportar')?></a>
<?php if(!privateResourceType($b['type'])): ?><a href="<?=e(url('teach?resource='.$r['id']))?>"><?=icon('broadcast').t('Teach live','Clase en vivo')?></a><?php endif ?>
<?php if (in_array($b['type'],['lesson','series'],true)): ?><a class="soft" href="<?=e(url('?continue='.$r['id'].'#create'))?>"><?=t('Next lesson','Siguiente clase')?></a><?php endif ?>
<details class="library-menu" name="library-actions"><summary aria-label="<?=e(t('More actions for ','Más acciones para ').$r['title'])?>"><?=icon('more')?></summary>
<div>
<button data-action="rename"><?=icon('pencil').t('Rename','Renombrar')?></button>
<?php if($folders): ?><button data-action="move"><?=icon('folder').t('Move','Mover')?></button><?php endif ?>
<button data-action="duplicate"><?=icon('copy').t('Duplicate','Duplicar')?></button>
<button class="delete" data-action="delete"><?=icon('trash').t('Delete','Eliminar')?></button>
</div></details></div></article>
<?php endforeach ?></div>
<div class="actions"><?php foreach ([-1,1] as $dir) if ($dir<0?$pg>1:count($rows)>24): ?><a class="soft" href="?<?=e(http_build_query($selectedFacets))?>&amp;q=<?=rawurlencode($q)?>&amp;type=<?=e($filter)?>&amp;order=<?=$order==='title'?'title':'recent'?>&amp;folder=<?=$folder?>&amp;p=<?=$pg+$dir?>"><?=$dir<0?t('Previous','Anterior'):t('Next','Siguiente')?></a><?php endif ?></div>
<?php elseif ($page==='upgrade'): ?><h1><?=t('Choose your plan','Elige tu plan')?></h1><?php pricingCards($user); ?>
<?php elseif (str_starts_with($page,'gallery')): ?>
<?php
$query=mb_substr(trim((string)($_GET['q']??'')),0,100);
$filter=is_string($_GET['type']??null) && isset($types[$_GET['type']]) ? $_GET['type'] : '';
?>
<?php
$gradeFilter=is_string($_GET['grade']??null)?$_GET['grade']:'';
$subjectFilter=is_string($_GET['subject']??null)?$_GET['subject']:'';
$galleryGrades=$gallerySubjects=[];
foreach(exampleCatalog() as $entry) {
    $meta=$entry['brief'];
    if ($meta['language']!==$lang) continue;
    $galleryGrades[]=gradeLabel($meta['grade']);
    $gallerySubjects[]=subjectName($meta['subject']);
}
?>
<div class="intro gallery-heading">
  <h1><?=t('Resource gallery','Galería de recursos')?></h1>
</div>
<form method="get" class="search gallery-search" role="search">
  <div class="query-field"><?=icon('search')?><input type="search" name="q" placeholder="<?=t('Search resources','Buscar recursos')?>" aria-label="<?=t('Search published resources','Buscar recursos publicados')?>" value="<?=e($query)?>" maxlength="100"></div>
  <select name="type" aria-label="<?=t('Resource type','Tipo de recurso')?>">
    <option value=""><?=t('All types','Todos los tipos')?></option>
    <?php foreach($types as $code=>$name): ?><option value="<?=e($code)?>" <?=$filter===$code?'selected':''?>><?=e($name)?></option><?php endforeach ?>
  </select>
  <?php foreach (['grade'=>[t('All grades','Todos los grados'),$galleryGrades,$gradeFilter],
      'subject'=>[t('All subjects','Todas las materias'),$gallerySubjects,$subjectFilter]] as $field=>[$label,$options,$selected]): ?>
  <select name="<?=$field?>" aria-label="<?=e($label)?>">
    <option value=""><?=e($label)?></option>
    <?php foreach (array_unique($options) as $option): ?><option <?=$selected===$option?'selected':''?>><?=e($option)?></option><?php endforeach ?>
  </select>
  <?php endforeach ?>
  <button class="soft"><?=t('Search','Buscar')?></button>
  <?php if ($query!=='' || $filter!=='' || $gradeFilter!=='' || $subjectFilter!==''): ?><a class="clear-gallery" href="<?=e(url('gallery/'.$lang))?>"><?=t('Clear filters','Limpiar filtros')?></a><?php endif ?>
</form>
<div class="cards gallery-results">
<?php
$shown=galleryCards($lang,$query,0,$filter,$gradeFilter,$subjectFilter);
$listed=sql("SELECT r.title,r.brief,s.token FROM forge_shares s JOIN resources r ON r.id=s.resource_id
    WHERE s.listed=1 AND JSON_UNQUOTE(JSON_EXTRACT(r.brief,'$.language'))=?
    AND (CHAR_LENGTH(?)=0 OR LOCATE(?,r.title)>0)
    AND (?='' OR JSON_UNQUOTE(JSON_EXTRACT(r.brief,'$.type'))=?)
    ORDER BY s.created_at DESC LIMIT 60",[$lang,$query,$query,$filter,$filter]);
foreach($listed as $entry):
    $sharedBrief=json_decode($entry['brief'],true);
    if (($gradeFilter!=='' && gradeLabel($sharedBrief['grade'])!==$gradeFilter) ||
        ($subjectFilter!=='' && subjectName($sharedBrief['subject'])!==$subjectFilter)) continue;
    $shown++;
    $sharedType=resourceIcon($sharedBrief['type']??'lesson');
?>
<article class="panel">
  <div class="gallery-resource-type"><img src="<?=e(url('assets/'.$sharedType.'.svg'))?>" alt="" width="28" height="28"><span><?=e($types[$sharedType])?></span></div>
  <h2><?=e($entry['title'])?></h2>
  <a class="gallery-open" aria-label="<?=e(t('View resource','Ver recurso').' · '.$entry['title'])?>" href="<?=e(url('shared/'.$entry['token']))?>"><?=t('View resource','Ver recurso').icon('arrow')?></a>
</article>
<?php endforeach ?>
</div>
<?php if(!$shown): ?>
<section class="empty panel"><h2><?=t('No matching resources','Sin resultados')?></h2><p><?=t('Try a different search or choose another resource type.','Prueba otra búsqueda o elige otro tipo de recurso.')?></p></section>
<?php endif ?>
<?php elseif ($page==='public'): publicResource($data,$brief,$publicBase,$keysAllowed,(bool)$user); ?>
<?php elseif ($page==='admin/growth'): $policy=growthSettings(); planReport(); ?>
<h1><?=t('Growth settings','Ajustes de crecimiento')?></h1>
<?php $openSales = purchasesEnabled(); ?>
<form method="post" class="panel" style="margin-bottom:1rem">
<?=token()?>
<input type="hidden" name="intent" value="purchases">
<label style="display:flex;align-items:center;gap:12px;cursor:pointer;width:fit-content">
<input type="checkbox" role="switch" name="purchases_enabled" value="1" <?=$openSales?'checked':''?>
       style="appearance:none;inline-size:46px;min-width:46px;block-size:26px;padding:0;margin:0;border:0;border-radius:20px;cursor:pointer;background:radial-gradient(circle at 13px center,white 9px,transparent 10px) #707585">
<strong><?=t('Allow new purchases','Habilitar compras nuevas')?></strong>
</label>
<style>
input[name="purchases_enabled"]:checked {background:radial-gradient(circle at 33px center,white 9px,transparent 10px) #4146c4 !important}
input[name="purchases_enabled"]:focus-visible {outline:3px solid currentColor;outline-offset:3px}
</style>
<p><?=t('When off, Pro and Max show “Checkout coming soon”. Existing subscriptions keep renewing until canceled.','Al apagarlo, Pro y Max muestran «Pagos próximamente». Las suscripciones vigentes se siguen cobrando hasta que el cliente cancele.')?></p>
<button class="primary"><?=t('Save purchase settings','Guardar compras')?></button>
<?php if (isset($_GET['purchase_saved'])): ?>
<p role="status"><?=$openSales?t('New purchases enabled.','Compras nuevas habilitadas.'):t('New purchases paused.','Compras nuevas pausadas.')?></p>
<?php endif ?>
</form>
<form class="panel" method="post"><?=token()?><input type="hidden" name="daily" value="0">
<?php if(isset($policy['showcase_layout'])): ?>
<label><?=t('Homepage resource showcase','Recursos destacados en portada')?>
<select name="showcase_layout">
<option value="carousel" <?=$policy['showcase_layout']==='carousel'?'selected':''?>><?=t('Carousel','Carrusel')?></option>
<option value="grid" <?=$policy['showcase_layout']==='grid'?'selected':''?>><?=t('Grid','Cuadrícula')?></option>
</select></label>
<?php else: ?><p><?=t('Import showcase.sql to choose the homepage layout.','Importa showcase.sql para elegir el diseño de la portada.')?></p><?php endif ?>
<button class="primary"><?=t('Save','Guardar')?></button></form><a class="soft" href="<?=e(url('admin/themes'))?>"><?=t('Open theme studio','Abrir estudio de temas')?></a><section class="panel"><h2><?=t('Guest usage today','Uso de invitados hoy')?></h2><?php $stats=sql('SELECT COUNT(*) AS jobs,COALESCE(SUM(input_tokens),0) AS input,COALESCE(SUM(output_tokens),0) AS output,COALESCE(SUM(COALESCE(cost,reserved)),0) AS spending FROM forge_guests WHERE created_at>=UTC_DATE()')->fetch(); ?><p><?=e(encode($stats))?></p></section>
<?php elseif ($page==='admin/themes'): require __DIR__.($appearanceTab?'/site-appearance.php':'/theme-studio.php'); ?>
<?php elseif (in_array($page,['terms','privacy','refund','contact'],true)): ?>
<section class="panel"><h1><?=e(match($page){'terms'=>t('Terms','Condiciones'),'privacy'=>t('Privacy','Privacidad'),'refund'=>t('Refunds','Reembolsos'),default=>t('Contact','Contacto')})?></h1>
<?php if ($page==='terms'): ?><p><?=t('Review generated content before use. Share only material you have permission to publish. Sign in to generate resources.','Revisa el contenido generado antes de usarlo. Comparte solo material que tengas permiso de publicar. Inicia sesión para generar recursos.')?></p>
<?php elseif ($page==='privacy'): ?><p><?=t('Google export sends your selected content to the Google Drive account you authorize. Importing channel captions reads subtitle tracks from YouTube. Access tokens are held in the server session for one operation, for up to ten minutes of use. Optional public transcription sends the video link and language to Supadata. Review imported text before submitting it for generation.','La exportación envía el contenido elegido a la cuenta de Google Drive que autorices. La importación del canal lee subtítulos de YouTube. El servidor guarda el token en la sesión para una operación, con hasta diez minutos de uso. La transcripción pública opcional envía el enlace y el idioma a Supadata. Revisa el texto antes de generar.')?></p><p><?=t('The service stores account details, resources and generation metrics. Google sign-in may also store your profile picture URL. Guest limits use hashed IP and device identifiers. Submitted teaching text is sent to the configured AI provider. Public links expose the shared resource. Contact support for data requests.','El servicio almacena datos de cuenta, recursos y métricas. El acceso con Google también puede guardar la URL de tu foto de perfil. Los límites de invitados usan identificadores cifrados mediante hash de IP y dispositivo. El texto se envía al proveedor de IA configurado. Los enlaces públicos exponen el recurso compartido. Contacta con soporte para solicitudes de datos.')?></p>
<?php elseif ($page==='refund'): ?><p><?=t('Stripe processes card payments. To stop monthly charges, open Plans and select Cancel renewal. Access continues through the paid period. Annual purchases expire after 12 months. For refund requests, contact support with the purchase date and account email.','Stripe procesa los pagos con tarjeta. Para detener los cobros mensuales, entra en Planes y selecciona Cancelar renovación. Conservas el acceso hasta el final del periodo pagado. La compra anual vence a los 12 meses. Para solicitar un reembolso, contacta a soporte con la fecha de compra y el correo de tu cuenta.')?></p><?php endif ?>
<p><a href="mailto:<?=e(CFG['CONTACT_EMAIL']??'support@lessonforge.jazzcoda.com')?>"><?=e(CFG['CONTACT_EMAIL']??'support@lessonforge.jazzcoda.com')?></a></p></section>
<?php elseif ($page==='admin/ai'): ?>
<?php require __DIR__.'/ai-admin.php'; ?>
<?php elseif ($page==='admin'): ?>
<div class="intro"><h1><?=t('Teacher accounts','Cuentas docentes')?></h1></div>
<details class="panel health-panel"><summary><?=icon("broadcast").t('Check service health','Comprobar servicios')?><?=icon('down')?></summary>
<form method="post" action="<?=e(url('health.php'))?>" target="_blank"><?=token()?>
<div class="actions"><button class="soft"><?=t('Run tiny AI request','Enviar solicitud de prueba')?></button></div>
</form></details>
<?php if (isset($_GET['saved'])): ?><p><?=t('Account saved','Cuenta guardada')?></p><?php endif ?>
<?php
$plans=sql('SELECT code FROM plans ORDER BY price')->fetchAll(PDO::FETCH_COLUMN);
$roles=['teacher'=>t('Teacher','Docente'),'admin'=>'Admin','master_admin'=>t('Master admin','Administrador principal')];
?>
<div class="panel account-list" role="region" tabindex="0" aria-label="<?=t('Teacher accounts','Cuentas docentes')?>">
<table>
<thead><tr><th><?=t('Email','Correo')?></th><th><?=t('Role','Rol')?></th><th><?=t('Usage','Uso')?></th><th>Plan</th><th><?=t('Actions','Acciones')?></th></tr></thead>
<tbody>
<?php foreach (sql("SELECT u.id,email,u.`role`,plan,period,IF(u.plan='free',10,allowance) allowance FROM users u JOIN plans p ON p.code=u.plan ORDER BY u.id DESC") as $teacher):
    $form='user-'.$teacher['id'];
    $master=$user['role']==='master_admin';
    $editable=$master || $teacher['role']==='teacher';
?>
<tr>
<th scope="row"><?=e($teacher['email'])?></th>
<td><span aria-hidden="true"><?=t('Role','Rol')?></span><?php if ($master && $teacher['role']!=='master_admin'): ?>
<select form="<?=$form?>" name="role" aria-label="<?=e(t('Role','Rol').' · '.$teacher['email'])?>">
<?php foreach (['teacher','admin'] as $role): ?>
<option value="<?=$role?>" <?=$role===$teacher['role']?'selected':''?>><?=$roles[$role]?></option>
<?php endforeach ?></select>
<?php else: ?><?=$roles[$teacher['role']]?><?php endif ?></td>
<td><span aria-hidden="true"><?=t('Usage','Uso')?></span><?=used($teacher)?> / <?=$teacher['allowance']?> · <?=$teacher['plan']==='free'?t('total','total'):t('month','mes')?></td>
<td><span aria-hidden="true">Plan</span><select form="<?=$form?>" name="plan" aria-label="Plan · <?=e($teacher['email'])?>" <?=$editable?'':'disabled'?>><?php foreach ($plans as $plan): ?><option <?=$teacher['plan']===$plan?'selected':''?> value="<?=e($plan)?>"><?=e(ucfirst($plan))?></option><?php endforeach ?></select></td>
<td><?php if ($editable): ?><form id="<?=$form?>" method="post"><?=token()?><input type="hidden" name="uid" value="<?=$teacher['id']?>">
<button class="soft" aria-label="<?=e(t('Save','Guardar').' · '.$teacher['email'])?>"><?=t('Save','Guardar')?></button></form><?php endif ?></td>
</tr>
<?php endforeach ?>
</tbody></table></div>
<?php elseif ($page==='edit'): ?>
<?php
require_once __DIR__.'/review.php';
$data=separateSlideFields($data,$brief['language']==='es');
$localReplay=PHP_SAPI==='cli-server'&&!empty(CFG['DEV_AI_REPLAY']);
$localActivitySamples=[];
if ($localReplay && isset($data['lessons'])) {
    require_once __DIR__.'/ai.php';
    $fixtureRoot=dirname(__DIR__).'/scripts/fixtures/';
    if (is_file($fixtureRoot.'water-cycle-quiz.json') && preg_match('/water|agua|rain|lluvia/iu',$brief['topic']??$data['title'])) {
        $bank=$brief['language']==='es'?(require $fixtureRoot.'supplemental-quizzes.php')['es/water']:
            json_decode(file_get_contents($fixtureRoot.'water-cycle-quiz.json'),true,512,JSON_THROW_ON_ERROR);
        foreach($bank as $kind=>$items) {
            $item=$items[0];
            if(isset($item['options']))$item['options']=array_slice($item['options'],0,choiceCount($brief['grade']));
            $question=convertTypedQuestion($kind,$item);
            if($question)$localActivitySamples[$kind]=$question;
        }
    }
}
$editorData=[
    'localReplay'=>$localReplay,
    'localActivitySamples'=>(object)$localActivitySamples,
    'videoSearch'=>!empty(CFG['STUDIO_YOUTUBE_KEY']),
    'imageModel'=>!empty(CFG['STUDIO_IMAGE_MODEL'])&&!empty(CFG['OPENAI_API_KEY']),
    'speechModel'=>!empty(CFG['STUDIO_SPEECH_MODEL'])&&!empty(CFG['OPENAI_API_KEY']),
    'artPatterns'=>privateResourceType($brief['type'])?[]:LESSON_ART,
    'artVariants'=>EDITORIAL_ART,
    'artGroups'=>bundledArtGroups(),'artSearchKeys'=>array_keys(artSearchPatterns()),
    'artStyles'=>artStyleChoices(),'artCollections'=>array_map('artCollection',array_combine(array_keys(LESSON_ART),array_keys(LESSON_ART))),
    'warArt'=>WAR_ART_GROUPS,
    'waterArt'=>WATER_ART,
    'worksheetTemplate'=>$brief['template']??'mixed','extraFields'=>resourceFields($brief['type']),'extraLabels'=>phase2Labels(),'review'=>reviewLocations($data),'icons'=>SLIDE_ICONS,'fonts'=>RESOURCE_FONTS,
    'id'=>$resource['id'],'version'=>$resource['version'],'content'=>$data,
    'brief'=>['topic'=>$brief['topic']??$data['title'],'subject'=>subjectName($brief['subject']),'grade'=>gradeLabel($brief['grade']),'language'=>$brief['language'],'type'=>$brief['type']],
    'hasTemplate'=>!empty($data['lessons']) && hasPlanTemplate((int)$user['id']),
    'choices'=>choiceCount($brief['grade']),'path'=>subjectPath($brief['subject']),'themes'=>THEMES,'themeDesigns'=>resourceDesigns(),'colors'=>SECTION_COLORS
];
?>
<?php if(!privateResourceType($brief['type'])): $sharing=sql('SELECT * FROM forge_shares WHERE resource_id=?',[$resource['id']])->fetch(); ?>
<details class="panel share-resource"><summary><?=t('Share resource','Compartir recurso')?></summary><form action="<?=e(url('share/'.$resource['id']))?>" method="post"><?=token()?><label class="toggle"><input type="checkbox" name="listed" <?=!empty($sharing['listed'])?'checked':''?>><?=t('List in public gallery','Publicar en galería')?></label><label class="toggle"><input type="checkbox" name="keys" <?=!empty($sharing['keys_visible'])?'checked':''?>><?=t('Allow answer keys and remix','Permitir respuestas y adaptación')?></label><button class="soft"><?=t('Save sharing settings','Guardar opciones')?></button><?php if($sharing): ?><button class="soft" name="revoke" value="1"><?=t('Revoke link','Revocar enlace')?></button><?php endif ?></form><?php if($sharing): ?><div class="actions"><a href="<?=e(url('shared/'.$sharing['token']))?>"><?=t('View shared resource','Ver recurso compartido')?></a><button class="soft" data-clipboard="<?=e(url('shared/'.$sharing['token']))?>"><?=t('Copy link','Copiar enlace')?></button></div><?php endif ?></details>
<?php endif ?>
<div id="editor" data-resource="<?=e(encode($editorData))?>"></div>
<?php if (isset($data['lessons'])): foreach (diagramTemplates() as $type=>$templates): foreach ($templates as $count=>$svg): ?>
<template id="diagram-<?=$type?>-<?=$count?>"><?=$svg?></template>
<?php endforeach; endforeach; endif ?>
<?php else: ?><h1>404</h1><a href="<?=e(url())?>"><?=$nav[''][1]?></a><?php endif ?>
<footer class="site-footer"><?php foreach(['terms'=>t('Terms','Condiciones'),'privacy'=>t('Privacy','Privacidad'),'refund'=>t('Refunds','Reembolsos'),'contact'=>t('Contact','Contacto')] as $link=>$label): ?><a href="<?=e(url($link))?>"><?=e($label)?></a><?php endforeach ?></footer></main>
<dialog id="busy"><div class="spinner"></div><b role="status"></b><small></small></dialog>
<div id="toast" role="status" hidden></div>
</body></html>
