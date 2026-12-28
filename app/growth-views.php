<?php
function exampleThumbnail(string $art): string {
    // Ship the small retro war cover with the page, even on PHP-only updates.
    if ($art==='editorialschool117') return 'data:image/jpeg;base64,'.WWI_RETRO_THUMB;
    return url('assets/lesson-art/'.$art.'.jpg');
}


// Resolve public artwork at render time, leaving saved resources untouched.
function publicArtwork(string $key): string {
    if(!$key) return '';
    if(isset(LESSON_ART[$key]) && artAllowed($key,[])) return $key;
    $choices=artSiblings($key);
    foreach(EDITORIAL_ART as $base=>$variant){
        if($variant===$key || $base===$key) array_push($choices,$variant,$base);
    }
    if(in_array($key,WATER_ART,true)) $choices=array_merge($choices,WATER_ART);
    if(str_starts_with($key,'wwi')) array_push($choices,'editorialschool117','editorialhistory','history');
    foreach($choices as $id) if(isset(LESSON_ART[$id]) && artAllowed($id,[])) return $id;
    return '';
}

function exampleArtwork(array $data): array {
    unset($data['illustration_style']);
    array_walk_recursive($data,function(&$value,$field){
        if(is_string($value) && (isset(LESSON_ART[$value]) || preg_match('/^flat[a-z]+$/',$value))
           && in_array($field,['art','paper_art','value','image_art'],true)) $value=publicArtwork($value);
    });
    return $data;
}

function galleryCards(string $language,string $query='',int $limit=0,string $filter='',string $grade='',string $subject=''): int {
    $shown=0; $usedArt=[];
    foreach (exampleCatalog() as $path=>$entry) {
        $b=$entry['brief'];
        if (($grade!=='' && gradeLabel($b['grade'])!==$grade) || ($subject!=='' && subjectName($b['subject'])!==$subject)) continue;
        if ($b['language']!==$language || ($filter!=='' && $b['type']!==$filter)) continue;
        if ($query!=='' && mb_stripos($entry['title'].' '.$b['subject'].' '.subjectName($b['subject']).' '.gradeLabel($b['grade']),$query)===false) continue;
        $data=exampleArtwork($entry['content']);
        $counts=[];
        $slides=array_sum(array_map(fn($unit)=>count($unit['slides']),$data['lessons']??[]));
        if ($slides) $counts[]=$slides.' '.t('slides','diapositivas');
        if (isset($data['worksheet'])) $counts[]=count($data['worksheet']['questions']).' '.t('practice questions','preguntas de práctica');
        if (isset($data['quiz'])) $counts[]=count($data['quiz']['questions']).' '.t('quiz questions','preguntas de evaluación');
        $art=documentArt($b,$data);
        if(preg_match("~primera guerra mundial|world war (?:one|i|1)\b~iu",($b["topic"]??"")." ".($data["title"]??""))) $art=artForStyle("wwiverdun",[]) ?: artForStyle("editorialschool117",[]) ?: artForStyle("history",[]);
        $type=resourceIcon($b['type']);
        $typeLabel=resourceTypes()[$type];
        echo '<article class="panel">';
        if ($art) $art=relatedLessonArt($art,[],$usedArt,true) ?: publicArtwork($art);
        if ($art) {
            $variation=($usedArt[$art]??0)%4;
            countLessonArt($usedArt,$art);
            echo '<div class="gallery-art-frame" data-variant="'.$variation.'"><img class="gallery-sample-art" src="'.e(exampleThumbnail($art)).'" alt="" loading="lazy"></div>';
        }
        echo '<div class="gallery-resource-type"><img src="'.e(url('assets/'.$type.'.svg')).'" alt="" width="28" height="28"><span>'.e($typeLabel).'</span></div><small>'.
            e(subjectName($b['subject']).' · '.gradeLabel($b['grade'])).'</small><h2>'.e($entry['title']).'</h2><p>'.
            e(implode(' · ',$counts)).'</p><a class="gallery-open" aria-label="'.e(t('Explore resource','Explorar recurso').' · '.$entry['title']).'" href="'.e(url('example/'.$path)).'">'.t('Explore resource','Explorar recurso').icon('arrow').'</a></article>';
        $shown++;
        if($limit>0 && $shown>=$limit) break;
    }
    return $shown;
}
function homepageExamples(string $language,array $appearance): void {
    $catalog=exampleCatalog();
    $slugs=[$language==='es'?'water-cycle':'water-cycle-early','world-war-i','water-booklet','water-organiser','water-poster','water-reading'];
    $used=array_fill_keys(['raindrop','showcasewater','showcasepizza','showcaseegypt','showcasespace','showcasefox','showcasewhale'],1);
    ?>
    <details class="homepage-examples" data-example-stripes="<?=$appearance['examples_enabled']?e($appearance['examples_style']):'off'?>" style="--stripe-intensity:<?=$appearance['examples_intensity']?>">
      <summary class="homepage-examples-summary">
        <span class="homepage-examples-icon"><?=icon('gallery')?></span>
        <h2><?=t('Explore classroom examples','Explora ejemplos para el aula')?></h2>
      </summary>
      <div class="homepage-examples-content">
      <div class="homepage-examples-heading">
        <p><?=t('Open complete, ready-to-teach resources and see how they work.','Abre recursos completos, listos para enseñar, y descubre cómo funcionan.')?></p>
        <a class="soft homepage-examples-all" href="<?=e(url('gallery/'.$language))?>"><?=t('Browse all examples','Ver todos los ejemplos')?> <?=icon('arrow')?></a>
      </div>
      <div class="homepage-example-list">
      <?php foreach ($slugs as $slug):
          $path=$language.'/'.$slug;
          $entry=$catalog[$path]??null;
          if (!$entry) continue;
          $brief=$entry['brief']; $data=exampleArtwork($entry['content']);
          $type=resourceIcon($brief['type']);
          $typeIcon=match($type) {
              'lesson'=>'slide','quiz'=>'question','booklet'=>'book',
              'organiser'=>'gallery','poster'=>'preview','reading'=>'library',
              default=>'pencil',
          };
          // Curated gallery thumbnails are independent of the lesson's illustration style.
          $art=match($slug) {
              'water-cycle','water-cycle-early'=>'ocean',
              'world-war-i'=>publicArtwork('wwiverdun'),
              default=>documentArt($brief,$data),
          };
          if ($art) $art=relatedLessonArt($art,[],$used,true) ?: publicArtwork($art);
          if (preg_match('~primera guerra mundial|world war (?:one|i|1)\b~iu',$entry['title'].' '.($brief['topic']??''))) {
              $art=publicArtwork('wwiverdun');
          }
          if ($art) {
              countLessonArt($used,$art);
          }
          ?>
          <a class="homepage-example" href="<?=e(url('example/'.$path))?>">
            <span class="homepage-example-visual<?=$art?'':' homepage-example-visual-icon'?>">
              <img class="homepage-example-image" src="<?=e($art?exampleThumbnail($art):url('assets/'.$type.'.svg'))?>" alt="" loading="lazy">
            </span>
            <div class="homepage-example-copy">
              <span class="homepage-example-type"><?=icon($typeIcon)?><span><?=e(resourceTypes()[$type])?></span></span>
              <strong><?=e($entry['title'])?></strong>
              <small><?=e(subjectName($brief['subject']).' · '.gradeLabel($brief['grade']))?></small>
            </div>
            <span class="homepage-example-arrow"><?=icon('arrow')?></span>
          </a>
      <?php endforeach ?>
      </div>
      </div>
    </details>
    <?php
}
function pricingCards(array|false $user): void {
    $purchasesOpen = purchasesEnabled();
    $billing = billingSettings();
    $ready = billingReady($billing) && (empty($billing['sandbox']) || admin($user));
    if ($ready && $user) billingSchema();
    $managed = ($ready && $user) ? sql('SELECT expires_at FROM planea_orders WHERE user_id=? AND paid_at IS NOT NULL AND expires_at>UTC_TIMESTAMP() ORDER BY expires_at DESC LIMIT 1',[$user['id']])->fetchColumn() : false;
    if ($managed): ?>
<p><?=t('Access until','Acceso hasta')?> <?=e($managed)?> UTC</p>
<?php endif ?>
<?php if ($purchasesOpen && isset($_GET['pending'])): ?><p><?=t('An open checkout expires in up to 31 minutes.','El pago abierto vence en un máximo de 31 minutos.')?></p><?php endif ?>
<?php if ($ready && $user): foreach (sql('SELECT reference,cancel_pending,expires_at FROM planea_orders JOIN planea_recurring USING(reference) WHERE user_id=? AND expires_at>UTC_TIMESTAMP()',[$user['id']]) as $sub): ?>
<?php if ($sub['cancel_pending']): ?><p><?=t('Automatic renewal canceled','Renovación cancelada')?></p>
<?php else: ?><form method="post" action="<?=e(url('billing/cancel'))?>"><?=token()?>
<input type="hidden" name="reference" value="<?=e($sub['reference'])?>">
<button class="soft"><?=t('Cancel renewal at period end','Cancelar renovación al finalizar el periodo')?></button></form>
<?php endif; endforeach; endif ?>
<p><?=t('Monthly access renews automatically until canceled. Annual access ends after 12 months. Prices in MXN.','El plan mensual se cobra cada mes hasta que lo canceles. El anual termina a los 12 meses. Precios en MXN.')?></p>
<label><?=t('Payment','Pago')?> <select id="billing"><option value="monthly"><?=t('Monthly subscription','Suscripción mensual')?></option><option value="annual"><?=t('12 months · one payment','12 meses · pago único')?></option></select></label>
<div class="cards"><?php foreach (sql('SELECT * FROM plans ORDER BY price') as $p): $price=(ACCESS_PRICES[$p['code']]['monthly']??0)/100; $annual=ACCESS_PRICES[$p['code']]['annual']??0; ?>
<article class="panel"><h2><?=e(ucfirst($p['code']))?></h2><strong class="price" data-month-price="<?=e('$'.number_format($price,2).' MXN / '.t('mo','mes'))?>" data-year-price="<?=e('$'.number_format($annual/100,2).' MXN / '.t('year','año'))?>">$<?=number_format($price,2)?> MXN / <?=t('mo','mes')?></strong>
<?php if ($p['code']==='free'): ?><p><?=e(freeOffer())?></p><?php else: ?>
<p><?=e($p['allowance'])?> <?=t('generations','generaciones')?> / <?=$p['period']==='week'?t('week','semana'):t('month','mes')?></p><p><?=t('Annual billing total','Total anual')?> $<?=number_format($annual/100,2)?> MXN</p>
<?php endif ?>
<?php if ($user && $user['plan']===$p['code']): ?><strong class="current-plan"><?=icon('check').t('Current plan','Plan actual')?></strong>
<?php elseif ($p['code']==='free' && $user): ?><a class="soft" href="<?=e(url('contact'))?>"><?=t('Contact support','Contactar a soporte')?></a>
<?php elseif ($p['code']==='free'): ?><a href="<?=e(url('register'))?>" class="primary"><?=t('Start free','Empezar gratis')?></a>
<?php elseif (!$purchasesOpen): ?>
<button disabled class="soft"><?=t('Checkout coming soon','Pagos próximamente')?></button>
<?php elseif ($ready && !$user): ?><a class="primary" href="<?=e(url('register'))?>"><?=t('Create account','Crear cuenta')?></a>
<?php elseif ($ready && $user['plan']==='free' && !$managed): ?>
<form method="post" action="<?=e(url('billing/checkout'))?>"><?=token()?>
<input type="hidden" name="plan" value="<?=e($p['code'])?>">
<input type="hidden" name="period" value="monthly" data-billing-period>
<button class="primary" data-month-action="<?=t('Subscribe','Suscribirme')?>" data-year-action="<?=t('Pay once','Pagar una vez')?>"><?=t('Subscribe','Suscribirme')?></button>
</form>
<?php elseif (!$ready): $checkout=CFG['CHECKOUT_'.strtoupper($p['code'])]??''; if (str_starts_with($checkout,'https://')): ?><a class="primary" href="<?=e($checkout)?>"><?=t('Upgrade','Mejorar plan')?></a><?php else: ?><button disabled class="soft"><?=t('Checkout coming soon','Pagos próximamente')?></button><?php endif; endif ?>
</article><?php endforeach ?></div>
<table class="growth-table"><thead><tr><th><?=t('Features','Funciones')?></th><th>Free</th><th>Pro</th><th>Max</th></tr></thead><tbody>
<tr><td><a href="<?=e(url('recursos'))?>"><?=t('Classroom resources','Recursos para el aula')?></a></td><td>30</td><td><?=t('All','Todos')?></td><td><?=t('All','Todos')?></td></tr>
<?php foreach ([t('Editor and themes','Editor y temas'),t('PDF, Word and PowerPoint','PDF, Word y PowerPoint'),t('Library and sharing','Biblioteca y enlaces')] as $f): ?><tr><td><?=e($f)?></td><td>✓</td><td>✓</td><td>✓</td></tr><?php endforeach ?></tbody></table>
<section class="growth-section"><h2><?=t('Questions about plans','Preguntas sobre planes')?></h2>
<details><summary><?=t('What counts as a generation?','¿Qué cuenta como generación?')?></summary><p><?=e(quotaGuide())?></p></details>
<details><summary><?=t('Can I cancel or request a refund?','¿Puedo cancelar o solicitar un reembolso?')?></summary><p><?=t('Cancel monthly renewal here to keep access until your paid period ends. For refunds, contact support.','Cancela aquí la renovación mensual y conserva el acceso hasta el final del periodo pagado. Para reembolsos, contacta a soporte.')?> <a href="<?=e(url('refund'))?>"><?=t('Refund information','Información de reembolso')?></a></p></details>
</section><?php }
function onboarding(array $user): void {
    $tasks=['lesson'=>t('Create a lesson','Crear una clase'),'quiz'=>t('Create a quiz','Crear una evaluación'),'worksheet'=>t('Create a worksheet','Crear una hoja'),'series'=>t('Create a series','Crear una serie'),'teach'=>t('Present a lesson','Presentar una clase')];
    $done=sql('SELECT task FROM forge_checklist WHERE user_id=?',[$user['id']])->fetchAll(PDO::FETCH_COLUMN);
    $count=count(array_intersect(array_keys($tasks),$done));
    if ($count>=5) return;
    ?>
    <section class="panel onboarding-card" id="onboarding-card" data-onboarding-user="<?=(int)$user['id']?>">
    <button class="onboarding-dismiss" type="button" aria-label="<?=t('Dismiss onboarding checklist','Cerrar lista de inicio')?>">×</button>
    <h2><?=t('Prepare your classroom','Prepara tu aula')?></h2><p><?=$count?>/5 <?=t('completed','completadas').' · '.e(quotaGuide())?></p>
    <ul class="onboarding-checklist"><?php foreach($tasks as $key=>$label): $complete=in_array($key,$done,true); ?><li><button type="button" class="onboarding-pill <?=$complete?'complete':''?>" data-resource-select="<?=$key==='teach'?'lesson':$key?>"><span aria-hidden="true"><?=$complete?'✓':'○'?></span><?=e($label)?><span class="sr-only"><?=$complete?t('Completed','Completado'):t('Incomplete','Pendiente')?></span></button></li><?php endforeach ?></ul>
    </section>
    <?php
}
function publicSlideFrame(array $slide,array $palette,string $meta,string $badge,bool $cover=false,?string $art=null,bool $keys=false,string $font='Arial',string $design='grove'): void {
    [$tone,$accent,$sheet,$pop]=$palette;
    $layout=in_array($slide['layout']??'',SLIDE_LAYOUTS,true)?$slide['layout']:'standard';
    ?>
    <div class="slide-frame sample-frame" style="--tone:#<?=e($tone)?>;--accent:#<?=e($accent)?>;--sheet:#<?=e($sheet)?>;--pop:#<?=e($pop)?>;--heading-font:<?=e($font)?>">
      <div data-resource-design="<?=e($design)?>" class="slide-face<?=$cover?' cover':''?>" data-layout="<?=e($layout)?>" data-format="<?=e($slide['format']??'list')?>" data-transition="<?=e($slide['transition']??'fade')?>"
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
            <img class="lesson-art" src="<?=e(exampleThumbnail($art))?>" alt="" decoding="async">
          <?php endif ?>
        </div>
        <?php if (!empty($slide['check_question'])): ?><div class="slide-check"><strong><?=t('Quick check','Comprueba')?></strong><span><?=e($slide['check_question'])?></span></div><?php endif ?>
      </div>
    </div>
    <?php
}

function publicResource(array $data,array $brief,string $base,bool $keys,bool $user): void {
    if(str_starts_with(ltrim($base,'/'),'example/')) $data=exampleArtwork($data);
    $data=separateSlideFields($data,$brief['language']==='es');
    $palette=resourcePalette($data);
    $font=resourceFont($data);
    $design=resourceThemeKey($data);
    $bodyFont=resourceBodyFont($data);
    $slideMeta=subjectName($brief['subject']).' · '.gradeLabel($brief['grade']);
    $hasSlides=!empty($data['lessons']);
    $coverArt=$hasSlides?documentArt($brief,$data):null;
    $usedArt=$coverArt?[$coverArt=>1]:[];
    $slideNumber=0;
    ?>
    <section class="intro public-resource-intro"><div>
    <h1 lang="<?=e($brief['language'])?>"><?=e($data['title'])?></h1>
    <p><?=e($slideMeta)?><?php if($brief['language']!==$GLOBALS['lang']): ?>
        · <?=t('Resource language','Idioma del recurso')?> · <span lang="<?=e($brief['language'])?>"><?=$brief['language']==='es'?'Español':'English'?></span>
    <?php endif ?></p>
    </div></section>
    <div class="actions public-resource-actions">
    <?php if ($hasSlides): ?><button type="button" class="primary public-present" data-present-lesson>▶ <?=t('Present lesson','Presentar clase')?></button><?php endif ?>
    <?php if (isset($data['quiz']) && $keys): ?><button type="button" class="primary" data-present-quiz="<?=e(encode($data['quiz']))?>" data-quiz-palette="<?=e(encode($palette))?>" data-quiz-design="<?=e($design)?>"><?=t('Present quiz','Presentar evaluación')?></button><?php endif ?>
    <details class="lesson-downloads"><summary><?=t('Export','Exportar')?> ↓</summary><div class="actions">
    <?php foreach (['pdf'=>t('Download PDF','Descargar PDF'),'print'=>t('Print','Imprimir'),'docx'=>'Word','pptx'=>'PowerPoint','html'=>'HTML'] as $f=>$label): ?><a class="soft" href="<?=e(url($base.'?format='.$f.'&keys=0'))?>"><?=e($label)?></a><?php endforeach ?>
    <?php if ($user && cloudGoogleEnabled('drive')): foreach(['docx'=>'Google Docs','pptx'=>t('Google Slides','Presentaciones de Google')] as $format=>$name): ?><button type="button" class="soft" data-drive-url="<?=e(url($base.'?format='.$format.'&keys=0'))?>"><?=e($name)?></button><?php endforeach; endif ?>
    <?php if ($keys): ?><a class="soft"  href="<?=e(url($base.'?format=pdf&keys=1'))?>"><?=t('PDF with answer keys','PDF con respuestas')?></a><a class="soft" href="<?=e(url($base.'?format=print&keys=1'))?>"><?=t('Print with answer keys','Imprimir con respuestas')?></a><?php endif ?>
    </div></details>
    <?php if (str_starts_with($base,'guest/')): ?><a class="primary" href="<?=e(url('register'))?>"><?=t('Save to my library','Guardar en mi biblioteca')?></a>
    <?php elseif ($keys): ?><form method="post"><?=token()?><button class="primary" name="remix" value="1"><?=t('Adapt for my class','Adaptar a mi grupo')?></button></form><?php endif ?>
    <button class="soft" data-public-copy="<?=e(url($base.'?format=copy&keys=0'))?>"><?=t('Copy to Google Docs','Copiar a Google Docs')?></button>
    <?php if (!str_starts_with($base,'guest/')): ?><button class="soft" data-clipboard="<?=e(url($base))?>"><?=t('Copy link','Copiar enlace')?></button><?php endif ?>
    <?php if (!str_starts_with($base,'guest/')): ?><a class="soft" target="_blank" rel="noopener" href="https://classroom.google.com/share?url=<?=rawurlencode(url($base))?>">Google Classroom</a><?php endif ?>
    </div>
    <div class="public-resource" lang="<?=e($brief['language'])?>" data-resource-design="<?=e($design)?>" style="--paper-heading:<?=e($font)?>;--paper-body:<?=e($bodyFont)?>;--sample-ink:#<?=$palette[0]?>;--sample-accent:#<?=$palette[1]?>;--sample-sheet:#<?=$palette[2]?>">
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
        ?><article class="panel public-slide" data-section-icon="slide" data-slide-number="<?=$slideNumber?>"><h3><?=e($slide['title'])?></h3><?php publicSlideFrame($slide,$palette,$slideMeta,t('Slide','Diapositiva').' '.$slideNumber,false,$art,$keys,$font,$design); ?></article><?php endforeach ?>
    <?php if (isset($unit['vocabulary'])): ?><h3 data-section-icon="book"><?=t('Vocabulary','Vocabulario')?></h3><?php foreach ($unit['vocabulary'] as $v): ?><p><strong><?=e($v['term'])?></strong> · <?=e($v['definition'])?></p><?php endforeach; endif ?>
    <h3 data-section-icon="hands"><?=t('Activity','Actividad')?></h3><?php if (!empty($unit['activity']['materials'])): ?><p><strong><?=t('Materials','Materiales')?></strong> · <?=e(implode(', ',$unit['activity']['materials']))?></p><?php endif ?><?php foreach ($unit['activities']??$unit['activity']['steps']??[] as $line): ?><p><?=e($line)?></p><?php endforeach ?>
    <?php if (!empty($unit['activity']['support'])): ?><p><strong><?=t('Support','Apoyo')?></strong> · <?=e($unit['activity']['support'])?></p><p><strong><?=t('Extension','Ampliación')?></strong> · <?=e($unit['activity']['extension']??'')?></p><?php endif ?>
    <?php if(!empty($unit['song'])): ?><h3 data-section-icon="song"><?=t('Song / chant','Canción / canto')?></h3><?php songPlayer($unit['song']+['language'=>$brief['language']]); endif ?>
    <h3 data-section-icon="exit-ticket"><?=t('Exit ticket','Cierre')?></h3><?php foreach (exitLines($unit,'prompt') as $line): ?><p><?=e($line)?></p><?php endforeach ?></section><?php endforeach ?>
    <?php foreach (['worksheet'=>t('Worksheet','Hoja de trabajo'),'quiz'=>t('Quiz','Evaluación')] as $key=>$label): if (!isset($data[$key])) continue; ?><section class="panel" data-section-icon="<?=e($key)?>"><h2><?=e($label)?></h2><p><?=e($data[$key]['instructions'])?></p><ol><?php foreach ($data[$key]['questions'] as $q): ?><li><?php if($key==='worksheet' && isset($q['section'])): ?><strong><?=e($q['section']['title'])?></strong><p><?=nl2br(e($q['section']['instructions']))?></p><?php endif ?><?=e($q['prompt'])?><?php if($key==='worksheet' && !in_array($q['kind'],['image_match','label'],true) && isset(LESSON_ART[$q['art']??''])): ?><img class="public-question-art" src="<?=e(url('assets/lesson-art/'.$q['art'].'.jpg'))?>" alt=""><?php endif ?><?php if($q['kind']==='image_match'): ?><div class="quiz-image-preview"><?php foreach($q['task_items']??[] as $i=>$art): if(!isset(LESSON_ART[$art]))continue; ?><figure><img src="<?=e(exampleThumbnail($art))?>" alt="<?=e(t('Illustration ','Ilustración ').($i+1))?>"><figcaption><?=$i+1?></figcaption></figure><?php endforeach ?></div><?php endif ?>
    <?php if($q['kind']==='label'): ?><div class="sample-diagram"><?=diagramSvg(['type'=>'labeled-parts','nodes'=>array_map(fn($i)=>(string)($i+1),array_keys($q['task_items'])),'labels'=>$q['task_items']],$palette)?></div><?php endif ?>
    <?php foreach(worksheetTaskLines($q) as $line): ?><p><?=e($line)?></p><?php endforeach ?><ul><?php foreach ($q['choices'] as $choice): ?><li><?=e($choice)?></li><?php endforeach ?></ul></li><?php endforeach ?></ol></section><?php endforeach ?>
    </div>
    <?php if ($hasSlides): ?>
      <template id="public-deck-cover"><?php publicSlideFrame(['title'=>$data['title']],$palette,$slideMeta,t('Lesson','Clase'),true,$coverArt,false,$font,$design); ?></template>
      <div hidden id="public-deck-extras">
      <?php foreach($data['lessons'] as $index=>$unit): ?>
        <template data-unit-start="<?=$index?>"><?php publicSlideFrame(['title'=>t('Learning objectives','Objetivos de aprendizaje'),'bullets'=>$unit['objectives']],$palette,$slideMeta,t('Objectives','Objetivos'),false,'goal',false,$font,$design); ?></template>
        <?php foreach(array_chunk($unit['vocabulary']??[],3) as $terms): ?>
          <template data-unit-end="<?=$index?>"><?php publicSlideFrame(['title'=>t('Vocabulary','Vocabulario'),'bullets'=>array_map(fn($term)=>$term['term'].' — '.$term['definition'],$terms)],$palette,$slideMeta,t('Vocabulary','Vocabulario'),false,'book',false,$font,$design); ?></template>
        <?php endforeach ?>
        <?php $activity=$unit['activities']??$unit['activity']['steps']??[];
          if (!empty($unit['activity']['materials'])) array_unshift($activity,t('Materials','Materiales').' · '.implode(', ',$unit['activity']['materials']));
          foreach(array_chunk($activity,3) as $steps): ?>
          <template data-unit-end="<?=$index?>"><?php publicSlideFrame(['title'=>t('Hands-on activity','Actividad práctica'),'bullets'=>$steps],$palette,$slideMeta,t('Activity','Actividad'),false,'task',false,$font,$design); ?></template>
        <?php endforeach ?>
        <template data-unit-end="<?=$index?>"><?php publicSlideFrame(['title'=>t('Exit ticket','Cierre'),'bullets'=>exitLines($unit,'prompt')],$palette,$slideMeta,t('Exit ticket','Cierre'),false,'ideas',false,$font,$design); ?></template>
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
    <section id="examples" class="showcase" data-layout="<?=$layout?>" aria-labelledby="showcase-title">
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

function homepageDemo(): void {
    $examples=[
        ['lesson',t('Science','Ciencias'),5,t('The water cycle','El ciclo del agua'),t('What turns water into vapor?','¿Qué convierte el agua en vapor?'),[t('Heat','Calor'),t('Cold','Frío')],0],
        ['worksheet',t('Math','Matemáticas'),3,t('Pizza fractions','Fracciones con pizza'),t('How many eighths make a half?','¿Cuántos octavos forman un medio?'),['2','4'],1],
        ['quiz',t('History','Historia'),6,t('Ancient Egypt','Antiguo Egipto'),t('Which river flows through Egypt?','¿Qué río atraviesa Egipto?'),[t('The Nile','El Nilo'),t('The Amazon','El Amazonas')],0],
    ];
    ?>
    <div class="lesson-demo" inert role="region" aria-label="<?=t('Interactive lesson preview','Vista interactiva de una clase')?>">
      <svg class="demo-ribbon" aria-hidden="true" viewBox="0 0 900 760" preserveAspectRatio="none">
       <defs>
        <linearGradient id="ribbon" x1=".15" y1=".8" x2=".84" y2=".05">
         <stop stop-color="#60dddf"/><stop offset=".28" stop-color="#6264fd"/><stop offset=".56" stop-color="#a35af7"/><stop offset=".8" stop-color="#ff729d"/><stop offset="1" stop-color="#ffbe65"/>
        </linearGradient>
        <linearGradient id="silk" x2="1" y2=".6"><stop stop-color="#ffde9a"/><stop offset=".5" stop-color="#ff737d"/><stop offset="1" stop-color="#8734eb"/></linearGradient>
       </defs>
       <path fill="url(#ribbon)" d="M400 -5H905V695C689 745 487 531 264 637S-50 541 152 390C415 193 689 220 400 -5Z"/>
       <path fill="url(#silk)" opacity=".85" d="M400 -5H905V89C635 275 510 185 315 297C513 141 535 88 400 -5Z"/>
       <path fill="#fff" opacity=".2" d="M900 340C670 382 672 648 285 610Q467 509 613 474Q761 355 900 340"/>
       <g fill="none" stroke="white" opacity=".46">
        <path d="M411 0C740 217 -40 322 148 591S755 347 900 367"/>
        <path d="M459 0C751 222 -25 325 155 580S746 336 900 345"/>
       </g>
      </svg>
      <div class="demo-stack">
       <svg class="demo-spark" aria-hidden="true" viewBox="0 0 84 80"><path fill="#ffbf49" d="M33 0Q36 34 66 37Q36 40 33 74Q30 40 0 37Q30 34 33 0"/><path fill="#ff805d" d="M69 3Q70 17 83 18Q70 20 69 34Q67 20 55 18Q67 17 69 3"/></svg>
       <div class="demo-window">
         <div class="demo-covers" aria-live="polite">
         <?php foreach($examples as $i=>[$image,$subject,$grade,$topic]): ?>
          <div class="demo-cover" <?=$i?'hidden':''?>>
           <img src="<?=e(url('assets/showcase-'.$image.'.webp'))?>" alt="" width="600" height="360" fetchpriority="<?=$i?'low':'high'?>">
           <div><span><?=e($subject.' · '.gradeLabel('Grade '.$grade))?></span><strong><?=e($topic)?></strong></div>
          </div>
         <?php endforeach ?>
         </div>
         <div class="demo-controls">
           <button aria-label="<?=t('Previous topic','Tema anterior')?>"><?=icon('arrow')?></button>
           <span>1 / 3</span>
           <button aria-label="<?=t('Next topic','Tema siguiente')?>"><?=icon('arrow')?></button>
         </div>
       </div>
       <div class="demo-check" data-yes="<?=t('Correct!','¡Correcto!')?>" data-no="<?=t('Try again','Intenta de nuevo')?>">
        <?php foreach($examples as $i=>[,,,,$question,$answers,$correct]): ?>
         <div <?=$i?'hidden':''?>>
           <div class="demo-label"><?=icon('spark').t('Quick check','Pregunta rápida')?><span role="status"></span></div>
           <strong><?=e($question)?></strong>
           <div class="demo-options"><?php foreach ($answers as $j=>$answer): ?><button data-correct="<?=intval($j===$correct)?>" aria-pressed="false"><?=e($answer)?></button><?php endforeach ?></div>
         </div>
        <?php endforeach ?>
       </div>
      </div>
    </div>
    <?php
}

function homepageTour(string $lang): void {
    $previews=[
        ['tour',t('Editable slides','Diapositivas editables'),t('Adjust the text, pictures and teacher notes before you present.','Adapta el texto, las imágenes y tus notas antes de presentar.')],
        ['design',t(count(THEMES).' classroom themes',count(THEMES).' diseños para el aula'),t('Pick a look for your slides, worksheets and printouts.','Elige un estilo para diapositivas, hojas de trabajo e impresiones.')],
        ['quiz',t('Interactive quizzes','Evaluaciones interactivas'),t('Ask a question, hear ideas and reveal the answer together.','Haz una pregunta, escucha ideas y revela la respuesta en clase.')]
    ];
    ?>
    <section id="tour">
      <div class="tour-top"><h2><?=t('Inside Planea tu Clase','Descubre Planea tu Clase')?></h2>
      <a class="sample-lesson" href="<?=e(url('example/'.$lang.'/water-cycle'))?>"><?=t('See a sample lesson','Ver una clase de ejemplo')?><?=icon('arrow')?></a></div>
      <div class="tour-shots">
        <?php foreach ($previews as [$file,$name,$description]): ?>
        <button aria-haspopup="dialog" aria-label="<?=e(t('Enlarge preview of ','Ampliar vista de ').$name)?>">
          <span><img loading="lazy" src="<?=e(url('assets/showcase-'.$file.'-'.$lang.'.webp'))?>" alt="<?=e($name)?>"></span>
          <strong><?=e($name)?> <?=icon('preview')?></strong>
          <small><?=e($description)?></small>
        </button>
        <?php endforeach ?>
      </div>
      <div class="tour-features">
        <?php foreach ([
          ['spark',t('Adapt a lesson with AI','Adapta una clase con IA'),t('Simplify the reading level, rewrite a slide or add an activity. Save a new version for another group.','Ajusta el nivel de lectura, reescribe una diapositiva o añade una actividad. Guarda una versión para otro grupo.')],
          ['game',t('Live classes and games','Clases en vivo y juegos'),t('Turn a quiz into a memory game or a team challenge. Students can join a live class with a code.','Convierte una evaluación en un juego de memoria o un reto por equipos. Los estudiantes pueden unirse a una clase con un código.')],
          ['download',t('PDF, Word and PowerPoint','PDF, Word y PowerPoint'),t('Print student copies without the answers, keep a separate key or take slides to PowerPoint.','Imprime copias sin respuestas, guarda una clave aparte o lleva tus diapositivas a PowerPoint.')]
        ] as [$symbol,$name,$copy]): ?>
        <details><summary><?=icon($symbol).e($name).icon('down')?></summary><p><?=e($copy)?></p></details>
        <?php endforeach ?>
      </div>
      <dialog aria-labelledby="shot-title"><form method="dialog"><strong id="shot-title"></strong><button><?=t('Close','Cerrar')?> ×</button></form><img alt=""></dialog>
    </section>
    <?php
}

const WWI_RETRO_THUMB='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';
