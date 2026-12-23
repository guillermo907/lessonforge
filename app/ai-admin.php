<?php
declare(strict_types=1);

$snapshot = aiSettings();
$values = $snapshot['values'];
$last = $snapshot['last'];
$cap = (int)aiConfig()['HARD_MAX_OUTPUT_TOKENS'];
$groups = [
    'lesson'=>t('Lesson or series','Clase o serie'),
    'assessment'=>t('Worksheet or quiz','Hoja o evaluación'),
    'replace'=>t('Replace slide or question','Cambiar diapositiva o pregunta'),
    'differentiate'=>t('Easier or harder','Más fácil o más difícil'),
];
$fields = [
    'OPENAI_MODEL'=>t('Model','Modelo'),
    'REASONING_EFFORT'=>t('Reasoning','Razonamiento'),
    'MAX_OUTPUT_TOKENS'=>t('Max output tokens','Máximo de tokens de salida'),
];
$periodNames = [1=>t('Today','Hoy'), 7=>t('Last 7 days','Últimos 7 días'), 30=>t('Last 30 days','Últimos 30 días')];
$report = aiReport();

function metricCells(array $row): void {
    $jobs = $row['jobs'];
    $usd = $row['usd'];
    $cost = fn($value)=>$value===null ? '—' : '$'.number_format($value,7);
    ?>
    <td><?=$jobs?></td>
    <td><?=$row['failed']?></td>
    <td><?=$jobs ? number_format($row['input']/$jobs,1) : '—'?></td>
    <td><?=$jobs ? number_format($row['output']/$jobs,1) : '—'?></td>
    <td><?=$row['lookups'] ? number_format(100*$row['hits']/$row['lookups'],1).'%' : '—'?></td>
    <td><?=$jobs && $usd!==null ? $cost($usd/$jobs) : '—'?></td>
    <td><?=$cost($usd)?></td>
    <?php
}
function metricHeaders(): void { ?>
    <th><?=t('Jobs','Solicitudes')?></th><th><?=t('Failed','Fallidas')?></th>
    <th><?=t('Avg in','Entrada media')?></th><th><?=t('Avg out','Salida media')?></th>
    <th><?=t('Hit rate','Aciertos')?></th><th><?=t('USD / job','USD / solicitud')?></th><th><?=t('Total USD','USD total')?></th>
<?php } ?>
<style>
.ai-admin .panel{margin:20px 0}
.ai-admin h2{margin-bottom:12px}
.ai-admin .setting-row{display:grid;grid-template-columns:1fr 1.2fr .9fr .9fr;gap:14px;align-items:center;padding:14px 0;border-bottom:1px solid var(--line)}
.ai-admin .global{grid-template-columns:1.3fr 1fr 1fr;align-items:end;border:0}
.ai-admin .cache{grid-template-columns:1fr 1fr;margin-bottom:22px;align-items:end}
.ai-admin label{min-width:0;font-size:14px}
.ai-admin input,.ai-admin select{margin-top:5px;padding:10px}
.ai-admin .primary{margin:18px 0 0 auto}
.ai-admin .scroll{overflow-x:auto}
.ai-admin table{border-collapse:collapse;font-size:14px;width:100%;font-variant-numeric:tabular-nums}
.ai-admin td,.ai-admin th{white-space:nowrap;text-align:right;padding:12px 9px;border-bottom:1px solid var(--line)}
.ai-admin th:first-child,.ai-admin td:first-child{text-align:left}
.ai-admin th{background:var(--paper)}
.ai-admin details{margin:16px 0}
.ai-admin summary{color:var(--green);padding:5px 0}
.ai-admin summary:before{content:"+"}
.ai-admin details[open] summary:before{content:"−"}
.ai-admin [role=alert]{color:#9b3321;background:#fff1e8;padding:15px}
@media(max-width:700px){.ai-admin .setting-row{grid-template-columns:1fr 1fr}.ai-admin .setting-row strong,.ai-admin .setting-row label:first-of-type{grid-column:1/-1}.ai-admin .cache{grid-template-columns:1fr}}
</style>
<div class="ai-admin">
<div class="intro"><div><a href="<?=e(url('admin'))?>">← Admin</a>
<h1><?=e($title)?></h1>
<p><?=$last ? t('Last changed by ','Último cambio de ').e($last['changed_email'].' · '.$last['changed_at']).' UTC'
    : t('Using configuration defaults','Se usan los valores de configuración')?></p></div></div>
<?php if ($error!==''): ?><p role="alert"><?=e($error)?> <?=t('Previous settings retained.','Se conservaron los ajustes anteriores.')?></p><?php endif ?>
<form class="panel" method="post" action="<?=e(url('admin/ai'))?>">
<?=token()?><input type="hidden" name="revision" value="<?=(int)$snapshot['revision']?>">
<h2><?=t('Global settings','Ajustes generales')?></h2>
<p><?=t("The output limit includes reasoning tokens. Each call allows 128 to $cap tokens.",
    "El límite incluye tokens de razonamiento. Cada llamada admite de 128 a $cap tokens.")?></p>
<?php foreach ([''=>'']+$groups as $group=>$label):
    $global=$group==='';
    $prefix=$global?'':$group.'_';
    ?>
<div class="setting-row <?=$global?'global':''?>">
<?php if (!$global): ?><strong><?=e($label)?></strong><?php endif ?>
<?php foreach ($fields as $key=>$field):
    $name=$prefix.$key;
    $value=$values[$name];
    $caption=$global?$field:$label.' · '.$field;
    ?>
<label><?=e($field)?>
<?php if ($key==='REASONING_EFFORT'): ?>
<select name="settings[<?=$name?>]" aria-label="<?=e($caption)?>">
<?php if (!$global): ?><option value=""><?=t('Use global','Usar general')?></option><?php endif ?>
<?php foreach (AI_EFFORTS as $effort): ?><option value="<?=$effort?>" <?=$value===$effort?'selected':''?>><?=$effort?></option><?php endforeach ?>
</select>
<?php else: ?>
<input name="settings[<?=$name?>]" aria-label="<?=e($caption)?>" value="<?=e($value)?>" <?=$global?'required':'placeholder="'.t('Use global','Usar general').'"'?>
    <?=$key==='OPENAI_MODEL'?'type="text" maxlength="150" spellcheck="false"':'type="number" min="128" max="'.$cap.'" step="1"'?>>
<?php endif ?></label>
<?php endforeach ?>
</div>
<?php if ($global): ?>
<div class="setting-row cache">
<label><?=t('Global cache','Caché global')?>
<select name="settings[GLOBAL_CACHE]">
<option value="1" <?=$values['GLOBAL_CACHE']==='1'?'selected':''?>><?=t('On','Activada')?></option>
<option value="0" <?=$values['GLOBAL_CACHE']==='0'?'selected':''?>><?=t('Off','Desactivada')?></option>
</select></label>
<label><?=t('Cache lifetime in hours (1–720)','Duración de caché en horas (1–720)')?>
<input name="settings[CACHE_TTL_HOURS]" type="number" required min="1" max="720" step="1" value="<?=e($values['CACHE_TTL_HOURS'])?>"></label>
</div>
<h2><?=t('Action overrides','Ajustes por acción')?></h2>
<p><?=t('Leave individual fields blank to use the global values. Easier and harder currently run locally and use zero AI tokens.',
    'Deja los campos vacíos para heredar los valores generales. Las adaptaciones se procesan localmente y consumen cero tokens de IA.')?></p>
<?php endif ?>
<?php endforeach ?>
<button class="primary"><?=t('Save settings','Guardar ajustes')?></button>
</form>
<section class="panel">
<h2><?=t('Estimated AI costs','Costos estimados de IA')?></h2>
<p><?=t('UTC calendar days including today. Averages include failed jobs, cache hits and local copies. Hit rate uses eligible cache lookups only.',
'Se incluyen los días naturales UTC hasta hoy. Los promedios incluyen fallos, aciertos de caché y copias locales. La tasa de aciertos usa solo consultas de caché elegibles.')?></p>
<div class="scroll"><table><thead><tr><th><?=t('Period','Período')?></th><?php metricHeaders() ?></tr></thead>
<tbody><?php foreach ($report as $days=>$period): ?>
<tr><td><?=e($periodNames[$days])?></td><?php metricCells($period['total']) ?></tr>
<?php endforeach ?></tbody></table></div>
<?php foreach ($report as $days=>$period): ?>
<details <?=$days===1?'open':''?>>
<summary><?=e($periodNames[$days])?> · <?=t('By action and model','Por acción y modelo')?></summary>
<?php if (!$period['groups']): ?><p><?=t('No completed requests yet.','Aún no hay solicitudes finalizadas.')?></p>
<?php else: ?>
<div class="scroll"><table><thead><tr><th><?=t('Action','Acción')?></th><th><?=t('Model','Modelo')?></th>
<th><?=t('Reasoning','Razonamiento')?></th><th><?=t('Cap','Límite')?></th><?php metricHeaders() ?></tr></thead>
<tbody><?php foreach ($period['groups'] as $key=>$row):
    [$action,$model,$effort,$limit,$local]=json_decode($key,true); ?>
<tr><td><?=e(str_replace('_',' ',$action))?><?=$local?' · local':''?></td>
<td><?=e($model)?></td><td><?=e($effort??'—')?></td><td><?=e($limit??'—')?></td><?php metricCells($row) ?></tr>
<?php endforeach ?></tbody></table></div>
<?php endif ?></details>
<?php endforeach ?>
<small><?=t('Estimates use recorded tokens and current configured USD rates. A dash indicates missing data or rates. Local rows show the configured settings.',
'Las estimaciones usan tokens registrados y tarifas actuales en USD. Un guion indica que faltan datos o tarifas. Las filas locales muestran los ajustes configurados.')?></small>
</section>
<details class="panel"><summary><?=t('Recent changes','Cambios recientes')?></summary>
<div class="scroll"><table><thead><tr><th>UTC</th><th><?=t('Changed by','Responsable')?></th><th><?=t('Setting','Ajuste')?></th>
<th><?=t('Before','Antes')?></th><th><?=t('After','Después')?></th></tr></thead>
<tbody><?php foreach (sql('SELECT * FROM ai_settings WHERE id>1 ORDER BY id DESC LIMIT 50') as $change): ?>
<tr><?php foreach (['changed_at','changed_email','setting_key','previous_value','setting_value'] as $field): ?>
<td><?=e($change[$field]===''?t('Use global','Usar general'):$change[$field])?></td>
<?php endforeach ?></tr><?php endforeach ?></tbody></table></div></details>
</div>
