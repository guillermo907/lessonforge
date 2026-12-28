<?php
// Resource metadata shared by creation, validation, editor and all exports.
require_once __DIR__.'/phase5.php';
const EXTRA_TYPES=['booklet','organiser','poster','rubric','flashcards','reading','song','email','comment'];
const WORKSHEET_TEMPLATES=['mixed','sorting','mystery','exam','fluency','cloze','matching','sequencing','labeling','true_false','reading_comprehension'];
const QUIZ_KINDS=['sort','label','poll','choice','multi','tf','blank','match','image_match','order','short'];
function classroomOptions(): array {
    return [
        'nem_phase'=>['Fase','1','2','3','4','5','6'],
        'nem_field'=>['Campo formativo','Lenguajes','Saberes y pensamiento científico','Ética, naturaleza y sociedades','De lo humano y lo comunitario'],
        'methodology'=>['Metodología didáctica','Aprendizaje basado en proyectos (ABP)','STEAM','Aprendizaje Servicio','Clase tradicional'],
    ];
}

function classroomContext(array $input): array {
    $result=[];
    foreach(classroomOptions() as $key=>$options) {
        $value=$input[$key]??'';
        if ($value==='') continue;
        if (!in_array($value,array_slice($options,1),true)) throw new RequestFailure('invalid');
        $result[$key]=$value;
    }
    foreach(['nem_content'=>500,'pda'=>800,'school_year'=>24,'class_group'=>40] as $key=>$limit) {
        $value=$input[$key]??'';
        if (!is_string($value)||mb_strlen($value)>$limit) throw new RequestFailure('invalid');
        if (trim($value)!=='') $result[$key]=trim($value);
    }
    $size=$input['class_size']??'';
    if ($size!=='') {
        if (!preg_match('/^[1-9][0-9]{0,2}$/D',(string)(is_scalar($size)?$size:'')) || is_bool($size)) throw new RequestFailure('invalid');
        $result['class_size']=(int)$size;
    }
    foreach(classroomSupports() as $key=>$label) {
        $value=$input[$key]??'';
        if (!in_array($value,['','yes'],true)) throw new RequestFailure('invalid');
        if ($value==='yes') $result[$key]=$value;
    }
    return $result;
}

function classroomSupports(): array {
    return [
        'board_notebook'=>'Pizarrón y cuaderno','projector_tv'=>'Proyector o TV','internet_tablets'=>'Internet y tabletas',
        'learning_gap'=>'Rezago','adhd'=>'TDAH','visual_access'=>'Discapacidad visual',
        'motor_access'=>'Discapacidad motriz','advanced'=>'Altas capacidades'
    ];
}

function freeOffer(): string {
    return t('10 free AI generations per account. Get 5 at signup and 5 more after 7 days. Unused credits never expire. One-time offer.',
        '10 generaciones de IA gratis por cuenta. Recibes 5 al registrarte y otras 5 al cumplir 7 días. El saldo se conserva hasta usarlo. Beneficio único.');
}
function quotaGuide(): string {
    return t('Each successful AI generation uses one credit, including outlines, revisions, images and narration. Cached results, manual edits, copies and downloads use none.',
        'Cada generación con IA completada consume un crédito, incluidos los esquemas, las revisiones, las imágenes y la narración. Reutilizar resultados de caché, editar a mano, duplicar y descargar no consume créditos.');
}

function quizQuestionTypes(): array {
    return array_combine(QUIZ_KINDS,[
        t('Sort into groups','Clasificar en grupos'),t('Label a diagram','Etiquetar un diagrama'),
        t('Poll','Encuesta'),t('Multiple choice','Opción múltiple'),t('Select all true statements','Seleccionar las afirmaciones verdaderas'),
        t('True or false with explanation','Verdadero o falso con justificación'),t('Fill in the blanks','Completar los espacios'),
        t('Vocabulary matching','Relacionar vocabulario'),t('Image matching','Relacionar imágenes'),
        t('Put in order','Ordenar'),t('Short answer','Respuesta breve')
    ]);
}
function answerLines(array $q): array {
    return array_values(array_filter(array_map('trim',preg_split('/\R/u',$q['answer']??'')),fn($line)=>$line!==''));
}
function structuredQuizKind(string $kind): bool {
    return in_array($kind,['sort','label','match','image_match','order'],true);
}
const PROFILES=['standard','ell','special_needs','gifted','easier','harder'];
function resourceTypes(): array {
    return ['lesson'=>t('Full lesson','Clase completa'),'worksheet'=>t('Worksheet','Hoja de trabajo'),'quiz'=>t('Quiz','Evaluación'),'series'=>t('Lesson series','Serie de clases'),
        'booklet'=>t('Booklet','Cuadernillo'),'organiser'=>t('Knowledge organiser','Organizador de conocimientos'),'poster'=>t('Poster','Póster'),
        'rubric'=>t('Rubric','Rúbrica'),'flashcards'=>t('Flashcards','Tarjetas didácticas'),'reading'=>t('Leveled reading','Lectura por niveles'),'song'=>t('Song / chant','Canción / canto'),'email'=>t('Parent email','Correo a familias'),'comment'=>t('Report comment','Comentario de evaluación')];
}
function resourceIcon(string $type): string {
    return isset(resourceTypes()[$type])?$type:'lesson';
}
function resourceSubtitles(): array {
    return ['lesson'=>t('Slides & outline','Diapositivas y esquema'),'worksheet'=>t('Printable practice','Práctica imprimible'),'quiz'=>t('Interactive questions','Preguntas interactivas'),'series'=>t('Multi-week unit','Unidad semanal'),'booklet'=>t('Multi-page guide','Guía multipágina'),'organiser'=>t('Summary sheet','Hoja resumen'),'poster'=>t('Visual display','Exposición visual'),'rubric'=>t('Grading criteria','Criterios evaluativos'),'flashcards'=>t('Study deck','Tarjetas de estudio'),'reading'=>t('Differentiated text','Texto diferenciado'),'song'=>t('Rhymes & rhythm','Rimas y ritmo'),'email'=>t('Home communication','Comunicación familiar'),'comment'=>t('Student feedback','Retroalimentación estudiantil')];
}
function resourceFields(string $type): array {
    return match($type) {
        'booklet'=>['pages'=>['heading','text','points']],
        'organiser'=>['sections'=>['heading','text','points']],
        'poster'=>['panels'=>['heading','text','points']],
        'rubric'=>['criteria'=>['criterion','beginning','developing','proficient','advanced']],
        'flashcards'=>['cards'=>['front','back']],
        'reading'=>['levels'=>['heading','text'],'vocabulary'=>['term','definition']],
        'song'=>['verses'=>['heading','lines']],
        'email'=>['messages'=>['subject_line','body']],
        'comment'=>['comments'=>['heading','strengths','next_steps','body']],
        default=>[]
    };
}
function phase2Labels(): array {
    return ['verses'=>t('Verses and chorus','Estrofas y estribillo'),'lines'=>t('Lyric lines','Líneas de letra'),'messages'=>t('Email draft','Borrador de correo'),'comments'=>t('Report comment','Comentario de evaluación'),'subject_line'=>t('Subject line','Asunto'),'body'=>t('Draft text','Texto del borrador'),'strengths'=>t('Strengths','Fortalezas'),'next_steps'=>t('Next steps','Siguientes pasos'),'pages'=>t('Pages','Páginas'),'sections'=>t('Knowledge sections','Secciones de conocimiento'),'panels'=>t('Poster panels','Paneles del póster'),
        'criteria'=>t('Criteria','Criterios'),'cards'=>t('Flashcards','Tarjetas'),'levels'=>t('Reading levels','Niveles de lectura'),
        'vocabulary'=>t('Vocabulary','Vocabulario'),'heading'=>t('Heading','Encabezado'),'text'=>t('Text','Texto'),'points'=>t('Key points','Puntos clave'),
        'criterion'=>t('Criterion','Criterio'),'beginning'=>t('Beginning (1)','Inicial (1)'),'developing'=>t('Developing (2)','En desarrollo (2)'),
        'proficient'=>t('Proficient (3)','Logrado (3)'),'advanced'=>t('Advanced (4)','Avanzado (4)'),'front'=>t('Front','Anverso'),'back'=>t('Back','Reverso'),
        'term'=>t('Term','Término'),'definition'=>t('Definition','Definición'),'alignment'=>t('Curriculum alignment','Alineación curricular')];
}
function worksheetTemplates(): array {
    return array_combine(WORKSHEET_TEMPLATES,[t('Mixed practice','Práctica variada'),t('Sorting / categorising','Clasificación'),t('Mystery','Misterio'),t('Exam-style','Tipo examen'),t('Fluency drill','Fluidez'),t('Cloze','Texto con espacios'),t('Matching','Relacionar'),t('Sequencing','Ordenar'),t('Labeling','Etiquetar'),t('True/false + justification','Verdadero/falso + justificación'),t('Reading comprehension','Comprensión lectora')]);
}
function differentiationProfiles(): array {
    return array_combine(PROFILES,[t('Standard','Estándar'),t('EAL / ELL','Aprendiz de segunda lengua'),t('Special needs','Necesidades educativas especiales'),t('Gifted','Altas capacidades'),t('Easier','Más fácil'),t('Harder','Más difícil')]);
}
function curriculumStandards(): array {
    // Selected curriculum targets. The codes are stable app identifiers for NEM fields/phases.
    $standards=[
        'NEM-F3-L'=>['SEP / NEM · Fase 3 · Lenguajes','Read, interpret and produce texts and communicate ideas in familiar contexts.','Leer, interpretar y producir textos y comunicar ideas en contextos cercanos.'],
        'NEM-F4-S'=>['SEP / NEM · Fase 4 · Saberes y pensamiento científico','Investigate natural phenomena and use mathematical reasoning to explain observations.','Indagar fenómenos naturales y usar el razonamiento matemático para explicar observaciones.'],
        'NEM-F5-S'=>['SEP / NEM · Fase 5 · Saberes y pensamiento científico','Use evidence, models and mathematical representations to explain phenomena and solve problems.','Usar evidencias, modelos y representaciones matemáticas para explicar fenómenos y resolver problemas.'],
        'NEM-F6-E'=>['SEP / NEM · Fase 6 · Ética, naturaleza y sociedades','Analyze relationships between societies, nature and historical processes.','Analizar relaciones entre sociedades, naturaleza y procesos históricos.'],
        'CCSS.3.NF.A.1'=>['Common Core · 3.NF.A.1','Understand a fraction 1/b as one part of a whole partitioned into b equal parts.','Comprender una fracción 1/b como una parte de un entero dividido en b partes iguales.'],
        'CCSS.4.NF.A.1'=>['Common Core · 4.NF.A.1','Explain equivalence of fractions using visual fraction models.','Explicar la equivalencia de fracciones mediante modelos visuales.'],
        'CCSS.RI.4.2'=>['Common Core · RI.4.2','Determine the main idea, explain supporting details and summarize a text.','Determinar la idea principal, explicar detalles y resumir un texto.'],
        'NGSS.2-ESS2-3'=>['NGSS · 2-ESS2-3','Obtain information to identify where water is found on Earth and that it can be solid or liquid.','Obtener información para identificar dónde hay agua en la Tierra y que puede ser sólida o líquida.'],
        'NGSS.MS-ESS2-4'=>['NGSS · MS-ESS2-4','Develop a model to describe the cycling of water through Earth systems driven by sunlight and gravity.','Desarrollar un modelo del ciclo del agua impulsado por la luz solar y la gravedad.']
    ];
    $fields=[
        'L'=>['Lenguajes','Communicate and interpret meaning through oral, written, artistic and visual expression.','Comunicar e interpretar significados mediante expresiones orales, escritas, artísticas y visuales.'],
        'S'=>['Saberes y pensamiento científico','Explore phenomena, mathematical relationships and explanations grounded in observation and evidence.','Explorar fenómenos, relaciones matemáticas y explicaciones basadas en observación y evidencias.'],
        'E'=>['Ética, naturaleza y sociedades','Explore relationships among people, communities, history and the environment responsibly.','Explorar responsablemente relaciones entre las personas, comunidades, historia y entorno.'],
        'H'=>['De lo humano y lo comunitario','Build wellbeing, collaboration, inclusion, participation and healthy community relationships.','Desarrollar bienestar, colaboración, inclusión, participación y relaciones saludables en la comunidad.']
    ];
    foreach(range(2,6) as $phase) foreach($fields as $code=>$field) {
        $id='NEM-F'.$phase.'-'.$code;
        if(!isset($standards[$id])) $standards[$id]=['SEP / NEM · Fase '.$phase.' · '.$field[0],$field[1],$field[2]];
    }
    uksort($standards,fn($a,$b)=>(str_starts_with($b,'NEM-')<=>str_starts_with($a,'NEM-'))?:strcmp($a,$b));
    return $standards;
}
function phase2Blocks(array $data,bool $keys,array $brief=[]): array {
    $labels=phase2Labels(); $blocks=[];
    foreach (EXTRA_TYPES as $type) foreach (resourceFields($type) as $group=>$fields) {
        if (!isset($data[$group])) continue;
        // Vocabulary is also used by other types only inside lesson units.
        $usedArt=[];
        if ($group==='verses') $blocks[]=['directions',t('Melody','Melodía'),[musicArrangementLabel($data)],[]];
        foreach ($data[$group] as $i=>$item) {
            $heading=$item[$fields[0]];
            $lines=[];
            foreach (array_slice($fields,1) as $field) {
                if ($group==='cards' && $field==='back' && !$keys) continue;
                foreach ((array)$item[$field] as $line) $lines[]=($field==='points'?'• ':($group==='criteria'?$labels[$field].' — ':'' )).$line;
            }
            $kind=match($group){'vocabulary'=>'content','panels'=>'poster-panel','sections'=>'knowledge-panel','criteria'=>'rubric-criterion','cards'=>'flashcard','pages'=>'booklet-page','levels'=>'reading-level','verses'=>'song-verse','messages'=>'content','comments'=>'content',default=>'content'};
            $meta=$group==='pages'?['break'=>$i>0]:[];
            if ($brief && in_array($group,['pages','sections','panels','levels','cards'],true)) {
                $art=$item['art']??null;
                if(isset(LESSON_ART[$art])) $art=artForStyle($art,$data);
                if ($art===null && $group!=='cards' && ($data['paper_art']??'')!=='none') {
                    $itemBrief=['title'=>$heading,'bullets'=>[$item['text']??'']];
                    $art=$i===0?documentArt($brief,$data,$itemBrief):lessonArt($brief,$data,$itemBrief,$usedArt);
                }
                if ($art && ($art!=='ideas'||isset($item['art'])||($data['paper_art']??'')==='ideas') && isset(LESSON_ART[$art])) {
                    $meta['paperArt']=$art;
                    countLessonArt($usedArt,$art);
                }
            }
            if ($group==='levels' && $brief) {
                $meta['passage']=true;
                $meta['vocabulary']=documentVocabulary($data,$brief);
            }
            $blocks[]=[$kind,$heading,$lines,$meta];
        }
    }
    if(isset($data['support_plan'])) $blocks[]=['activity',t('Differentiation support','Apoyo para la diferenciación'),$data['support_plan'],[]];
    if(!empty($data['alignment'])) $blocks[]=['objectives',$labels['alignment'],$data['alignment'],[]];
    return $blocks;
}

function addProfileSupport(array $data,array $b,string $profile): array {
    $es=$b['language']==='es';
    $cue=match($profile) {
      'ell'=>$es?'Usa un banco de palabras, imágenes, un compañero y frases modelo. Explica con tus propias palabras.':'Use a word bank, pictures, a partner and sentence frames. Explain in your own words.',
      'special_needs'=>$es?'Lee una instrucción a la vez, marca cada paso y permite respuestas orales o dibujadas. Ofrece tiempo adicional.':'Read one instruction at a time, check off each step and accept spoken or drawn answers. Allow additional time.',
      'gifted'=>$es?'Investiga una excepción, compara explicaciones y justifica una conclusión con evidencias.':'Investigate an exception, compare explanations and defend a conclusion with evidence.',
      'harder'=>$es?'Justifica con evidencias y aplica a un contexto nuevo.':'Justify with evidence and apply to a new context.',
      default=>$es?'Usa un ejemplo concreto y divide la tarea en pasos.':'Use a concrete example and split the task into steps.'
    };
    $data['support_plan']=[$cue];
    if(in_array($profile,['ell','special_needs','gifted'],true)) {
        $title=preg_replace('/ · (Guided|Challenge|Con apoyo|Reto)$/u','',$data['title']);
        $data['title']=mb_substr($title,0,205).' · '.differentiationProfiles()[$profile];
    }
    return $data;
}

function worksheetTaskLines(array $q): array {
    $lines=[];
    if(!empty($q['task_items']) && $q['kind']!=='image_match') $lines[]=t('Items / clues','Elementos / pistas').': '.implode(' · ',$q['task_items']);
    if(!empty($q['task_targets'])) $lines[]=t('Options / word bank','Opciones / banco de palabras').': '.implode(' · ',$q['task_targets']);
    return $lines;
}
