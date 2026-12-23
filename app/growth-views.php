<?php
function galleryCards(string $language,string $query='',int $limit=0): void {
    $shown=0; $usedArt=[];
    foreach (exampleCatalog() as $path=>$entry) {
        $b=$entry['brief']; $data=$entry['content'];
        if ($b['language']!==$language) continue;
        if ($query!=='' && mb_stripos($entry['title'].' '.$b['subject'].' '.subjectName($b['subject']).' '.gradeLabel($b['grade']),$query)===false) continue;
        $counts=[];
        $slides=array_sum(array_map(fn($unit)=>count($unit['slides']),$data['lessons']??[]));
        if ($slides) $counts[]=$slides.' '.t('slides','diapositivas');
        if (isset($data['worksheet'])) $counts[]=count($data['worksheet']['questions']).' '.t('practice questions','preguntas de práctica');
        if (isset($data['quiz'])) $counts[]=count($data['quiz']['questions']).' '.t('quiz questions','preguntas de evaluación');
        $art=documentArt($b,$data);
        $type=resourceIcon($b['type']);
        $typeLabel=resourceTypes()[$type];
        echo '<article class="panel">';
        if ($art) {
            $art=relatedLessonArt($art,$data,$usedArt,true);
            $variation=($usedArt[$art]??0)%4;
            countLessonArt($usedArt,$art);
            echo '<div class="gallery-art-frame" data-variant="'.$variation.'"><img class="gallery-sample-art" src="'.e(url('assets/lesson-art/'.$art.'.jpg')).'" alt="" loading="lazy"></div>';
        }
        echo '<div class="gallery-resource-type"><img src="'.e(url('assets/'.$type.'.svg')).'" alt="" width="28" height="28"><span>'.e($typeLabel).'</span></div><small>'.
            e(subjectName($b['subject']).' · '.gradeLabel($b['grade'])).'</small><h2>'.e($entry['title']).'</h2><p>'.
            e(implode(' · ',$counts)).'</p><a class="soft" href="'.e(url('example/'.$path)).'">'.t('Explore resource','Explorar recurso').'</a></article>';
        $shown++;
        if($limit>0 && $shown>=$limit) break;
    }
}
function homepageExamples(string $language): void {
    $catalog=exampleCatalog();
    $slugs=[$language==='es'?'water-cycle':'water-cycle-early','world-war-i','water-booklet','water-organiser','water-poster','water-reading'];
    $used=array_fill_keys(['showcasewater','showcasepizza','showcaseegypt','showcasespace','showcasefox','showcasewhale'],1);
    ?>
    <section class="homepage-examples" aria-labelledby="homepage-examples-title">
      <div class="homepage-examples-heading">
        <div><h2 id="homepage-examples-title"><?=t('Explore classroom examples','Explora ejemplos para el aula')?></h2>
          <p><?=t('Open complete, ready-to-teach resources and see how they work.','Abre recursos completos, listos para enseñar, y descubre cómo funcionan.')?></p></div>
        <a class="soft homepage-examples-all" href="<?=e(url('gallery/'.$language))?>"><?=t('Browse all examples','Ver todos los ejemplos')?> <?=icon('arrow')?></a>
      </div>
      <div class="homepage-example-list">
      <?php foreach ($slugs as $slug):
          $path=$language.'/'.$slug;
          $entry=$catalog[$path]??null;
          if (!$entry) continue;
          $brief=$entry['brief']; $data=$entry['content'];
          $type=resourceIcon($brief['type']);
          $art=documentArt($brief,$data);
          if ($art) {
              $art=relatedLessonArt($art,$data,$used,true);
              countLessonArt($used,$art);
          }
          ?>
          <a class="homepage-example" href="<?=e(url('example/'.$path))?>">
            <img class="homepage-example-image" src="<?=e(url($art?'assets/lesson-art/'.$art.'.jpg':'assets/'.$type.'.svg'))?>" alt="" loading="lazy">
            <div class="homepage-example-copy">
              <span class="homepage-example-type"><img src="<?=e(url('assets/'.$type.'.svg'))?>" alt="" width="22" height="22"><?=e(resourceTypes()[$type])?></span>
              <strong><?=e($entry['title'])?></strong>
              <small><?=e(subjectName($brief['subject']).' · '.gradeLabel($brief['grade']))?></small>
            </div>
            <span class="homepage-example-arrow"><?=icon('arrow')?></span>
          </a>
      <?php endforeach ?>
      </div>
    </section>
    <?php
}
function pricingCards(array|false $user): void { ?>
<p><?=t('All prices in US dollars (USD).','Todos los precios en dólares estadounidenses (USD).')?></p>
<label><?=t('Billing period','Periodo de facturación')?> <select id="billing"><option value="monthly"><?=t('Monthly equivalent','Equivalente mensual')?></option><option value="annual"><?=t('Annual total','Total anual')?></option></select></label>
<div class="cards"><?php foreach (sql('SELECT * FROM plans ORDER BY price') as $p): $price=(float)$p['price']; ?>
<article class="panel"><h2><?=e(ucfirst($p['code']))?></h2><strong class="price" data-month-price="<?=e('$'.number_format($price,2).' USD / '.t('mo','mes'))?>" data-year-price="<?=e('$'.number_format($price*12,2).' USD / '.t('year','año'))?>">$<?=number_format($price,2)?> USD / <?=t('mo','mes')?></strong>
<p><?=e($p['allowance'])?> <?=t('generations','generaciones')?> / <?=$p['period']==='week'?t('week','semana'):t('month','mes')?></p><p><?=t('Annual billing total','Total anual')?> $<?=number_format($price*12,2)?> USD</p>
<?php if ($p['code']==='free'): ?><a href="<?=e(url('register'))?>" class="primary"><?=t('Start free','Empezar gratis')?></a>
<?php else: $checkout=CFG['CHECKOUT_'.strtoupper($p['code'])]??''; if (str_starts_with($checkout,'https://')): ?><a class="primary" href="<?=e($checkout)?>"><?=t('Upgrade','Mejorar plan')?></a><?php else: ?><button disabled class="soft"><?=t('Checkout coming soon','Pagos próximamente')?></button><?php endif; endif ?>
</article><?php endforeach ?></div>
<table class="growth-table"><thead><tr><th><?=t('Features','Funciones')?></th><th>Free</th><th>Pro</th><th>Max</th></tr></thead><tbody>
<?php foreach ([t('Editor and themes','Editor y temas'),t('PDF, Word and PowerPoint','PDF, Word y PowerPoint'),t('Library and sharing','Biblioteca y enlaces'),t('First five creations','Primeras cinco creaciones')] as $f): ?><tr><td><?=e($f)?></td><td>✓</td><td>✓</td><td>✓</td></tr><?php endforeach ?></tbody></table>
<section class="growth-section"><h2><?=t('Questions about plans','Preguntas sobre planes')?></h2>
<details><summary><?=t('What counts as a generation?','¿Qué cuenta como generación?')?></summary><p><?=t('An uncached successful creation or regeneration. Editing, downloads and cached results are free. The first five uncached creations after joining are included outside your regular quota.','Una creación o regeneración exitosa sin caché. La edición, las descargas y los resultados en caché son gratuitos. Las primeras cinco creaciones sin caché quedan fuera de tu cuota habitual.')?></p></details>
<details><summary><?=t('Can I cancel or request a refund?','¿Puedo cancelar o solicitar un reembolso?')?></summary><p><?=t('Checkout is subject to the payment provider terms. Contact support before purchasing or to request cancellation or a refund.','Los pagos están sujetos a las condiciones del proveedor. Contacta con soporte antes de pagar o para solicitar una cancelación o reembolso.')?> <a href="<?=e(url('refund'))?>"><?=t('Refund information','Información de reembolso')?></a></p></details>
</section><?php }
function onboarding(array $user): void {
    $tasks=['lesson'=>t('Create a lesson','Crear una clase'),'quiz'=>t('Create a quiz','Crear una evaluación'),'worksheet'=>t('Create a worksheet','Crear una hoja'),'series'=>t('Create a series','Crear una serie'),'teach'=>t('Present a lesson','Presentar una clase')];
    $done=sql('SELECT task FROM forge_checklist WHERE user_id=?',[$user['id']])->fetchAll(PDO::FETCH_COLUMN);
    $count=count(array_intersect(array_keys($tasks),$done));
    if ($count>=5) return;
    ?>
    <section class="panel onboarding-card" id="onboarding-card" data-onboarding-user="<?=(int)$user['id']?>">
    <button class="onboarding-dismiss" type="button" aria-label="<?=t('Dismiss onboarding checklist','Cerrar lista de inicio')?>">×</button>
    <h2><?=t('Prepare your classroom','Prepara tu aula')?></h2><p><?=$count?>/5 <?=t('completed · Your first 5 creations are free—no credits used.','completadas · Tus primeras 5 creaciones son gratuitas, sin gastar créditos.')?></p>
    <ul class="onboarding-checklist"><?php foreach($tasks as $key=>$label): $complete=in_array($key,$done,true); ?><li><button type="button" class="onboarding-pill <?=$complete?'complete':''?>" data-resource-select="<?=$key==='teach'?'lesson':$key?>"><span aria-hidden="true"><?=$complete?'✓':'○'?></span><?=e($label)?><span class="sr-only"><?=$complete?t('Completed','Completado'):t('Incomplete','Pendiente')?></span></button></li><?php endforeach ?></ul>
    </section>
    <?php
}
function publicSlideFrame(array $slide,array $palette,string $meta,string $badge,bool $cover=false,?string $art=null,bool $keys=false,string $font='Arial'): void {
    [$tone,$accent,$sheet,$pop]=$palette;
    $layout=in_array($slide['layout']??'',SLIDE_LAYOUTS,true)?$slide['layout']:'standard';
    ?>
    <div class="slide-frame sample-frame" style="--tone:#<?=e($tone)?>;--accent:#<?=e($accent)?>;--sheet:#<?=e($sheet)?>;--pop:#<?=e($pop)?>;--heading-font:<?=e($font)?>">
      <div class="slide-face<?=$cover?' cover':''?>" data-layout="<?=e($layout)?>" data-format="<?=e($slide['format']??'list')?>" data-transition="<?=e($slide['transition']??'fade')?>"
        <?php if(isset($slide['activity_type'])): ?>data-activity="<?=e($slide['activity_type'])?>" <?php endif ?>
        <?php if(isset($slide['bank'])): ?>data-bank="<?=e(encode($slide['bank']))?>" <?php endif ?>
        <?php if($keys&&isset($slide['solution'])): ?>data-solution="<?=e($slide['solution'])?>" <?php endif ?>
        <?php if(!empty($slide['free_canvas'])): ?>data-canvas="1"<?php endif ?> <?php if(!empty($slide['layers'])): ?>data-objects="<?=e(encode(array_values(array_filter($slide['layers'],fn($l)=>!in_array($l['type'],['video','audio','gif'],true)))))?>"<?php endif ?>>
        <div class="slide-head"><?=icon('book')?><span><?=e($meta)?></span><?php if(preg_match('/^[a-zA-Z0-9_-]{11}$/D',$slide['video_id']??'')): ?><a href="https://youtu.be/<?=e($slide['video_id'])?>" target="_blank" rel="noopener noreferrer" style="color:inherit"><?=t('Watch video','Ver video')?> ↗</a><?php endif ?><b><?=e($badge)?></b></div>
        <div class="slide-area">
          <div class="slide-copy">
            <div class="slide-heading"><?=e($slide['title'])?></div>
            <?php if (!empty($slide['bullets'])): ?><ul><?php foreach($slide['bullets'] as $line): ?><li><?php if (($slide['format']??'')==='table'): foreach(explode('|',$line) as $cell): ?><span><?=e(trim($cell))?></span><?php endforeach; elseif (($slide['activity_type']??'')==='image_match' && isset(LESSON_ART[$line])): ?><img src="<?=e(url('assets/lesson-art/'.$line.'.jpg'))?>" alt="" style="width:10cqw"><?php else: ?><?=e($line)?><?php endif ?></li><?php endforeach ?></ul><?php endif ?>
            <?php if(isset($slide['bank'])): ?><p class="word-bank"><?=e(implode(' · ',$slide['bank']))?></p><?php endif ?>
          </div>
          <?php if (!empty($slide['diagram']['nodes'])): ?>
            <div class="sample-diagram"><?=diagramSvg($slide['diagram'],$palette)?></div>
          <?php elseif (isset($slide['shape'])): ?>
            <div class="sample-diagram"><?=lessonShape($slide['shape'],$accent)?></div>
          <?php elseif (isset($slide['photo'])): ?>
            <img class="lesson-art" src="data:image/jpeg;base64,<?=e($slide['photo'])?>" alt="">
          <?php elseif ($art && (isset($slide['art']) || (!isset($slide['activity_type']) && !in_array($slide['format']??'',['table','columns','timeline'],true)))): ?>
            <img class="lesson-art" src="<?=e(url('assets/lesson-art/'.$art.'.jpg'))?>" alt="" decoding="async">
          <?php endif ?>
        </div>
        <?php if (!empty($slide['check_question'])): ?><div class="slide-check"><strong><?=t('Quick check','Comprueba')?></strong><span><?=e($slide['check_question'])?></span></div><?php endif ?>
      </div>
    </div>
    <?php
}

function publicResource(array $data,array $brief,string $base,bool $keys,bool $user): void {
    $data=separateSlideFields($data,$brief['language']==='es');
    $palette=resourcePalette($data);
    $font=RESOURCE_FONTS[$data['font']??'modern']??'Arial';
    $slideMeta=subjectName($brief['subject']).' · '.gradeLabel($brief['grade']);
    $hasSlides=!empty($data['lessons']);
    $coverArt=$hasSlides?documentArt($brief,$data):null;
    $usedArt=$coverArt?[$coverArt=>1]:[];
    $slideNumber=0;
    ?>
    <section class="intro public-resource-intro"><div><h1><?=e($data['title'])?></h1><p><?=e(subjectName($brief['subject']).' · '.gradeLabel($brief['grade']))?></p></div></section>
    <div class="actions public-resource-actions">
    <?php if ($hasSlides): ?><button type="button" class="primary public-present" data-present-lesson>▶ <?=t('Present lesson','Presentar clase')?></button><?php endif ?>
    <?php if (isset($data['quiz']) && $keys): ?><button type="button" class="primary" data-present-quiz="<?=e(encode($data['quiz']))?>" data-quiz-palette="<?=e(encode($palette))?>"><?=t('Present quiz','Presentar evaluación')?></button><?php endif ?>
    <details class="lesson-downloads"><summary><?=t('Export','Exportar')?> ↓</summary><div class="actions">
    <?php foreach (['pdf'=>t('Download PDF','Descargar PDF'),'print'=>t('Print','Imprimir'),'docx'=>'Word','pptx'=>'PowerPoint','html'=>'HTML'] as $f=>$label): ?><a class="soft" href="<?=e(url($base.'?format='.$f.'&keys=0'))?>"><?=e($label)?></a><?php endforeach ?>
    <?php if ($user && cloudGoogleEnabled('drive')): foreach(['docx'=>'Google Docs','pptx'=>t('Google Slides','Presentaciones de Google')] as $format=>$name): ?><button type="button" class="soft" data-drive-url="<?=e(url($base.'?format='.$format.'&keys=0'))?>"><?=e($name)?></button><?php endforeach; endif ?>
    <?php if ($keys): ?><a class="soft"  href="<?=e(url($base.'?format=pdf&keys=1'))?>"><?=t('PDF with answer keys','PDF con respuestas')?></a><a class="soft" href="<?=e(url($base.'?format=print&keys=1'))?>"><?=t('Print with answer keys','Imprimir con respuestas')?></a><?php endif ?>
    </div></details>
    <?php if (str_starts_with($base,'guest/')): ?><a class="primary" href="<?=e(url('register'))?>"><?=t('Save to my library','Guardar en mi biblioteca')?></a>
    <?php elseif ($keys): ?><form method="post"><?=token()?><button class="primary" name="remix" value="1"><?=t('Remix this resource','Adaptar este recurso')?></button></form><?php endif ?>
    <button class="soft" data-public-copy="<?=e(url($base.'?format=copy&keys=0'))?>"><?=t('Copy to Google Docs','Copiar a Google Docs')?></button>
    <?php if (!str_starts_with($base,'guest/')): ?><button class="soft" data-clipboard="<?=e(url($base))?>"><?=t('Copy link','Copiar enlace')?></button><?php endif ?>
    <?php if (!str_starts_with($base,'guest/')): ?><a class="soft" target="_blank" rel="noopener" href="https://classroom.google.com/share?url=<?=rawurlencode(url($base))?>">Google Classroom</a><?php endif ?>
    </div>
    <div class="public-resource">
    <?php if(isset($data['verses'])) songPlayer(array_intersect_key($data,array_flip(['title','verses','music']))+['language'=>$brief['language']]); ?>
    <?php if(isset($data['cards']) && $keys): foreach($data['cards'] as $card): ?><details class="panel"><summary><?=e($card['front'])?></summary><?php if(isset(LESSON_ART[$card['art']??''])): ?><img class="public-question-art" src="<?=e(url('assets/lesson-art/'.$card['art'].'.jpg'))?>" alt=""><?php endif ?><p><?=e($card['back'])?></p></details><?php endforeach; endif ?>
    <?php foreach(phase2Blocks(array_diff_key($data,['verses'=>true]+($keys?['cards'=>true]:[])),false,$brief) as [$kind,$heading,$lines,$meta]): ?>
    <section class="panel public-document-card" data-section-icon="<?=e(resourceIcon($brief['type']))?>" style="--sample-ink:#<?=e($palette[0])?>;--sample-accent:#<?=e($palette[1])?>;--sample-sheet:#<?=e($palette[2])?>">
    <h2><?=e($heading)?></h2>
    <?php if(isset($meta['paperArt'])): ?><img src="<?=e(url('assets/lesson-art/'.$meta['paperArt'].'.jpg'))?>" alt="" loading="lazy"><?php endif ?>
    <?php foreach($lines as $line): ?><p><?=documentLine($line,$meta)?></p><?php endforeach ?>
    </section><?php endforeach ?>
    <?php foreach ($data['lessons']??[] as $unit): ?><section class="panel" data-section-icon="lesson"><h2><?=e($unit['title'])?></h2><h3 data-section-icon="target"><?=t('Learning objectives','Objetivos de aprendizaje')?></h3><ul><?php foreach ($unit['objectives'] as $line): ?><li><?=e($line)?></li><?php endforeach ?></ul>
    <?php if (!empty($unit['hook'])): ?><h3 data-section-icon="spark"><?=t('Opening hook','Para empezar')?></h3><p><?=e($unit['hook'])?></p><?php endif ?>
    <?php if(!empty($unit['slides'])): ?><h3 data-section-icon="slide"><?=t('Slides','Diapositivas')?></h3><?php endif ?>
    <?php foreach ($unit['slides'] as $i=>$slide):
        if (!empty($slide['skip'])) continue;
        $slideNumber++;
        $art=lessonArt($brief,$data,$slide,$usedArt);
        if (visibleSlideArt($slide)) countLessonArt($usedArt,$art);
        ?><article class="panel public-slide" data-section-icon="slide" data-slide-number="<?=$slideNumber?>"><h3><?=e($slide['title'])?></h3><?php publicSlideFrame($slide,$palette,$slideMeta,t('Slide','Diapositiva').' '.$slideNumber,false,$art,$keys,$font); ?></article><?php endforeach ?>
    <?php if (isset($unit['vocabulary'])): ?><h3 data-section-icon="book"><?=t('Vocabulary','Vocabulario')?></h3><?php foreach ($unit['vocabulary'] as $v): ?><p><strong><?=e($v['term'])?></strong> · <?=e($v['definition'])?></p><?php endforeach; endif ?>
    <h3 data-section-icon="hands"><?=t('Activity','Actividad')?></h3><?php if (!empty($unit['activity']['materials'])): ?><p><strong><?=t('Materials','Materiales')?></strong> · <?=e(implode(', ',$unit['activity']['materials']))?></p><?php endif ?><?php foreach ($unit['activities']??$unit['activity']['steps']??[] as $line): ?><p><?=e($line)?></p><?php endforeach ?>
    <?php if (!empty($unit['activity']['support'])): ?><p><strong><?=t('Support','Apoyo')?></strong> · <?=e($unit['activity']['support'])?></p><p><strong><?=t('Extension','Ampliación')?></strong> · <?=e($unit['activity']['extension']??'')?></p><?php endif ?>
    <?php if(!empty($unit['song'])): ?><h3 data-section-icon="song"><?=t('Song / chant','Canción / canto')?></h3><?php songPlayer($unit['song']+['language'=>$brief['language']]); endif ?>
    <h3 data-section-icon="exit-ticket"><?=t('Exit ticket','Cierre')?></h3><?php foreach (exitLines($unit,'prompt') as $line): ?><p><?=e($line)?></p><?php endforeach ?></section><?php endforeach ?>
    <?php foreach (['worksheet'=>t('Worksheet','Hoja de trabajo'),'quiz'=>t('Quiz','Evaluación')] as $key=>$label): if (!isset($data[$key])) continue; ?><section class="panel" data-section-icon="<?=e($key)?>"><h2><?=e($label)?></h2><p><?=e($data[$key]['instructions'])?></p><ol><?php foreach ($data[$key]['questions'] as $q): ?><li><?php if($key==='worksheet' && isset($q['section'])): ?><strong><?=e($q['section']['title'])?></strong><p><?=nl2br(e($q['section']['instructions']))?></p><?php endif ?><?=e($q['prompt'])?><?php if($key==='worksheet' && !in_array($q['kind'],['image_match','label'],true) && isset(LESSON_ART[$q['art']??''])): ?><img class="public-question-art" src="<?=e(url('assets/lesson-art/'.$q['art'].'.jpg'))?>" alt=""><?php endif ?><?php if($q['kind']==='image_match'): ?><div class="quiz-image-preview"><?php foreach($q['task_items']??[] as $i=>$art): if(!isset(LESSON_ART[$art]))continue; ?><figure><img src="<?=e(url('assets/lesson-art/'.$art.'.jpg'))?>" alt="<?=e(t('Illustration ','Ilustración ').($i+1))?>"><figcaption><?=$i+1?></figcaption></figure><?php endforeach ?></div><?php endif ?>
    <?php if($q['kind']==='label'): ?><div class="sample-diagram"><?=diagramSvg(['type'=>'labeled-parts','nodes'=>array_map(fn($i)=>(string)($i+1),array_keys($q['task_items'])),'labels'=>$q['task_items']],$palette)?></div><?php endif ?>
    <?php foreach(worksheetTaskLines($q) as $line): ?><p><?=e($line)?></p><?php endforeach ?><ul><?php foreach ($q['choices'] as $choice): ?><li><?=e($choice)?></li><?php endforeach ?></ul></li><?php endforeach ?></ol></section><?php endforeach ?>
    </div>
    <?php if ($hasSlides): ?>
      <template id="public-deck-cover"><?php publicSlideFrame(['title'=>$data['title']],$palette,$slideMeta,t('Lesson','Clase'),true,$coverArt,false,$font); ?></template>
      <div hidden id="public-deck-extras">
      <?php foreach($data['lessons'] as $index=>$unit): ?>
        <template data-unit-start="<?=$index?>"><?php publicSlideFrame(['title'=>t('Learning objectives','Objetivos de aprendizaje'),'bullets'=>$unit['objectives']],$palette,$slideMeta,t('Objectives','Objetivos'),false,'goal',false,$font); ?></template>
        <?php foreach(array_chunk($unit['vocabulary']??[],3) as $terms): ?>
          <template data-unit-end="<?=$index?>"><?php publicSlideFrame(['title'=>t('Vocabulary','Vocabulario'),'bullets'=>array_map(fn($term)=>$term['term'].' — '.$term['definition'],$terms)],$palette,$slideMeta,t('Vocabulary','Vocabulario'),false,'book',false,$font); ?></template>
        <?php endforeach ?>
        <?php $activity=$unit['activities']??$unit['activity']['steps']??[];
          if (!empty($unit['activity']['materials'])) array_unshift($activity,t('Materials','Materiales').' · '.implode(', ',$unit['activity']['materials']));
          foreach(array_chunk($activity,3) as $steps): ?>
          <template data-unit-end="<?=$index?>"><?php publicSlideFrame(['title'=>t('Hands-on activity','Actividad práctica'),'bullets'=>$steps],$palette,$slideMeta,t('Activity','Actividad'),false,'task',false,$font); ?></template>
        <?php endforeach ?>
        <template data-unit-end="<?=$index?>"><?php publicSlideFrame(['title'=>t('Exit ticket','Cierre'),'bullets'=>exitLines($unit,'prompt')],$palette,$slideMeta,t('Exit ticket','Cierre'),false,'ideas',false,$font); ?></template>
      <?php endforeach ?>
      </div>
    <?php endif ?><?php
}

function resourceShowcase(): void {
    $layout=(growthSettings()['showcase_layout']??'carousel')==='grid'?'grid':'carousel';
    $types=resourceTypes();
    $cards=[
        ['lesson','Science',5,t('Where does the rain go?','¿Adónde va la lluvia?'),
            t('Trace a drop of water from a mountain lake to a cloud with slides and a hands-on activity.','Sigue una gota desde un lago hasta las nubes con diapositivas y una actividad práctica.')],
        ['worksheet','Mathematics',3,t('Pizza shop fractions','Fracciones en la pizzería'),
            t('Share a pizza in equal slices. Practice halves, quarters and eighths on a printable worksheet.','Reparte una pizza en partes iguales. Practica medios, cuartos y octavos en una hoja imprimible.')],
        ['quiz','History',6,t('Secrets of ancient Egypt','Secretos del antiguo Egipto'),
            t('Find out what students know about the Nile, the pyramids and daily life. Includes an answer key.','Descubre qué saben sobre el Nilo, las pirámides y la vida cotidiana. Incluye respuestas.')],
        ['flashcards','Science',4,t('A tour of the solar system','Un viaje por el sistema solar'),
            t('Turn planet clues into a study deck students can use to quiz a partner.','Convierte las pistas sobre planetas en tarjetas para repasar en parejas.')],
        ['reading','Language arts',3,t('The fox on the forest trail','El zorro del sendero'),
            t('Explore one woodland adventure at three reading levels, with vocabulary and questions.','Comparte una aventura en el bosque en tres niveles de lectura, con vocabulario y preguntas.')],
        ['song','Science',2,t('Sing like a whale','Canta como una ballena'),
            t('Teach how whales communicate with a chorus the whole class can sing together.','Enseña cómo se comunican las ballenas con un coro para cantar en grupo.')]
    ];
    ?>
    <section class="showcase" data-layout="<?=$layout?>" aria-labelledby="showcase-title">
      <div class="showcase-header">
        <h2 id="showcase-title"><?=t('What will you teach next?','¿Qué vas a enseñar después?')?></h2>
        <?php if($layout==='carousel'): ?>
        <div class="showcase-controls" hidden>
          <button type="button" aria-controls="showcase-track" aria-label="<?=t('Previous resources','Recursos anteriores')?>"><?=icon('arrow')?></button>
          <button type="button" aria-controls="showcase-track" aria-label="<?=t('Next resources','Recursos siguientes')?>"><?=icon('arrow')?></button>
        </div>
        <?php endif ?>
      </div>
      <div id="showcase-track">
        <?php
        $artDescriptions=[
            'lesson'=>t('Geometric mountains, rain clouds and a winding stream flowing into a lake.','Montañas geométricas, nubes de lluvia y un arroyo que desemboca en un lago.'),
            'worksheet'=>t('Overhead illustration of a sliced pizza with basil and tomatoes.','Ilustración desde arriba de una pizza cortada con albahaca y tomates.'),
            'quiz'=>t('Pyramids in the distance beyond the Nile, with a sailboat and date palms.','Pirámides a lo lejos junto al Nilo, con un velero y palmeras datileras.'),
            'flashcards'=>t('Ringed planet and smaller planets against a starry sky.','Planeta con anillos y planetas pequeños sobre un cielo estrellado.'),
            'reading'=>t('A russet fox on a winding woodland trail.','Un zorro rojizo en un sendero sinuoso del bosque.'),
            'song'=>t('A whale swimming through a colorful underwater landscape.','Una ballena nadando en un paisaje submarino colorido.')
        ];
        foreach($cards as [$type,$subject,$grade,$topic,$description]): ?>
        <button type="button" class="showcase-card" data-type="<?=e($type)?>" data-subject="<?=array_search($subject,array_keys(SUBJECTS),true)?>" data-grade="<?=$grade+1?>">
          <img width="600" height="360" loading="lazy" decoding="async" src="<?=e(url('assets/showcase-'.$type.'.webp'))?>" alt="<?=e($artDescriptions[$type])?>">
          <span class="showcase-meta"><?=e($types[$type])?> · <?=e(gradeLabel('Grade '.$grade))?></span>
          <strong><?=e($topic)?></strong>
          <span class="showcase-description"><?=e($description)?></span>
          <span class="showcase-link"><?=t('Use this idea','Usar esta idea')?><?=icon('arrow')?></span>
        </button>
        <?php endforeach ?>
      </div>
    </section>
    <?php
}
