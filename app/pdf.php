<?php
declare(strict_types=1);

/** SVGs come exclusively from the application's subject and diagram renderers. */
function pdfImage(string $svg,string $class): string {
    return '<img class="'.e($class).'" src="data:image/svg+xml;base64,'.base64_encode($svg).'" alt="">';
}

/** Use the same authorized export blocks as Word, PowerPoint and the print view. */
function pdfMarkup(array $blocks,array $palette,string $language,string $cardStyle,string $cardAlign): string {
    [$tone,$accent,$sheet,$pop]=$palette;
    $title=$blocks[0][1];
    $settings=$blocks[0][3];
    $marginCSS=implode('pt ',$settings['margins']??[43,43,48,43]).'pt';
    $pdfFont=fn($font)=>match($font){'Georgia','Cambria'=>'DejaVu Serif','Courier New'=>'DejaVu Sans Mono',default=>'DejaVu Sans'};
    $headingFont=$pdfFont($settings['font']);
    $bodyFont=$pdfFont($settings['bodyFont']??'Arial');
    $theme=$settings['theme']??'';
    $profile=RESOURCE_DESIGNS[$theme]??null;
    $themeBand=$theme?resourceThemeDataUri($theme,'band'):'';
    $themeLight=$theme?resourceThemeDataUri($theme,'light'):'';
    $themeDark=$theme?resourceThemeDataUri($theme,'dark'):'';
    $termBackground=$cardStyle==='tint'?'#'.$sheet:'#FFFFFF';
    $termBorder=$cardStyle==='outline'?'1px solid #'.$accent:'none';
    $html='<!doctype html><html lang="'.e($language).'"><head><meta charset="UTF-8"><title>'.e($title).'</title><style>
@page { margin: '.$marginCSS.'; }
body { font-family: '.$bodyFont.', sans-serif; font-size: '.($settings['fontSize']??10.5).'pt; line-height: '.($settings['spacing']??1.45).'; color: #'.$tone.'; }
h1,h2,h3 { margin: 0 0 8pt; line-height: 1.2; page-break-after: avoid; word-wrap: break-word; }
h1,h2 { font-family: "'.$headingFont.'"; }
h1 { font-size: 25pt; } h2 { font-size: 17pt; } h3 { font-size: 11pt; }
p { margin: 4pt 0; word-wrap: break-word; }
section { margin: 0 0 12pt; }
.title { text-align:center; padding: 8pt 12pt 14pt; }
.title h1{color:#'.$accent.'} .title p{font-size:10pt;color:#'.$accent.'} .paper-name{text-align:right;font-size:10pt;font-weight:bold;margin:0 0 14pt;}
.paper-art{float:right;width:132pt;margin:0 0 9pt 12pt;}
.passage{background:#'.$sheet.';border:1pt solid #'.$accent.';padding:12pt;border-radius:9pt;}
.passage h2{color:#'.$accent.'}
.content { padding: 8pt 12pt; }
.slide { padding: 13pt 16pt; background: #'.$sheet.'; border-bottom: 4pt solid #'.$pop.'; }
.slide.contrast { background: #'.$tone.'; color: white; }
.slide.contrast h2 { color: #'.$pop.'; }
.slide.split h2 { background: #'.$tone.'; color: white; padding: 8pt; }
.check { background: #FFFFFF; color: #'.$tone.'; font-weight: bold; padding: 6pt; }
.badge { float: right; width: 26pt; height: 26pt; margin: 0 0 7pt 8pt; }
.diagram { width: 330pt; max-width: 100%; display: block; margin: 10pt auto 0; page-break-inside: avoid; background: #FFFFFF; }
.term { background: '.$termBackground.'; border: '.$termBorder.'; margin: 5pt 0; padding: 7pt 10pt; text-align: '.$cardAlign.'; page-break-inside: avoid; }
.term p { margin: 2pt 0; }
.assessment h2, .answers h2 { color: #'.$accent.'; }
.question { padding: 0 3pt; }
.question p { margin-left: 14pt; }
 .word-bank-export{background:#'.$sheet.';padding:8pt;text-align:center;font-weight:bold;}
.ruled { height: 19pt; border-bottom: 0.7pt dashed #8196A3; }
mark { background: #'.$pop.'; color: #'.$tone.'; }
a { color: inherit; }
.keep { page-break-inside: avoid; }
.new-page { page-break-before: always; }
'.($profile?'
.title { background:#'.$sheet.' url("'.$themeBand.'") no-repeat center top; background-size:100% auto; text-align:'.$profile[7].'; padding:14pt 12pt; }
.slide { background:#'.$sheet.' url("'.$themeLight.'") no-repeat center; background-size:100% 100%; border-bottom:none; border-radius:'.($profile[6]==='square'?'0':'9').'pt; }
.slide.contrast {background:#'.$tone.' url("'.$themeDark.'") no-repeat center; background-size:100% 100%; }
.passage {border-radius:'.($profile[6]==='square'?'0':'9').'pt; border-left:3pt solid #'.$accent.';}
':'').'
</style></head><body>';

    foreach ($blocks as $index=>[$kind,$heading,$lines,$meta]) {
        // The page footer repeats the resource context. Avoid an assessment footer
        // being pushed onto a page by itself after the last question.
        if ($kind==='footer') continue;
        $sectionColor=$accent;
        $isAssessment=in_array($kind,['worksheet','quiz'],true);
        $class=match($kind) {
            'title'=>'title', 'slide'=>'slide '.($meta['layout']??'standard'),
            'question'=>'question', 'answers'=>'answers',
            'poster-panel','knowledge-panel','flashcard'=>'slide',
            'rubric-criterion','reading-level','booklet-page'=>'content',
            'worksheet','quiz'=>'assessment', default=>'content'
        };
        if (!empty($meta['passage'])) $class.=' passage';
        if (!empty($meta['break']) || ($index>1 && ($isAssessment || $kind==='answers' || $kind==='objectives'))) {
            $class.=' new-page';
        }
        // Very long edited blocks can flow across pages. Keep normal cards and questions intact.
        $textLength=mb_strlen($heading)+array_sum(array_map('mb_strlen',$lines));
        if (($kind==='slide' && $textLength<=1100) || ($kind==='question' && $textLength<=1200) ||
            ($kind==='title' && $textLength<=600)) {
            $class.=' keep';
        }
        $style=$class==='content' || str_starts_with($class,'content ')?' style="border-left-color:#'.$sectionColor.'"':'';
        $html.='<section class="'.e($class).'"'.$style.'>';
        if (!empty($meta['identity'])) $html.='<p class="paper-name">'.e(t('Name _______________________   Date __________','Nombre _______________________   Fecha __________')).'</p>';
        if (!empty($meta['badge'])) $html.=pdfImage($meta['badge'],'badge');
        $tag=match($kind){'title'=>'h1','question'=>'h3',default=>'h2'};
        $headerStyle='';
        if ($tag==='h2' && !($isAssessment || $kind==='answers') && $kind!=='slide') {
            $headerStyle=' style="color:#'.$sectionColor.'"';
        }
        if ($kind==='slide' && ($meta['layout']??'')==='reverse' && isset($meta['svg'])) {
            $html.=pdfImage($meta['svg'],'diagram');
        }
        $html.='<'.$tag.$headerStyle.'>'.nl2br(e($heading)).'</'.$tag.'>';

        if(isset($meta['paperArt'])) {
            $picture=file_get_contents(__DIR__.'/../assets/lesson-art/'.$meta['paperArt'].'.jpg');
            $html.='<img class="paper-art" alt="" src="data:image/jpeg;base64,'.base64_encode($picture).'">';
        }
        if(!empty($meta['quizImages'])) {
            $html.='<table><tr>';
            foreach($meta['quizImages'] as $number=>$key) {
                if($number>0&&$number%3===0)$html.='</tr><tr>';
                $bytes=file_get_contents(__DIR__.'/../assets/lesson-art/'.$key.'.jpg');
                $html.='<td style="text-align:center;padding:5pt"><img style="width:95pt" src="data:image/jpeg;base64,'.base64_encode($bytes).'" alt=""><br>'.($number+1).'</td>';
            }
            $html.='</tr></table>';
        }
        if (isset($meta['terms'])) {
            foreach ($meta['terms'] as $term) {
                $html.='<div class="term"><strong style="color:#'.$sectionColor.'">'.e($term['term']).
                    '</strong><p>'.nl2br(e($term['definition'])).'</p></div>';
            }
        } else {
            foreach ($lines as $lineIndex=>$line) {
                if (!empty($meta['ruled']) && $lineIndex>=($meta['ruledFrom']??0)) {
                    $html.='<p class="ruled">&nbsp;</p>';
                } else {
                    $check=!empty($meta['wordBank'])&&$lineIndex===0?' class="word-bank-export"':(($meta['check']??-1)===$lineIndex?' class="check"':'');
                    $html.='<p'.$check.'>'.documentLine($line,$meta).'</p>';
                }
            }
        }
        if (isset($meta['video'])) {
            $html.='<p><a href="'.e($meta['video']).'">Video · '.e($meta['video']).'</a></p>';
        }
        if (isset($meta['svg']) && ($meta['layout']??'')!=='reverse') {
            $html.=pdfImage($meta['svg'],'diagram');
        }
        foreach($meta['pictures']??[] as $pic)$html.='<img style="width:180pt" alt="" src="data:image/jpeg;base64,'.e($pic).'">';
        if(isset($meta['photo'])) $html.='<img style="width:216pt" alt="" src="data:image/jpeg;base64,'.e($meta['photo']).'">';
        $html.='<div style="clear:both"></div></section>';
    }
    return $html.'</body></html>';
}

function sendPdf(array $blocks,string $filename,array $palette,string $language,string $cardStyle,string $cardAlign): never {
    $settings=$blocks[0][3];
    $paper=$settings['paper'];
    sendDocumentPdf(pdfMarkup($blocks,$palette,$language,$cardStyle,$cardAlign),$filename,$blocks[0][1],$blocks[0][2][0],
        $paper==='A4' || ($paper==='auto' && $language==='es')?'A4':'letter',$settings['orientation']??'portrait');
}

function sendDocumentPdf(string $html, string $filename, string $title, string $label, string $paper='letter', string $orientation='portrait', ?callable $onReady=null): never {
    if (!extension_loaded('dom') || !extension_loaded('mbstring')) {
        http_response_code(503);
        exit(t('PDF export requires PHP DOM and mbstring. The print view is still available.',
            'La descarga PDF requiere las extensiones PHP DOM y mbstring. Puedes usar la vista de impresión.'));
    }
    require_once __DIR__.'/dompdf/autoload.inc.php';
    // Isolate font caches and temporary images per download, including concurrent exports.
    $temp=sys_get_temp_dir().'/chalkraft-pdf-'.bin2hex(random_bytes(16));
    if (!mkdir($temp,0700)) throw new RuntimeException('PDF temporary directory unavailable');
    try {
        $options=new \Dompdf\Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setAllowedProtocols(['data://','file://']);
        $options->setChroot([__DIR__.'/dompdf']);
        $options->setDefaultFont('DejaVu Sans');
        $options->setIsFontSubsettingEnabled(true);
        $options->setTempDir($temp);
        $options->setFontCache($temp);
        $pdf=new \Dompdf\Dompdf($options);
        $pdf->setPaper($paper,$orientation);
        $pdf->loadHtml($html,'UTF-8');
        $pdf->render();
        $canvas=$pdf->getCanvas();
        $canvas->add_info('Title',$title);
        $font=$pdf->getFontMetrics()->getFont('DejaVu Sans');
        $brand=defined('CFG') ? (CFG['APP_NAME']??'Planea tu Clase') : 'Planea tu Clase';
        $footer=$brand.' · '.$label;
        $canvas->page_text(43,$canvas->get_height()-32,mb_strimwidth($footer,0,75,'…'),$font,8,[.35,.4,.4]);
        $canvas->page_text($canvas->get_width()-105,$canvas->get_height()-32,'{PAGE_NUM} / {PAGE_COUNT}',$font,8,[.35,.4,.4]);
        $bytes=$pdf->output();
    } finally {
        unset($pdf);
        foreach (glob($temp.'/*')?:[] as $file) {
            if (is_file($file)) unlink($file);
        }
        rmdir($temp);
    }
    if ($onReady) $onReady();
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="'.$filename.'.pdf"');
    header('Content-Length: '.strlen($bytes));
    echo $bytes;
    exit;
}
