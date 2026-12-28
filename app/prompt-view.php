<?php
$ideas=[
    ['water-cycle',t('Water cycle','Ciclo del agua'),t('Teach the water cycle to grade 3 in 45 minutes with a simple experiment and a closing question.','Explica el ciclo del agua a 3.º de primaria en 45 minutos con un experimento sencillo y una pregunta de cierre.')],
    ['fractions',t('Fractions','Fracciones'),t('Plan a 40-minute grade 4 lesson on equivalent fractions using paper strips in pairs.','Planea 40 minutos sobre fracciones equivalentes para cuarto de primaria con tiras de papel en parejas.')],
    ['world-war-i',t('World War I','Primera Guerra Mundial'),t('Create a 50-minute history lesson for grade 8 on the causes of World War I, ending with a debate.','Prepara una clase de historia para segundo de secundaria sobre las causas de la Primera Guerra Mundial en 50 minutos y termina con un debate.')]
];
$prompts=[
    t('Science lesson','Clase de ciencias'),t('Math lesson','Clase de matemáticas'),t('History lesson','Clase de historia'),
    t('Grade 3','3.º de primaria'),t('Grade 8','2.º de secundaria'),
    t('30 minutes','30 minutos'),t('50 minutes','50 minutos'),
    t('Work in pairs','Trabajo en parejas'),t('Simple experiment','Experimento sencillo'),t('Group debate','Debate grupal'),
    t('Create a concept map','Crear un mapa conceptual'),t('Short final quiz','Evaluación breve al cierre')
];
if ($landing): ?>
    <div class="phrase-hero hero-phrase" inert>
        <?php promptBackdrop($appearance); ?>
        <div class="phrase-kicker"><?=icon('spark').t('Lesson planner with AI','Generador de clases con IA')?></div>
        <h2><?=t('Create your lesson','Crea tu clase')?> <em><?=t('in one sentence','en una frase')?></em></h2>
        <form method="post" action="<?=e(url(PROMPT_PATHS[$lang]))?>">
            <?=token()?>
            <div class="phrase-entry">
                <textarea name="draft" aria-label="<?=t('Describe your class','Describe tu clase')?>" rows="3" maxlength="800" placeholder="<?=e(t('Try “Grade 3 science, water cycle, 45 minutes, with a simple experiment”','Ejemplo: Ciencias de 3.º de primaria, ciclo del agua, 45 minutos y un experimento sencillo'))?>"></textarea>
                <button class="primary" type="submit"><?=t('Continue','Continuar').icon('arrow')?></button>
            </div>
            <div class="phrase-ideas">
                <?php foreach ([0,3,7,8] as $i): ?>
                    <button type="submit" name="idea" value="<?=$i?>"><?=e($prompts[$i])?></button>
                <?php endforeach ?>
            </div>
        </form>
    </div>
<?php return; endif;
// The banner only previews a draft. Generation remains a separate action.
$draft=is_string($_POST['draft']??null)?str_replace("\r\n","\n",$_POST['draft']):'';
$idea=$_POST['idea']??null;
if (is_string($idea) && isset($prompts[$idea])) {
    $suggestion=($draft===''?'':', ').$prompts[$idea];
    if (mb_strlen($draft.$suggestion)<=800) $draft.=$suggestion;
}
$draft=mb_substr($draft,0,800);
?>
<section class="phrase-page">
    <div class="phrase-hero">
    <?php promptBackdrop($appearance); ?>
    <div class="phrase-kicker"><?=icon('spark').t('One-prompt lesson','Clase en una frase')?></div>
    <h1><?=t('AI lesson plan generator','Generador de clases con IA')?> <em><?=t('for any grade or subject','para cualquier grado y materia')?></em></h1>
    <p><?=t('Tell us what you teach, who it’s for and how much time you have. Get slides, activities and a quiz you can edit or print.','Cuéntanos qué vas a enseñar, a qué grupo y cuánto tiempo tienes. Recibe diapositivas, actividades y una evaluación para editar o imprimir.')?></p>
    <form id="phrase-form" method="post">
        <?=token()?>
        <textarea aria-label="<?=t('Describe your class','Describe tu clase')?>" id="phrase" name="phrase" rows="3" required maxlength="800" placeholder="<?=e(t('Try “Grade 3 science, water cycle, 45 minutes, with a simple experiment”','Ejemplo: Ciencias de 3.º de primaria, ciclo del agua, 45 minutos y un experimento sencillo'))?>"><?=e($draft)?></textarea>

        <div class="actions">
            <span id="phrase-summary" aria-live="polite"></span>
            <button class="primary" type="submit"><?=icon('spark').t('Generate lesson','Generar clase')?></button>
        </div>
    </form>
    <div class="phrase-ideas">
        <?php foreach ($prompts as $position=>$label): ?>
            <button type="button" data-group="<?=match($position){3,4=>"grade",5,6=>"time",default=>""}?>" data-phrase="<?=e($label)?>"><?=e($label)?></button>
        <?php endforeach ?>
    </div>
    <div class="phrase-meta"><?=quota()?>
    <a class="phrase-link" href="<?=e(url('#create'))?>"><?=icon('sliders').t('Use the step-by-step planner','Usar el creador paso a paso')?></a>
    </div></div>
    <div class="phrase-info">
    <?php if ($lang==='es'): ?>
    <h2>¿Cómo elegir el mejor generador de clases con IA para tu grupo?</h2>
    <p>Prueba el mismo tema con dos grados distintos. Revisa si cambia la dificultad, si los materiales están a tu alcance y si la evaluación mide lo que pediste. Puedes empezar con el <a href="<?=e(url('example/es/water-cycle'))?>">ejemplo del ciclo del agua</a> y comparar sus preguntas con las que usarías en tu salón.</p>
    <h2>¿Cómo planear clases con los estándares de la SEP?</h2>
    <p>En el <a href="<?=e(url('#create'))?>">creador paso a paso</a>, abre Ajustes avanzados y busca Estándar curricular en el segundo paso. Elige la fase y el campo formativo de la Nueva Escuela Mexicana. En los objetivos, agrega el proceso de desarrollo de aprendizaje (PDA) de tu programa y revisa que la actividad permita demostrarlo.</p>
    <p>Por ejemplo, en cuarto de primaria selecciona Fase 4, Saberes y pensamiento científico. Pide que el grupo represente un medio y dos cuartos con tiras de papel y explique por qué cubren la misma longitud. <a href="<?=e(url('example/es/fracciones-equivalentes'))?>">Ver la secuencia de fracciones equivalentes</a>.</p>
    <h2>¿Cómo preparar una clase sobre normas ISO?</h2>
    <p>Si impartes gestión de calidad, prueba esta frase en el generador. «Prepara una clase de 50 minutos sobre ISO 9001 para bachillerato. Usa el préstamo de libros de la biblioteca para identificar errores, proponer una mejora y decidir cómo medir su resultado». La actividad sirve para estudiar la norma. La certificación requiere una evaluación independiente.</p>
    <?php endif ?>
    <h2><?=t('What will my lesson include?','¿Qué incluye mi planeación?')?></h2>
    <p><?=t('Start with a question, teach with slides and a group activity, then check understanding with an exit ticket. The worksheet and quiz include answer keys for teachers.','Abre con una pregunta, desarrolla el tema con diapositivas y una actividad, y comprueba lo aprendido al cierre. La hoja de trabajo y la evaluación incluyen respuestas para el docente.')?></p>
    <h2><?=t('Explore classroom examples','Ejemplos de materiales para tu clase')?></h2>
    <div class="phrase-samples">
    <?php foreach ($ideas as [$slug,$label]):
        $sample=baseExampleCatalog()[$lang.'/'.$slug]; ?>
        <a href="<?=e(url('example/'.$lang.'/'.$slug))?>"><img width="42" height="42" alt="" src="<?=e(url('assets/'.$sample['brief']['type'].'.svg'))?>"><span><small><?=e($types[$sample['brief']['type']])?></small><?=e($label)?></span></a>
    <?php endforeach ?>
    </div>
    <h2><?=t('Can I edit or print my plan?','¿Puedo editar o imprimir mi clase?')?></h2>
    <p><?=t('Download a Word file to edit or a PDF to print. Sign in to keep lessons in your library and adapt them for another group.','Descarga el archivo en Word para editarlo o en PDF para imprimirlo. Inicia sesión para guardar tus clases en la biblioteca y adaptarlas a otro grupo.')?></p>
    </div>
</section>
