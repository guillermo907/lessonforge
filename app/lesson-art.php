<?php
declare(strict_types=1);

// File keys and bilingual word patterns are also used by the editor on each edit.
const LESSON_ART = [
    'condensation'=>'condensation|condensacion|cold (glass|cup)|vaso frio',
    'snow'=>'snow[a-z]*|nieve|nevadas?',
    'ice'=>'ice|melting|freez[a-z]*|hielo|derretir',
    'raindrop'=>'raindrops?|water cycle|ciclo del agua|gotas? de agua',
    'roots'=>'roots?|raices|soil|suelo|groundwater|underground|subterranea',
    'ocean'=>'oceans?|oceanos?|beach|playa|olas|waves?',
    'sun'=>'sun|sunlight|sunny|sol|luz solar',
    'storm'=>'thunder[a-z]*|lightning|storms?|tormentas?|relampagos?',
    'rainbow'=>'rainbows?|arcoiris',
    'seedling'=>'seedlings?|seeds?|semillas?|germination|germinacion',
    'gauge'=>'rain gauge|rainfall|pluviometro',
    'bee'=>'bees?|abejas?|pollinat[a-z]*|poliniz[a-z]*',
    'butterfly'=>'butterfl[a-z]+|mariposas?|metamorphosis|metamorfosis',
    'reef'=>'fish|reef[s]?|coral|arrecifes?|peces',
    'dinosaur'=>'dinosaurs?|dinosaurios?|jurassic|jurasico',
    'forest'=>'forests?|rainforests?|bosques?|selvas?|trees?|arboles?',
    'desert'=>'deserts?|desiertos?|dunes?|dunas?',
    'mountain'=>'mountains?|montanas?|peaks?',
    'moon'=>'moon|luna|lunar',
    'train'=>'trains?|trenes|railroads?|ferrocarril',
    'apples'=>'apples?|manzanas?|fruit|frutas?',
    'wind'=>'wind|turbines?|viento|eolica|renewable energy',
    'castle'=>'castles?|castillos?|middle ages|edad media|medieval',
    'volcano'=>'volcan[a-z]*|lava|magma|eruption|erupcion',
    'egypt'=>'ancient egypt|antiguo egipto|egypt[a-z]*|egip[a-z]*|nile|nilo|pharaohs?|faraon|faraones|giza',
    'space'=>'astronom[a-z]*|space|planets?|planetas?|solar system|sistema solar|orbit[a-z]*|galax[a-z]*|moon|luna|stars?|estrellas?',
    'pizza'=>'pizza shop|pizza|fractions?|fracciones|fraccion|eighths|cuartos|octavos',
    'whale'=>'whales?|ballenas?|marine|marin[oa]s?|ocean[a-z]*|sea life',
    'cloud'=>'water vapor cools|agua sube|condens[a-z]*|droplets?|gotitas?|nubes?|clouds?',
    'rain'=>'from clouds to ground|de las nubes|water falls|precipit[a-z]*|rain[a-z]*|lluvia|llueve|snow|nieve|storms?|tormentas?',
    'evaporation'=>'evapor[a-z]*|puddles?|charcos?|vapor|water moves into air',
    'river'=>'water moves in many paths|water keeps moving|runoff|rivers?|rios?|streams?|arroyos?|groundwater|escorrentia|cuencas?|water path[a-z]*|viaje del agua',
    'lake'=>'water cycle|ciclo del agua|lakes?|lagos?|mountains?|montanas?|agua|water|weather|clima',
    'plant'=>'plant[a-z]*|photosynth[a-z]*|fotosintesis|seeds?|semillas?|leaf|leaves|hojas?|roots?|raices|trees?|arboles?|botan[a-z]*|germin[a-z]*',
    'fox'=>'fox[a-z]*|zorr[oa]s?|animals?|animales|habitat[a-z]*|predators?|depredadores|food chains?|ecosystem[a-z]*|ecosistemas?|wildlife',
    'atom'=>'atoms?|atom[a-z]+|molecul[a-z]*|electrons?|electrones|physics|energ[iy]a?|forces?|fuerzas?',
    'lab'=>'fisica|science|ciencias?|chemistry|quimica|biology|biologia|experiments?|experimentos?|laborator[a-z]*|reactions?|reacciones|acids?|acidos?',
    'geometry'=>'geometry|geometria|shapes?|figuras?|triang[a-z]*|circles?|circulos?|angles?|angulos?|math[a-z]*|matematicas?|algebra|numeros?|numbers?',
    'computer'=>'computer[a-z]*|computacion|program[a-z]*|coding|algorithm[a-z]*|algoritmos?|internet|digital|tecnolog[a-z]*|technology|informatica',
    'history'=>'history|histor[a-z]+|ancient|antigu[a-z]*|civiliz[a-z]*|rome|roma|greece|grecia|democra[a-z]*|government|gobierno',
    'globe'=>'geogra[a-z]*|earth|tierra|continents?|continentes?|world|mundo|maps?|mapas?|countries|paises|social studies|sociales',
    'music'=>'music[a-z]*|song[a-z]*|cancion[a-z]*|rhythm|ritmo|melody|melodia|chant|canto',
    'art'=>'arts?|artes?|colors?|colores|paint[a-z]*|pintura|drawing|dibujo|artist[a-z]*',
    'sport'=>'physical education|educacion fisica|basketball|baloncesto|sports?|deportes?|fitness|ejercicio fisico',
    'book'=>'read[a-z]*|lectura|liter[a-z]*|poem[a-z]*|poetry|poesia|story|stories|cuentos?|grammar|gramatica|writing|escritura|english|ingles|spanish|espanol|language|lengua[a-z]*|novel[a-z]*',
    'task'=>'practice|practica|assignment|tarea|worksheet|actividad|activity|quiz|evaluation|evaluacion',
    'goal'=>'objectives?|objetivos?|goals?|metas?',
    'ideas'=>'brainstorm[a-z]*|ideas?|inventions?|inventos?|design|diseno',
    'editorialevaporation'=>'editorial evaporation',
    'editorialcondensation'=>'editorial condensation',
    'editorialrain'=>'editorial rain',
    'editorialriver'=>'editorial river',
    'editorialspace'=>'editorial space',
    'editorialplant'=>'editorial plant',
    'editorialbutterfly'=>'editorial butterfly',
    'editorialreef'=>'editorial reef',
    'editorialvolcano'=>'editorial volcano',
    'editorialhistory'=>'editorial history',
    'editorialcastle'=>'editorial castle',
    'editorialtrain'=>'editorial train',
    'editorialgeometry'=>'editorial geometry',
    'editorialmusic'=>'editorial music',
    'editoriallab'=>'editorial lab',
    'editorialbook'=>'editorial book',
    'showcasewater'=>'homepage water cycle',
    'showcasepizza'=>'homepage pizza',
    'showcaseegypt'=>'homepage egypt',
    'showcasespace'=>'homepage space',
    'showcasefox'=>'homepage fox',
    'showcasewhale'=>'homepage whale',
];

// Equivalent subjects in the second illustration style keep answer semantics intact.
const EDITORIAL_ART=[
    'rain'=>'editorialrain','evaporation'=>'editorialevaporation',
    'condensation'=>'editorialcondensation','river'=>'editorialriver','lake'=>'showcasewater',
    'raindrop'=>'showcasewater','space'=>'showcasespace','plant'=>'editorialplant',
    'seedling'=>'editorialplant','butterfly'=>'editorialbutterfly','reef'=>'editorialreef',
    'volcano'=>'editorialvolcano','history'=>'editorialhistory','castle'=>'editorialcastle',
    'train'=>'editorialtrain','geometry'=>'editorialgeometry','music'=>'editorialmusic',
    'lab'=>'editoriallab','book'=>'editorialbook','pizza'=>'showcasepizza',
    'egypt'=>'showcaseegypt','fox'=>'showcasefox','whale'=>'showcasewhale'
];
// General topic covers can use a broader set than illustrations of a specific process.
const WATER_ART=['showcasewater','raindrop','lake','editorialriver','editorialrain','editorialevaporation','editorialcondensation','ocean','river','rain','evaporation','condensation','cloud','gauge','snow','ice','storm','rainbow','roots'];
function relatedLessonArt(string $key,array $data,array $used=[],bool $cover=false): string {
    $candidates=[$key];
    if (($cover && in_array($key,WATER_ART,true)) || in_array($key,['showcasewater','raindrop','lake'],true)) {
        $candidates=array_merge($candidates,WATER_ART);
    } else {
        foreach (EDITORIAL_ART as $base=>$variant) {
            if ($key===$base || $key===$variant) array_push($candidates,$base,$variant);
        }
        if (in_array($key,['space','editorialspace','showcasespace'],true)) array_push($candidates,'space','editorialspace','showcasespace');
    }
    $candidates=array_values(array_unique($candidates));
    // Keep the preferred image for its first use, then select the least-used related image.
    usort($candidates,fn($a,$b)=>($used[$a]??0)<=>($used[$b]??0));
    return $candidates[0];
}
function visibleSlideArt(array $slide): bool {
    return empty($slide['skip']) && empty($slide['free_canvas']) && empty($slide['diagram']) &&
        empty($slide['shape']) && empty($slide['photo']) &&
        (isset($slide['art']) || (!isset($slide['activity_type']) && !in_array($slide['format']??'',['table','columns','timeline'],true)));
}
function countLessonArt(array &$used,string $key): void {
    $used[$key]=($used[$key]??0)+1;
}
function styledLessonArt(string $key,array $data): string {
    return ($data['illustration_style']??'painted')==='editorial'?(EDITORIAL_ART[$key]??$key):$key;
}
function documentArt(array $brief,array $data,?array $item=null,array $used=[]): ?string {
    if (($data['paper_art']??'')==='none') return null;
    if (isset(LESSON_ART[$data['paper_art']??''])) return $data['paper_art'];
    $key=lessonArt($brief,$data,$item??['title'=>$brief['topic']??$data['title']],$used);
    return $key==='ideas'?null:$key;
}

function lessonArt(array $brief,array $data,?array $slide=null,array $used=[]): string {
    if (isset(LESSON_ART[$slide['art']??''])) return $slide['art'];
    $fields=[$slide['title']??'',implode(' ',$slide['bullets']??[]),$data['title'],$brief['subject']];
    foreach ($fields as $text) {
        $text=strtr(mb_strtolower($text),['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n','ü'=>'u']);
        // A subject prefix such as “Ciencias: El ciclo del agua” is less specific.
        $text=preg_replace('/^(?:science|ciencias?|math|matematicas|english|ingles|historia|history|geography|geografia):\s+/u','',$text);
        $first=PHP_INT_MAX;
        $match=null;
        foreach (LESSON_ART as $key=>$pattern) {
            if (preg_match('/\b(?:'.$pattern.')\b/',$text,$found,PREG_OFFSET_CAPTURE) && $found[0][1]<$first) {
                $first=$found[0][1];
                $match=$key;
            }
        }
        if ($match!==null) return relatedLessonArt(styledLessonArt($match,$data),$data,$used);
    }
    return 'ideas';
}
