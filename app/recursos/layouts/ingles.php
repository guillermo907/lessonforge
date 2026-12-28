<?php
switch ($slug) {
    case 'lost-found':
        $style='play';
        $cards=[];
        foreach ($media as $word) {
            [,$color,$noun]=explode(' ',$word);
            $cards[]=aulaDiagram($noun.'-'.$color,$word).'<b>'.$word.'</b>';
        }
        return $pair($art('Mochila, libro y lápices',130),$intro.$cue('Busca en las tarjetas una que coincida con un objeto del dibujo en forma y color.'),28).
            $task(1).$pair($task(2),$task(3),47).$cut($cards,3);
    case 'simon':
        $style='stage';
        return $pair($art('Un niño saluda y una niña junta las manos',199),$intro.$cue('Mira las manos de los niños. Señala las dos tarjetas que puedes representar como ellos.'),45).
            $ask(1).$ask(2).$task(3).$cut(array_map(fn($s)=>'<b class="gesture">'.$s.'</b><br>○ &nbsp; &nbsp; ☆', $media),3);
    case 'timetable':
        $style='register';
        $days=[];
        foreach (array_slice($media,1) as [$club,$day,$time]) $days[]=$cap($day).'<b>'.$club.'</b><br>'.$time.'<br>□';
        return $pair($plate($art('Chess knight and theatre mask',162),'Match the two objects to their clubs. Tick the day that works for both friends.'),$intro,36).
            $grid($days,4,'calendar').$task(1).$task(2).
            $pair($picture('dialogo','Two speech bubbles',104),$task(3),22,'talk');
    case 'cancelled':
        $style='chat';
        return $pair($grid($parts,1,'messages'),$plate($art('Phone, ball, gym bag and notebook',175),'Circle what Coach now asks you to bring. Cross out the kit you can leave at home.'),63).
            $task(1).$task(2).$cap('Reply to Coach').$task(3);
    case 'pets':
        $style='play';
        $deck=[];
        foreach ($media as $word) {
            $cats=substr_count($word,'●');
            $deck[]=$cats?str_repeat($picture('gato','Cat',30),$cats).'<br>'.$word:'<b>'.$word.'</b>';
        }
        return $pair($art('Two kittens with yarn',148),$intro.$cue('Cuenta los gatos del dibujo. Busca la tarjeta de palabras que les corresponde.'),32).
            $pair($task(1),$ask(2),46).$task(3).$cut($deck,4);
    case 'cafe':
        $style='menu';
        $menu=[];
        foreach([0,2] as $col) foreach(array_slice($media,1) as $row) {
            $food=$row[$col];
            $menu[]=$picture(strtolower($food),$food,78).'<br><b>'.$food.' &nbsp; $'.$row[$col+1].'</b>';
        }
        return $intro.$grid($menu,3,'menu-board').
            $pair($plate($art('Tray with a taco, juice and an apple',151),'Circle two items on the tray. Can you buy that pair with 20 pesos?'),$task(1).$task(2),36,'panels').
            $cap('Your order').$task(3);
    case 'weekend':
        $style='strip-story';
        return $pair($plate($art('Picnic basket on a bench',155),'Find the strip that introduces this bench. Underline the word that replaces it later.'),$intro.$task(1),37).
            $pair($task(2),$task(3),43).$cut(array_map(fn($text)=>'□ &nbsp; '.e($text),$media),1);
    case 'exchange':
        $style='register';
        return $pair($art('Museum and theatre masks',151),$intro.$cue('Find the building in the list. Mark which limit would stop the class from going there.'),33).
            $data.$task(1).$task(2).$ask(3).
            $grid([$field('My suggestion',3),$field('My partner’s reply',3)],2,'talk');
}
