<?php
declare(strict_types=1);

function privateResourceType(string $type): bool {
    return in_array($type,['email','comment'],true);
}
function musicArrangementLabel(array $song): string {
    $music=$song['music']??[];
    $melody=match($music['melody']??'frere') {
        'mellow'=>t('Gentle story song','Canción suave de cuento'),
        'chant'=>t('Call and response','Pregunta y respuesta'),
        'twinkle'=>t('Twinkle / Alphabet song','Estrellita / Abecedario'),
        'frere'=>t('Martinillo / Frère Jacques','Martinillo / Frère Jacques'),
        'ode'=>t('Ode to Joy · Beethoven','Himno a la alegría · Beethoven'),
        'mary'=>t('Mary had a little lamb','Mary tenía un corderito'),
        default=>t('Classroom sing-along','Canción de clase')
    };
    $key=[60=>'C / Do',62=>'D / Re',65=>'F / Fa',67=>'G / Sol'][$music['key']??65]??'C / Do';
    $backing=match($music['style']??'calm') {
        'bright'=>t('Piano + upright bass','Piano y contrabajo'),
        'chant'=>t('Rhythmic piano + bass','Piano y bajo rítmicos'),
        default=>t('Slow piano','Piano lento')
    };
    return $melody.' · '.$backing.' · '.$key.' · '.($music['tempo']??88).' BPM';
}
function songBlocks(array $song): array {
    $blocks=[['directions',t('Melody','Melodía'),[musicArrangementLabel($song)],[]]];
    foreach($song['verses']??[] as $verse) {
        $blocks[]=['song-verse',$song['title'].' · '.$verse['heading'],$verse['lines'],[]];
    }
    return $blocks;
}
function songPlayer(array $song): void {
    echo '<div class="song-player panel" data-song="'.e(encode($song)).'"></div>';
}
