<?php
$draft=$error&&is_array($_POST['appearance']??null)?normalizeSiteAppearance($_POST['appearance']):$appearance;
$labels=[
    'panel_border'=>t('Panel border','Borde de paneles'),
    'control_border'=>t('Control border','Borde de controles'),
    'radius'=>t('Corner radius','Radio de esquinas'),
];
?>
<div class="intro"><div><h1><?=t('Site appearance','Apariencia del sitio')?></h1>
<p><?=t('Set how Planea tu Clase looks for everyone. Teachers can still choose their own color palette.','Configura la apariencia de Planea tu Clase para todos. Los docentes pueden seguir eligiendo su paleta de colores.')?></p></div></div>
<?php if ($error): ?><p class="appearance-message" role="alert"><?=e($error)?></p>
<?php elseif (isset($_GET['saved'])): ?><p class="appearance-message" role="status"><?=t('Appearance published.','Apariencia publicada.')?></p><?php endif ?>
<div class="appearance-layout">
<form class="panel appearance-form" id="appearance-form" method="post" action="<?=e(url('admin/themes?tab=appearance'))?>"
 data-saved="<?=e(encode($appearance))?>" data-defaults="<?=e(encode(UI_DEFAULTS))?>">
<?=token()?><input type="hidden" name="intent" value="appearance">
<details class="admin-section" open><summary><?=icon("menu")?><span><?=t('Workspace navigation','Navegación del espacio de trabajo')?></span><?=icon("down")?></summary><fieldset>
<legend class="admin-hidden"><?=t('Workspace navigation','Navegación del espacio de trabajo')?></legend>
<p><?=t('The public homepage keeps its top navigation. On small screens, workspace links open from the menu button.','La página de inicio conserva su navegación superior. En pantallas pequeñas, los enlaces del espacio de trabajo se abren con el botón de menú.')?></p>
<div class="appearance-options">
<?php foreach (['sidebar'=>t('Sidebar','Barra lateral'),'top'=>t('Top bar','Barra superior')] as $value=>$label): ?>
<label><input type="radio" name="appearance[navigation]" value="<?=$value?>" <?=$draft['navigation']===$value?'checked':''?>>
<span class="navigation-sample" data-layout="<?=$value?>" aria-hidden="true"></span><?=e($label)?></label>
<?php endforeach ?>
</div>
</fieldset></details>
<details class="admin-section"><summary><?=icon('spark')?><span><?=t('One-prompt lesson background','Fondo de Clase en una frase')?></span><?=icon('down')?></summary>
<fieldset class="prompt-controls">
<label><?=t('Animation','Animación')?>
<select name="appearance[prompt_effect]">
<?php foreach (['dots'=>t('Floating dots','Puntos flotantes'),'waves'=>t('Ribbon waves','Ondas de luz'),'aurora'=>t('Aurora','Aurora'),'refraction'=>'Refraction','virtuoso'=>'Virtuoso','off'=>t('None','Sin animación')] as $effect=>$label): ?>
<option value="<?=$effect?>" <?=$draft['prompt_effect']===$effect?'selected':''?>><?=e($label)?></option>
<?php endforeach ?>
</select></label>
<label><?=t('Opacity','Opacidad')?> <output for="prompt-opacity"><?=$draft['prompt_opacity']?>%</output>
<input id="prompt-opacity" name="appearance[prompt_opacity]" type="range" min="0" max="100" value="<?=$draft['prompt_opacity']?>"></label>
<label class="prompt-motion">
<input type="hidden" name="appearance[prompt_motion]" value="0">
<input type="checkbox" id="prompt-motion" role="switch" name="appearance[prompt_motion]" value="1" <?=$draft['prompt_motion']?'checked':''?>>
<?=t('Animate background','Animar fondo')?>
</label>
<label class="prompt-motion" id="virtuoso-colors">
<input type="hidden" name="appearance[prompt_theme_colors]" value="0">
<input type="checkbox" id="prompt-theme-colors" role="switch" name="appearance[prompt_theme_colors]" value="1" <?=$draft['prompt_theme_colors']?'checked':''?>>
<?=t('Use theme colors','Usar colores del tema')?>
</label>
<div class="prompt-preview"><?php promptBackdrop($draft,true); ?></div>
</fieldset></details>
<details class="admin-section" ><summary><?=icon("sliders")?><span><?=t('Borders, corners and shadows','Bordes, esquinas y sombras')?></span><?=icon("down")?></summary><fieldset>
<legend class="admin-hidden"><?=t('Borders, corners and shadows','Bordes, esquinas y sombras')?></legend>
<div class="appearance-fields">
<?php foreach ($labels as $key=>$label): [$min,$max,$step]=UI_STYLE_LIMITS[$key]; ?>
<label><?=e($label)?><span class="appearance-number"><input name="appearance[<?=$key?>]" type="number" min="<?=$min?>" max="<?=$max?>" step="<?=$step?>" required value="<?=$draft[$key]?>"><span aria-hidden="true">px</span></span></label>
<?php endforeach ?>
<label><?=t('Panel shadow','Sombra de paneles')?>
<select name="appearance[shadow]"><?php foreach (['flat'=>t('None','Ninguna'),'soft'=>t('Soft','Suave'),'raised'=>t('Raised','Elevada')] as $value=>$label): ?>
<option value="<?=$value?>" <?=$draft['shadow']===$value?'selected':''?>><?=e($label)?></option>
<?php endforeach ?></select></label>
</div>
</fieldset></details>
<details class="admin-section" ><summary><?=icon("school")?><span><?=t('Explore classroom examples','Explora ejemplos para el aula')?></span><?=icon("down")?></summary><fieldset class="example-pattern-settings">
<legend class="admin-hidden"><?=t('Explore classroom examples','Explora ejemplos para el aula')?></legend>
<p><?=t('This setting applies to the examples panel in every workspace, across all themes.','Este ajuste se aplica al panel de ejemplos en todos los espacios de trabajo y temas.')?></p>
<label><input type="checkbox" role="switch" name="appearance[examples_enabled]" value="1" <?=$draft['examples_enabled']?'checked':''?>> <?=t('Show background stripes','Mostrar rayas de fondo')?></label>
<div class="example-stripe-preview" aria-hidden="true"></div>
<label><?=t('Stripe style','Estilo de las rayas')?>
<select name="appearance[examples_style]">
<?php foreach (['diagonal'=>t('Diagonal','Diagonales'),'reverse'=>t('Reverse diagonal','Diagonales inversas'),'horizontal'=>t('Horizontal','Horizontales'),'vertical'=>t('Vertical','Verticales'),'bold'=>t('Wide diagonal','Diagonales anchas')] as $style=>$name): ?>
<option value="<?=$style?>" <?=$draft['examples_style']===$style?'selected':''?>><?=e($name)?></option>
<?php endforeach ?>
</select></label>
<label for="examples-intensity"><?=t('Intensity','Intensidad')?> <output for="examples-intensity"><?=$draft['examples_intensity']?>%</output></label>
<input type="range" id="examples-intensity" min="0" max="100" name="appearance[examples_intensity]" value="<?=$draft['examples_intensity']?>">
</fieldset></details>
<details class="admin-section" ><summary><?=icon("gallery")?><span><?=t('Saved image styles','Estilos de imágenes guardadas')?></span><?=icon("down")?></summary><fieldset>
<legend class="admin-hidden"><?=t('Saved image styles','Estilos de imágenes guardadas')?></legend>
<p><?=t('Choose the collections teachers can use in new resources. Keep at least one active.','Elige las colecciones disponibles para nuevos recursos. Mantén al menos una activa.')?></p>
<?php foreach(ART_COLLECTIONS as $id=>[$en,$es,$sample]): ?>
<label class="admin-choice">
<input type="checkbox" style="width:auto" name="appearance[art_styles][]" value="<?=$id?>" <?=in_array($id,$draft['art_styles'],true)?'checked':''?>>
<img loading="lazy" src="<?=e(url('assets/lesson-art/'.$sample.'.jpg'))?>" width="76" height="52" style="object-fit:cover;border-radius:8px" alt="">
<?=e(t($en,$es))?> (<?=count(array_filter(array_keys(LESSON_ART),fn($key)=>artCollection($key)===$id))?>)
</label>
<?php endforeach ?>
</fieldset></details>
<div class="appearance-actions">
<button class="primary" type="submit"><?=t('Publish appearance','Publicar apariencia')?></button>
<button class="soft" type="button" id="reset-appearance"><?=t('Reset to defaults','Restablecer valores iniciales')?></button>
</div>
</form>
<section class="panel appearance-preview" aria-labelledby="appearance-preview-title">
<h2 id="appearance-preview-title"><?=icon("preview")?> <?=t('Live preview','Vista previa')?></h2>
<p id="appearance-status" role="status" data-saved-text="<?=e(t('Published settings','Ajustes publicados'))?>" data-draft-text="<?=e(t('Unpublished changes','Cambios sin publicar'))?>"><?=t('Published settings','Ajustes publicados')?></p>
<div class="appearance-example" data-navigation="<?=e($draft['navigation'])?>" data-shadow="<?=e($draft['shadow'])?>"
 style="--site-panel-border:<?=$draft['panel_border']?>px;--site-control-border:<?=$draft['control_border']?>px;--site-radius:<?=$draft['radius']?>px">
<div class="appearance-example-nav"><strong>Planea tu Clase</strong><span><?=t('Create','Crear')?></span><span><?=t('Library','Biblioteca')?></span></div>
<div class="appearance-example-card">
<strong><?=t('Create a resource','Crea un recurso')?></strong>
<span class="appearance-example-field"><?=t('Enter a topic','Escribe un tema')?></span>
<span class="appearance-example-button"><?=t('Get started','Empezar')?></span>
</div>
</div>
</section>
</div>
<script defer src="<?=e(url('assets/site-appearance.js?v=9'))?>"></script>
