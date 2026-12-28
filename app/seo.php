<?php
declare(strict_types=1);

const PROMPT_PATHS=['es'=>'generador-de-planeaciones-con-ia','en'=>'ai-lesson-plan-generator'];

function homePath(string $language): string {
    return $language===DEFAULT_LANGUAGE ? '' : $language;
}

// Only editorial content belongs in the sitemap. Never enumerate teacher data.
function searchPaths(): iterable {
    yield '';
    yield DEFAULT_LANGUAGE==='es'?'en':'es';
    yield 'gallery/es';
    yield 'gallery/en';
    yield from PROMPT_PATHS;
    yield 'recursos';
    yield 'tools';
    yield 'upgrade';
    foreach (exampleCatalog() as $key=>$entry) {
        if (!privateResourceType($entry['brief']['type'])) yield 'example/'.$key;
    }
}

function serveSearchFile(string $route): never {
    if ($route==='robots.txt') {
        header('Content-Type: text/plain; charset=UTF-8');
        echo "User-agent: *\nAllow: /\n\nSitemap: ".url('sitemap.xml')."\n";
    } else {
        require_once __DIR__.'/examples.php';
        header('Content-Type: application/xml; charset=UTF-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>', "\n",
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
        foreach (searchPaths() as $path) echo '<url><loc>',e(url($path)),"</loc></url>\n";
        echo '</urlset>';
    }
    exit;
}

function searchHead(string $page, bool $landing, string $title, string $publicBase, array $brief, bool $listed): void {
    global $lang;
    $alternates=[];
    $canonical=$page;
    $description='';
    $schema=null;
    $gallery=str_starts_with($page,'gallery');
    $sample=$page==='public' && str_starts_with($publicBase,'example/');
    if ($landing) {
        $canonical=homePath($lang);
        $alternates=['es'=>homePath('es'),'en'=>homePath('en'),'x-default'=>''];
        $title=t('AI lesson planner for teachers','Planificador de clases con IA para docentes');
        $description=t('Plan a lesson by topic and grade. Create editable slides, printable worksheets and quizzes with answer keys. Explore classroom examples.',
            'Planea tus clases con IA por tema y grado. Crea diapositivas editables, hojas de trabajo para imprimir y evaluaciones con respuestas. Explora ejemplos de clase.');
        $schema=['@type'=>'WebSite','name'=>CFG['APP_NAME'],'url'=>url()];
    } elseif ($gallery) {
        $canonical='gallery/'.$lang;
        $alternates=['es'=>'gallery/es','en'=>'gallery/en'];
        $title=t('Lesson plans, worksheets and classroom examples','Ejemplos de planeaciones y recursos didácticos');
        $description=t('Explore lessons on fractions, the water cycle and World War I. Find classroom activities, flashcards and assessment rubrics.',
            'Explora clases de fracciones, el ciclo del agua y la Primera Guerra Mundial. Encuentra actividades, tarjetas de estudio y rúbricas para evaluar.');
    } elseif ($sample) {
        [, $language, $slug]=explode('/',$publicBase);
        $canonical=$publicBase;
        $catalog=exampleCatalog();
        if (isset($catalog['es/'.$slug],$catalog['en/'.$slug])) {
            $alternates=['es'=>'example/es/'.$slug,'en'=>'example/en/'.$slug];
        }
        $type=resourceTypes()[$brief['type']];
        $grade=gradeLabel($brief['grade']);
        $subject=subjectName($brief['subject']);
        $description="$type · $subject · $grade. ".$title.'. '.t('View the example and adapt it for your class.','Consulta el ejemplo y adáptalo a tu clase.');
        $schema=['@type'=>'LearningResource','name'=>$title,'url'=>url($canonical),'inLanguage'=>$language,
            'learningResourceType'=>$type,'educationalLevel'=>$grade,'about'=>$subject];
        $title.=' · '.$grade;
    } elseif ($page==='public' && $listed && str_starts_with($publicBase,'shared/')) {
        $canonical=$publicBase;
    } elseif (in_array($page,PROMPT_PATHS,true)) {
        $alternates=PROMPT_PATHS;
        $title=t('AI lesson plan generator from one prompt','Generador de clases con IA y planeaciones didácticas');
        $description=t('Describe your class in one sentence. Get objectives, activities, slides, a worksheet and a quiz. Try a sample and download a Word or PDF file.',
            'Genera clases con IA para primaria y secundaria. Crea actividades y evaluaciones, consulta ejemplos para la SEP y descarga tu planeación en Word o PDF.');
        $schema=['@type'=>'WebApplication','name'=>$title,'url'=>url($page),'inLanguage'=>$lang,
            'applicationCategory'=>'EducationalApplication','operatingSystem'=>'Web','description'=>$description];
    } elseif ($page==='recursos') {
        global $aulaCurrent;
        if ($aulaCurrent) {
            $canonical.='/'.$aulaCurrent['slug'];
            $description=$aulaCurrent['goal'];
        } else {
            $description=t('Spanish classroom materials by subject with printable activities and teaching guides.','Materiales por materia con fichas imprimibles para el aula y guías docentes con respuestas.');
        }
    } elseif ($page==='tools') {
        $title=t('Classroom tools for teachers','Herramientas para el aula');
        $description=t('Organize classroom activities with a timer and group tools.','Organiza actividades en clase con el temporizador y las herramientas para formar equipos.');
    } elseif ($page==='upgrade') {
        $title=t('Plans and pricing for teachers','Planes y precios para docentes');
        $description=t('Compare plans and AI generation limits for your lessons.','Compara planes y límites de generación con IA para preparar tus clases.');
    } elseif (!in_array($page,['privacy','terms','contact','refund'],true)) {
        echo '<meta name="robots" content="noindex,nofollow"><title>',e($title.' · '.CFG['APP_NAME']),'</title>';
        return;
    }
    $title.=' · '.CFG['APP_NAME'];
    echo '<title>',e($title),'</title>';
    if ($gallery && (isset($_GET['q']) || isset($_GET['type']) || isset($_GET['grade']) || isset($_GET['subject']))) {
        echo '<meta name="robots" content="noindex,follow">';
        return;
    }
    echo '<link rel="canonical" href="',e(url($canonical)),'">';
    foreach ($alternates as $locale=>$path) echo '<link rel="alternate" hreflang="',$locale,'" href="',e(url($path)),'">';
    if ($description!=='') echo '<meta name="description" content="',e($description),'">';
    if ($schema) echo '<script type="application/ld+json">',json_encode(['@context'=>'https://schema.org']+$schema,JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'</script>';
}
