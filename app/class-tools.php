<section class="intro"><div><h1><?=t('Classroom tools','Herramientas para el aula')?></h1><p><?=t('Run a timer, pick a name or make balanced groups.','Usa un temporizador, elige un nombre o forma equipos equilibrados.')?></p></div></section>
<nav class="tool-jumps" aria-label="<?=t('Jump to a tool','Ir a una herramienta')?>">
<a href="#class-timer"><?=icon('timer').t('Timer','Temporizador')?></a>
<a href="#class-roster"><?=icon('people').t('Class list','Lista de clase')?></a>
<a href="#class-picker"><?=icon('shuffle').t('Name picker','Sorteo')?></a>
<a href="#class-groups"><?=icon('gallery').t('Groups','Equipos')?></a>
</nav>
<div class="class-tools">
<section class="panel" tabindex="-1" id="class-timer">
<h2><?=icon('timer').t('Class timer','Temporizador de clase')?></h2>
<div class="timer-inputs"><label><?=t('Minutes','Minutos')?><input type="number" id="timer-minutes" min="0" max="180" value="5"></label><label><?=t('Seconds','Segundos')?><input type="number" id="timer-seconds" min="0" max="59" value="0"></label></div>
<div class="actions" id="timer-presets"><?php foreach([1,3,5,10,15] as $minutes): ?><button type="button" class="soft" data-minutes="<?=$minutes?>"><?=$minutes?> min</button><?php endforeach ?></div>
<output role="timer" aria-live="off" id="timer-display" class="timer-display" aria-label="<?=t('Time remaining','Tiempo restante')?>">05:00</output><progress id="timer-progress" aria-label="<?=t('Time remaining','Tiempo restante')?>" max="300" value="300"></progress>
<div class="actions"><button type="button" class="primary" id="timer-start"><?=t('Start','Iniciar')?></button><button type="button" class="soft" id="timer-pause" disabled><?=t('Pause','Pausar')?></button><button type="button" class="soft" id="timer-reset"><?=t('Reset','Reiniciar')?></button><button type="button" class="soft" id="timer-fullscreen"><?=t('Full screen','Pantalla completa')?></button></div>
<p id="timer-status" role="status"></p>
<label class="toggle"><input type="checkbox" id="timer-sound" checked><?=t('Play a sound when time is up','Reproducir sonido al terminar')?></label>
</section>
<section class="panel" tabindex="-1" id="class-roster">
<h2><?=icon('people').t('Class list','Lista de clase')?></h2>
<label><?=t('One name or nickname per line','Un nombre o apodo por línea')?><textarea aria-describedby="class-count roster-privacy" id="class-names" rows="7" maxlength="10000"></textarea></label>
<p id="class-count" role="status"></p>
<small id="roster-privacy"><?=t('Names stay in this browser tab and are never sent to the server.','Los nombres permanecen en esta pestaña y nunca se envían al servidor.')?></small>
</section>
<section class="panel" tabindex="-1" id="class-picker"><h2><?=icon('shuffle').t('Random name picker','Selector aleatorio de nombres')?></h2><p><?=t('Choose students at random without repeating a name until the list resets.','Elige estudiantes al azar sin repetir nombres hasta reiniciar la lista.')?></p>
<output class="picker-display" id="picked-name" aria-live="polite">—</output>
<p id="picker-status" role="status"></p>
<div class="actions"><button type="button" id="pick-name" class="primary"><?=t('Pick a name','Elegir nombre')?></button><button type="button" id="reset-picker" class="soft"><?=t('Reset picks','Reiniciar selección')?></button></div>
<details><summary><?=t('Already picked','Ya seleccionados')?></summary><ol id="picked-history"></ol></details></section>
<section class="panel" tabindex="-1" id="class-groups"><h2><?=icon('gallery').t('Group maker','Creador de equipos')?></h2><p><?=t('Shuffle the class into groups that differ in size by at most one.','Mezcla la clase en equipos cuya cantidad de integrantes difiere como máximo en uno.')?></p>
<div class="timer-inputs"><label><?=t('Group by','Agrupar por')?><select id="group-mode"><option value="count"><?=t('Number of groups','Número de equipos')?></option><option value="size"><?=t('Maximum group size','Tamaño máximo del equipo')?></option></select></label><label><?=t('Number','Número')?><input id="group-number" type="number" min="1" max="200" value="4"></label></div>
<div class="actions"><button type="button" id="make-groups" class="primary"><?=t('Make / reshuffle groups','Crear / mezclar equipos')?></button><button type="button" id="copy-groups" class="soft" disabled><?=t('Copy groups','Copiar equipos')?></button></div>
<p id="group-status" role="status"></p><div id="group-results" class="group-results"></div>
</section>
</div>
