<?php
declare(strict_types=1);

// Authored classroom samples, also used by the local replay provider.
// The content is deliberately independent of the provider and has no user data.
function sampleQuestion(string $prompt,string $answer,string $kind='short',array $choices=[],array $items=[],array $targets=[]): array {
    return ['kind'=>$kind,'prompt'=>$prompt,'answer'=>$answer,'choices'=>$choices,'task_items'=>$items,'task_targets'=>$targets];
}
function samplePanels(array $rows): array {
    return array_map(fn($row)=>['heading'=>$row[0],'text'=>$row[1],'points'=>$row[2]],$rows);
}
function sampleVocabulary(array $pairs): array {
    return array_map(fn($pair)=>['term'=>$pair[0],'definition'=>$pair[1]],$pairs);
}
function sampleCards(array $pairs): array {
    return array_map(fn($pair)=>['front'=>$pair[0],'back'=>$pair[1]],$pairs);
}
function sampleReading(string $title,array $levels,array $pairs,array $questions,string $instructions): array {
    return ['title'=>$title,'levels'=>array_map(fn($row)=>['heading'=>$row[0],'text'=>$row[1]],$levels),
        'vocabulary'=>sampleVocabulary($pairs),'worksheet'=>['instructions'=>$instructions,
            'questions'=>array_map(fn($row)=>sampleQuestion($row[0],$row[1]),$questions)],'alignment'=>[]];
}
function sampleSong(string $title,array $verses): array {
    return ['title'=>$title,'verses'=>array_map(fn($verse)=>['heading'=>$verse[0],'lines'=>$verse[1]],$verses),'alignment'=>[]];
}
function waterSampleResponses(string $lang='en'): array {
    if ($lang==='es') return spanishWaterSampleResponses();
    $rows=[
        ['Water is everywhere','Water moves between oceans, rivers, soil, plants and the atmosphere. It can be solid ice, liquid water or invisible water vapor.',['Look for water in three places.','Name its state.']],
        ['Evaporation','The Sun warms liquid water. Some molecules escape into the air as an invisible gas called water vapor. A puddle may shrink even when nobody touches it.',['Warmth adds energy.','Water vapor is a gas.']],
        ['Condensation','When moist air cools, some water vapor turns into tiny liquid droplets. Clouds contain droplets or ice crystals.',['Find droplets on a cold glass.','Cooling changes vapor into liquid.']],
        ['Precipitation','Cloud droplets or ice crystals can grow large enough to fall. They may reach the ground as rain, snow, sleet or hail.',['Gravity pulls water downward.','Temperature affects precipitation.']],
        ['Collection and runoff','Water gathers in streams, rivers, lakes and oceans. Some soaks into the ground and slowly travels underground.',['Trace a river downhill.','Name a place where water collects.']],
        ['Keep water moving','The cycle repeats as sunlight and gravity move water. Clean water is precious, so protect streams and avoid wasting it.',['Draw arrows linking the stages.','Choose one way to save water.']]
    ];
    $pairs=[
        ['Water vapor','The invisible gas form of water.'],['Evaporation','Liquid water changes into water vapor.'],['Condensation','Water vapor cools and becomes liquid droplets.'],
        ['Precipitation','Water falling from clouds, such as rain or snow.'],['Runoff','Water flowing over the ground.'],
        ['Collection','Water gathering in lakes, rivers or oceans.'],['Groundwater','Water held or flowing below the surface.'],['Gravity','A force that pulls water toward Earth.'],
        ['Freezing','Liquid water changing into solid ice.'],['Melting','Solid ice changing into liquid water.']
    ];
    $reading=sampleReading('Pip follows the water cycle',[
        ['Accessible · Read together',"Pip is a drop in a pond. The Sun warms the water. Pip changes into invisible water vapor. That is evaporation.\n\nHigh in the sky, the air cools. Pip becomes a tiny drop in a cloud. That is condensation. The drop grows and falls as rain. That is precipitation. A stream carries Pip back to the pond. The journey can begin again."],
        ['On grade · Read independently',"One morning, Pip rested in a pond. Sunlight warmed the water and Pip became invisible water vapor through evaporation. Air carrying the vapor moved upward and cooled. Condensation formed tiny liquid droplets in a cloud.\n\nWhen droplets grew large enough, gravity pulled them down as rain. That precipitation landed on a hill and flowed into a stream. The stream carried Pip back to the pond. Water can collect in many places, and sunlight can start another journey."],
        ['Stretch · Think like a scientist',"The Sun supplied energy to water in Pip's pond, allowing liquid water to evaporate into invisible water vapor. As moist air rose, cooling caused some vapor to condense into liquid droplets that formed a cloud.\n\nWhen cloud droplets grew sufficiently large, precipitation fell as rain. Gravity moved Pip downhill in runoff, along a stream and into the pond. The water was conserved as it changed form and location. Sunlight and gravity drive this repeating cycle."]
    ],array_slice($pairs,0,6),[
        ['Where does Pip begin the journey?','In a pond.'],
        ['What gives water energy to evaporate?','The Sun.'],
        ['What happens to vapor when moist air cools?','It condenses into liquid droplets.'],
        ['How does Pip return to the pond?','Rain falls and water flows through a stream.'],
        ['Why can the journey happen again?','Sunlight can warm the pond again and water can evaporate.']
    ],'Choose one reading level. Underline evidence in the passage, then answer in your own words.');
    return [
        'booklet'=>['title'=>'Water on the move · Investigation booklet','pages'=>samplePanels($rows),'alignment'=>[]],
        'organiser'=>['title'=>'Water cycle · Knowledge organiser','sections'=>samplePanels(array_slice($rows,1,5)),'alignment'=>[]],
        'poster'=>['title'=>'Four stages of the water cycle','panels'=>samplePanels(array_slice($rows,1,4)),'alignment'=>[]],
        'rubric'=>['title'=>'Water cycle model · Assessment rubric','criteria'=>[
            ['criterion'=>'Scientific accuracy','beginning'=>'Names one correct stage.','developing'=>'Names two or three correct stages.','proficient'=>'Explains all four stages accurately.','advanced'=>'Explains the stages and how energy and gravity drive them.'],
            ['criterion'=>'Diagram and labels','beginning'=>'Draws a water source.','developing'=>'Adds two labeled processes.','proficient'=>'Shows a complete cycle with clear arrows and labels.','advanced'=>'Includes runoff or groundwater and explains the extra path.'],
            ['criterion'=>'Evidence and explanation','beginning'=>'Shares one observation.','developing'=>'Connects an observation to a process.','proficient'=>'Explains two observations using the correct scientific words.','advanced'=>'Uses observations to predict a new situation and justify the prediction.'],
            ['criterion'=>'Communication','beginning'=>'Shares an idea with help.','developing'=>'Describes a sequence with some support.','proficient'=>'Presents a clear sequence using key vocabulary.','advanced'=>'Answers a question from a classmate with clear evidence.']
        ],'alignment'=>[]],
        'flashcards'=>['title'=>'Water cycle · Ten study cards','cards'=>sampleCards($pairs),'alignment'=>[]],
        'reading'=>$reading,
        'song'=>sampleSong('Round goes the water',[
            ['Verse 1',['Warm the water, warm the water','Vapor climbs, vapor climbs','Up into the sky now, up into the sky now','To the clouds, to the clouds']],
            ['Verse 2',['Cold air cools it, cold air cools it','Droplets form, droplets form','Tiny drops come closer, tiny drops come closer','Clouds are made, clouds are made']],
            ['Chorus',['Rain is falling, rain is falling','Down it falls, down it falls','Rivers take it seaward, rivers take it seaward','Back again, back again']]
        ])
    ];
}
function spanishWaterSampleResponses(): array {
    $rows=[
        ['Agua en todas partes','El agua está en océanos, ríos, suelos y el aire. Puede ser hielo, agua líquida o vapor invisible.',['Busca tres lugares con agua.','Identifica su estado.']],
        ['Evaporación','El Sol calienta el agua líquida. Una parte pasa al aire como vapor de agua, un gas invisible.',['El calor aporta energía.','Un charco puede hacerse más pequeño.']],
        ['Condensación','Al enfriarse el aire húmedo, parte del vapor se vuelve gotitas de agua. Muchas gotitas forman nubes.',['Observa un vaso frío.','El vapor se convierte en líquido.']],
        ['Precipitación','Las gotas de una nube crecen y caen por la gravedad. El agua puede llegar como lluvia, nieve o granizo.',['Dibuja la lluvia.','La temperatura influye en su forma.']],
        ['Acumulación y escurrimiento','El agua se reúne en ríos, lagos y mares. Una parte se filtra en el suelo.',['Sigue un río cuesta abajo.','Señala un depósito de agua.']],
        ['Cuidemos el agua','El Sol y la gravedad hacen que el agua siga circulando. Debemos proteger los ríos y usar el agua con cuidado.',['Dibuja las etapas con flechas.','Propón una forma de ahorrar agua.']]
    ];
    $pairs=[['Vapor de agua','Agua en estado gaseoso, invisible.'],['Evaporación','El agua líquida pasa a vapor.'],['Condensación','El vapor se enfría y forma gotas líquidas.'],['Precipitación','Agua que cae de las nubes.'],['Escurrimiento','Agua que fluye sobre el suelo.'],['Acumulación','Agua que se reúne en ríos, lagos o mares.'],['Agua subterránea','Agua bajo la superficie.'],['Gravedad','Fuerza que atrae el agua hacia la Tierra.'],['Congelación','El agua líquida se convierte en hielo.'],['Fusión','El hielo se convierte en agua líquida.']];
    $base="Pipo es una gota en un estanque. El Sol calienta el agua y Pipo pasa a ser vapor invisible. Es la evaporación. El aire húmedo sube y se enfría. Pipo se vuelve una gotita en una nube por condensación. Cuando la gota crece, cae como lluvia. Es la precipitación. Un arroyo lleva el agua al estanque.";
    return [
        'booklet'=>['title'=>'El agua en movimiento · Cuadernillo','pages'=>samplePanels($rows),'alignment'=>[]],
        'organiser'=>['title'=>'Ciclo del agua · Organizador','sections'=>samplePanels(array_slice($rows,1,5)),'alignment'=>[]],
        'poster'=>['title'=>'Cuatro etapas del ciclo del agua','panels'=>samplePanels(array_slice($rows,1,4)),'alignment'=>[]],
        'rubric'=>['title'=>'Modelo del ciclo del agua · Rúbrica','criteria'=>[
            ['criterion'=>'Exactitud científica','beginning'=>'Nombra una etapa.','developing'=>'Nombra dos etapas.','proficient'=>'Explica las cuatro etapas.','advanced'=>'Relaciona las etapas con el Sol y la gravedad.'],
            ['criterion'=>'Diagrama','beginning'=>'Dibuja una fuente de agua.','developing'=>'Agrega dos etiquetas.','proficient'=>'Dibuja el ciclo con flechas y etiquetas.','advanced'=>'Incluye y explica un camino del agua subterránea.'],
            ['criterion'=>'Explicación','beginning'=>'Comparte una observación.','developing'=>'Relaciona una observación con una etapa.','proficient'=>'Justifica dos observaciones.','advanced'=>'Usa evidencia para predecir otro cambio.']
        ],'alignment'=>[]],
        'flashcards'=>['title'=>'Ciclo del agua · Tarjetas','cards'=>sampleCards($pairs),'alignment'=>[]],
        'reading'=>sampleReading('El viaje de Pipo',[
            ['Lectura accesible',$base],
            ['Lectura de grado',$base."\n\nEl agua cambia de estado y de lugar. La energía del Sol permite que el viaje se repita."],
            ['Lectura de reto',$base."\n\nLa energía solar impulsa la evaporación. La gravedad permite que la precipitación y el escurrimiento devuelvan el agua a zonas bajas. El agua se conserva mientras cambia de estado y de lugar."]
        ],array_slice($pairs,0,6),[
            ['¿Dónde empieza el viaje de Pipo?','En un estanque.'],['¿Qué calienta el agua?','El Sol.'],
            ['¿Qué sucede al enfriarse el vapor?','Se forman gotitas.'],['¿Qué ocurre cuando la gota crece?','Cae como lluvia.'],['¿Cómo regresa el agua al estanque?','Por un arroyo.']
        ],'Elige una lectura y contesta con tus propias palabras.'),
        'song'=>sampleSong('Agua que va y viene',[
            ['Estrofa 1',['Agua sube, agua sube','Con calor, con calor','El vapor es un gas, el vapor es un gas','Sube más, sube más']],
            ['Estrofa 2',['Aire frío, aire frío','Gotas son, gotas son','Las gotas se juntan, las gotas se juntan','Nube gris, nube gris']],
            ['Coro',['Caen gotas, caen gotas','Lluvia va, lluvia va','Ríos llevan agua, ríos llevan agua','Van al mar, van al mar']]
        ])
    ];
}
function homepageSampleResponses(): array {
    return [
        'solar-system'=>['flashcards'=>['title'=>'A tour of the solar system · Study cards','cards'=>sampleCards([
            ['Which star is at the center of our solar system?','The Sun.'],['Which planet orbits closest to the Sun?','Mercury.'],
            ['Which planet has a thick, hot carbon dioxide atmosphere?','Venus.'],['Which planet is our home?','Earth.'],
            ['Which planet is often called the Red Planet?','Mars.'],['Which is the largest planet?','Jupiter.'],
            ['Which planet has especially bright, wide rings?','Saturn.'],['Which planet rotates on a strongly tilted axis?','Uranus.'],
            ['Which planet is farthest from the Sun?','Neptune.'],['What keeps planets in orbit?','Gravity.']
        ]),'alignment'=>[]]],
        'fox'=>['reading'=>sampleReading('The fox on the forest trail',[
            ['Accessible · Read together',"At dawn, a fox named Fern walked along a forest trail. Fern heard a rustle in the leaves. A rabbit rustled the leaves and hopped into a bush. Fern paused and sniffed. Then Fern found a berry and continued toward a quiet stream."],
            ['On grade · Read independently',"At dawn, Fern the fox followed a winding forest trail. Dry leaves rustled as a rabbit disappeared into a bush. Fern paused, ears alert, and sniffed the air. The fox discovered a ripe berry beside the trail. After eating it, Fern continued toward a quiet stream."],
            ['Stretch · Read and infer',"At dawn, Fern the fox slipped along a winding woodland trail. A sudden rustle revealed a rabbit retreating into the undergrowth. Fern stopped to listen and sniff before choosing a different path. A ripe berry beside the trail provided a small snack, and the fox continued toward a quiet stream. Fern's senses helped the fox find food and navigate the woodland."]
        ],[['trail','A path through an area.'],['rustle','A soft sound made by movement.'],['alert','Watching or listening carefully.'],['underbrush','Low plants growing beneath trees.'],['ripe','Ready to eat.']],[
            ['When did Fern start walking?','At dawn.'],['What made the sound in the leaves?','A rabbit moving.'],
            ['Which senses did Fern use?','Hearing and smell.'],['What food did Fern discover?','A ripe berry.'],['Where was Fern traveling at the end?','Toward a quiet stream.']
        ],'Choose a reading level and find evidence for each answer.')],
        'whale'=>['song'=>sampleSong('Sing like a whale',[
            ['Verse 1',['Listen closely, listen closely','Whales can sing, whales can sing','Calls can travel far down, calls can travel far down','Through the sea, through the sea']],
            ['Chorus',['Whales are mammals, whales are mammals','Breathe the air, breathe the air','Up above the waves now, up above the waves now','Then they dive, then they dive']],
            ['Verse 2',['Keep seas healthy, keep seas healthy','Clean and blue, clean and blue','Whales need ocean waters, whales need ocean waters','Safe and clear, safe and clear']]
        ])]
    ];
}

// These are saved document settings, applied after generation validation.
function sampleDocumentDesign(array $data,array $brief,bool $demonstration=false): array {
    $es=($brief['language']??'en')==='es';
    $type=$brief['type'];
    $data+=['theme'=>'lagoon','font'=>'modern','illustration_style'=>'editorial'];
    if ($demonstration && !privateResourceType($type) && !isset($data['paper_art'])) {
        $art=documentArt($brief,$data);
        if($art)$data['paper_art']=$art;
    }
    $coverArt=documentArt($brief,$data);
    $usedArt=$coverArt?[$coverArt=>1]:[];
    foreach($data['lessons']??[] as $i=>$unit) {
        foreach($unit['slides'] as $j=>$slide) {
            if (isset($slide['activity_type'])) {
                $slide+=['transition'=>'fade','format'=>'cards'];
            } else {
                $slide+=['layout'=>['standard','reverse','contrast','split'][$j%4],
                    'transition'=>$j%2?'push':'fade'];
                if ($j%3===1) $slide['format']??='cards';
                // A diagram, when supplied, remains the visual for that slide.
                if (empty($slide['diagram']) && !isset($slide['art']) && !isset($slide['photo'])) {
                    $key=lessonArt($brief,$data,$slide,$usedArt);
                    if($key!=='') $slide['art']=$key;
                }
            }
            if (visibleSlideArt($slide) && isset($slide['art'])) countLessonArt($usedArt,$slide['art']);
            $unit['slides'][$j]=$slide;
        }
        if ($demonstration && $i===0) {
            $isWater=(bool)preg_match('/water|agua/iu',$brief['topic']??$data['title']);
            if($isWater){
                array_push($unit['slides'],...waterDemonstrationSlides($es));
                $song=waterSampleResponses($es?'es':'en')['song'];
                unset($song['alignment']);
                $unit['song']=$song;
            }
        }
        $data['lessons'][$i]=$unit;
    }
    if(isset($data['worksheet'])) {
        foreach($data['worksheet']['questions'] as $i=>$question) {
            if($question['kind']==='short')$question['response_lines']=$question['response_lines']??($i<2?3:4);
            if($demonstration && ($i===0 || $i===3)) {
                $question['section']??=['title'=>$i===0?($es?'Comprueba lo que sabes':'Check what you know'):($es?'Piensa y explica':'Think and explain'),
                    'instructions'=>$i===0?($es?'Lee cada pregunta con atención.':'Read each question carefully.'):($es?'Explica tus ideas con ejemplos.':'Explain your ideas with examples.')];
                if($i===3)$question['page_before']=true;
            }
            $data['worksheet']['questions'][$i]=$question;
        }
    }
    if($demonstration && isset($data['quiz']) && !empty($data['lessons']) && preg_match('/water|agua/iu',$brief['topic']??$data['title'])){
        $data['quiz']['questions'][]=sampleQuestion($es?'Relaciona cada proceso con la imagen.':'Match each water-cycle process to its picture.',
            $es?"Evaporación\nCondensación\nPrecipitación":"Evaporation\nCondensation\nPrecipitation",'image_match',[],
            ['editorialevaporation','editorialcondensation','editorialrain'],
            $es?['Precipitación','Evaporación','Condensación']:['Precipitation','Evaporation','Condensation']);
    }
    return $data;
}
function sampleLayer(string $type,string $value,int $x,int $y,int $width,int $height,int $size=30,string $color='173F56',string $motion='fade',bool $locked=false): array {
    return ['type'=>$type,'value'=>$value,'x'=>$x,'y'=>$y,'w'=>$width,'h'=>$height,
        'angle'=>0,'size'=>$size,'color'=>$color,'motion'=>$motion,'locked'=>$locked];
}
function waterDemonstrationSlides(bool $es): array {
    $t=fn($en,$spanish)=>$es?$spanish:$en;
    $title=$t('Two changes, one cycle','Dos cambios, un ciclo');
    $left=$t('Evaporation · liquid to vapor','Evaporación · líquido a vapor');
    $right=$t('Condensation · vapor to liquid','Condensación · vapor a líquido');
    $canvas=['title'=>$title,'bullets'=>[$left,$right],
        'notes'=>$t('Ask learners to explain both images. In the object editor, the title, pictures, captions, and arrow are independently editable.','Pide que expliquen las imágenes. En el editor de objetos pueden mover el título, las imágenes, los textos y la flecha.'),
        'free_canvas'=>true,'transition'=>'push','layers'=>[
            sampleLayer('rect','-',24,30,952,130,20,'E8F6FE','none',true),
            sampleLayer('text',$title,50,45,900,100,45,'096CAA','rise'),
            sampleLayer('art','editorialevaporation',48,194,418,410,20,'FFFFFF','fade'),
            sampleLayer('art','editorialcondensation',534,194,418,410,20,'FFFFFF','fade'),
            sampleLayer('arrow','-',473,342,54,104,20,'096CAA','pop'),
            sampleLayer('text',$left,48,638,418,155,30,'18334A','rise'),
            sampleLayer('text',$right,534,638,418,155,30,'18334A','rise'),
            sampleLayer('text',$t('How does cooling change water?','¿Cómo cambia el agua al enfriarse?'),48,844,904,92,25,'096CAA','fade')
        ]];
    $table=['title'=>$t('From observation to explanation','De la observación a la explicación'),
        'bullets'=>[$t('Observation | Process | State change','Observación | Proceso | Cambio de estado'),
            $t('A puddle shrinks | Evaporation | Liquid → gas','Un charco disminuye | Evaporación | Líquido → gas'),
            $t('Drops form on glass | Condensation | Gas → liquid','Gotas en un vaso | Condensación | Gas → líquido')],
        'notes'=>$t('Discuss the two observations and connect them to energy.','Comenta las observaciones y su relación con la energía.'),
        'format'=>'table','layout'=>'standard','transition'=>'fade'];
    $match=['title'=>$t('Match the images to the processes','Relaciona las imágenes con los procesos'),
        'bullets'=>['editorialevaporation','editorialcondensation','editorialrain'],
        'activity_type'=>'image_match','format'=>'cards','transition'=>'fade',
        'bank'=>[$t('Precipitation','Precipitación'),$t('Evaporation','Evaporación'),$t('Condensation','Condensación')],
        'solution'=>$t("Evaporation\nCondensation\nPrecipitation","Evaporación\nCondensación\nPrecipitación"),
        'notes'=>$t('Students choose a process for each picture, then check their pairs.','El alumnado elige un proceso para cada imagen y comprueba sus parejas.')];
    $sequence=['title'=>$t('Put the journey in order','Ordena el recorrido'),
        'bullets'=>[$t('Rain falls','Cae la lluvia'),$t('Vapor cools','El vapor se enfría'),$t('The Sun warms water','El Sol calienta el agua'),$t('Water evaporates','El agua se evapora')],
        'activity_type'=>'order','format'=>'cards','transition'=>'push',
        'solution'=>$t("The Sun warms water\nWater evaporates\nVapor cools\nRain falls","El Sol calienta el agua\nEl agua se evapora\nEl vapor se enfría\nCae la lluvia"),
        'notes'=>$t('Begin with sunlight warming a puddle. Reveal the solution after students have ordered the steps.','Empieza con el Sol calentando un charco. Muestra la solución después de ordenar los pasos.')];
    $poll=['title'=>$t('Which change have you observed?','¿Qué cambio has observado?'),
        'bullets'=>[$t('A puddle drying','Un charco que se seca'),$t('Drops on a cold glass','Gotas en un vaso frío'),$t('Rain running into a stream','Lluvia que llega a un arroyo')],
        'activity_type'=>'poll','format'=>'cards','transition'=>'fade',
        'notes'=>$t('Invite students to vote, then share a real observation.','Invita a votar y compartir una observación real.')];
    return [$canvas,$table,$match,$sequence,$poll];
}
