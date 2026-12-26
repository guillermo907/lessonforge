<?php
declare(strict_types=1);

// Eight fixed theme identities. Raw colors are independently editable by the master admin.
const APP_THEMES=[
 'paper'=>['name'=>'Cobalt Porcelain','dark'=>false,'finish'=>'porcelain','bg'=>'#EFF4FF','surface'=>'#FDFEFF','text'=>'#112246','accent'=>'#164BEA','section'=>'#A80B64','highlight'=>'#AD3809','muted'=>'#435475'],
 'ocean'=>['name'=>'Botanical Press','dark'=>false,'finish'=>'botanical','bg'=>'#F0F7ED','surface'=>'#FCFFF9','text'=>'#102F25','accent'=>'#00714D','section'=>'#7D30AC','highlight'=>'#B22650','muted'=>'#405A50'],
 'sunset'=>['name'=>'Terracotta Atelier','dark'=>false,'finish'=>'terracotta','bg'=>'#F3E4DA','surface'=>'#FFFAF3','text'=>'#362920','accent'=>'#9A3825','section'=>'#3C4569','highlight'=>'#855019','muted'=>'#6E5145'],
 'classic-light'=>['name'=>'Linen & Brass','dark'=>false,'finish'=>'linen','bg'=>'#EEEADF','surface'=>'#FFFCF6','text'=>'#242C36','accent'=>'#253B56','section'=>'#52602E','highlight'=>'#805613','muted'=>'#565A62'],
 'midnight'=>['name'=>'Midnight Studio','dark'=>true,'bg'=>'#19182D','surface'=>'#202B4B','text'=>'#F4EDE3','accent'=>'#57D8AA','section'=>'#AAA0FF','highlight'=>'#F5B782','muted'=>'#C0CAD7'],
 'chalkboard'=>['name'=>'Chalkboard','dark'=>true,'bg'=>'#191B24','surface'=>'#292D3B','text'=>'#FAF8FF','accent'=>'#FF897A','section'=>'#B4ADFF','highlight'=>'#FFD479','muted'=>'#C1C5D6'],
 'classic-dark'=>['name'=>'Classic Midnight','dark'=>true,'style'=>'classic','bg'=>'#0C1224','surface'=>'#18233D','text'=>'#FFF9ED','accent'=>'#FFBD45','section'=>'#66C8FF','highlight'=>'#FF8FA6','muted'=>'#BAC8E2'],
 'neon'=>['name'=>'Electric Plum','dark'=>true,'bg'=>'#26182E','surface'=>'#3C2450','text'=>'#FFF0F9','accent'=>'#80E6E2','section'=>'#F0A5E8','highlight'=>'#FFC581','muted'=>'#E1C5E3'],
];
const THEME_COLORS=['bg','surface','text','accent','section','highlight','muted'];
const LEGACY_THEMES=['forest'=>'ocean','candy'=>'sunset','lavender'=>'paper','ember'=>'neon'];
const PROMPT_EFFECTS=['dots','waves','aurora','refraction','virtuoso','off'];
const UI_DEFAULTS=['prompt_effect'=>'dots','prompt_opacity'=>42,'prompt_motion'=>1,'prompt_theme_colors'=>1,'art_styles'=>['editorial','painted','archive','photo'],'navigation'=>'sidebar','panel_border'=>1,'control_border'=>1,'radius'=>16,'shadow'=>'soft','examples_enabled'=>1,'examples_style'=>'diagonal','examples_intensity'=>50];
const THEME_PATTERNS=['theme','none','grid','washes','arcs','weave'];
const EXAMPLE_STRIPES=['diagonal','reverse','horizontal','vertical','bold'];
const WASH_COLOR_ROLES=['accent','section','highlight'];
const UI_STYLE_LIMITS=['panel_border'=>[0,2,'any'],'control_border'=>[0,2,'any'],'radius'=>[0,32,1]];

function normalizeSiteAppearance(array $input,bool $validate=false): array {
    $result=UI_DEFAULTS;
    $effect=$input['prompt_effect']??$result['prompt_effect'];
    if (in_array($effect,['orbits','radiance'],true)) $effect='refraction';
    $opacity=filter_var($input['prompt_opacity']??$result['prompt_opacity'],FILTER_VALIDATE_INT,
        ['options'=>['min_range'=>0,'max_range'=>100]]);
    if (in_array($effect,PROMPT_EFFECTS,true) && $opacity!==false) {
        $result['prompt_effect']=$effect;
        $result['prompt_opacity']=$opacity;
    } elseif ($validate) {
        throw new InvalidArgumentException(t('Check the lesson background and opacity.','Revisa el fondo de la clase y su opacidad.'));
    }
    $styles=$input['art_styles']??($validate?[]:UI_DEFAULTS['art_styles']);
    $allowed=is_array($styles)?array_values(array_filter(array_keys(ART_COLLECTIONS),fn($id)=>in_array($id,$styles,true))):[];
    if($validate && (!$allowed || count($allowed)!==count($styles))) throw new InvalidArgumentException(t('Enable at least one valid image style.','Activa al menos un estilo de imagen válido.'));
    if($allowed) $result['art_styles']=$allowed;
    $result['prompt_theme_colors']=($input['prompt_theme_colors']??1)==1?1:0;
    $result['prompt_motion']=($input['prompt_motion']??1)==1?1:0;
    $result['examples_enabled']=($input['examples_enabled']??($validate?0:1))==1?1:0;
    $level=filter_var($input['examples_intensity']??50,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100]]);
    if($level!==false) $result['examples_intensity']=$level;
    elseif($validate) throw new InvalidArgumentException(t('Use an intensity from 0 to 100.','Elige una intensidad entre 0 y 100.'));
    foreach (UI_STYLE_LIMITS as $key=>[$min,$max,$step]) {
        $raw=$input[$key]??null;
        $value=is_string($raw)||is_int($raw)||is_float($raw)
            ?filter_var($raw,$step==='any'?FILTER_VALIDATE_FLOAT:FILTER_VALIDATE_INT)
            :false;
        if ($value===false || !is_finite($value) || ($validate&&($value<$min||$value>$max))) {
            if ($validate) throw new InvalidArgumentException(t('Enter border widths from 0 to 2 px and a whole-number corner radius from 0 to 32 px.','Ingresa grosores de borde de 0 a 2 px y un radio de esquina entero de 0 a 32 px.'));
            continue;
        }
        // Earlier releases allowed borders up to 4 px.
        $result[$key]=min($max,max($min,$value));
    }
    foreach (['examples_style'=>EXAMPLE_STRIPES,'navigation'=>['sidebar','top'],'shadow'=>['flat','soft','raised']] as $key=>$options) {
        if (in_array($input[$key]??null,$options,true)) $result[$key]=$input[$key];
        elseif ($validate) throw new InvalidArgumentException(t('Choose a valid navigation layout and panel shadow.','Elige una navegación y una sombra de panel válidas.'));
    }
    return $result;
}

function promptBackdrop(array $settings,bool $preview=false): void {
    echo '<div class="prompt-sky" aria-hidden="true" data-effect="',e($settings['prompt_effect']),
        '" data-theme-colors="',($settings['prompt_theme_colors']??1)?'on':'off',
        '" data-motion="',($settings['prompt_motion']??1)?'on':'off',
        '" style="--sky-opacity:',$settings['prompt_opacity'],'%"><i>';
    // The appearance editor switches effects without reloading the page.
    if ($settings['prompt_effect']==='refraction' || $preview) {
        echo '<svg viewBox="0 0 1600 1180" preserveAspectRatio="none" fill="none">
            <defs>
                <linearGradient id="prism-edge">
                    <stop stop-color="var(--accent)"/>
                    <stop offset=".5" stop-color="var(--secondary)"/>
                    <stop offset="1" stop-color="var(--accent-raw)"/>
                </linearGradient>
                <radialGradient id="prism-glow">
                    <stop stop-color="var(--accent-raw)"/>
                    <stop offset="1" stop-color="var(--accent)" stop-opacity="0"/>
                </radialGradient>
            </defs>
            <path d="M-320 1400 L520 -220 L845 -220 L1780 1400 Z" fill="url(#prism-glow)" opacity=".16"/>
            <g class="prism-faces">
                <path d="M-360 1400 L350 -220 L610 -220 L90 1400 Z" fill="var(--accent)"/>
                <path d="M70 1400 L570 -220 L820 -220 L460 1400 Z" fill="var(--accent-raw)"/>
                <path d="M430 1400 L780 -220 L1040 -220 L860 1400 Z" fill="var(--secondary)"/>
                <path d="M820 1400 L995 -220 L1280 -220 L1270 1400 Z" fill="var(--secondary-raw)"/>
                <path d="M1230 1400 L1230 -220 L1540 -220 L1880 1400 Z" fill="var(--accent)"/>
            </g>
            <path d="M-360 1400L610 -220M70 1400L820 -220M430 1400L1040 -220M820 1400L1280 -220M1230 1400L1540 -220M1880 1400L1760 -220" stroke="url(#prism-edge)" opacity=".76" stroke-width="2.6"/>';
        echo '</svg>';
    }
    echo '</i><i></i><i></i>';
    if ($settings['prompt_effect']==='virtuoso' || $preview) {
        echo '<canvas></canvas><script defer src="',e(url('assets/virtuoso.js?v=3')),'"></script>';
    }
    echo '</div>';
}

function siteAppearance(): array {
    try {
        $stored=sql('SELECT settings FROM forge_site_appearance WHERE id=1')->fetchColumn();
        return normalizeSiteAppearance((array)json_decode((string)$stored,true));
    } catch (PDOException $error) {
        if ((int)($error->errorInfo[1]??0)!==1146) throw $error;
        return UI_DEFAULTS;
    }
}

function saveSiteAppearance(array $input): void {
    $settings=normalizeSiteAppearance($input,true);
    try {
        sql('INSERT INTO forge_site_appearance(id,settings) VALUES(1,?) ON DUPLICATE KEY UPDATE settings=VALUES(settings)',[encode($settings)]);
    } catch (PDOException $error) {
        if ((int)($error->errorInfo[1]??0)!==1146) throw $error;
        throw new InvalidArgumentException(t('Import theme-studio.sql to enable appearance publishing.','Importa theme-studio.sql para publicar los ajustes de apariencia.'));
    }
}

function themeId(mixed $value): string {
    if(!is_string($value)) return 'paper';
    $value=LEGACY_THEMES[$value]??$value;
    return isset(APP_THEMES[$value])?$value:'paper';
}
function validThemeColors(array $input): array {
    if(count($input)!==count(THEME_COLORS)) throw new InvalidArgumentException(t('All seven colors are required.','Se requieren los siete colores.'));
    $colors=[];
    foreach(THEME_COLORS as $role) {
        $value=$input[$role]??null;
        if(!is_string($value)||!preg_match('/^#[a-fA-F0-9]{6}$/D',$value)) throw new InvalidArgumentException(t('Use a valid six-digit hex color.','Usa un color hexadecimal de seis dígitos.'));
        $colors[$role]=strtoupper($value);
    }
    return $colors;
}
function themeGradients(array $theme): bool {
    return $theme['gradients']??(($theme['style']??'')!=='classic');
}
function washColors(mixed $input,bool $validate=false): array {
    $colors=[];
    if (is_array($input)) {
        foreach ($input as $role=>$color) {
            if (in_array($role,WASH_COLOR_ROLES,true) && $color==='') continue;
            if (in_array($role,WASH_COLOR_ROLES,true) && is_string($color) && preg_match('/^#[a-fA-F0-9]{6}$/D',$color)) {
                $colors[$role]=strtoupper($color);
            } elseif ($validate) {
                throw new InvalidArgumentException(t('Use a six-digit hex color for each wash.','Usa un color hexadecimal de seis dígitos para cada mancha.'));
            }
        }
    } elseif ($validate) {
        throw new InvalidArgumentException(t('Invalid wash colors.','Colores de manchas no válidos.'));
    }
    return $colors;
}
function themeRecords(bool $fresh=false): array {
    static $records=null;
    if(!$fresh && $records!==null) return $records;
    try {
        $records=[];
        foreach(sql('SELECT theme,palette,revision,updated_at,updated_by FROM forge_theme_palettes') as $row) {
            if(!isset(APP_THEMES[$row['theme']])) continue;
            try {
                $palette=json_decode($row['palette'],true,16,JSON_THROW_ON_ERROR);
                $gradients=$palette['gradients']??themeGradients(APP_THEMES[$row['theme']]);
                $pattern=$palette['background_shapes']??'theme';
                $washes=washColors($palette['wash_colors']??[]);
                $opacity=$palette['pattern_opacity']??100;
                unset($palette['pattern_opacity'],$palette['stripe_intensity'],$palette['gradients'],$palette['background_shapes'],$palette['wash_colors']);
                $row['colors']=validThemeColors($palette)+[
                    'gradients'=>is_bool($gradients)?$gradients:themeGradients(APP_THEMES[$row['theme']]),
                    'pattern_opacity'=>is_int($opacity)?max(0,min(100,$opacity)):100,
                    'background_shapes'=>in_array($pattern,THEME_PATTERNS,true)?$pattern:'theme',
                    'wash_colors'=>$washes,
                ];
                $records[$row['theme']]=$row;
            } catch(Throwable) { /* Invalid legacy values fall back to stock. */ }
        }
    } catch(PDOException $error) {
        if((int)($error->errorInfo[1]??0)!==1146) throw $error;
        $records=[]; // Read-only fallback until the additive migration is imported.
    }
    return $records;
}
function enabledThemes(): array {
    $themes=APP_THEMES;
    foreach($themes as &$theme) {
        $theme['gradients']=themeGradients($theme);
        $theme['background_shapes']='theme';
        $theme['pattern_opacity']=100;
        $theme['wash_colors']=[];
    }
    unset($theme);
    foreach(themeRecords() as $id=>$row) $themes[$id]=array_replace($themes[$id],$row['colors']);
    return $themes;
}
function themePreference(array|false $user): array {
    $settings=growthSettings();
    $pref=$user?sql('SELECT theme FROM forge_preferences WHERE user_id=?',[$user['id']])->fetch():false;
    return ['theme'=>themeId($pref['theme']??$settings['default_theme']??'paper')];
}
function saveThemePalette(string $id,array $colors,int $revision,int $uid,bool $gradients,string $pattern,mixed $washes,mixed $opacity=100): void {
    $opacity=filter_var($opacity,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100]]);
    if($opacity===false) throw new InvalidArgumentException(t('Invalid pattern opacity.','Opacidad del patrón inválida.'));
    if(!isset(APP_THEMES[$id])) throw new InvalidArgumentException(t('Unknown theme.','Tema desconocido.'));
    if(!in_array($pattern,THEME_PATTERNS,true)) throw new InvalidArgumentException(t('Choose a valid background pattern.','Elige un patrón de fondo válido.'));
    $colors=validThemeColors($colors)+['pattern_opacity'=>$opacity,'gradients'=>$gradients,'background_shapes'=>$pattern,'wash_colors'=>washColors($washes,true)];
    db()->beginTransaction();
    try {
        // Serialize both the first insertion and updates of a theme.
        sql('SELECT id FROM forge_growth_settings WHERE id=1 FOR UPDATE');
        $row=sql('SELECT revision FROM forge_theme_palettes WHERE theme=? FOR UPDATE',[$id])->fetch();
        if((int)($row['revision']??0)!==$revision) throw new InvalidArgumentException(t('This palette changed in another tab. Reload before saving.','La paleta cambió en otra pestaña. Recarga antes de guardar.'));
        sql('INSERT INTO forge_theme_palettes(theme,palette,revision,updated_by) VALUES(?,?,1,?) ON DUPLICATE KEY UPDATE palette=VALUES(palette),revision=revision+1,updated_by=VALUES(updated_by),updated_at=CURRENT_TIMESTAMP',[$id,encode($colors),$uid]);
        db()->commit();themeRecords(true);
    } catch(Throwable $error) {
        if(db()->inTransaction()) db()->rollBack();
        if($error instanceof PDOException && (int)($error->errorInfo[1]??0)===1146) throw new InvalidArgumentException(t('Import theme-studio.sql before saving a palette.','Importa theme-studio.sql antes de guardar una paleta.'));
        throw $error;
    }
}
