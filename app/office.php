<?php
declare(strict_types=1);

const REL='http://schemas.openxmlformats.org/officeDocument/2006/relationships';
const PKG='http://schemas.openxmlformats.org/package/2006';
const PML='http://schemas.openxmlformats.org/presentationml/2006/main';
const DML='http://schemas.openxmlformats.org/drawingml/2006/main';
const MIME='application/vnd.openxmlformats-officedocument.';

function relations(array $rels): string {
    $xml='<Relationships xmlns="'.PKG.'/relationships">';
    foreach ($rels as $i=>[$type,$path]) {
        $mode=$type==='hyperlink'?' TargetMode="External"':'';
        $xml.='<Relationship Id="rId'.($i+1).'" Type="'.REL.'/'.$type.'" Target="'.e($path).'"'.$mode.'/>';
    }
    return $xml.'</Relationships>';
}
function sendOffice(array $blocks,string $format,string $filename,array $palette,?callable $deliver=null): void {
    if (!class_exists('ZipArchive')) {
        http_response_code(503);
        exit(t('Enable PHP Zip or use HTML export.','Activa Zip en PHP o usa la exportación HTML.'));
    }
    $tmp=tempnam(sys_get_temp_dir(),'lf-');
    if (!$tmp) throw new RuntimeException();
    try {
        $zip=new ZipArchive();
        if ($zip->open($tmp,ZipArchive::OVERWRITE)!==true) throw new RuntimeException();
        $word=$format==='docx';
        $main=$word?'word/document.xml':'ppt/presentation.xml';
        $mime=$word?'wordprocessingml.document':'presentationml.presentation';
        $types=[$main=>$mime.'.main+xml'];
        $zip->addFromString('_rels/.rels',relations([['officeDocument',$main]]));
        if ($word) $zip->addFromString($main,wordDocument($zip,$types,$blocks,$palette));
        else presentation($zip,$types,$blocks,$palette);
        $content='<Types xmlns="'.PKG.'/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="jpg" ContentType="image/jpeg"/><Default Extension="svg" ContentType="image/svg+xml"/><Default Extension="xml" ContentType="application/xml"/>';
        foreach ($types as $path=>$type) $content.='<Override PartName="/'.$path.'" ContentType="'.MIME.$type.'"/>';
        $zip->addFromString('[Content_Types].xml',$content.'</Types>');
        if (!$zip->close()) throw new RuntimeException();
        if ($deliver) { $deliver($tmp,MIME.$mime); return; }
        header('Content-Type: '.MIME.$mime);
        header("Content-Disposition: attachment; filename=\"$filename.$format\"");
        readfile($tmp);
    } finally { unlink($tmp); }
}
const OFFICE_SVG='http://schemas.microsoft.com/office/drawing/2016/SVG/main';
const MC='http://schemas.openxmlformats.org/markup-compatibility/2006';
const WORD='http://schemas.openxmlformats.org/wordprocessingml/2006/main';

function imageRelationship(ZipArchive $zip,array &$rels,string $folder,string $svg): string {
    $path='media/visual-'.$zip->numFiles.'.svg';
    $zip->addFromString($folder.'/'.$path,$svg);
    $rels[]=['image',($folder==='ppt'?'../':'').$path];
    return 'rId'.count($rels);
}
// Current Office reads svgBlip. Older clients get readable, selectable text.
function vectorOrText(string $picture,string $fallback): string {
    return '<mc:AlternateContent xmlns:mc="'.MC.'" xmlns:asvg="'.OFFICE_SVG.'"><mc:Choice Requires="asvg">'.$picture.'</mc:Choice><mc:Fallback>'.$fallback.'</mc:Fallback></mc:AlternateContent>';
}
function officeImageFill(string $id): string {
    return '<a:blip r:embed="'.$id.'"><a:extLst><a:ext uri="{96DAC541-7B7A-43D3-8B79-37D633B846F1}"><asvg:svgBlip r:embed="'.$id.'"/></a:ext></a:extLst></a:blip><a:stretch><a:fillRect/></a:stretch>';
}
function imageGeometry(int $x,int $y,int $w,int $h): string {
    return '<a:xfrm><a:off x="'.$x.'" y="'.$y.'"/><a:ext cx="'.$w.'" cy="'.$h.'"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom>';
}
function wordPicture(string $id,int $number,bool $icon,string $alt,bool $raster=false,bool $large=false,?array $dimensions=null): string {
    $w=$raster?($large?3657600:1350000):($icon?385000:4760000);
    $h=$raster?(int)($w*3/4):($icon?$w:3570000);
    if($dimensions)[$w,$h]=$dimensions;
    $pic='http://schemas.openxmlformats.org/drawingml/2006/picture';
    $xml='<w:r><w:drawing><wp:inline><wp:extent cx="'.$w.'" cy="'.$h.'"/><wp:docPr id="'.$number.'" name="Visual '.$number.'" descr="'.e($alt).'"/><a:graphic><a:graphicData uri="'.$pic.'"><pic:pic xmlns:pic="'.$pic.'">';
    $xml.='<pic:nvPicPr><pic:cNvPr id="'.$number.'" name="Visual '.$number.'"/><pic:cNvPicPr/></pic:nvPicPr>';
    $xml.='<pic:blipFill>'.($raster?'<a:blip r:embed="'.$id.'"/><a:stretch><a:fillRect/></a:stretch>':officeImageFill($id)).'</pic:blipFill><pic:spPr>'.imageGeometry(0,0,$w,$h).'</pic:spPr></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r>';
    return $raster?$xml:vectorOrText($xml,$icon?'':wordRun($alt,'243749',22));
}
function wordRun(string $text,string $color,int $size,bool $bold=false,?string $font=null,?string $background=null): string {
    $str=str_replace("\n",'</w:t><w:br/><w:t xml:space="preserve">',e($text));
    $family=$font?'<w:rFonts w:ascii="'.e($font).'" w:hAnsi="'.e($font).'"/>':'';
    $shade=$background?'<w:shd w:fill="'.$background.'"/>':'';
    return '<w:r><w:rPr>'.$family.($bold?'<w:b/>':'').'<w:color w:val="'.$color.'"/><w:sz w:val="'.$size.'"/>'.$shade.'</w:rPr><w:t xml:space="preserve">'.$str.'</w:t></w:r>';
}
function wordDocument(ZipArchive $zip,array &$types,array $blocks,array $palette): string {
    [$tone,$accent,$sheet,$pop]=$palette;
    $font=$blocks[0][3]['font'];
    $settings=$blocks[0][3];
    $bodyFont=$settings['bodyFont']??'Arial';
    $theme=$settings['theme']??'';
    $profile=RESOURCE_DESIGNS[$theme]??null;
    $landscape=($settings['orientation']??'portrait')==='landscape';
    [$width,$height]=$settings['paper']==='A4'?[11906,16838]:[12240,15840];
    if($landscape)[$width,$height]=[$height,$width];
    $paper=$settings['paper']==='auto'&&!$landscape?'':'<w:pgSz w:w="'.$width.'" w:h="'.$height.'"'.($landscape?' w:orient="landscape"':'').'/>';
    [$top,$right,$bottom,$left]=array_map(fn($pt)=>(int)($pt*20),$settings['margins']??[52,54,62,54]);
    $bodySize=(int)round(($settings['fontSize']??12)*2);
    $bodyLine=(int)round(($settings['spacing']??1.45)*240);
    $rels=[['footer','footer1.xml']];
    $types['word/footer1.xml']='wordprocessingml.footer+xml';
    $footer='<w:ftr xmlns:w="'.WORD.'"><w:p><w:pPr><w:pBdr><w:top w:val="single" w:sz="12" w:space="5" w:color="'.$accent.'"/></w:pBdr><w:jc w:val="right"/></w:pPr>';
    $footer.=wordRun($blocks[0][2][0].'    ·    '.t('Page ','Página '),$tone,19,true);
    $zip->addFromString('word/footer1.xml',$footer.'<w:fldSimple w:instr="PAGE"/></w:p></w:ftr>');
    $xml='<w:document xmlns:w="'.WORD.'" xmlns:r="'.REL.'" xmlns:a="'.DML.'" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"><w:body>';
    foreach ($blocks as $i=>[$kind,$title,$lines,$meta]) {
        if ($kind==='footer') continue;
        $color=$accent;
        $band=in_array($kind,['worksheet','quiz','answers'],true);
        $size=match($kind){'title'=>44,'question'=>25,default=>32};
        $page=(($i>1 && ($band || $kind==='objectives')) || !empty($meta['break']))?'<w:pageBreakBefore/>':'';
        $shade=!empty($meta['passage'])?'<w:shd w:fill="'.$sheet.'"/>':'';
        if (!empty($meta['identity'])) $xml.='<w:p><w:pPr><w:jc w:val="right"/></w:pPr>'.wordRun(t('Name _______________________   Date __________','Nombre _______________________   Fecha __________'),$tone,22,true).'</w:p>';
        $center=$kind==='title'?'<w:jc w:val="'.($profile[7]??'center').'"/>':'';
        if ($kind==='title' && $profile) {
            $path='media/theme-band.jpg';
            $zip->addFile(resourceThemeImage($theme,'band'),'word/'.$path);
            $rels[]=['image',$path];
            $bandWidth=(int)(($width-$left-$right)*635);
            $xml.='<w:p><w:pPr><w:keepNext/><w:jc w:val="center"/></w:pPr>'.wordPicture('rId'.count($rels),900000,false,'Theme decoration',true,false,[$bandWidth,(int)($bandWidth*104/960)]).'</w:p>';
        }
        $headingBorder=$profile&&$kind!=='question'?'<w:pBdr><w:bottom w:val="'.($profile[6]==='square'?'single':'double').'" w:sz="6" w:space="5" w:color="'.$accent.'"/></w:pBdr>':'';

        $xml.='<w:p><w:pPr><w:keepNext/>'.$page.$headingBorder.$shade.'<w:spacing w:before="250" w:after="120"'.($band?' w:line="440" w:lineRule="auto"':'').'/>'.$center.'</w:pPr>';
        $xml.=wordRun(($band || $kind==='title'?'  ':'').$title,$color,$size,true,$font).'</w:p>';
        if (isset($meta['paperArt'])) {
            $name='media/art-'.$meta['paperArt'].'.jpg';
            if ($zip->locateName('word/'.$name)===false) $zip->addFile(__DIR__.'/../assets/lesson-art/'.$meta['paperArt'].'.jpg','word/'.$name);
            $rels[]=['image',$name];
            $xml.='<w:p><w:pPr><w:jc w:val="center"/><w:keepNext/></w:pPr>'.wordPicture('rId'.count($rels),200000+$i,false,$title,true,true).'</w:p>';
        }
        if(!empty($meta['quizImages'])) {
            $xml.='<w:p>';
            foreach($meta['quizImages'] as $number=>$key) {
                $name='media/quiz-'.$key.'.jpg';
                if($zip->locateName('word/'.$name)===false) $zip->addFile(__DIR__.'/../assets/lesson-art/'.$key.'.jpg','word/'.$name);
                $rels[]=['image',$name];
                $xml.=wordRun(' '.($number+1).'. ',$tone,$bodySize,true).wordPicture('rId'.count($rels),10000+$i*10+$number,false,(string)($number+1),true);
                if($number%3===2&&$number+1<count($meta['quizImages']))$xml.='</w:p><w:p>';
            }
            $xml.='</w:p>';
        }
        foreach ($lines as $j=>$line) {
            $keep=($kind==='question' && $j<count($lines)-1) || ($band && $kind!=='answers') || isset($meta['svg']);
            $rule=($meta['ruled']??false)&&$j>=($meta['ruledFrom']??0);
            $style=$rule?'<w:pBdr><w:bottom w:val="dashed" w:sz="5" w:color="A8B5BE"/><w:between w:val="dashed" w:sz="5" w:color="A8B5BE"/></w:pBdr>':'';
            if (isset($meta['terms'][$j])) {
                if ($meta['style']==='tint') $style.='<w:shd w:fill="'.$sheet.'"/>';
                if ($meta['style']==='outline') {
                    $style.='<w:pBdr>';
                    foreach (['top','left','bottom','right','between'] as $edge) $style.='<w:'.$edge.' w:val="single" w:sz="6" w:space="4" w:color="'.$accent.'"/>';
                    $style.='</w:pBdr>';
                }
            }
            if (!empty($meta['passage']) || (!empty($meta['wordBank']) && $j===0)) $style.='<w:shd w:fill="'.$sheet.'"/>';
            if (($meta['check']??-1)===$j) $style.='<w:shd w:fill="'.$pop.'"/>';
            $xml.='<w:p><w:pPr>'.($keep?'<w:keepNext/>':'').'<w:keepLines/>'.$style.'<w:spacing w:after="135" w:before="60" w:line="'.$bodyLine.'" w:lineRule="auto"/>';
            if ($kind==='question') $xml.='<w:ind w:left="300"/>';
            if (isset($meta['align'])) $xml.='<w:jc w:val="'.$meta['align'].'"/>';
            $xml.='</w:pPr>';
            if (isset($meta['terms'][$j])) {
                $v=$meta['terms'][$j];
                $xml.=wordRun('  '.$v['term'],$color,25,true).wordRun("\n  ".$v['definition'],$tone,23);
            } else {
                $vocabulary=$meta['vocabulary']??[];
                $runs=$vocabulary?vocabularyRuns($rule?' ':$line,$vocabulary):emphasisRuns($rule?' ':$line,$meta['emphasis']??null);
                foreach ($runs as $index=>$run) {
                    $bold=($meta['check']??-1)===$j||($vocabulary&&$index%2);
                    $xml.=wordRun($run,$tone,$bodySize,$bold,$bodyFont,!$vocabulary&&$index%2?$pop:null);
                }
            }
            $xml.='</w:p>';
        }
        if (isset($meta['video'])) {
            $rels[]=['hyperlink',$meta['video']];
            $xml.='<w:p><w:hyperlink r:id="rId'.count($rels).'">'.wordRun('Video · '.$meta['video'],$accent,22,true).'</w:hyperlink></w:p>';
        }
        if (isset($meta['svg'])) {
            $id=imageRelationship($zip,$rels,'word',$meta['svg']);
            $xml.='<w:p><w:pPr><w:jc w:val="center"/></w:pPr>'.wordPicture($id,$i+1,false,implode(' • ',$meta['alt'])).'</w:p>';
        }
        foreach($meta['pictures']??[] as $n=>$picture) {
            $name='media/layer-'.$i.'-'.$n.'.jpg';
            $zip->addFromString('word/'.$name,base64_decode($picture));
            $rels[]=['image',$name];
            $xml.='<w:p>'.wordPicture('rId'.count($rels),100000+$i*30+$n,false,$title,true,true).'</w:p>';
        }
        if (isset($meta['photo'])) {
            $name='media/photo-'.$i.'.jpg';
            $zip->addFromString('word/'.$name,base64_decode($meta['photo']));
            $rels[]=['image',$name];
            $xml.='<w:p>'.wordPicture('rId'.count($rels),$i+1,false,$title,true,true).'</w:p>';
        }

    }
    $zip->addFromString('word/_rels/document.xml.rels',relations($rels));
    return $xml.'<w:sectPr><w:footerReference w:type="default" r:id="rId1"/>'.$paper.'<w:pgMar w:top="'.$top.'" w:right="'.$right.'" w:bottom="'.$bottom.'" w:left="'.$left.'" w:header="520" w:footer="580" w:gutter="0"/></w:sectPr></w:body></w:document>';
}
function pptRoot(string $tag): string {
    return '<p:'.$tag.' xmlns:p="'.PML.'" xmlns:a="'.DML.'" xmlns:r="'.REL.'"';
}
function groupStart(): string {
    return '<p:spTree><p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr><p:grpSpPr/>';
}
function textBox(int $id,int $y,int $height,array $lines,int $size,string $color,int $x=710000,int $width=10760000,?string $fill=null,string $font='Calibri',string $align='left',?string $stroke=null,?string $emphasis=null,string $highlight='FFF389',?string $link=null,array $vocabulary=[]): string {
    $xml='<p:sp><p:nvSpPr><p:cNvPr id="'.$id.'" name="Text '.$id.'"/><p:cNvSpPr txBox="1"/><p:nvPr/></p:nvSpPr><p:spPr>'.imageGeometry($x,$y,$width,$height);
    $justify=match($align){'center'=>'ctr','right'=>'r',default=>'l'};
    $action=$link?'<a:hlinkClick r:id="'.$link.'"/>':'';
    $border=$stroke?'<a:ln w="17780"><a:solidFill><a:srgbClr val="'.$stroke.'"/></a:solidFill></a:ln>':'';
    $xml.=($fill?'<a:solidFill><a:srgbClr val="'.$fill.'"/></a:solidFill>' :'<a:noFill/>').$border.'</p:spPr>';
    $xml.='<p:txBody><a:bodyPr anchor="ctr" lIns="145000" rIns="145000"><a:normAutofit/></a:bodyPr><a:lstStyle/>';
    foreach ($lines as $line) foreach (explode("\n",$line) as $part) {
        $xml.='<a:p><a:pPr algn="'.$justify.'"><a:spcAft><a:spcPts val="600"/></a:spcAft></a:pPr>';
        $runs=$vocabulary?vocabularyRuns($part,$vocabulary):emphasisRuns($part,$emphasis);
        foreach ($runs as $pos=>$run) {
            $ink=!$vocabulary&&$pos%2?'1F2938':$color;
            $mark=!$vocabulary&&$pos%2?'<a:highlight><a:srgbClr val="'.$highlight.'"/></a:highlight>':'';
            $xml.='<a:r><a:rPr sz="'.$size.'" b="'.($id===2||($vocabulary&&$pos%2)?'1':'0').'"><a:solidFill><a:srgbClr val="'.$ink.'"/></a:solidFill>'.$mark.'<a:latin typeface="'.e($font).'"/>'.$action.'</a:rPr><a:t>'.e($run).'</a:t></a:r>';
        }
        $xml.='</a:p>';
    }
    return $xml.'</p:txBody></p:sp>';
}
function slidePicture(string $id,int $x,int $y,int $width,int $height,array $alt,string $tone,int $number=20): string {
    $pic='<p:pic><p:nvPicPr><p:cNvPr id="'.$number.'" name="Visual" descr="'.e(implode(' • ',$alt)).'"/><p:cNvPicPr/><p:nvPr/></p:nvPicPr><p:blipFill>'.officeImageFill($id).'</p:blipFill><p:spPr>'.imageGeometry($x,$y,$width,$height).'</p:spPr></p:pic>';
    return vectorOrText($pic,$alt?textBox(20,$y,$height,$alt,1650,$tone,$x,$width,'FFFFFF'):'');
}
function deckTheme(array $palette): string {
    [$tone,$accent,$sheet,$pop]=$palette;
    $colors=['dk1'=>$tone,'lt1'=>'FFFFFF','dk2'=>$accent,'lt2'=>$sheet,'accent1'=>$accent,'accent2'=>$pop,
        'accent3'=>SECTION_COLORS['vocabulary'],'accent4'=>SECTION_COLORS['worksheet'],
        'accent5'=>SECTION_COLORS['activity'],'accent6'=>SECTION_COLORS['exit'],'hlink'=>$accent,'folHlink'=>'673890'];
    $xml='<a:theme xmlns:a="'.DML.'" name="Classroom"><a:themeElements><a:clrScheme name="Lesson">';
    foreach ($colors as $name=>$rgb) $xml.="<a:$name><a:srgbClr val=\"$rgb\"/></a:$name>";
    $xml.='</a:clrScheme><a:fontScheme name="Classroom">';
    foreach (['majorFont','minorFont'] as $tag) $xml.="<a:$tag>".'<a:latin typeface="Calibri"/><a:ea typeface=""/><a:cs typeface=""/></a:'.$tag.'>';
    $fill='<a:solidFill><a:schemeClr val="phClr"/></a:solidFill>';
    return $xml.'</a:fontScheme><a:fmtScheme name="Classroom"><a:fillStyleLst>'.str_repeat($fill,3).'</a:fillStyleLst><a:lnStyleLst>'.str_repeat('<a:ln w="12700">'.$fill.'</a:ln>',3).'</a:lnStyleLst><a:effectStyleLst>'.str_repeat('<a:effectStyle><a:effectLst/></a:effectStyle>',3).'</a:effectStyleLst><a:bgFillStyleLst>'.str_repeat($fill,3).'</a:bgFillStyleLst></a:fmtScheme></a:themeElements></a:theme>';
}
// Keep facilitator notes in PowerPoint's Notes pane and out of the projected text.
function notesBody(array $lines): string {
    $xml='<p:sp><p:nvSpPr><p:cNvPr id="2" name="Notes"/><p:cNvSpPr/><p:nvPr><p:ph type="body" idx="1"/></p:nvPr></p:nvSpPr><p:spPr>'.imageGeometry(457200,4750000,5943600,3900000).'</p:spPr><p:txBody><a:bodyPr/><a:lstStyle/>';
    foreach ($lines as $line) foreach (explode("\n",$line) as $text) {
        $xml.='<a:p><a:r><a:rPr sz="1200"/><a:t>'.e($text).'</a:t></a:r></a:p>';
    }
    return $xml.'</p:txBody></p:sp>';
}
function addNotesMaster(ZipArchive $zip,array &$types): void {
    $types['ppt/notesMasters/notesMaster1.xml']='presentationml.notesMaster+xml';
    $master=pptRoot('notesMaster').'><p:cSld>'.groupStart().notesBody(['']).'</p:spTree></p:cSld>';
    $master.='<p:clrMap bg1="lt1" tx1="dk1" bg2="lt2" tx2="dk2" accent1="accent1" accent2="accent2" accent3="accent3" accent4="accent4" accent5="accent5" accent6="accent6" hlink="hlink" folHlink="folHlink"/></p:notesMaster>';
    $zip->addFromString('ppt/notesMasters/notesMaster1.xml',$master);
    $zip->addFromString('ppt/notesMasters/_rels/notesMaster1.xml.rels',relations([['theme','../theme/theme1.xml']]));
}
function addNotesPage(ZipArchive $zip,array &$types,array &$rels,int $i,array $lines): void {
    $types["ppt/notesSlides/notesSlide$i.xml"]='presentationml.notesSlide+xml';
    $rels[]=['notesSlide',"../notesSlides/notesSlide$i.xml"];
    $xml=pptRoot('notes').'><p:cSld>'.groupStart().notesBody($lines).'</p:spTree></p:cSld><p:clrMapOvr><a:masterClrMapping/></p:clrMapOvr></p:notes>';
    $zip->addFromString("ppt/notesSlides/notesSlide$i.xml",$xml);
    $zip->addFromString("ppt/notesSlides/_rels/notesSlide$i.xml.rels",
        relations([['notesMaster','../notesMasters/notesMaster1.xml'],['slide',"../slides/slide$i.xml"]]));
}

// Keep normal lessons at one page per slide, with four definitions per vocabulary page.
// Exceptionally long manual edits flow to additional pages without splitting every bullet.
function deckPages(array $lines,bool $diagram,bool $vocab): array {
    $pages=[[]];
    $used=0;
    $capacity=$diagram?14:16;
    $columns=$diagram?36:66;
    foreach ($lines as $line) {
        $length=$vocab?210:$columns*($capacity-2);
        foreach (mb_str_split($line,$length) as $chunk) {
            $rows=0;
            foreach (explode("\n",$chunk) as $part) $rows+=max(1,(int)ceil(mb_strlen($part)/$columns));
            $rows+=.45;
            if (($vocab && count($pages[count($pages)-1])>=3) || (!$vocab && $used && $used+$rows>$capacity)) {
                $pages[]=[];
                $used=0;
            }
            $pages[count($pages)-1][]=$chunk;
            $used+=$rows;
        }
    }
    return $pages;
}
function lessonPicture(ZipArchive $zip,array &$rels,string $key,int $left,int $top,int $width,int $shapeId=25): string {
    if (!isset(LESSON_ART[$key])) throw new InvalidArgumentException('Unknown lesson artwork');
    $name='lesson-'.$key.'.jpg';
    $file=__DIR__.'/../assets/lesson-art/'.$key.'.jpg';
    if ($zip->locateName('ppt/media/'.$name)===false && !$zip->addFile($file,'ppt/media/'.$name)) {
        throw new RuntimeException('Unable to embed lesson artwork');
    }
    $rels[]=['image','../media/'.$name];
    return rasterPicture(count($rels),$left,$top,$width,$shapeId);
}
function rasterPicture(int $relationship,int $left,int $top,int $width,int $shapeId=25): string {
    $geometry=imageGeometry($left,$top,$width,(int)($width*3/4));
    return '<p:pic><p:nvPicPr><p:cNvPr id="'.$shapeId.'" name="Lesson illustration"/><p:cNvPicPr/><p:nvPr/></p:nvPicPr>'.
        '<p:blipFill><a:blip r:embed="rId'.$relationship.'"/><a:stretch><a:fillRect/></a:stretch></p:blipFill>'.
        '<p:spPr>'.$geometry.'</p:spPr></p:pic>';
}

function pptLayers(ZipArchive $zip,array &$rels,array $layers,int $page): string {
    $xml='';
    foreach($layers as $i=>$o){
        $x=$o['x']*12192;$y=$o['y']*6858;$w=$o['w']*12192;$h=$o['h']*6858;
        $id=100+$i;$kind=$o['type'];$color=strtoupper($o['color']);
        if($kind==='image'||$kind==='art'){
            $bytes=$kind==='image'?base64_decode($o['value']):file_get_contents(__DIR__.'/../assets/lesson-art/'.$o['value'].'.jpg');
            $path='media/layer-'.$page.'-'.$i.'.jpg';
            $zip->addFromString('ppt/'.$path,$bytes);
            $rels[]=['image','../'.$path];
            $width=min($w,(int)($h*4/3));
            $shape=rasterPicture(count($rels),$x+intdiv($w-$width,2),$y+intdiv($h-(int)($width*3/4),2),$width,$id);
        }elseif(in_array($kind,['ellipse','rect','arrow','star'],true)){
            $preset=['ellipse'=>'ellipse','rect'=>'rect','arrow'=>'rightArrow','star'=>'star5'][$kind];
            $shape=textBox($id,$y,$h,[],1200,$color,$x,$w,$color);
            $shape=str_replace(['prst="rect"','txBox="1"','<a:lstStyle/>'],['prst="'.$preset.'"','txBox="0"','<a:lstStyle/><a:p/>'],$shape);
        }else{
            $value=in_array($kind,['text','table'],true)?$o['value']:t('Play in Planea tu Clase','Reproducir en Planea tu Clase').' · '.strtoupper($kind);
            $shape=textBox($id,$y,$h,[$value],$o['size']*96,$color,$x,$w,$kind==='table'?'FFFFFF':null,'Calibri','center');
        }
        $xml.=str_replace('<a:xfrm>','<a:xfrm rot="'.($o['angle']*60000).'">',$shape);
    }
    return $xml;
}

function presentation(ZipArchive $zip,array &$types,array $blocks,array $palette): void {
    [$tone,$accent,$sheet,$pop]=$palette;
    $types['ppt/theme/theme1.xml']='theme+xml';
    $types['ppt/slideMasters/slideMaster1.xml']='presentationml.slideMaster+xml';
    $types['ppt/slideLayouts/slideLayout1.xml']='presentationml.slideLayout+xml';
    $zip->addFromString('ppt/theme/theme1.xml',deckTheme($palette));
    $empty='<p:cSld>'.groupStart().'</p:spTree></p:cSld>';
    $zip->addFromString('ppt/slideMasters/slideMaster1.xml',pptRoot('sldMaster').'>'.$empty.'<p:clrMap bg1="lt1" tx1="dk1" bg2="lt2" tx2="dk2" accent1="accent1" accent2="accent2" accent3="accent3" accent4="accent4" accent5="accent5" accent6="accent6" hlink="hlink" folHlink="folHlink"/><p:sldLayoutIdLst><p:sldLayoutId id="2147483649" r:id="rId1"/></p:sldLayoutIdLst></p:sldMaster>');
    $zip->addFromString('ppt/slideMasters/_rels/slideMaster1.xml.rels',relations([['slideLayout','../slideLayouts/slideLayout1.xml'],['theme','../theme/theme1.xml']]));
    $zip->addFromString('ppt/slideLayouts/slideLayout1.xml',pptRoot('sldLayout').' type="blank">'.$empty.'</p:sldLayout>');
    $zip->addFromString('ppt/slideLayouts/_rels/slideLayout1.xml.rels',relations([['slideMaster','../slideMasters/slideMaster1.xml']]));
    $font=$blocks[0][3]['font'];
    $bodyFont=$blocks[0][3]['bodyFont']??'Calibri';
    $theme=$blocks[0][3]['theme']??'';
    $profile=RESOURCE_DESIGNS[$theme]??null;
    $pres=pptRoot('presentation').'><p:sldMasterIdLst><p:sldMasterId id="2147483648" r:id="rId1"/></p:sldMasterIdLst>';
    $rels=[['slideMaster','slideMasters/slideMaster1.xml']];
    foreach ($blocks as $block) if (!empty($block[3]['notes'])) {
        addNotesMaster($zip,$types);
        $rels[]=['notesMaster','notesMasters/notesMaster1.xml'];
        $pres.='<p:notesMasterIdLst><p:notesMasterId r:id="rId2"/></p:notesMasterIdLst>';
        break;
    }
    $pres.='<p:sldIdLst>';
    $i=0;
    foreach ($blocks as [$kind,$title,$lines,$meta]) {
        if ($kind==='footer') continue;
        $cover=$kind==='title';
        $art=$meta['art']??$meta['paperArt']??match($kind) {
            'objectives'=>'goal','activity','worksheet'=>'task','exit','quiz'=>'ideas',default=>null
        };
        $diagram=isset($meta['photo']) || isset($meta['svg']) || !empty($meta['quizImages']) || ($art && !$cover);
        $vocab=$kind==='vocabulary';
        $color=$accent;
        $check=null;
        if ($kind==='slide' && isset($meta['check']) && mb_strlen($lines[$meta['check']])<=110 && empty($meta['video'])) {
            $check=array_pop($lines);
        }
        $pages=!empty($meta['free_canvas'])?[[]]:deckPages($lines,$diagram,$vocab);
        foreach ($pages as $pageIndex=>$page) {
            ++$i;
            $rels[]=['slide',"slides/slide$i.xml"];
            $slideRels=[['slideLayout','../slideLayouts/slideLayout1.xml']];
            $pres.='<p:sldId id="'.(255+$i).'" r:id="rId'.count($rels).'"/>';
            $types["ppt/slides/slide$i.xml"]='presentationml.slide+xml';
            $layout=$meta['layout']??'standard';
            $dark=$layout==='contrast'||($profile&&($cover||($profile[9]&&empty($meta['free_canvas']))));
            $reverse=$layout==='reverse';
            $panel=$layout==='split';
            $side=$panel && !$diagram;
            $bg=$dark?$tone:$sheet;
            $fill='<a:solidFill><a:srgbClr val="'.$bg.'"/></a:solidFill>';
            if ($profile) {
                $variant=$dark?'dark':'light';
                $path='media/theme-'.$variant.'.jpg';
                if ($zip->locateName('ppt/'.$path)===false) $zip->addFile(resourceThemeImage($theme,$variant),'ppt/'.$path);
                $slideRels[]=['image','../'.$path];
                $fill='<a:blipFill><a:blip r:embed="rId'.count($slideRels).'"/><a:stretch><a:fillRect/></a:stretch></a:blipFill>';
            }
            $xml=pptRoot('sld').'><p:cSld><p:bg><p:bgPr>'.$fill.'<a:effectLst/></p:bgPr></p:bg>'.groupStart();
            if (!$profile) $xml.=textBox(4,0,115000,[],1000,$tone,0,12192000,$cover||$dark?$pop:$color);
            $xml.=textBox(5,6130000,510000,[(string)$i],1550,$tone,10780000,750000,$pop);
            $titleSize=mb_strlen($title)>175?1750:(mb_strlen($title)>95?2350:3200);
            if ($cover) {
                if ($art) $xml.=lessonPicture($zip,$slideRels,$art,6610000,1450000,5080000);
                $xml.=textBox(2,1480000,3200000,[$title],$art?min(3650,$titleSize):min(4600,$titleSize+1100),$dark?$pop:$accent,710000,$art?5650000:10760000,null,$font,$art?'left':($profile[7]??'left'));
                $xml.=textBox(3,4780000,800000,$page,2300,$dark?'FFFFFF':$tone,710000,10760000,null,$bodyFont);
                $xml.=textBox(6,550000,850000,[],1000,$tone,850000,850000,'FFFFFF');
                $id=imageRelationship($zip,$slideRels,'ppt',$meta['icon']);
                $xml.=slidePicture($id,980000,680000,590000,590000,[],$tone);
            } else {
                $titleY=$side?1250000:($reverse?4470000:305000);
                $xml.=textBox(2,$titleY,$side?4150000:1470000,[$title],$side?min($titleSize,2650):$titleSize,
                    $dark?$pop:($panel?'FFFFFF':$tone),710000,$side?3570000:9770000,$panel?$tone:null,$font,$side?'left':($profile[7]??'left'));
                if (isset($meta['badge'])) {
                    $id=imageRelationship($zip,$slideRels,'ppt',$meta['badge']);
                    $xml.=slidePicture($id,10850000,$reverse?4950000:590000,540000,540000,[],$tone,21);
                }
                if ($vocab) {
                    $xml.=lessonPicture($zip,$slideRels,'book',6790000,1980000,4960000);
                    foreach ($page as $j=>$line) {
                        $xml.=textBox(7+$j,1820000+$j*1400000,1300000,[$line],mb_strlen($line)>120?1250:1650,
                            $dark&&$meta['style']==='plain'?'FFFFFF':$color,710000,5920000,$meta['style']==='plain'?null:'FFFFFF',
                            $bodyFont,$meta['align'],$meta['style']==='outline'?$accent:null);
                    }
                } else {
                    $y=$side?720000:($reverse?370000:1810000);
                    $height=$side?5170000:4110000;
                    $x=$side?4570000:($diagram && $reverse?5650000:710000);
                    $width=$side?6850000:($diagram?5990000:10760000);
                    if ($page && empty($meta['quizImages'])) {
                        $length=mb_strlen(implode('',$page));
                        $size=$length>410 || count($page)>8?1580:($length>220?1850:2280);
                        if ($diagram || $side) {
                            $rows=0;
                            foreach ($page as $line) $rows+=(int)ceil(mb_strlen($line)/39);
                            $size=min($size,1900,(int)(($height/127-600*count($page))/max(1,$rows)/1.24));
                        }
                        $xml.=textBox(3,$y,$height,$page,$size,$dark?'FFFFFF':$tone,$x,$width,null,$bodyFont,'left',null,$meta['emphasis']??null,$pop,vocabulary:$meta['vocabulary']??[]);
                    }
                    if(!empty($meta['quizImages'])) {
                        $count=count($meta['quizImages']);
                        $columns=min(3,$count);
                        $rows=(int)ceil($count/$columns);
                        $size=$rows===1?min(2950000,(int)(10000000/$columns)):1850000;
                        $gap=260000;
                        $left=(int)((12192000-($size*$columns+$gap*($columns-1)))/2);
                        foreach($meta['quizImages'] as $number=>$key) {
                            $x=$left+($number%$columns)*($size+$gap);
                            $top=1750000+(int)floor($number/$columns)*((int)($size*.75)+120000);
                            $xml.=lessonPicture($zip,$slideRels,$key,$x,$top,$size,30+$number);
                            $xml.=textBox(40+$number,$top+60000,350000,[(string)($number+1)],1200,$tone,$x+60000,440000,'FFFFFF');
                        }
                        if($page)$xml.=textBox(3,4800000,1120000,$page,1700,$dark?'FFFFFF':$tone,710000,10760000,$dark?$accent:'FFFFFF','Calibri','center');
                    } elseif (isset($meta['photo'])) {
                        $path='media/photo-'.$i.'.jpg';
                        $zip->addFromString('ppt/'.$path,base64_decode($meta['photo']));
                        $slideRels[]=['image','../'.$path];
                        $xml.=rasterPicture(count($slideRels),$reverse?540000:6790000,$y+170000,4960000);
                    } elseif ($art) {
                        $xml.=lessonPicture($zip,$slideRels,$art,$reverse?540000:6790000,$y+170000,4960000);
                    } elseif ($diagram) {
                        $id=imageRelationship($zip,$slideRels,'ppt',$meta['svg']);
                        $left=$reverse?540000:6790000;
                        if ($dark) $xml.=textBox(8,$y+170000,3720000,[],1000,$tone,$left,4960000,$sheet);
                        $xml.=slidePicture($id,$left,$y+170000,4960000,3720000,$meta['alt'],$tone);
                    }
                }
            }
            if ($check && $pageIndex===count($pages)-1) {
                $xml.=textBox(23,6020000,715000,[$check],1450,$tone,710000,9770000,$pop);
            }
            if (isset($meta['video'])) {
                $slideRels[]=['hyperlink',$meta['video']];
                $xml.=textBox(22,6130000,510000,['Video · '.$meta['video']],1450,$tone,710000,5600000,$pop,link:'rId'.count($slideRels));
            }
            if(!empty($meta['free_canvas']))$xml=pptRoot('sld').'><p:cSld><p:bg><p:bgPr>'.$fill.'<a:effectLst/></p:bgPr></p:bg>'.groupStart();
            if ($pageIndex===0&&!empty($meta['layers'])) $xml.=pptLayers($zip,$slideRels,$meta['layers'],$i);
            if (!empty($meta['notes']) && $pageIndex===0) addNotesPage($zip,$types,$slideRels,$i,$meta['notes']);
            $transition=match($meta['transition']??'') {
                'fade'=>'<p:transition><p:fade/></p:transition>',
                'push'=>'<p:transition><p:push dir="l"/></p:transition>',
                default=>''
            };
            $zip->addFromString("ppt/slides/slide$i.xml",$xml.'</p:spTree></p:cSld>'.$transition.'</p:sld>');
            $zip->addFromString("ppt/slides/_rels/slide$i.xml.rels",relations($slideRels));
        }
    }
    $zip->addFromString('ppt/presentation.xml',$pres.'</p:sldIdLst><p:sldSz cx="12192000" cy="6858000"/><p:notesSz cx="6858000" cy="9144000"/></p:presentation>');
    $zip->addFromString('ppt/_rels/presentation.xml.rels',relations($rels));
}
