<?php
declare(strict_types=1);
require_once __DIR__.'/office.php';
require_once __DIR__.'/examples.php';

function planFields(array $brief,array $data): array {
    $fields=[
        'tema'=>$data['title'],'grado'=>gradeLabel($brief['grade']),'materia'=>subjectName($brief['subject']),
        'duracion'=>isset($brief['duration'])?$brief['duration'].' min':t('To be determined','Por definir'),
    ];
    $sections=[];
    foreach ($data['lessons'] as $lesson) {
        $prefix=count($data['lessons'])>1?$lesson['title'].' — ':'';
        $sections['objetivos'][]=$prefix.implode(' • ',$lesson['objectives']);
        $sections['inicio'][]=$prefix.($lesson['hook']??$lesson['slides'][0]['title']);
        $sections['materiales'][]=$prefix.implode(', ',$lesson['activity']['materials']??[]);
        $sections['desarrollo'][]=$prefix.implode(' → ',array_column($lesson['slides'],'title')).'. '.
            implode(' ', $lesson['activity']['steps']??$lesson['activities']??[]);
        $sections['cierre'][]=$prefix.implode(' ',isset($lesson['exit_ticket'])?array_column($lesson['exit_ticket'],'prompt'):[$lesson['exitTicket']??'']);
    }
    foreach ($sections as $key=>$values) $fields[$key]=implode(' • ',$values);
    $fields['evaluacion']=implode(' ',array_column($data['quiz']['questions']??[],'prompt'));
    return $fields;
}

function planDocument(array $fields,bool $blank): void {
    $labels=['tema'=>t('Lesson plan','Planeación didáctica'),'grado'=>t('Grade','Grado'),
        'materia'=>t('Subject','Asignatura'),'duracion'=>t('Duration','Duración'),
        'objetivos'=>t('Objectives','Objetivos'),'inicio'=>t('Opening','Inicio'),
        'materiales'=>t('Materials','Materiales'),'desarrollo'=>t('Activities','Desarrollo'),
        'cierre'=>t('Closing','Cierre'),'evaluacion'=>t('Assessment','Evaluación')];
    $blocks=[['title',$labels['tema'],[CFG['APP_NAME']],['font'=>'Arial','paper'=>'letter']]];
    foreach ($labels as $key=>$label) {
        $blocks[]=['hook',$key==='tema'?t('Topic','Tema'):$label,[$blank?'{{'.$key.'}}':$fields[$key]],[]];
    }
    sendOffice($blocks,'docx',$blank?'plantilla':'planeacion',['18334D','186856','FFFFFF','EFF5F2']);
}

// Word can split a marker between runs. Replace just its characters in each paragraph.
function populatePlan(string $binary,array $fields): string {
    $path=tempnam(sys_get_temp_dir(),'ptc');
    if (!$path) throw new RuntimeException();
    try {
        if (file_put_contents($path,$binary)!==strlen($binary)) throw new RuntimeException();
        $zip=new ZipArchive();
        if ($zip->open($path)!==true) throw new InvalidArgumentException();
        $size=0;
        for ($i=0;$i<$zip->numFiles;$i++) {
            $info=$zip->statIndex($i);
            $size+=$info['size'];
            if ($size>12000000 || preg_match('~vbaProject|activeX/|embeddings/~i',$info['name'])) throw new InvalidArgumentException();
        }
        $xml=$zip->getFromName('word/document.xml');
        if (!$xml || str_contains($xml,'<!DOCTYPE') || !$zip->getFromName('[Content_Types].xml')) throw new InvalidArgumentException();
        $document=new DOMDocument();
        if (!@$document->loadXML($xml,LIBXML_NONET)) throw new InvalidArgumentException();
        $replacements=[];
        foreach ($fields as $name=>$value) $replacements['{{'.$name.'}}']=$value;
        $found=false;
        foreach ($document->getElementsByTagNameNS(WORD,'p') as $paragraph) {
            $runs=[];
            $text='';
            foreach ($paragraph->getElementsByTagNameNS(WORD,'t') as $node) {
                $runs[]=[$node,strlen($text)];
                $text.=$node->textContent;
            }
            preg_match_all('/\{\{[a-z]+\}\}/',$text,$matches,PREG_OFFSET_CAPTURE);
            foreach (array_reverse($matches[0]) as [$marker,$start]) {
                if (!isset($replacements[$marker])) continue;
                $found=true;
                $end=$start+strlen($marker);
                foreach ($runs as [$node,$offset]) {
                    $value=$node->textContent;
                    if ($offset>=$end || $offset+strlen($value)<=$start) continue;
                    $node->textContent=substr($value,0,max(0,$start-$offset)).
                        ($offset<=$start?$replacements[$marker]:'').substr($value,$end-$offset);
                }
            }
        }
        if (!$found) throw new InvalidArgumentException();
        if (!$zip->addFromString('word/document.xml',$document->saveXML()) || !$zip->close()) throw new RuntimeException();
        return file_get_contents($path);
    } finally {
        if (isset($zip)) unset($zip);
        unlink($path);
    }
}

function wordEndpoint(int $uid): never {
    if ($_SERVER['REQUEST_METHOD']!=='POST' || !csrfValid()) {http_response_code(403);exit;}
    $row=resourceRow((int)($_POST['id']??0),$uid);
    if (!$row) {http_response_code(404);exit;}
    if ((int)$_POST['version']!==(int)$row['version']) {http_response_code(409);exit;}
    $data=json_decode($row['content'],true);
    if (empty($data['lessons'])) {http_response_code(400);exit;}
    $brief=json_decode($row['brief'],true);
    $GLOBALS['lang']=$brief['language'];
    $fields=planFields($brief,$data);
    $mode=$_POST['mode']??'';
    planningTables();
    if (in_array($mode,['blank','default'],true)) {
        if ($mode==='default') planEvent('export');
        planDocument($fields,$mode==='blank');
        exit;
    }
    if ($mode==='remove') {
        sql('DELETE FROM plan_templates WHERE user_id=?',[$uid]);
        exit;
    }
    if ($mode==='upload') {
        $file=$_FILES['file']??[];
        if (($file['error']??1)!==UPLOAD_ERR_OK || $file['size']>1000000 || !is_uploaded_file($file['tmp_name'])) {
            http_response_code(422);exit;
        }
        $binary=file_get_contents($file['tmp_name']);
    } else {
        $binary=sql('SELECT document FROM plan_templates WHERE user_id=?',[$uid])->fetchColumn();
        if (!$binary) {http_response_code(404);exit;}
    }
    try {
        $output=populatePlan($binary,$fields);
    } catch (InvalidArgumentException $error) {
        http_response_code(422);exit;
    }
    if ($mode==='upload') sql('REPLACE INTO plan_templates VALUES (?,?)',[$uid,$binary]);
    planEvent('export');
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="planeacion.docx"');
    exit($output);
}
