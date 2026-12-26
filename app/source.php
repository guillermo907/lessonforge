<?php
declare(strict_types=1);
function sourceFail(): never {http_response_code(422);exit(encode(['error'=>'source']));}
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'||!csrfValid()) {http_response_code(403);exit(encode(['error'=>'session']));}
$recent=array_filter($_SESSION['source_imports']??[],fn($time)=>$time>time()-60);
if(count($recent)>=8) {http_response_code(429);exit(encode(['error'=>'rate']));}
$recent[]=time();$_SESSION['source_imports']=$recent;
function sourceClean(string $text): string {
    if(!mb_check_encoding($text,'UTF-8')) $text=mb_convert_encoding($text,'UTF-8','Windows-1252');
    $text=preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u','',$text);
    $text=trim(preg_replace('/[ \t]+/u',' ',$text));
    if($text==='') sourceFail();
    return mb_substr($text,0,10000);
}
if(isset($_FILES['file'])) {
    $file=$_FILES['file'];
    if($file['error']!==UPLOAD_ERR_OK || $file['size']>10*1024*1024 || !is_uploaded_file($file['tmp_name'])) sourceFail();
    $ext=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
    if($ext==='txt') $text=file_get_contents($file['tmp_name'],false,null,0,100000);
    elseif (in_array($ext,['srt','vtt'],true)) {
        try { $text=captionText(mb_scrub(file_get_contents($file['tmp_name'],false,null,0,2000000),'UTF-8'))['text']; }
        catch (Throwable) { sourceFail(); }
    }
    elseif ($ext==='pptx') {
        $zip=new ZipArchive();
        if ($zip->open($file['tmp_name'])!==true || $zip->numFiles>5000) sourceFail();
        $remaining=12000000;
        $read=function(string $path) use ($zip,&$remaining): DOMDocument {
            $entry=$zip->statName($path);
            if (!$entry || $entry['size']>2000000 || ($remaining-=$entry['size'])<0) sourceFail();
            $xml=$zip->getFromName($path,2000001);
            if (!$xml || stripos($xml,'<!DOCTYPE')!==false) sourceFail();
            $doc=new DOMDocument();
            if (!@$doc->loadXML($xml,LIBXML_NONET) || $doc->doctype) sourceFail();
            return $doc;
        };
        $links=[];
        foreach ($read('ppt/_rels/presentation.xml.rels')->getElementsByTagNameNS('*','Relationship') as $rel) {
            $path=$rel->getAttribute('Target');
            if (preg_match('~^(?:/ppt/)?(slides/slide[0-9]+[.]xml)$~D',$path,$m)) $links[$rel->getAttribute('Id')]='ppt/'.$m[1];
        }
        $text='';
        foreach ($read('ppt/presentation.xml')->getElementsByTagNameNS('*','sldId') as $slide) {
            $id=$slide->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships','id');
            if (!isset($links[$id])) continue;
            $doc=$read($links[$id]);
            $xpath=new DOMXPath($doc);
            $xpath->registerNamespace('a','http://schemas.openxmlformats.org/drawingml/2006/main');
            foreach ($xpath->query('//a:p') as $paragraph) {
                foreach ($xpath->query('.//a:t',$paragraph) as $node) $text.=$node->textContent;
                $text.=PHP_EOL;
            }
            if (mb_strlen($text)>=10000) break;
        }
        $zip->close();
    }
    elseif($ext==='docx') {
        $zip=new ZipArchive();
        if($zip->open($file['tmp_name'])!==true) sourceFail();
        $entry=$zip->statName('word/document.xml');
        if(!$entry || $entry['size']>2*1024*1024) {$zip->close();sourceFail();}
        $xml=$zip->getFromName('word/document.xml');$zip->close();
        if(!$xml||stripos($xml,'<!DOCTYPE')!==false) sourceFail();
        $doc=new DOMDocument();if(!@$doc->loadXML($xml,LIBXML_NONET)) sourceFail();
        $path=new DOMXPath($doc);$path->registerNamespace('w','http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $paragraphs=[];foreach($path->query('//w:p') as $p) {
            $line='';foreach($path->query('.//w:t',$p) as $node) $line.=$node->textContent;
            if($line!=='') $paragraphs[]=$line;
        }
        $text=implode("\n",$paragraphs);
    } else sourceFail();
} else {
    $url=$_POST['url']??'';
    if(!is_string($url)||strlen($url)>2048||!filter_var($url,FILTER_VALIDATE_URL)) sourceFail();
    $parts=parse_url($url);$scheme=$parts['scheme']??'';$host=$parts['host']??'';
    if(!in_array($scheme,['https','http'],true)||isset($parts['user'],$parts['pass'])||isset($parts['user'])||isset($parts['pass'])||isset($parts['port'])||!preg_match('/^[a-zA-Z0-9.-]+$/D',$host)) sourceFail();
    $ips=gethostbynamel($host);
    if(!$ips) sourceFail();
    foreach($ips as $ip) if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE) || preg_match('/^(?:0\.|100\.(?:6[4-9]|[7-9][0-9]|1[01][0-9]|12[0-7])\.|169\.254\.|198\.(?:18|19)\.|22[4-9]\.|23[0-9]\.)/',$ip)) sourceFail();
    $body='';$ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_RESOLVE=>[$host.':'.($scheme==='https'?443:80).':'.$ips[0]],CURLOPT_PROXY=>'',CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>12,CURLOPT_USERAGENT=>'Planea tu Clase text importer',
        CURLOPT_WRITEFUNCTION=>function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>1000000)return 0;$body.=$chunk;return strlen($chunk);}]);
    $ok=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$mime=curl_getinfo($ch,CURLINFO_CONTENT_TYPE)??'';curl_close($ch);
    if(!$ok||$status!==200||!preg_match('~^(text/html|text/plain|application/xhtml\+xml)~i',$mime)) sourceFail();
    if(str_starts_with($mime,'text/plain')) $text=$body;
    else {
        $doc=new DOMDocument();if(!@$doc->loadHTML('<?xml encoding="UTF-8">'.$body,LIBXML_NONET)) sourceFail();
        $path=new DOMXPath($doc);foreach($path->query('//script|//style|//nav|//header|//footer|//noscript|//iframe') as $node) $node->parentNode?->removeChild($node);
        $nodes=$path->query('//article|//main');
        $main=$nodes->length?$nodes->item(0):$doc->getElementsByTagName('body')->item(0);
        $paragraphs=[];
        if($main) foreach($path->query('.//h1|.//h2|.//h3|.//p|.//li|.//blockquote',$main) as $node) {
            $line=trim($node->textContent);if($line!=='')$paragraphs[]=$line;
        }
        $text=$paragraphs?implode("\n",$paragraphs):($main?->textContent??'');
    }
}
exit(encode(['text'=>sourceClean($text?:'')]));
