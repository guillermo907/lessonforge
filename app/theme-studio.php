<?php
$themes=enabledThemes();$records=themeRecords();
$selected=$paletteSelection;
$stock=APP_THEMES[$selected];$stock['gradients']=themeGradients($stock);$stock['background_shapes']='theme';$stock['pattern_opacity']=100;$saved=$themes[$selected];
$record=$records[$selected]??null;$revision=(int)($record['revision']??0);
$draft=$saved;
if($_SERVER['REQUEST_METHOD']==='POST' && $error && isset($_POST['colors']) && is_array($_POST['colors'])) {
    foreach(THEME_COLORS as $role) if(is_string($_POST['colors'][$role]??null)&&preg_match('/^#[a-fA-F0-9]{6}$/D',$_POST['colors'][$role])) $draft[$role]=$_POST['colors'][$role];
    $revision=max(0,(int)($_POST['revision']??$revision));
    if(in_array($_POST['gradients']??null,['0','1'],true)) $draft['gradients']=$_POST['gradients']==='1';
    $opacity=filter_var($_POST['pattern_opacity']??null,FILTER_VALIDATE_INT);
    if($opacity!==false) $draft['pattern_opacity']=max(0,min(100,$opacity));
    if(in_array($_POST['background_shapes']??null,THEME_PATTERNS,true)) $draft['background_shapes']=$_POST['background_shapes'];
    $draft['wash_colors']=washColors($_POST['wash_colors']??[]);
}
$patterns=[
    'theme'=>match($draft['finish']??''){
        'porcelain'=>t('Porcelain grid','Cuadrícula de porcelana'),
        'botanical'=>t('Botanical washes','Manchas botánicas'),
        'terracotta'=>t('Terracotta arcs','Arcos de terracota'),
        'linen'=>t('Linen weave','Tejido de lino'),
        default=>t('No pattern','Sin patrón')
    },
    'none'=>t('No pattern','Sin patrón'),
    'grid'=>t('Fine grid','Cuadrícula fina'),
    'washes'=>t('Soft washes','Manchas suaves'),
    'arcs'=>t('Contour arcs','Arcos de contorno'),
    'weave'=>t('Linen weave','Trama de lino'),
];
$labels=['bg'=>t('Room background','Fondo del aula'),'surface'=>t('Card surface','Superficie de tarjetas'),'text'=>t('Main text','Texto principal'),'accent'=>t('Primary accent','Acento principal'),'section'=>t('Secondary accent','Acento secundario'),'highlight'=>t('Highlight','Resalte'),'muted'=>t('Muted text','Texto secundario')];
$default=themePreference(false)['theme'];
?>
<div class="intro"><div><h1><?=t('Theme studio','Estudio de temas')?></h1><p><?=t('Choose a theme and edit its seven base colors.','Elige un tema y edita sus siete colores base.')?></p></div><a class="soft" href="<?=e(url('admin'))?>"><?=t('Back to administration','Volver a administración')?></a></div>
<?php if($error): ?><p role="alert" class="panel"><?=e($error)?></p><?php elseif(isset($_GET['saved'])): ?><p role="status" class="panel"><?=t('Theme settings published.','Ajustes de tema publicados.')?></p><?php endif ?>
<div class="studio-themes">
<?php foreach($themes as $id=>$palette): ?><a class="theme-choice studio-theme <?= $id===$selected?'selected':'' ?>" <?= $id===$selected?'aria-current="page"':'' ?> data-studio-theme="<?=e($id)?>" data-swatch-gradients="<?=themeGradients($palette)?1:0?>" href="<?=e(url('admin/themes?theme='.$id))?>" style="--swatch-bg:<?=e($palette['bg'])?>;--swatch-surface:<?=e($palette['surface'])?>;--swatch-a:<?=e($palette['accent'])?>;--swatch-b:<?=e($palette['section'])?>;--swatch-c:<?=e($palette['highlight'])?>"><span class="theme-swatch"><i></i><i></i><i></i></span><strong><?=e($palette['name'])?></strong><small><?=$palette['dark']?t('Dark','Oscuro'):t('Light','Claro')?><?=$default===$id?' · '.t('Default','Predeterminado'):''?> · <span data-swatch-style data-gradient-label="<?=e(t('Gradients','Degradados'))?>" data-solid-label="<?=e(t('Solid','Sólido'))?>"><?=themeGradients($palette)?t('Gradients','Degradados'):t('Solid','Sólido')?></span></small></a><?php endforeach ?>
</div>
<div id="theme-studio" class="studio-layout" data-stock="<?=e(encode($stock))?>" data-draft="<?=e(encode($draft))?>" data-saved="<?=e(encode($saved))?>">
<section class="panel studio-controls">
<h2><?=e($stock['name'])?></h2>
<p><?=t('Colors and background style belong to this theme. Full-page preview temporarily changes the workspace. Publish to apply changes to everyone using this theme.','Los colores y el estilo de fondo pertenecen a este tema. La vista previa cambia temporalmente el espacio de trabajo. Publica para aplicar los cambios a quienes usan este tema.')?></p>
<form id="palette-form" method="post" action="<?=e(url('admin/themes'))?>"><?=token()?>
<input type="hidden" name="intent" value="palette"><input type="hidden" name="theme" value="<?=e($selected)?>"><input type="hidden" name="revision" value="<?=$revision?>">
<div class="studio-color-list"><?php foreach($labels as $role=>$label): ?><div class="studio-color"><label for="color-<?=$role?>"><?=e($label)?></label><div class="studio-color-input"><input type="color" id="color-<?=$role?>" data-picker="<?=$role?>" value="<?=e($draft[$role])?>"><input type="text" name="colors[<?=$role?>]" data-color-role="<?=$role?>" aria-label="<?=e($label.' HEX')?>" value="<?=e($draft[$role])?>" pattern="#[A-Fa-f0-9]{6}" maxlength="7" required spellcheck="false"></div><small data-adjusted="<?=$role?>"></small></div><?php endforeach ?></div>
<div class="studio-background-controls">
<label><?=t('Background style','Estilo de fondo')?><select name="gradients"><option value="1" <?=$draft['gradients']?'selected':''?>><?=t('Gradients','Degradados')?></option><option value="0" <?=!$draft['gradients']?'selected':''?>><?=t('Solid colors','Colores sólidos')?></option></select></label>
<label><?=t('Background pattern','Patrón de fondo')?>
<select name="background_shapes">
<?php foreach (THEME_PATTERNS as $value): ?>
<?php if ($patterns['theme']===$patterns['none'] && $value===($draft['background_shapes']==='none'?'theme':'none')) continue; ?>
<option value="<?=$value?>" <?=$draft['background_shapes']===$value?'selected':''?>><?=e($patterns[$value])?></option>
<?php endforeach ?>
</select></label>
<label class="studio-opacity" for="pattern-opacity"><?=t('Pattern opacity','Opacidad del patrón')?>
<output for="pattern-opacity"><?=$draft['pattern_opacity']?>%</output>
<input type="hidden" name="pattern_opacity" value="<?=$draft['pattern_opacity']?>">
<input id="pattern-opacity" type="range" min="0" max="100" value="<?=$draft['pattern_opacity']?>">
</label>
</div>
<fieldset class="studio-wash-colors" hidden>
<legend><?=t('Soft wash colors','Colores de las manchas')?></legend>
<div class="studio-wash-fields">
<?php foreach (WASH_COLOR_ROLES as $position=>$role): ?>
<label for="wash-<?=$role?>"><?=t('Wash','Mancha')?> <?=$position+1?>
<input type="color" id="wash-<?=$role?>" data-wash-picker="<?=$role?>" value="<?=e($draft['wash_colors'][$role]??$draft[$role])?>">
</label>
<input type="hidden" name="wash_colors[<?=$role?>]" value="<?=e($draft['wash_colors'][$role]??'')?>">
<?php endforeach ?>
</div>
<button class="soft" id="reset-wash-colors" type="button"><?=t('Use theme colors','Usar colores del tema')?></button>
</fieldset>
<label class="studio-preview-toggle"><input type="checkbox" id="preview-entire-theme" checked><?=t('Preview changes on this page','Previsualizar cambios en esta página')?></label>
<div class="actions studio-save-actions"><button class="primary" type="submit"><?=t('Publish palette','Publicar paleta')?></button><button class="soft" id="theme-reset" type="button"><?=t('Reset to standard','Restablecer estándar')?></button></div>
<p id="palette-status" role="status"></p>
</form>
<p class="theme-revision"><?php if($record): $editor=$record['updated_by']?sql('SELECT email FROM users WHERE id=?',[$record['updated_by']])->fetchColumn():false; ?><?=t('Last changed','Último cambio')?> <?=e($record['updated_at'])?> UTC<?= $editor?' · '.e($editor):'' ?><?php else: ?><?=t('Using standard palette','Usando la paleta estándar')?><?php endif ?></p>
<form method="post" action="<?=e(url('admin/themes'))?>"><?=token()?><input type="hidden" name="intent" value="default"><input type="hidden" name="theme" value="<?=e($selected)?>"><button class="soft" type="submit" <?=$default===$selected?'disabled':''?>><?=$default===$selected?t('Current default','Predeterminado actual'):t('Set as default theme','Establecer como predeterminado')?></button></form>
</section>
</div>
