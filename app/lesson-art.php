<?php
declare(strict_types=1);

// File keys and bilingual word patterns are also used by the editor on each edit.
const BASE_LESSON_ART = [
    'wwiverdun'=>'first world war|world war (?:i|1|one)|wwi|ww1|primera guerra mundial|gran guerra',
    'wwisomme'=>'wwi somme',
    'wwiargonne'=>'wwi argonne',
    'wwiitobruk'=>'second world war|world war (?:ii|2|two)|wwii|ww2|segunda guerra mundial',
    'wwiinagasaki'=>'wwii nagasaki',
    'civilfairoaks'=>'american civil war|guerra de secesion|guerra civil estadounidense',
    'civilatlanta'=>'civil atlanta',
    'mexdecenatragica'=>'mexican revolution|revolucion mexicana',
    'mexmadero'=>'mex madero',
    'mexinsurrectos'=>'mex insurrectos',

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

// Each entry represents one subject, with a complete set of local files.
const CLASSROOM_TOPICS=[
    'greatwar'=>['primera guerra mundial|world war one|wwi'],
    'schoolwind'=>['winds?|vientos?'],
    'schoolmachines'=>['machiness?|maquinass?'],
    'schoolmagnets'=>['magnetss?|imaness?'],
    'schoolenergy'=>['energys?|energias?'],
    'schoolelectricity'=>['electricitys?|electricidads?'],
    'schoolguitar'=>['guitars?|guitarras?'],
    'schooltheater'=>['theaters?|teatros?'],
    'schooldance'=>['dances?|danzas?'],
    'schoolpainting'=>['paintings?|pinturas?'],
    'schoolmusic'=>['musics?|musicas?'],
    'schoolhygiene'=>['hygienes?|higienes?'],
    'schoolnutrition'=>['nutritions?|nutricions?'],
    'schoolheart'=>['hearts?|corazons?'],
    'schoolbones'=>['boness?|huesoss?'],
    'schoolhealth'=>['healths?|saluds?'],
    'schooltown'=>['towns?|ciudads?'],
    'schoolisland'=>['islands?|islas?'],
    'schoolvolcano'=>['volcanos?|volcans?'],
    'schoolmountain'=>['mountains?|montanas?'],
    'schoolmaps'=>['mapss?|mapass?'],
    'schoolchina'=>['chinas?|chinas?'],
    'schoolrome'=>['romes?|romas?'],
    'schoolgreece'=>['greeces?|grecias?'],
    'schoolegypt'=>['egypts?|egiptos?'],
    'schoolhistory'=>['historys?|historias?'],
    'schoolearth'=>['earths?|tierras?'],
    'schoolsaturn'=>['saturns?|saturnos?'],
    'schoolrocket'=>['rockets?|cohetes?'],
    'schoolmoon'=>['moons?|lunas?'],
    'schoolspace'=>['spaces?|espacios?'],
    'schoolrivers'=>['riverss?|rioss?'],
    'schoolrain'=>['rains?|lluvias?'],
    'schoolclouds'=>['cloudss?|nubess?'],
    'schoolevaporation'=>['evaporations?|evaporacions?'],
    'schoolocean'=>['oceans?|oceanos?'],
    'schoolfruits'=>['fruitss?|frutass?'],
    'schoolbees'=>['beess?|abejass?'],
    'schoolflowers'=>['flowerss?|floress?'],
    'schoolseeds'=>['seedss?|semillass?'],
    'schoolplants'=>['plantss?|plantass?'],
    'schoolgeometry'=>['geometrys?|geometrias?'],
    'schoolcoins'=>['coinss?|monedass?'],
    'schoolclock'=>['clocks?|relojs?'],
    'schoolfractions'=>['fractionss?|fraccioness?'],
    'schoolmath'=>['maths?|matematicass?'],
    'schoolstories'=>['storiess?|cuentoss?'],
    'schoolpoetry'=>['poetrys?|poesias?'],
    'schoollibrary'=>['librarys?|bibliotecas?'],
    'schoolwriting'=>['writings?|escrituras?'],
    'schoolreading'=>['readings?|lecturas?'],
    'landscapes'=>['landscapes?|paisajes?|lagos?|lakes?|mountains?|montanas?'],
    'lion'=>['lions?|leons?|leonas?|leones|lioness|lionesses|lion cubs?|cachorro de leons?'],
    'tiger'=>['tigers?|tigres?'],
    'leopard'=>['leopards?|leopardos?'],
    'elephant'=>['elephants?|elefantes?'],
    'zebra'=>['zebras?|cebras?'],
    'giraffe'=>['giraffes?|jirafas?'],
    'gorilla'=>['gorillas?|gorilas?'],
    'monkey'=>['monkeys?|monos?'],
    'bear'=>['bears?|osos?'],
    'panda'=>['pandas?|oso pandas?'],
    'koala'=>['koalas?'],
    'kangaroo'=>['kangaroos?|canguros?'],
    'rhinoceros'=>['rhinoceros|rinocerontes?'],
    'hippopotamus'=>['hippopotamus|hipopotamos?'],
    'fox'=>['fox|zorros?|foxes'],
    'wolf'=>['wolfs?|lobos?|wolves'],
    'deer'=>['deers?|venados?|ciervos?'],
    'squirrel'=>['squirrels?|ardillas?'],
    'hedgehog'=>['hedgehogs?|erizos?'],
    'rabbit'=>['rabbits?|conejos?|bunnys?'],
    'dog'=>['dogs?|perros?|caninos?'],
    'cat'=>['cats?|gatos?|felinos?'],
    'horse'=>['horses?|caballos?'],
    'cow'=>['cows?|vacas?'],
    'ram'=>['rams?|carneros?'],
    'sheep'=>['sheeps?|ovejas?'],
    'goat'=>['goats?|cabras?'],
    'pig'=>['pigs?|cerdos?'],
    'rooster'=>['roosters?|gallos?'],
    'chick'=>['chicks?|pollitos?'],
    'duck'=>['ducks?|patos?'],
    'eagle'=>['eagles?|aguilas?'],
    'owl'=>['owls?|buhos?'],
    'penguin'=>['penguins?|pinguinos?'],
    'parrot'=>['parrots?|loros?'],
    'flamingo'=>['flamingos?|flamencos?'],
    'bat'=>['bats?|murcielagos?'],
    'snake'=>['snakes?|serpientes?'],
    'crocodile'=>['crocodiles?|cocodrilos?'],
    'turtle'=>['turtles?|tortugas?'],
    'frog'=>['frogs?|ranas?'],
    'lizard'=>['lizards?|lagartos?'],
    'bee'=>['bees?|abejas?'],
    'butterfly'=>['butterflys?|mariposas?|butterflies'],
    'ant'=>['ants?|hormigas?'],
    'ladybug'=>['ladybugs?|mariquitas?'],
    'spider'=>['spiders?|aranas?'],
    'snail'=>['snails?|caracols?'],
    'caterpillar'=>['caterpillars?|orugas?'],
    'tyrannosaurus'=>['tyrannosaurus|tiranosaurios?|dinosaurs?|dinosaurios?'],
    'sauropod'=>['sauropods?|sauropodos?'],
    'dolphin'=>['dolphins?|delfins?'],
    'whale'=>['whales?|ballenas?'],
    'fish'=>['fishs?|pez|peces'],
    'shark'=>['sharks?|tiburons?'],
    'octopus'=>['octopus|pulpos?'],
    'crab'=>['crabs?|cangrejos?'],
    'lobster'=>['lobsters?|langosta marinas?'],
    'shell'=>['shells?|concha marinas?'],
    'coral'=>['corals?|reefs?|arrecifes?'],
    'sunflower'=>['sunflowers?|girasols?'],
    'rose'=>['roses?|rosas?'],
    'tulip'=>['tulips?|tulipans?'],
    'cactus'=>['cactus|cactaceas?'],
    'palmtree'=>['palm trees?|palmeras?'],
    'pinetree'=>['pine trees?|pinos?'],
    'tree'=>['trees?|arbols?|forests?|bosques?|arboles'],
    'seedling'=>['seedlings?|germinations?|germinacions?|plantulas?|plants?|plantas?'],
    'autumn'=>['autumns?|otonos?'],
    'leaf'=>['leafs?|hojas?|leaves'],
    'mushroom'=>['mushrooms?|hongos?'],
    'wheat'=>['wheats?|trigos?|agricultures?|agriculturas?'],
    'apple'=>['apples?|manzanas?'],
    'orangefruit'=>['orange fruits?|naranjas?'],
    'lemon'=>['lemons?|limons?'],
    'grape'=>['grapes?|uvas?'],
    'strawberry'=>['strawberrys?|fresas?'],
    'watermelon'=>['watermelons?|sandias?'],
    'banana'=>['bananas?|platanos?'],
    'pear'=>['pears?|peras?'],
    'pineapple'=>['pineapples?|pinas?'],
    'avocado'=>['avocados?|aguacates?'],
    'carrot'=>['carrots?|zanahorias?'],
    'corn'=>['corns?|maizes?|maiz'],
    'broccoli'=>['broccolis?|brocolis?'],
    'potato'=>['potatos?|papas?'],
    'tomato'=>['tomatos?|tomates?'],
    'pizza'=>['pizzas?|fractions?|fraccions?|fracciones'],
    'bread'=>['breads?|pans?'],
    'milk'=>['milks?|leches?'],
    'egg'=>['eggs?|huevos?'],
    'honey'=>['honeys?|miels?'],
    'sunlight'=>['sunlights?|luz solars?'],
    'sun'=>['suns?|sols?|sunshines?'],
    'moon'=>['moons?|lunas?'],
    'saturn'=>['saturns?|saturnos?|planets?|planetas?'],
    'earth'=>['earths?|tierras?|globes?|geographys?|geografias?'],
    'americas'=>['americas|americas?'],
    'asia'=>['asias?|oceanias?'],
    'volcano'=>['volcanos?|volcans?'],
    'mountain'=>['mountains?|montanas?'],
    'island'=>['islands?|islas?'],
    'desert'=>['deserts?|desiertos?'],
    'ocean'=>['oceans?|oceanos?|waves?|olas?|seas?|mars?'],
    'rain'=>['rains?|lluvias?|precipitations?|precipitacions?'],
    'thunderstorm'=>['thunderstorms?|tormentas?'],
    'cloud'=>['clouds?|nubes?|condensations?|condensacions?'],
    'rainbow'=>['rainbows?|arcoiris'],
    'snow'=>['snows?|nieves?'],
    'ice'=>['ices?|hielos?'],
    'watercycle'=>['water cycles?|ciclo del aguas?|raindrops?|gota de aguas?|waters?|aguas?'],
    'tornado'=>['tornados?'],
    'temperature'=>['temperatures?|temperaturas?|thermometers?|termometros?'],
    'wind'=>['winds?|vientos?'],
    'galaxy'=>['galaxys?|galaxias?|outer spaces?|spaces?|espacios?'],
    'comet'=>['comets?|cometas?'],
    'rocket'=>['rockets?|cohetes?'],
    'satellite'=>['satellites?|satelites?'],
    'telescope'=>['telescopes?|telescopios?|astronomys?|astronomias?'],
    'microscope'=>['microscopes?|microscopios?|sciences?|ciencias|laboratorys?|laboratorios?'],
    'testtube'=>['test tubes?|tubo de ensayos?|chemistrys?|quimicas?'],
    'dna'=>['dnas?|adns?|genetics|geneticas?'],
    'bacteria'=>['bacterias?|bacterias|virus|microbes?|microbios?'],
    'magnet'=>['magnets?|imans?|magnetisms?|magnetismos?'],
    'battery'=>['batterys?|baterias?'],
    'lightbulb'=>['light bulbs?|bombillas?|inventions?|inventos?'],
    'electricity'=>['electricitys?|electricidads?|lightnings?|rayos?'],
    'atom'=>['atoms?|atomos?|physics|fisicas?'],
    'balancescale'=>['balance scales?|balanzas?|justices?|justicias?'],
    'brain'=>['brains?|cerebros?'],
    'heart'=>['hearts?|corazons?'],
    'lungs'=>['lungs|pulmones'],
    'tooth'=>['tooths?|teeths?|dientes?'],
    'bone'=>['bones?|huesos?'],
    'eye'=>['eyes?|ojos?'],
    'stethoscope'=>['stethoscopes?|estetoscopios?|medicines?|medicinas?'],
    'bandage'=>['bandages?|vendajes?'],
    'vaccine'=>['vaccines?|vacunas?'],
    'soap'=>['soaps?|jabons?|hygienes?|higienes?'],
    'geometry'=>['geometrys?|geometrias?|triangles?|triangulos?'],
    'measurement'=>['measurements?|medicions?|rulers?|reglas?'],
    'abacus'=>['abacus|abacos?|maths?|matematicas|arithmetics?|aritmeticas?'],
    'addition'=>['additions?|sumas?'],
    'subtraction'=>['subtractions?|restas?'],
    'division'=>['divisions?|dividirs?'],
    'multiplication'=>['multiplications?|multiplicacions?'],
    'clock'=>['clocks?|relojs?|times?|tiempos?'],
    'hourglass'=>['hourglass|reloj de arenas?'],
    'calendar'=>['calendars?|calendarios?'],
    'graph'=>['graphs?|charts?|graficas?|estadisticas?'],
    'probability'=>['probabilitys?|probabilidads?|dices?|dados'],
    'puzzle'=>['puzzles?|rompecabezas'],
    'computer'=>['computers?|computadoras?|programmings?|programacions?|codings?'],
    'keyboard'=>['keyboards?|teclados?'],
    'printer'=>['printers?|impresoras?'],
    'phone'=>['phones?|telefonos?'],
    'robot'=>['robots?|roboticas?|robotics'],
    'camera'=>['cameras?|camaras?'],
    'television'=>['televisions?|televisors?'],
    'radio'=>['radios?'],
    'compass'=>['compass|brujulas?'],
    'map'=>['maps?|mapas?'],
    'castle'=>['castles?|castillos?'],
    'ancienthistory'=>['ancient historys?|historia antiguas?|democracys?|democracias?'],
    'statueofliberty'=>['statue of libertys?|estatua de la libertads?'],
    'tokyotower'=>['tokyo towers?|torre de tokios?'],
    'moai'=>['moais?|isla de pascuas?'],
    'amphora'=>['amphoras?|anforas?|archaeologys?|arqueologias?'],
    'scroll'=>['scrolls?|pergaminos?|historys?|historias?'],
    'school'=>['schools?|escuelas?'],
    'hospital'=>['hospitals?'],
    'house'=>['houses?|casas?'],
    'city'=>['citys?|ciudads?'],
    'bridge'=>['bridges?|puentes?'],
    'camping'=>['campings?|campamentos?'],
    'train'=>['trains?|trens?|railways?|ferrocarrils?'],
    'car'=>['cars?|automovils?'],
    'bus'=>['bus|autobus'],
    'bicycle'=>['bicycles?|bicicletas?'],
    'airplane'=>['airplanes?|avions?'],
    'helicopter'=>['helicopters?|helicopteros?'],
    'ship'=>['ships?|barcos?'],
    'sailboat'=>['sailboats?|veleros?'],
    'trafficlight'=>['traffic lights?|semaforos?'],
    'library'=>['librarys?|bibliotecas?|books|libros'],
    'book'=>['books?|libros?|readings?|lecturas?'],
    'pencil'=>['pencils?|lapiz|writings?|escrituras?'],
    'letter'=>['letters?|cartas?|correos?'],
    'newspaper'=>['newspapers?|periodicos?'],
    'theater'=>['theaters?|theatres?|teatros?'],
    'painting'=>['paintings?|pinturas?|arts?|artes?'],
    'paintbrush'=>['paintbrushs?|pincels?'],
    'guitar'=>['guitars?|guitarras?'],
    'saxophone'=>['saxophones?|saxofons?'],
    'violin'=>['violins?'],
    'piano'=>['pianos?'],
    'drum'=>['drums?|tambors?'],
    'trumpet'=>['trumpets?|trompetas?'],
    'music'=>['musics?|musicas?'],
    'microphone'=>['microphones?|microfonos?'],
    'soccer'=>['soccers?|futbols?'],
    'basketball'=>['basketballs?|baloncestos?'],
    'baseball'=>['baseballs?|beisbols?'],
    'tennis'=>['tennis|tenis'],
    'americanfootball'=>['american footballs?|futbol americanos?'],
    'volleyball'=>['volleyballs?|voleibols?'],
    'trophy'=>['trophys?|trofeos?'],
    'recycling'=>['recyclings?|reciclajes?'],
    'trash'=>['trashs?|basuras?'],
    'tools'=>['tools|herramientas'],
    'key'=>['keys?|llaves?'],
    'padlock'=>['padlocks?|candados?'],
    'goal'=>['goals?|objetivos?'],
    'ideas'=>['ideas|brainstorms?|lluvia de ideas'],
    'task'=>['tasks?|tareas?'],
];

const PAINTED_SCENES=[
    'lion','tiger','elephant','zebra','giraffe','penguin','turtle','bee',
    'dolphin','saturn','moon','tyrannosaurus','volcano','rainbow','mountain','ocean'
];
const LION_PHOTOS=['photolion','photolioness','photolionfamily','photolionessb'];
function bundledArtGroups(): array {
    static $groups;
    if(isset($groups)) return $groups;
    $groups=[];
    $legacy=['tree'=>'forest','apple'=>'apples','earth'=>'globe','goal'=>'goal','task'=>'task','watercycle'=>'raindrop','raindrop'=>'raindrop','cloud'=>'cloud','rain'=>'rain','plant'=>'plant','outerspace'=>'space','microscope'=>'lab','painting'=>'art','atom'=>'atom','book'=>'book','pizza'=>'pizza','geometry'=>'geometry','mountain'=>'mountain','butterfly'=>'butterfly','volcano'=>'volcano','music'=>'music','tyrannosaurus'=>'dinosaur','castle'=>'castle','train'=>'train','fox'=>'fox','whale'=>'whale','ideas'=>'ideas'];
    foreach(CLASSROOM_TOPICS as $topic=>[$words]){
        $variants=$topic==='lion'?LION_PHOTOS:[];
        $base=$legacy[$topic]??$topic;
        if(isset(BASE_LESSON_ART[$base])) {
            $variants[]=$base;
            if(isset(EDITORIAL_ART[$base])) $variants[]=EDITORIAL_ART[$base];
        }
        if(in_array($topic,PAINTED_SCENES,true)) $variants[]='scene'.$topic;
        if(!$variants) continue;
        $groups[$topic]=$variants;
    }
    $groups['landscapes']=array_merge(['lake'],array_map(fn($i)=>'editorialvista'.$i,range(0,77)),array_map(fn($i)=>'vista'.$i,range(0,35)));
    $groups['schoolreading']=['editorialschool0','editorialschool5','editorialschool10','editorialschool15'];
    $groups['schoolwriting']=['editorialschool1','editorialschool6','editorialschool11','editorialschool16'];
    $groups['schoollibrary']=['editorialschool2','editorialschool7','editorialschool12','editorialschool17'];
    $groups['schoolpoetry']=['editorialschool3','editorialschool8','editorialschool13','editorialschool18'];
    $groups['schoolstories']=['editorialschool4','editorialschool9','editorialschool14','editorialschool19'];
    $groups['schoolmath']=['editorialschool20','editorialschool25','editorialschool30','editorialschool35'];
    $groups['schoolfractions']=['editorialschool21','editorialschool26','editorialschool31','editorialschool36'];
    $groups['schoolclock']=['editorialschool22','editorialschool27','editorialschool32','editorialschool37'];
    $groups['schoolcoins']=['editorialschool23','editorialschool28','editorialschool33','editorialschool38'];
    $groups['schoolgeometry']=['editorialschool24','editorialschool29','editorialschool34','editorialschool39'];
    $groups['schoolplants']=['editorialschool40','editorialschool45','editorialschool50','editorialschool55'];
    $groups['schoolseeds']=['editorialschool41','editorialschool46','editorialschool51','editorialschool56'];
    $groups['schoolflowers']=['editorialschool42','editorialschool47','editorialschool52','editorialschool57'];
    $groups['schoolbees']=['editorialschool43','editorialschool48','editorialschool53','editorialschool58'];
    $groups['schoolfruits']=['editorialschool44','editorialschool49','editorialschool54','editorialschool59'];
    $groups['schoolocean']=['editorialschool60','editorialschool65','editorialschool70','editorialschool75'];
    $groups['schoolevaporation']=['editorialschool61','editorialschool66','editorialschool71','editorialschool76'];
    $groups['schoolclouds']=['editorialschool62','editorialschool67','editorialschool72','editorialschool77'];
    $groups['schoolrain']=['editorialschool63','editorialschool68','editorialschool73','editorialschool78'];
    $groups['schoolrivers']=['editorialschool64','editorialschool69','editorialschool74','editorialschool79'];
    $groups['schoolspace']=['editorialschool80','editorialschool85','editorialschool90','editorialschool95'];
    $groups['schoolmoon']=['editorialschool81','editorialschool86','editorialschool91','editorialschool96'];
    $groups['schoolrocket']=['editorialschool82','editorialschool87','editorialschool92','editorialschool97'];
    $groups['schoolsaturn']=['editorialschool83','editorialschool88','editorialschool93','editorialschool98'];
    $groups['schoolearth']=['editorialschool84','editorialschool89','editorialschool94','editorialschool99'];
    $groups['schoolhistory']=['editorialschool100','editorialschool106','editorialschool107','editorialschool108','editorialschool109','editorialschool110','editorialschool111','editorialschool112','editorialschool113','editorialschool114','editorialschool115','editorialschool116'];
    $groups['schoolegypt']=['editorialschool101'];
    $groups['schoolgreece']=['editorialschool102','editorialschool119'];
    $groups['schoolrome']=['editorialschool103'];
    $groups['schoolchina']=['editorialschool104'];
    $groups['schoolmaps']=['editorialschool120','editorialschool125','editorialschool130','editorialschool135'];
    $groups['schoolmountain']=['editorialschool121','editorialschool126','editorialschool131','editorialschool136'];
    $groups['schoolvolcano']=['editorialschool122','editorialschool127','editorialschool132','editorialschool137'];
    $groups['schoolisland']=['editorialschool123','editorialschool128','editorialschool133','editorialschool138'];
    $groups['schooltown']=['editorialschool124','editorialschool129','editorialschool134','editorialschool139'];
    $groups['schoolhealth']=['editorialschool140','editorialschool145','editorialschool150','editorialschool155'];
    $groups['schoolbones']=['editorialschool141','editorialschool146','editorialschool151','editorialschool156'];
    $groups['schoolheart']=['editorialschool142','editorialschool147','editorialschool152','editorialschool157'];
    $groups['schoolnutrition']=['editorialschool143','editorialschool148','editorialschool153','editorialschool158'];
    $groups['schoolhygiene']=['editorialschool144','editorialschool149','editorialschool154','editorialschool159'];
    $groups['schoolmusic']=['editorialschool160','editorialschool165','editorialschool170','editorialschool175'];
    $groups['schoolpainting']=['editorialschool161','editorialschool166','editorialschool171','editorialschool176'];
    $groups['schooldance']=['editorialschool162','editorialschool167','editorialschool172','editorialschool177'];
    $groups['schooltheater']=['editorialschool163','editorialschool168','editorialschool173','editorialschool178'];
    $groups['schoolguitar']=['editorialschool164','editorialschool169','editorialschool174','editorialschool179'];
    $groups['schoolelectricity']=['editorialschool180','editorialschool185','editorialschool190','editorialschool195'];
    $groups['schoolenergy']=['editorialschool181','editorialschool186','editorialschool191','editorialschool196'];
    $groups['schoolmagnets']=['editorialschool182','editorialschool187','editorialschool192','editorialschool197'];
    $groups['schoolmachines']=['editorialschool183','editorialschool188','editorialschool193','editorialschool198'];
    $groups['schoolwind']=['editorialschool184','editorialschool189','editorialschool194','editorialschool199'];
    $groups['greatwar']=['editorialschool117','editorialschool118'];
    return $groups;
}
function artSiblings(string $key): array {
    static $lookup;
    if(!isset($lookup)){
        $lookup=[];
        foreach(bundledArtGroups() as $topic=>$keys) foreach($keys as $id) $lookup[$id]=$topic;
    }
    return isset($lookup[$key])?bundledArtGroups()[$lookup[$key]]:[];
}
function bundledPatterns(): array {
    $patterns=[];
    foreach(bundledArtGroups() as $topic=>$keys){
        foreach($keys as $key) $patterns[$key]=CLASSROOM_TOPICS[$topic][0];
    }
    return $patterns;
}

// Register each new collection here, then register its subject equivalents below.
const ART_COLLECTIONS=[
    'editorial'=>['Retro editorial illustration','Ilustración editorial retro','showcasewhale'],
    'painted'=>['Naturalistic painting','Pintura naturalista','lake'],
    'photo'=>['Wildlife photography','Fotografía de fauna','photolion'],
    'archive'=>['Historical photography','Fotografía histórica','wwiverdun'],
];
function artCollection(string $key): string {
    if(in_array($key,LION_PHOTOS,true)) return 'photo';
    if(str_starts_with($key,'editorial')||str_starts_with($key,'showcase')) return 'editorial';
    foreach(WAR_ART_GROUPS as $group) if(in_array($key,$group,true)) return 'archive';
    return 'painted';
}
function allowedArtStyles(): array {
    static $enabled;
    if(!isset($enabled)) {
        $enabled=function_exists('siteAppearance')&&function_exists('sql')&&defined('CFG')
            ?siteAppearance()['art_styles']:array_keys(ART_COLLECTIONS);
    }
    return $enabled;
}
function artStyleChoices(): array {
    $choices=['auto'=>t('Automatic','Automático')];
    foreach(allowedArtStyles() as $key) $choices[$key]=t(ART_COLLECTIONS[$key][0],ART_COLLECTIONS[$key][1]);
    return $choices;
}
function artAllowed(string $key,array $data): bool {
    $style=$data['illustration_style']??'auto';
    if(!in_array($style,allowedArtStyles(),true)) $style='auto';
    $group=artCollection($key);
    return in_array($group,allowedArtStyles(),true)&&($style==='auto'||$group===$style);
}
function artForStyle(string $key,array $data): string {
    // Resolve illustrations from drafts saved before the collection was reduced.
    if(preg_match('/^(?:flat|model|symbol|ink|color)([a-z]+)$/',$key,$parts)&&isset(CLASSROOM_TOPICS[$parts[1]])) $key=bundledArtGroups()[$parts[1]][0]??'';
    if(!isset(LESSON_ART[$key])) return '';
    if(artAllowed($key,$data)) return $key;
    foreach(artSiblings($key) as $alternative) if(artAllowed($alternative,$data)) return $alternative;
    foreach(EDITORIAL_ART as $base=>$variant){
        if($key===$base && artAllowed($variant,$data)) return $variant;
        if($key===$variant && artAllowed($base,$data)) return $base;
    }
    return '';
}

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
const WAR_ART_GROUPS=[
    ['wwiverdun','wwisomme','wwiargonne'],
    ['wwiitobruk','wwiinagasaki'],
    ['civilfairoaks','civilatlanta'],
    ['mexdecenatragica','mexmadero','mexinsurrectos'],
];
define('LESSON_ART',BASE_LESSON_ART+bundledPatterns());
function relatedLessonArt(string $key,array $data,array $used=[],bool $cover=false): string {
    foreach (WAR_ART_GROUPS as $group) {
        if (!in_array($key,$group,true)) continue;
        $best=$key;
        foreach ($group as $candidate) {
            if (($used[$candidate]??0)<($used[$best]??0)) $best=$candidate;
        }
        return artAllowed($best,$data)?$best:'';
    }
    $candidates=[$key,...artSiblings($key)];
    if (($cover && in_array($key,WATER_ART,true)) || in_array($key,['showcasewater','raindrop','lake'],true)) {
        $candidates=array_merge($candidates,WATER_ART);
    } else {
        foreach (EDITORIAL_ART as $base=>$variant) {
            if ($key===$base || $key===$variant) array_push($candidates,$base,$variant);
        }
        if (in_array($key,['space','editorialspace','showcasespace'],true)) array_push($candidates,'space','editorialspace','showcasespace');
    }
    if($cover && in_array($key,WATER_ART,true)) $candidates=array_merge($candidates,["showcasewater","lake","editorialrain","editorialriver"]);
    $candidates=array_filter($candidates,fn($id)=>artAllowed($id,$cover?[]:$data));
    $candidates=array_values(array_unique($candidates));
    // Keep the preferred image for its first use, then select the least-used related image.
    usort($candidates,fn($a,$b)=>($used[$a]??0)<=>($used[$b]??0));
    return $candidates[0]??'';
}
function visibleSlideArt(array $slide): bool {
    return empty($slide['skip']) && empty($slide['free_canvas']) && empty($slide['diagram']) &&
        empty($slide['shape']) && empty($slide['photo']) &&
        (isset($slide['art']) || (!isset($slide['activity_type']) && !in_array($slide['format']??'',['table','columns','timeline'],true)));
}
function countLessonArt(array &$used,string $key): void {
    if($key==='') return;
    $used[$key]=($used[$key]??0)+1;
}
function documentArt(array $brief,array $data,?array $item=null,array $used=[]): ?string {
    if (($data['paper_art']??'')==='none') return null;
    if (isset(LESSON_ART[$data['paper_art']??''])) return artForStyle($data['paper_art'],$data)?:null;
    $key=lessonArt($brief,$data,$item??['title'=>$brief['topic']??$data['title']],$used);
    return $key==='ideas'||$key===''?null:$key;
}

function artSearchPatterns(): array {
    static $patterns;
    if(!isset($patterns)){
        $patterns=BASE_LESSON_ART;
        foreach(bundledArtGroups() as $topic=>$keys) {
            $words=CLASSROOM_TOPICS[$topic][0];
            $key=$keys[0];
            $patterns[$key]=isset($patterns[$key])?$patterns[$key].'|'.$words:$words;
        }
    }
    return $patterns;
}

function lessonArt(array $brief,array $data,?array $slide=null,array $used=[]): string {
    if (isset(LESSON_ART[$slide['art']??''])) return artForStyle($slide['art'],$data);
    $topic=mb_strtolower(($brief['topic']??'').' '.($data['title']??''));
    foreach (WAR_ART_GROUPS as $group) {
        if (preg_match('/\b(?:'.LESSON_ART[$group[0]].')\b/u',$topic)) return relatedLessonArt($group[0],$data,$used);
    }
    $fields=[$slide['title']??'',implode(' ',$slide['bullets']??[]),$data['title']??'',$brief['topic']??'',$brief['subject']??''];
    foreach ($fields as $text) {
        $text=strtr(mb_strtolower($text),['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n','ü'=>'u']);
        // A subject prefix such as “Ciencias: El ciclo del agua” is less specific.
        $text=preg_replace('/^(?:science|ciencias?|math|matematicas|english|ingles|historia|history|geography|geografia):\s+/u','',$text);
        $first=PHP_INT_MAX;
        $match=null;
        foreach (artSearchPatterns() as $key=>$pattern) {
            if (preg_match('/\b(?:'.$pattern.')\b/',$text,$found,PREG_OFFSET_CAPTURE) && $found[0][1]<$first) {
                $first=$found[0][1];
                $match=$key;
            }
        }
        if ($match!==null) return relatedLessonArt($match,$data,$used);
    }
    return artForStyle('ideas',$data);
}
