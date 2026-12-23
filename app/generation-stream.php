<?php
declare(strict_types=1);

// Each PHP request owns one stream. Only an explicit fetch client opts into NDJSON.
final class GenerationStream {
    public static bool $active=false;
    public static int $slideCount=0;

    public static function start(): void {
        self::$active=true;
        ignore_user_abort(true); // finalize usage and the resource even on disconnect
        header('Content-Type: application/x-ndjson; charset=utf-8');
        header('X-Accel-Buffering: no');
        if (!headers_sent()) ini_set('zlib.output_compression','0');
        self::send('preparing');
    }

    public static function send(string $event,array $payload=[]): void {
        if (!self::$active) return;
        echo encode(['event'=>$event]+$payload)."\n";
        if (ob_get_level()>0 && (ob_get_status()['flags'] & PHP_OUTPUT_HANDLER_FLUSHABLE)) ob_flush();
        flush();
    }
}

// Incremental scanner for complete objects directly inside lessons[].slides[].
// The content buffer belongs to CompletionReader. Only inspect each new byte once.
final class SlidePreviewReader {
    private int $cursor=0, $start=0, $number=0, $quote=-1;
    private bool $escaped=false;
    private array $stack=[];
    private string $key='', $last='';

    public function read(string $json,int $total): array {
        $events=[];
        $length=strlen($json);
        for (;$this->cursor<$length && $this->number<$total;$this->cursor++) {
            $i=$this->cursor;
            $c=$json[$i];
            if ($this->quote>=0) {
                if ($this->escaped) $this->escaped=false;
                elseif ($c==='\\') $this->escaped=true;
                elseif ($c==='"') {
                    $this->last=substr($json,$this->quote+1,min(10,$i-$this->quote-1));
                    $this->quote=-1;
                }
                continue;
            }
            if ($c==='"') { $this->quote=$i; continue; }
            if ($c===':') { $this->key=$this->last; continue; }
            if ($c==='[' || $c==='{') {
                if (count($this->stack)>=64) break;
                $this->stack[]=$c==='['?$this->key:'{}';
                if ($this->stack===['{}','lessons','{}','slides','{}']) $this->start=$i;
            } elseif ($c==='}' || $c===']') {
                if ($c==='}' && $this->stack===['{}','lessons','{}','slides','{}'] && $i-$this->start<60000) {
                    $slide=json_decode(substr($json,$this->start,$i-$this->start+1),true);
                    if (is_string($slide['title']??null) && is_array($slide['bullets']??null) && array_is_list($slide['bullets'])) {
                        $lines=array_slice($slide['bullets'],0,3);
                        if ($lines && !array_filter($lines,fn($v)=>!is_string($v))) {
                            $events[]=['number'=>++$this->number,'total'=>$total,'title'=>mb_substr($slide['title'],0,250),
                                'bullets'=>array_map(fn($line)=>mb_substr($line,0,200),$lines)];
                        }
                    }
                }
                array_pop($this->stack);
            }
            if (!ctype_space($c)) $this->key='';
        }
        return $events;
    }
}

// Assemble a single chat completion. Never expose reasoning, raw provider events or partial JSON.
final class CompletionReader {
    private string $buffer='';
    private string $content='';
    private array $usage=[];
    private ?string $finish=null;
    private int $bytes=0;
    private int $reported=0;
    private ?bool $stream=null;
    private bool $invalid=false;
    private ?SlidePreviewReader $previews=null;

    public function write(string $chunk): int {
        $length=strlen($chunk);
        $this->bytes+=$length;
        if ($this->bytes>16000000) return 0;
        $this->buffer.=$chunk;
        if ($this->stream===null && trim($this->buffer)!=='') {
            $this->stream=!str_starts_with(ltrim($this->buffer),'{');
        }
        if ($this->stream) {
            while (($end=strpos($this->buffer,"\n"))!==false) {
                $this->line(trim(substr($this->buffer,0,$end)));
                $this->buffer=substr($this->buffer,$end+1);
            }
        }
        return $length;
    }

    private function line(string $line): void {
        if (!str_starts_with($line,'data:')) return;
        $value=trim(substr($line,5));
        if ($value==='[DONE]') return;
        $item=json_decode($value,true);
        if (!is_array($item)||isset($item['error'])) { $this->invalid=true; return; }
        if (is_array($item['usage']??null)) $this->usage=$item['usage'];
        $first=$item['choices'][0]??[];
        if (is_string($first['finish_reason']??null)) $this->finish=$first['finish_reason'];
        $text=$first['delta']['content']??null;
        if (!is_string($text)||$text==='') return;
        $this->content.=$text;
        if (GenerationStream::$slideCount>0) {
            $this->previews??=new SlidePreviewReader();
            foreach ($this->previews->read($this->content,GenerationStream::$slideCount) as $preview)
                GenerationStream::send('slide',$preview);
        }
        $size=strlen($this->content);
        if (!$this->reported || $size-$this->reported>=512) {
            $this->reported=$size;
            GenerationStream::send('writing',['bytes'=>$size]);
        }
    }

    public function usage(): array {
        if ($this->stream) return $this->usage;
        $reply=json_decode($this->buffer,true);
        return is_array($reply['usage']??null)?$reply['usage']:[];
    }

    public function result(): array {
        if (!$this->stream) {
            $reply=json_decode($this->buffer,true);
            if (!is_array($reply)||isset($reply['error'])) throw new RequestFailure('provider',$this->usage());
            return $reply;
        }
        $this->line(trim($this->buffer));
        if ($this->invalid || !in_array($this->finish,['stop','length'],true)) throw new RequestFailure('provider',$this->usage());
        return ['choices'=>[['message'=>['content'=>$this->content],'finish_reason'=>$this->finish]],'usage'=>$this->usage];
    }
}
