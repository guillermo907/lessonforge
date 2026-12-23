<?php
declare(strict_types=1);

// Eight fixed theme identities. Raw colors are independently editable by the master admin.
const APP_THEMES=[
 'paper'=>['name'=>'Paper & Ink','dark'=>false,'bg'=>'#DCE2F1','surface'=>'#F8F8FC','text'=>'#252B4C','accent'=>'#3548A4','section'=>'#96366D','highlight'=>'#AA5428','muted'=>'#526078'],
 'ocean'=>['name'=>'Ocean Studio','dark'=>false,'bg'=>'#D4EAE9','surface'=>'#F4FBFA','text'=>'#173D48','accent'=>'#11695C','section'=>'#3356A1','highlight'=>'#A6531E','muted'=>'#46616A'],
 'sunset'=>['name'=>'Warm Notebook','dark'=>false,'bg'=>'#F4DDCE','surface'=>'#FFF7EB','text'=>'#443046','accent'=>'#A3412A','section'=>'#704898','highlight'=>'#956018','muted'=>'#6B5454'],
 'classic-light'=>['name'=>'Classic Light','dark'=>false,'style'=>'classic','bg'=>'#F7F5EF','surface'=>'#FFFFFF','text'=>'#22352F','accent'=>'#176344','section'=>'#176344','highlight'=>'#CDF69B','muted'=>'#53665E'],
 'midnight'=>['name'=>'Midnight Studio','dark'=>true,'bg'=>'#19182D','surface'=>'#202B4B','text'=>'#F4EDE3','accent'=>'#57D8AA','section'=>'#AAA0FF','highlight'=>'#F5B782','muted'=>'#C0CAD7'],
 'chalkboard'=>['name'=>'Chalkboard','dark'=>true,'bg'=>'#102923','surface'=>'#193A32','text'=>'#EAF4E9','accent'=>'#9BE3AE','section'=>'#99C4FB','highlight'=>'#F7C077','muted'=>'#B6D1C6'],
 'classic-dark'=>['name'=>'Classic Midnight','dark'=>true,'style'=>'classic','bg'=>'#111727','surface'=>'#202A40','text'=>'#F0F3FF','accent'=>'#ACC4FF','section'=>'#ADA2F4','highlight'=>'#ACC4FF','muted'=>'#B8C5DD'],
 'neon'=>['name'=>'Electric Plum','dark'=>true,'bg'=>'#26182E','surface'=>'#3C2450','text'=>'#FFF0F9','accent'=>'#80E6E2','section'=>'#F0A5E8','highlight'=>'#FFC581','muted'=>'#E1C5E3'],
];
const THEME_COLORS=['bg','surface','text','accent','section','highlight','muted'];
const LEGACY_THEMES=['forest'=>'ocean','candy'=>'sunset','lavender'=>'paper','ember'=>'neon'];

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
                unset($palette['gradients']);
                $row['colors']=validThemeColors($palette)+['gradients'=>is_bool($gradients)?$gradients:themeGradients(APP_THEMES[$row['theme']])];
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
    foreach($themes as &$theme) $theme['gradients']=themeGradients($theme);
    unset($theme);
    foreach(themeRecords() as $id=>$row) $themes[$id]=array_replace($themes[$id],$row['colors']);
    return $themes;
}
function themePreference(array|false $user): array {
    $settings=growthSettings();
    $pref=$user?sql('SELECT theme FROM forge_preferences WHERE user_id=?',[$user['id']])->fetch():false;
    return ['theme'=>themeId($pref['theme']??$settings['default_theme']??'paper')];
}
function saveThemePalette(string $id,array $colors,int $revision,int $uid,?bool $gradients=null): void {
    if(!isset(APP_THEMES[$id])) throw new InvalidArgumentException(t('Unknown theme.','Tema desconocido.'));
    $colors=validThemeColors($colors)+['gradients'=>$gradients??themeGradients(APP_THEMES[$id])];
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
