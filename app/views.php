<?php
require_once __DIR__.'/design.php';
require_once __DIR__.'/phase2.php';
require_once __DIR__.'/growth-views.php';
function token(): string {
    return '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">';
}
function icon(string $name): string {
    return '<svg class="icon" aria-hidden="true"><use href="'.e(url('assets/icons.svg#'.$name)).'"/></svg>';
}
function quota(): string {
    global $planInfo,$left;
    $max=$planInfo['allowance'];
    $period=$planInfo['period']==='week'?t('this week','esta semana'):t('this month','este mes');
    return '<span class="quota">'.icon('bolt').'<span><strong data-left>'.$left.'</strong> '.t("of $max generations left","de $max generaciones disponibles").' '.$period.'</span></span>';
}
$types=resourceTypes();
$subtitles=resourceSubtitles();
$nav=[''=>['plus',t('Create resource','Crear recurso')],'library'=>['library',t('My library','Mi biblioteca')]];
$nav['gallery']=['library',t('Examples','Ejemplos')];
$nav['tools']=['spark',t('Class tools','Herramientas')];
if($user){
    $nav['games']=['spark',t('Games','Juegos')];
    $nav['schools']=['library',t('Schools','Escuelas')];
}
$nav['join']=['arrow',t('Join class','Unirse a clase')];

$next=($_GET['next']??'')==='library'?'?next=library':'';
$signin=t('Sign in','Iniciar sesión');
$signup=t('Create account','Crear cuenta');
$title=$nav[$page][1]??($auth?($register?$signup:$signin):($resource['title']??'404'));
if (str_starts_with($page,'gallery')) $title=t('Resource gallery','Galería de recursos');
if (in_array($page,['terms','privacy','refund','contact'],true)) $title=match($page){'terms'=>t('Terms','Condiciones'),'privacy'=>t('Privacy','Privacidad'),'refund'=>t('Refunds','Reembolsos'),default=>t('Contact','Contacto')};
if ($page==='public') $title=$data['title'];
if ($page==='upgrade') $title=t('Upgrade','Mejorar plan');
if ($page==='admin') $title=t('Administration','Administración');
if ($page==='admin/themes') $title=t('Theme studio','Estudio de temas');
if ($page==='admin/growth') $title=t('Growth settings','Ajustes de crecimiento');
if ($page==='admin/ai') $title=t('AI settings','Ajustes de IA');
?>
<!doctype html>
<html lang="<?=$lang?>" data-themes="<?=e(encode(enabledThemes()))?>" data-preference="<?=e(encode(themePreference($user)))?>" data-signed="<?=$user?1:0?>"<?php if($page==='admin/themes'): ?> data-theme-preview="<?=e(themeId($_POST['theme']??$_GET['theme']??themePreference(false)['theme']))?>"<?php endif ?>>
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?=$_SESSION['csrf']?>">
<?php if ($page==='public' && str_starts_with($publicBase,'guest/')): ?><meta name="robots" content="noindex,nofollow"><?php endif ?>
<?php if ($page==='public' && str_starts_with($publicBase,'shared/') && empty($resource['listed'])): ?><meta name="robots" content="noindex,nofollow"><?php endif ?>
<?php if (str_starts_with($page,'gallery')): ?><link rel="alternate" hreflang="en" href="<?=e(url('gallery/en'))?>"><link rel="alternate" hreflang="es" href="<?=e(url('gallery/es'))?>"><?php endif ?>
<title><?=e($title.' · '.CFG['APP_NAME'])?></title>
<link rel="icon" href="<?=e(url('assets/mark.svg'))?>">
<link rel="stylesheet" href="<?=e(url('assets/style.css?v=6'))?>">
<link rel="stylesheet" href="<?=e(url('assets/growth.css?v=13'))?>">
<script defer src="<?=e(url('assets/growth.js?v=5'))?>"></script>
<link rel="stylesheet" href="<?=e(url('assets/phase5.css?v=2'))?>">
<link rel="stylesheet" href="<?=e(url('assets/themes.css?v=6'))?>">
<link rel="stylesheet" id="modern-theme-css" href="<?=e(url('assets/themes-modern.css?v=1'))?>">
<script src="<?=e(url('assets/theme-init.js?v=7'))?>"></script>
<?php if($page==='admin/themes'): ?><script defer src="<?=e(url('assets/theme-studio.js?v=3'))?>"></script><?php endif ?>
<script defer src="<?=e(url('assets/music.js?v=5'))?>"></script>
<script defer src="<?=e(url('assets/class-tools.js'))?>"></script>
<link rel="stylesheet" href="<?=e(url('assets/create-ui.css?v=25'))?>">
<script defer src="<?=e(url('assets/cloud.js?v=1'))?>"></script>
<script defer src="<?=e(url('assets/editor-state.js?v=1'))?>"></script>
<script defer src="<?=e(url('assets/slide-studio.js?v=5'))?>"></script>
<link rel="stylesheet" href="<?=e(url('assets/workspace.css?v=1'))?>">
<script defer src="<?=e(url('assets/layers.js?v=1'))?>"></script>
<script defer src="<?=e(url('assets/app.js?v=33'))?>"></script>
<script defer src="<?=e(url('assets/workspace.js?v=1'))?>"></script>
</head>
<body data-drive="<?=$user && cloudGoogleEnabled('drive')?'1':'0'?>" data-root="<?=e(url())?>" data-page="<?=e($page)?>" data-user="<?=$user?(int)$user['id']:0?>">
<header><div class="bar">
<a class="brand" href="<?=e(url())?>"><img src="<?=e(url('assets/mark.svg'))?>" width="36" alt=""><?=e(CFG['APP_NAME'])?></a>
<nav><?php foreach ($nav as $link=>[$symbol,$label]): ?>
<a href="<?=e(url($link))?>" <?=$page===$link?'aria-current="page"':''?>><?=icon($symbol).$label?></a>
<?php endforeach ?></nav>
<div class="account"><a class="upgrade-pill" href="<?=e(url('upgrade'))?>" <?=$page==='upgrade'?'aria-current="page"':''?>><?=icon('crown').t('Upgrade','Mejorar plan')?></a>
<details class="theme-menu"><summary aria-label="<?=t('Appearance','Apariencia')?>"><?=icon('sliders')?></summary><form id="theme-form" class="panel theme-picker" action="<?=e(url('preferences'))?>"><?=token()?>
<h3><?=t('Choose your theme','Elige tu tema')?></h3>
<?php foreach([false,true] as $dark): ?><small><?= $dark?t('Dark themes','Temas oscuros'):t('Light themes','Temas claros') ?></small><div class="theme-picker-grid"><?php foreach(enabledThemes() as $key=>$palette): if($palette['dark']!==$dark)continue; ?>
<button type="button" data-theme-choice="<?=e($key)?>" data-swatch-gradients="<?=themeGradients($palette)?1:0?>" class="theme-choice" style="--swatch-bg:<?=e($palette['bg'])?>;--swatch-surface:<?=e($palette['surface'])?>;--swatch-a:<?=e($palette['accent'])?>;--swatch-b:<?=e($palette['section'])?>;--swatch-c:<?=e($palette['highlight'])?>"><span class="theme-swatch"><i></i><i></i><i></i></span><strong><?=e($palette['name'])?></strong></button>
<?php endforeach ?></div><?php endforeach ?><p role="status"></p></form></details>
<form class="locale" method="post"><?=token()?><button name="locale" value="en" aria-pressed="<?=$lang==='en'?'true':'false'?>">EN</button><button name="locale" value="es" aria-pressed="<?=$lang==='es'?'true':'false'?>">ES</button></form>
<?php if ($user): $picture=googleProfilePicture($user); ?>
<details class="profile"><summary class="profile-avatar" aria-label="<?=t('Account','Cuenta')?>"><span><?=e(strtoupper(substr($user['email'],0,1)))?></span><?php if($picture!==null): ?><img class="google-avatar" src="<?=e($picture)?>" alt="" referrerpolicy="no-referrer"><?php endif ?></summary>
<div class="menu"><strong><?=e($user['email'])?></strong><p><?=ucfirst($user['plan'])?></p><?=quota()?>
<?php if(admin($user)): ?><a class="soft profile-admin" href="<?=e(url('admin'))?>"><?=icon('admin').t('Admin','Administración')?></a><?php endif ?>
<?php if (googleEnabled()): ?>
<form action="<?=e(url('auth/google'.$next))?>" method="post"><?=token()?><button class="soft"><?=t('Link Google','Vincular Google')?></button></form>
<?php endif ?>
<form method="post" action="<?=e(url('logout'))?>"><?=token()?><button class="soft"><?=t('Sign out','Cerrar sesión')?></button></form></div></details>
<?php else: ?><a class="signin" href="<?=e(url('signin'))?>"><?=$signin?> <?=icon('arrow')?></a><?php endif ?>
</div></div></header>
<main>
<?php if(isset($_SESSION['notice'])): ?><p class="panel" role="status"><?=e($_SESSION['notice'])?></p><?php unset($_SESSION['notice']); endif ?>
<?php if(in_array($page,['games','schools'],true)): ?>
<section id="workspace" data-page="<?=$page?>"><h1><?=e($title)?></h1><p role="status"><?=t('Loading…','Cargando…')?></p></section>
<?php elseif ($page===''): ?>
<?php if (!$user): ?>
<section class="growth-hero">
  <div>
    <h1><?=t('Make time for the <em>“aha!”</em> moments.','Más tiempo para oír <em>«¡Ya entendí!»</em>')?></h1>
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
    <small><?=t('5 free resources a week · No sign-up needed','5 recursos gratis por semana · Sin registro')?></small>
    <a class="sample-lesson" href="<?=e(url('example/'.$lang.'/water-cycle'))?>"><?=t('See a sample lesson','Ver una clase de ejemplo')?><?=icon('arrow')?></a>
  </div>
  <div class="hero-illustration" aria-hidden="true"><?php readfile(__DIR__.'/../assets/classroom.svg'); ?></div>
</section>
<?php else: onboarding($user); endif ?>
<section class="intro create-intro">
<div><h1><?=t('Create a resource','Crea un recurso')?></h1>
<p><?=t('Turn a topic into classroom-ready materials in minutes.','Convierte un tema en materiales para tu clase en minutos.')?></p></div>
<img src="<?=e(url('assets/flight.svg'))?>" alt="">
</section>
<?php if (PHP_SAPI==='cli-server'&&!empty(CFG['DEV_AI_REPLAY'])): ?>
<p class="notice" role="status"><?=t('Local testing · Saved AI responses for all 13 resource types · No API tokens used. Select a type and use the Water cycle sample.','Pruebas locales · Respuestas guardadas para los 13 tipos · Sin consumo de tokens. Selecciona un tipo y usa el ejemplo del ciclo del agua.')?></p>
<?php endif ?>
<form id="create" method="post"><?=token()?>
<nav class="create-progress" aria-label="<?=t('Creation progress','Progreso de creación')?>" hidden>
<?php foreach([t('Topic','Tema'),t('Refine','Ajustes'),t('Theme','Diseño')] as $i=>$step): ?>
<button type="button" data-create-go="<?=$i+1?>"><span><?=$i+1?></span> <b><?=e($step)?></b></button>
<?php endforeach ?></nav>
<fieldset data-create-stage="1"><legend><?=t('Resource type','Tipo de recurso')?></legend>
<div class="types">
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
<div class="actions local-sample-actions"><button type="button" id="local-use-sample" class="soft" data-science="<?=array_search('Science',array_keys(SUBJECTS),true)?>"><?=t('Use a saved Water cycle sample','Usar un ejemplo guardado del ciclo del agua')?></button><small><?=t('Reading, posters, cards, quizzes, series and more.','Lectura, pósteres, tarjetas, evaluaciones, series y más.')?></small></div>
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
    'language'=>['globe',t('Language','Idioma'),'', ['en'=>t('English','Inglés'),'es'=>t('Spanish','Español')]]] as $key=>[$symbol,$label,$hint,$options]): ?>
<label><?=$label?><span class="select"><?=icon($symbol)?><select name="<?=$key?>" required>
<?php if ($hint): ?><option disabled selected value=""><?=$hint?></option><?php endif ?>
<?php foreach ($options as $v=>$text): ?><option value="<?=$v?>" <?=$v===$lang?'selected':''?>><?=$text?></option><?php endforeach ?>
<?php if ($hint): ?><option value="other"><?=t('Other','Otro')?></option><?php endif ?>
</select><?=icon('down')?></span>
<?php if ($hint): ?><input name="<?=$key?>Text" hidden maxlength="60" aria-label="<?=$label?>"><?php endif ?></label>
<?php endforeach ?>
</div>
<label data-for-types="lesson series worksheet quiz reading"><?=t('Reading level','Nivel de lectura')?><select name="reading_level">
<option value=""><?=t('Same as grade','Igual al grado')?></option>
<?php foreach($grades as $grade): ?><option value="<?=e($grade)?>"><?=e($grade)?></option><?php endforeach ?>
</select></label>
<div class="plan-options">
<label data-for-types="series"><?=t('Lessons in series','Clases de la serie')?><input name="unit_count" type="number" min="2" max="25" value="3"></label>
<label data-for-types="lesson series"><?=t('Teaching slides per lesson','Diapositivas por clase')?><input name="slide_count" required type="number" min="1" max="35" value="10"></label></div>
<label><?=t('Additional instructions or learning objectives','Instrucciones adicionales u objetivos de aprendizaje')?><textarea name="objective" rows="2" maxlength="800"></textarea></label>
<p id="communication-hint" hidden><?=t('Describe the situation and evidence without names or student identifiers. This creates a private editable draft. Review it before sending.','Describe la situación y las evidencias sin nombres ni identificadores de estudiantes. Se crea un borrador privado y editable. Revísalo antes de enviarlo.')?></p>
<details class="extra"><summary><?=icon('sliders').t('Add source material','Añadir material de referencia')?><?=icon('down')?></summary>
<?php if($user): ?>
<?php $sourceLessons=sql("SELECT id,title,brief FROM resources WHERE user_id=? AND JSON_UNQUOTE(JSON_EXTRACT(brief,'$.type')) IN ('lesson','series') ORDER BY updated_at DESC,id DESC LIMIT 250",[$user['id']])->fetchAll(); ?>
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
<small><?=t('Requires caption editing access. Google requests channel permissions. Chalkraft only reads captions.','Requiere permiso para editar subtítulos. Google pide acceso al canal. Chalkraft solo lee los subtítulos.')?></small><?php endif ?>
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

</section>
<section data-create-stage="3">
<h2><?=t('Choose a theme','Elige un diseño')?></h2>
<div class="resource-theme-options">
<?php foreach(THEMES as $key=>$colors): ?>
<label style="--theme-ink:#<?=$colors[0]?>;--theme-accent:#<?=$colors[1]?>;--theme-paper:#<?=$colors[2]?>;--theme-highlight:#<?=$colors[3]?>">
<input type="radio" name="resource_theme" value="<?=e($key)?>" <?=$key==='grove'?'checked':''?>>
<span class="resource-theme-preview"><b><?=e(t('Your lesson','Tu clase'))?></b><span><?=t('Sample text','Texto de ejemplo')?></span><i><?=t('Key idea','Idea clave')?></i></span>
<strong><?=e(ucfirst($key))?></strong></label>
<?php endforeach ?></div>
<fieldset class="font-picker"><legend><?=t('Font','Tipografía')?></legend><div class="font-preview-grid">
<?php foreach(RESOURCE_FONTS as $key=>$font): ?><label>
<input type="radio" name="resource_font" value="<?=e($key)?>" <?=$key==='modern'?'checked':''?>>
<span class="font-sample" style="font-family:<?=e($font)?>">Aa Bb 123</span><span><?=e($font)?></span>
</label><?php endforeach ?></div></fieldset>
</section>

<?php if (!$user && guestChallenge()): $a=random_int(2,12); $b=random_int(2,12); $_SESSION['guest_challenge']=$a+$b; ?><label><?=t('Quick verification','Verificación rápida')?>: <?=$a?> + <?=$b?> <input name="challenge" required inputmode="numeric" autocomplete="off"></label><?php endif ?>
<div class="bottom create-bottom">
<button class="soft" type="button" id="create-back" hidden><?=t('Back','Atrás')?></button>
<?=quota()?>
<button class="primary" type="button" id="create-next" hidden><?=t('Continue','Continuar')?><?=icon('arrow')?></button>
<button class="primary" type="submit" id="create-generate"><?=icon('spark').t('Generate','Generar')?></button>
</div>
</section>
</form>
<?php if (!$user): resourceShowcase(); homepageExamples($lang); pricingCards($user); endif ?>
<?php elseif ($auth): ?>
<section class="panel auth">
<img src="<?=e(url('assets/lesson.svg'))?>" alt="" width="76"><h1><?=$register?$signup:t('Welcome back','Te damos la bienvenida')?></h1>
<p><?=$register?t('Create and save resources on the Free plan.','Crea y guarda recursos con el plan Free.'):t('Sign in to access your saved resources and continue creating. You can also create as a guest.','Inicia sesión para acceder a tus recursos guardados y seguir creando. También puedes crear como invitado.')?></p>
<?php if (googleEnabled()): ?>
<form action="<?=e(url('auth/google'.$next))?>" method="post"><?=token()?><button class="soft"><?=t('Continue with Google','Continuar con Google')?></button></form>
<?php endif ?>
<?php if ($error): ?><p role="alert"><?=e($error)?></p><?php endif ?>
<form method="post"><?=token()?>
<label><?=t('Email','Correo electrónico')?><input type="email" autocomplete="email" required name="email" maxlength="254" value="<?=e($_POST['email']??'')?>"></label>
<label><?=t('Password','Contraseña')?> <small><?=t('10+ characters · max 72 bytes','10+ caracteres · máx. 72 bytes')?></small><input type="password" required minlength="10" maxlength="72" name="password" autocomplete="<?=$register?'new':'current'?>-password"></label>
<button class="primary"><?=$register?$signup:$signin?></button>
</form>
<a href="<?=e(url(($register?'signin':'register').$next))?>"><?=$register?t('Already registered? Sign in','¿Ya tienes cuenta? Inicia sesión'):t('New here? Create a free account','¿Primera vez? Crea una cuenta gratis')?></a>
</section>
<?php elseif ($page==='tools'): require __DIR__.'/class-tools.php'; ?>
<?php elseif ($page==='library'):
$q=mb_substr(trim((string)($_GET['q']??'')),0,150);
$pg=max(1,min(100000,(int)($_GET['p']??1)));
$filter=is_string($_GET['type']??null) && isset($types[$_GET['type']])?$_GET['type']:'';
$order=($_GET['order']??'')==='title'?'title':'updated_at DESC';
$where="user_id=? AND (LOCATE(?,title)>0 OR LOCATE(?,JSON_EXTRACT(brief,'$.topic','$.subject'))>0)";
$args=[$user['id'],$q,$q];
if ($filter!=='') {
    $where.=" AND JSON_UNQUOTE(JSON_EXTRACT(brief,'$.type'))=?";
    $args[]=$filter;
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
<div class="intro"><h1><?=$title?></h1><a class="primary" href="<?=e(url())?>"><?=icon('plus').$nav[''][1]?></a></div>
<div class="actions"><a class="soft" href="<?=e(url('teach'))?>"><?=t('Live classes and reports','Clases en vivo e informes')?></a></div>
<?php $units=sql("SELECT id,title,JSON_UNQUOTE(JSON_EXTRACT(brief,'$.language')) AS lang FROM resources WHERE user_id=? AND JSON_UNQUOTE(JSON_EXTRACT(brief,'$.type'))='lesson' ORDER BY updated_at DESC,id DESC LIMIT 250",[$user['id']])->fetchAll();
if(count($units)>1): ?>
<details class="panel series-builder"><summary><?=t('Build a series from saved lessons','Crear una serie con clases guardadas')?></summary>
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
<a class="soft" href="?<?=e(http_build_query(['folder'=>$key]+array_diff_key($_GET,['p'=>1])))?>" <?=$key===$folder?'aria-current="page"':''?>><?=e($name)?></a>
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
<form class="search library-search">
<input type="hidden" name="folder" value="<?=$folder?>">
<select name="type" aria-label="<?=t('Resource type','Tipo de recurso')?>"><option value=""><?=t('All types','Todos los tipos')?></option><?php foreach($types as $code=>$name): ?><option value="<?=e($code)?>" <?=$filter===$code?'selected':''?>><?=e($name)?></option><?php endforeach ?></select>
<select name="order" aria-label="<?=t('Sort by','Ordenar por')?>"><option value="recent"><?=t('Recently edited','Edición reciente')?></option><option value="title" <?=$order==='title'?'selected':''?>><?=t('Title A–Z','Título A–Z')?></option></select>
<input type="search" name="q" aria-label="<?=t('Search','Buscar')?>" value="<?=e($q)?>" placeholder="<?=t('Search by title, topic or subject','Buscar por título, tema o asignatura')?>"><button class="soft"><?=t('Search','Buscar')?></button></form>
<?php if (!$rows): ?>
<section class="empty panel"><img width="96" alt="" src="<?=e(url('assets/series.svg'))?>"><h2><?=($q||$filter||$folder)?t('No matching resources','Sin resultados'):t('Your first resource starts here','Aquí empieza tu primer recurso')?></h2><a href="<?=e(url(($q||$filter||$folder)?'library':''))?>"><?=($q||$filter||$folder)?t('Clear search','Borrar búsqueda'):$nav[''][1]?></a></section>
<?php endif ?>
<div class="cards"><?php foreach (array_slice($rows,0,24) as $r): $b=json_decode($r['brief'],true); ?>
<article class="panel"><a href="<?=e(url('edit/'.$r['id']))?>"><img src="<?=e(url('assets/'.resourceIcon($b['type']).'.svg'))?>" alt="" width="55"><small><?=$types[$b['type']]?> · <?=strtoupper($b['language'])?></small><h2><?=e($r['title'])?></h2></a>
<p><?=e(subjectName($b['subject']).' · '.gradeLabel($b['grade']))?></p>
<?php if(isset($r['folder_id'],$folders[$r['folder_id']])): ?><small><?=t('Folder','Carpeta')?> · <?=e($folders[$r['folder_id']])?></small><?php endif ?><small><?=e(substr($r['updated_at'],0,10))?> UTC</small>
<div class="actions" data-id="<?=$r['id']?>" data-version="<?=$r['version']?>" data-folder="<?=intval($r['folder_id'])?>">
<a class="soft" href="<?=e(url('edit/'.$r['id'].'#export'))?>"><?=t('Export','Exportar')?></a>
<button class="soft" data-action="rename"><?=t('Rename','Renombrar')?></button>
<?php if($folders): ?><button class="soft" data-action="move"><?=t('Move','Mover')?></button><?php endif ?><?php if(!privateResourceType($b['type'])): ?><a href="<?=e(url('teach?resource='.$r['id']))?>"><?=t('Teach live','Clase en vivo')?></a><?php endif ?><button class="soft" data-action="duplicate"><?=t('Duplicate','Duplicar')?></button><button class="delete" data-action="delete"><?=t('Delete','Eliminar')?></button></div></article>
<?php endforeach ?></div>
<div class="actions"><?php foreach ([-1,1] as $dir) if ($dir<0?$pg>1:count($rows)>24): ?><a class="soft" href="?q=<?=rawurlencode($q)?>&amp;type=<?=e($filter)?>&amp;order=<?=$order==='title'?'title':'recent'?>&amp;folder=<?=$folder?>&amp;p=<?=$pg+$dir?>"><?=$dir<0?t('Previous','Anterior'):t('Next','Siguiente')?></a><?php endif ?></div>
<?php elseif ($page==='upgrade'): ?><h1><?=t('Choose your plan','Elige tu plan')?></h1><?php pricingCards($user); ?>
<?php elseif (str_starts_with($page,'gallery')): ?>
<h1><?=t('Resource gallery','Galería de recursos')?></h1><div class="actions"><a href="<?=e(url('gallery/en'))?>">English</a><a href="<?=e(url('gallery/es'))?>">Español</a></div><form method="get" class="search"><input name="q" aria-label="<?=t('Search published resources','Buscar recursos publicados')?>" value="<?=e($_GET['q']??'')?>" maxlength="100"><button class="soft"><?=t('Search','Buscar')?></button></form><div class="cards"><?php $query=mb_substr(trim((string)($_GET['q']??'')),0,100); galleryCards($lang,$query); foreach(sql('SELECT r.title,r.brief,s.token FROM forge_shares s JOIN resources r ON r.id=s.resource_id WHERE s.listed=1 AND (CHAR_LENGTH(?)=0 OR LOCATE(?,r.title)>0) ORDER BY s.created_at DESC LIMIT 60',[$query,$query]) as $entry): ?><article class="panel"><?php $sharedBrief=json_decode($entry['brief'],true); $sharedType=resourceIcon($sharedBrief['type']??'lesson'); ?><div class="gallery-resource-type"><img src="<?=e(url('assets/'.$sharedType.'.svg'))?>" alt="" width="28" height="28"><span><?=e($types[$sharedType])?></span></div><h2><?=e($entry['title'])?></h2><a href="<?=e(url('shared/'.$entry['token']))?>"><?=t('View resource','Ver recurso')?></a></article><?php endforeach ?></div>
<?php elseif ($page==='public'): publicResource($data,$brief,$publicBase,$keysAllowed,(bool)$user); ?>
<?php elseif ($page==='admin/growth'): $policy=growthSettings(); ?>
<h1><?=t('Growth settings','Ajustes de crecimiento')?></h1><form class="panel" method="post"><?=token()?><label><?=t('Daily guest budget (USD)','Presupuesto diario invitados (USD)')?><input type="number" name="daily" min="0" max="100" step=".0001" value="<?=e($policy['daily_guest_usd'])?>"></label>
<?php if(isset($policy['showcase_layout'])): ?>
<label><?=t('Homepage resource showcase','Recursos destacados en portada')?>
<select name="showcase_layout">
<option value="carousel" <?=$policy['showcase_layout']==='carousel'?'selected':''?>><?=t('Carousel','Carrusel')?></option>
<option value="grid" <?=$policy['showcase_layout']==='grid'?'selected':''?>><?=t('Grid','Cuadrícula')?></option>
</select></label>
<?php else: ?><p><?=t('Import showcase.sql to choose the homepage layout.','Importa showcase.sql para elegir el diseño de la portada.')?></p><?php endif ?>
<button class="primary"><?=t('Save','Guardar')?></button></form><a class="soft" href="<?=e(url('admin/themes'))?>"><?=t('Open theme studio','Abrir estudio de temas')?></a><section class="panel"><h2><?=t('Guest usage today','Uso de invitados hoy')?></h2><?php $stats=sql('SELECT COUNT(*) AS jobs,COALESCE(SUM(input_tokens),0) AS input,COALESCE(SUM(output_tokens),0) AS output,COALESCE(SUM(COALESCE(cost,reserved)),0) AS spending FROM forge_guests WHERE created_at>=UTC_DATE()')->fetch(); ?><p><?=e(encode($stats))?></p></section>
<?php elseif ($page==='admin/themes'): require __DIR__.'/theme-studio.php'; ?>
<?php elseif (in_array($page,['terms','privacy','refund','contact'],true)): ?>
<section class="panel"><h1><?=e(match($page){'terms'=>t('Terms','Condiciones'),'privacy'=>t('Privacy','Privacidad'),'refund'=>t('Refunds','Reembolsos'),default=>t('Contact','Contacto')})?></h1>
<?php if ($page==='terms'): ?><p><?=t('Review generated content before use. Share only material you have permission to publish. Guest access is limited and resources expire after seven days.','Revisa el contenido generado antes de usarlo. Comparte solo material que tengas permiso de publicar. El acceso de invitados es limitado y los recursos caducan a los siete días.')?></p>
<?php elseif ($page==='privacy'): ?><p><?=t('Google export sends your selected content to the Google Drive account you authorize. Importing channel captions reads subtitle tracks from YouTube. Access tokens are held in the server session for one operation, for up to ten minutes of use. Optional public transcription sends the video link and language to Supadata. Review imported text before submitting it for generation.','La exportación envía el contenido elegido a la cuenta de Google Drive que autorices. La importación del canal lee subtítulos de YouTube. El servidor guarda el token en la sesión para una operación, con hasta diez minutos de uso. La transcripción pública opcional envía el enlace y el idioma a Supadata. Revisa el texto antes de generar.')?></p><p><?=t('The service stores account details, resources and generation metrics. Google sign-in may also store your profile picture URL. Guest limits use hashed IP and device identifiers. Submitted teaching text is sent to the configured AI provider. Public links expose the shared resource. Contact support for data requests.','El servicio almacena datos de cuenta, recursos y métricas. El acceso con Google también puede guardar la URL de tu foto de perfil. Los límites de invitados usan identificadores cifrados mediante hash de IP y dispositivo. El texto se envía al proveedor de IA configurado. Los enlaces públicos exponen el recurso compartido. Contacta con soporte para solicitudes de datos.')?></p>
<?php elseif ($page==='refund'): ?><p><?=t('Payments are not processed by this application. If checkout is enabled, review the seller terms and contact support regarding cancellation or refunds.','Esta aplicación no procesa pagos. Si se habilita el pago, consulta las condiciones del vendedor y contacta con soporte para cancelaciones o reembolsos.')?></p><?php endif ?>
<p><a href="mailto:<?=e(CFG['CONTACT_EMAIL']??'support@lessonforge.jazzcoda.com')?>"><?=e(CFG['CONTACT_EMAIL']??'support@lessonforge.jazzcoda.com')?></a></p></section>
<?php elseif ($page==='admin/ai'): ?>
<?php require __DIR__.'/ai-admin.php'; ?>
<?php elseif ($page==='admin'): ?>
<div class="intro"><h1><?=t('Teacher accounts','Cuentas docentes')?></h1>
<?php if ($user['role']==='master_admin'): ?>
<a class="soft" href="<?=e(url('admin/growth'))?>"><?=t('Growth settings','Crecimiento')?></a><a class="soft" href="<?=e(url('admin/themes'))?>"><?=t('Theme studio','Estudio de temas')?></a><a class="soft" href="<?=e(url('admin/ai'))?>"><?=t('AI settings','Ajustes de IA')?></a>
<?php endif ?></div>
<details class="panel"><summary><?=t('Check service health','Comprobar servicios')?></summary>
<form method="post" action="<?=e(url('health.php'))?>" target="_blank"><?=token()?>
<div class="actions"><button class="soft"><?=t('Run tiny AI request','Enviar solicitud de prueba')?></button></div>
</form></details>
<?php if (isset($_GET['saved'])): ?><p><?=t('Account saved','Cuenta guardada')?></p><?php endif ?>
<?php
$plans=sql('SELECT code FROM plans ORDER BY price')->fetchAll(PDO::FETCH_COLUMN);
$roles=['teacher'=>t('Teacher','Docente'),'admin'=>'Admin','master_admin'=>t('Master admin','Administrador principal')];
?>
<div class="panel" style="overflow-x:auto;margin-top:20px">
<table style="width:100%;text-align:left;border-spacing:12px">
<thead><tr><th><?=t('Email','Correo')?></th><th><?=t('Role','Rol')?></th><th><?=t('Usage','Uso')?></th><th>Plan</th><th></th></tr></thead>
<tbody>
<?php foreach (sql('SELECT u.id,email,u.`role`,plan,period,allowance FROM users u JOIN plans p ON p.code=u.plan ORDER BY u.id DESC') as $teacher):
    $form='user-'.$teacher['id'];
    $master=$user['role']==='master_admin';
    $editable=$master || $teacher['role']==='teacher';
?>
<tr>
<td><?=e($teacher['email'])?></td>
<td><?php if ($master && $teacher['role']!=='master_admin'): ?>
<select form="<?=$form?>" name="role" aria-label="<?=t('Role','Rol')?>">
<?php foreach (['teacher','admin'] as $role): ?>
<option value="<?=$role?>" <?=$role===$teacher['role']?'selected':''?>><?=$roles[$role]?></option>
<?php endforeach ?></select>
<?php else: ?><?=$roles[$teacher['role']]?><?php endif ?></td>
<td><?=used($teacher)?> / <?=$teacher['allowance']?> · <?=$teacher['period']==='week'?t('week','semana'):t('month','mes')?></td>
<td><select form="<?=$form?>" name="plan" aria-label="Plan" <?=$editable?'':'disabled'?>><?php foreach ($plans as $plan): ?><option <?=$teacher['plan']===$plan?'selected':''?> value="<?=e($plan)?>"><?=e(ucfirst($plan))?></option><?php endforeach ?></select></td>
<td><?php if ($editable): ?><form id="<?=$form?>" method="post"><?=token()?><input type="hidden" name="uid" value="<?=$teacher['id']?>">
<button class="soft"><?=t('Save','Guardar')?></button></form><?php endif ?></td>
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
    'waterArt'=>WATER_ART,
    'worksheetTemplate'=>$brief['template']??'mixed','extraFields'=>resourceFields($brief['type']),'extraLabels'=>phase2Labels(),'review'=>reviewLocations($data),'icons'=>SLIDE_ICONS,'fonts'=>RESOURCE_FONTS,
    'id'=>$resource['id'],'version'=>$resource['version'],'content'=>$data,
    'brief'=>['topic'=>$brief['topic']??$data['title'],'subject'=>subjectName($brief['subject']),'grade'=>gradeLabel($brief['grade']),'language'=>$brief['language'],'type'=>$brief['type']],
    'choices'=>choiceCount($brief['grade']),'path'=>subjectPath($brief['subject']),'themes'=>THEMES,'colors'=>SECTION_COLORS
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
