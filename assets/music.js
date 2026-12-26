'use strict';
(()=>{
 const tr=(en,es)=>document.documentElement.lang==='es'?es:en;
 const Audio=window.AudioContext||window.webkitAudioContext;
 const Offline=window.OfflineAudioContext||window.webkitOfflineAudioContext;
 let playing=null;
 const sampleRoot=new URL('music-samples/',document.currentScript.src);
 const pianoRoots=[44,48,52,56,60,64,68,72,76,80],bassRoots=[34,38,41,45,48];
 const sampleBytes=new Map(),sampleBuffers=new Map();
 function add(parent,tag,text,cls){const n=document.createElement(tag);if(text!=null)n.textContent=text;if(cls)n.className=cls;parent.append(n);return n;}
 function button(parent,text,fn){const b=add(parent,'button',text,'soft');b.type='button';b.onclick=fn;return b;}
 // Each phrase uses an eight-beat melody and four two-beat harmonies.
 // Pitch values are semitones from the selected tonic; arrangements are original.
 const phrase=(notes,lengths,chords)=>({notes:notes.map((pitch,i)=>({pitch,beats:lengths[i]})),chords});
 const quarters=[1,1,1,1,1,1,2];
 const tunes={
   classroom:{
     name:()=>tr('Simple three-note sing-along','Canción sencilla de tres notas'),
     detail:()=>tr('An original two-phrase tune using only Do, Re and Mi.','Melodía original de dos frases con solo Do, Re y Mi.'),
     phrases:[
       phrase([0,0,2,4,4,2,0],quarters,[0,0,0,0]),
       phrase([4,4,2,0,2,2,0],quarters,[0,0,7,0])
     ]
   },
   mellow:{
     name:()=>tr('Gentle story song','Canción suave de cuento'),
     detail:()=>tr('An original flowing melody for calmer reading and reflection.','Melodía original fluida para lectura y reflexión.'),
     phrases:[
       phrase([0,4,5,4,2,4],[1.5,.5,1.5,.5,2,2],[0,5,7,0]),
       phrase([4,7,9,7,5,4],[1.5,.5,1.5,.5,2,2],[0,9,5,0]),
       phrase([5,4,2,4,7,5],[1.5,.5,1.5,.5,2,2],[5,0,0,7]),
       phrase([4,2,0,2,0],[1.5,.5,1.5,.5,4],[0,0,0,0])
     ]
   },
   chant:{
     name:()=>tr('Call and response','Pregunta y respuesta'),
     detail:()=>tr('An original four-note classroom chant; easy for younger groups.','Canto original de cuatro notas, fácil para los pequeños.'),
     phrases:[
       phrase([0,0,4,4,2,4,0],quarters,[0,0,0,0]),
       phrase([5,5,4,4,2,2,0],quarters,[5,0,7,0])
     ]
   },
   twinkle:{
     name:()=>tr('Twinkle / Alphabet song · Mozart theme','Estrellita / Abecedario · tema de Mozart'),
     detail:()=>tr('Traditional French tune used by Mozart in his K.265 variations.','Melodía tradicional francesa usada por Mozart en sus variaciones K.265.'),
     source:'https://imslp.org/wiki/Variations_on_%27Ah_vous_dirai_je%2C_maman%27_%28Cardon%2C_Jean-Baptiste%29',
     phrases:[
       phrase([0,0,7,7,9,9,7],quarters,[0,0,5,0]),
       phrase([5,5,4,4,2,2,0],quarters,[5,0,7,0]),
       phrase([7,7,5,5,4,4,2],quarters,[0,5,0,7]),
       phrase([7,7,5,5,4,4,2],quarters,[0,5,0,7]),
       phrase([0,0,7,7,9,9,7],quarters,[0,0,5,0]),
       phrase([5,5,4,4,2,2,0],quarters,[5,0,7,0])
     ]
   },
   frere:{
     name:()=>tr('Martinillo / Frère Jacques (recommended)','Martinillo / Frère Jacques (recomendada)'),
     detail:()=>tr('Familiar repeating traditional melody; ideal for short classroom verses.','Melodía tradicional repetitiva, ideal para estrofas cortas de clase.'),
     source:'https://www.loc.gov/item/16002207/',
     phrases:[
       phrase([0,2,4,0,0,2,4,0],[1,1,1,1,1,1,1,1],[0,0,0,0]),
       phrase([4,5,7,4,5,7],[1,1,2,1,1,2],[0,0,0,0]),
       phrase([7,9,7,5,4,0,7,9,7,5,4,0],[.5,.5,.5,.5,1,1,.5,.5,.5,.5,1,1],[0,0,0,0]),
       phrase([0,-5,0,0,-5,0],[1,1,2,1,1,2],[0,0,0,0])
     ]
   },
   ode:{
     name:()=>tr('Ode to Joy · Beethoven','Himno a la alegría · Beethoven'),
     detail:()=>tr('The familiar opening of the Ninth Symphony theme, using five neighboring notes.','El inicio conocido del tema de la Novena Sinfonía, con cinco notas cercanas.'),
     source:'https://www.hymnary.org/tune/hymn_to_joy_beethoven',
     phrases:[
       phrase([4,4,5,7,7,5,4,2],[1,1,1,1,1,1,1,1],[0,0,0,7]),
       phrase([0,0,2,4,4,2,2],[1,1,1,1,1.5,.5,2],[0,0,0,7]),
       phrase([4,4,5,7,7,5,4,2],[1,1,1,1,1,1,1,1],[0,0,0,7]),
       phrase([0,0,2,4,2,0,0],[1,1,1,1,1.5,.5,2],[0,0,7,0])
     ]
   },
   mary:{
     name:()=>tr('Mary had a little lamb','Mary tenía un corderito'),
     detail:()=>tr('Traditional three-note nursery melody with a familiar cadence.','Melodía infantil tradicional con cadencia conocida.'),
     source:'https://www.hymnary.org/tune/mary_had_a_little_lamb',
     phrases:[
       phrase([4,2,0,2,4,4,4],quarters,[0,0,0,0]),
       phrase([2,2,2,4,7,7],[1,1,2,1,1,2],[7,7,0,0]),
       phrase([4,2,0,2,4,4,4,4],[1,1,1,1,1,1,1,1],[0,0,0,0]),
       phrase([2,2,4,2,0],[1,1,1,1,4],[7,7,0,0])
     ]
   }
 };
 function syllables(word,language){
   const clean=word.toLowerCase().replace(/[^\p{L}]/gu,'');
   if(language==='es'){
     const vowels=clean.replace(/qu([eiéí])/g,'q$1').replace(/gu([eiéí])/g,'g$1');
     return Math.max(1,(vowels.match(/[aeoáéó](?:[iuü](?![aeoáéó]))?|[iuü](?:[aeoáéó]|[iuü])?|[íú]/g)||[]).length);
   }
   const plain=clean.normalize('NFD').replace(/[\u0300-\u036f]/g,'');
   let count=(plain.match(/[aeiouy]+/g)||[]).length;
   if(plain.length>3&&/[^aeiou]e$/.test(plain)&&!/[^aeiou]le$/.test(plain))count--;
   if(plain.length>4&&/[^td]ed$/.test(plain))count--;
   return Math.max(1,count);
 }
 function fitPhrase(phrase,count){
   const notes=phrase.notes.map(n=>({...n}));
   // A long lyric gains more beats rather than forcing children to rush.
   const stretch=Math.max(1,Math.ceil(count/16));
   while(notes.length<count){
     const i=notes.reduce((best,n,j)=>n.beats>notes[best].beats?j:best,0);
     const note=notes[i];notes.splice(i,1,{pitch:note.pitch,beats:note.beats/2},{pitch:note.pitch,beats:note.beats/2});
   }
   // When a lyric has fewer syllables, a syllable spans multiple notes.
   // Keeping those notes is essential to recognizing familiar melodies.
   const groups=Array.from({length:count},(_,i)=>{
     const start=Math.floor(i*notes.length/count),end=Math.floor((i+1)*notes.length/count);
     return notes.slice(start,end).map(n=>({...n,beats:n.beats*stretch}));
   });
   return {groups,stretch};
 }
 // Small, close piano voicings with economical movement between chords.
 function pianoVoicing(chord,minor,previous){
   const root=48+((chord%12)+12)%12,third=minor?3:4,triad=[root,root+third,root+7];
   const options=[];
   for(let inversion=0;inversion<3;inversion++){
     const rotated=triad.slice(inversion).concat(triad.slice(0,inversion).map(n=>n+12));
     for(const shift of [-12,0,12]){
       const notes=rotated.map(n=>n+shift);
       if(notes[0]>=48&&notes[2]<=68)options.push(notes);
     }
   }
   const cost=notes=>notes.reduce((sum,n,i)=>sum+Math.abs(n-previous[i]),0);
   return options.sort((a,b)=>cost(a)-cost(b))[0]||triad;
 }
 function bassPitch(chord){
   let note=chord-24;
   while(note<34)note+=12;
   while(note>46)note-=12;
   return note;
 }
 function accompaniment(put,phrase,start,stretch,root,style,previous){
   const pianoOnly=style==='calm',rhythmic=style==='chant';
   let voiced=previous;
   for(const [k,offset] of phrase.chords.entries()){
     const at=start+k*2*stretch,chord=root+offset,low=bassPitch(chord);
     voiced=pianoVoicing(chord,offset===9,voiced);
     const strong=k%2===0,weight=strong?5:0;
     const block=2*stretch;
     if(pianoOnly){
       // Left-hand root and a relaxed rolled right-hand chord, with natural decay.
       const left=low+12<voiced[0]?low+12:low;
       put(at,block-.14,left,'chord',44+weight);
       voiced.forEach((note,j)=>put(at+.035+j*.028,block-.16-j*.028,note,'chord',39+weight+j*2));
       if(!strong)put(at+1.15*stretch,.55*stretch,voiced[1],'chord',35);
     }else{
       // Sparse bass notes, two-beat harmonic comping and a lighter answering chord.
       put(at+.014,(rhythmic&&strong?.80*stretch:block*.83),low,'bass',62+weight);
       voiced.forEach((note,j)=>put(at+.045+j*.022,(rhythmic?.60:1.05)*stretch,note,'chord',43+weight+j*2));
       const answer=at+(rhythmic?1:1.25)*stretch;
       voiced.slice(rhythmic?0:1).forEach((note,j)=>put(answer+j*.018,(rhythmic?.62:.55)*stretch,note,'chord',37+j*2));
       if(rhythmic&&strong)put(at+stretch,.65*stretch,bassPitch(chord+7),'bass',48);
     }
   }
   return voiced;
 }
 function score(song,tempo,style,key,tune='frere',mix='full'){
   const root=Number(key),events=[],beat=60/tempo,lines=[];
   const phrases=(tunes[tune]||tunes.frere).phrases,language=song.language||document.documentElement.lang;
   let cursor=4,voicing=[53,57,60]; // A quiet count-in and one shared performance for playback and exports.
   const put=(at,dur,note,role,velocity)=>events.push({at,dur,note,role,velocity});
   if(mix!=='melody')for(let i=0;i<4;i++)put(i,.13,37,'drum',i===0?68:52);
   else for(let i=0;i<4;i++)put(i,.14,root,'melody',38);
   for(const verse of song.verses){
     const lyrics=verse.lines.filter(text=>text.trim());
     for(const [i,text] of lyrics.entries()){
       if(lines.length>=32)break;
       const words=text.trim().split(/\s+/).map(word=>({text:word,count:syllables(word,language)}));
       const count=words.reduce((total,w)=>total+w.count,0);
       const p=i===lyrics.length-1?phrases.at(-1):phrases[i%phrases.length];
       const {groups,stretch}=fitPhrase(p,count);
       const start=cursor,duration=8*stretch;
       let j=0;
       for(const word of words){
         word.at=cursor;
         for(let n=0;n<word.count;n++){
           for(const note of groups[j++]){
             if(mix!=='backing')put(cursor,note.beats*.90,root+note.pitch,'melody',style==='calm'?73:80);
             cursor+=note.beats;
           }
         }
         word.end=cursor;
       }
       lines.push({text,section:verse.heading,at:start,end:start+duration,words});
       if(mix==='melody')continue;
       voicing=accompaniment(put,p,start,stretch,root,style,voicing);
     }
   }
   return {events,lines,tempo,beat,duration:cursor*beat+.7};
 }
 function tuneScore(tempo,key,tune){
   const events=[],beat=60/tempo;
   let at=0;
   for(const p of (tunes[tune]||tunes.frere).phrases){
     for(const note of p.notes){
       events.push({at,dur:note.beats*.92,note:Number(key)+note.pitch,role:'melody',velocity:88});
       at+=note.beats;
     }
   }
   return {events,lines:[],beat,tempo,duration:at*beat+.4};
 }
 function nearest(roots,note){
   return roots.reduce((best,n)=>Math.abs(n-note)<Math.abs(best-note)?n:best,roots[0]);
 }
 function recordingPlan(s){
   const takes=new Map();
   return s.events.map(event=>{
     if(event.role==='drum')return {...event,file:'rim.mp3',rate:1};
     if(event.role==='bass'){
       const root=nearest(bassRoots,event.note),take=takes.get(root)||0;
       takes.set(root,take+1);
       return {...event,file:'bass-'+root+'-'+(take%2)+'.mp3',rate:2**((event.note-root)/12)};
     }
     const root=nearest(pianoRoots,event.note),touch=event.velocity<58?'soft':'medium';
     return {...event,file:'piano-'+root+'-'+touch+'.mp3',rate:2**((event.note-root)/12)};
   });
 }
 function loadBuffer(context,file){
   const key=context.sampleRate+':'+file;
   if(sampleBuffers.has(key))return Promise.resolve(sampleBuffers.get(key));
   if(!sampleBytes.has(file)){
     const bytes=fetch(new URL(file,sampleRoot)).then(response=>{
       if(!response.ok)throw Error('Instrument recording unavailable');
       return response.arrayBuffer();
     }).catch(error=>{sampleBytes.delete(file);throw error;});
     sampleBytes.set(file,bytes);
   }
   // Cache only decoded buffers. Stopping a loading player closes its
   // context, and must not poison an independent play or WAV render.
   return sampleBytes.get(file).then(bytes=>context.decodeAudioData(bytes.slice(0))).then(buffer=>{
     sampleBuffers.set(key,buffer);return buffer;
   });
 }
 async function prepare(context,s){
   const events=recordingPlan(s);
   const files=[...new Set(events.map(e=>e.file))];
   const buffers=await Promise.all(files.map(file=>loadBuffer(context,file)));
   return {events,bank:new Map(files.map((file,i)=>[file,buffers[i]]))};
 }
 // A modest room and gentle peak compression leave the recorded piano's dynamics intact.
 function studioMix(context){
   const master=context.createGain(),compressor=context.createDynamicsCompressor();
   master.gain.value=.86;
   compressor.threshold.value=-11;compressor.knee.value=12;compressor.ratio.value=2.5;
   compressor.attack.value=.012;compressor.release.value=.22;
   master.connect(compressor);compressor.connect(context.destination);
   const verb=context.createConvolver(),wet=context.createGain();
   const length=Math.ceil(context.sampleRate*.55),ir=context.createBuffer(2,length,context.sampleRate);
   let seed=1571;
   for(let channel=0;channel<2;channel++){
     const data=ir.getChannelData(channel),delay=Math.round(context.sampleRate*(.016+channel*.005));
     for(let i=delay;i<length;i++){
       seed=seed*16807%2147483647;
       data[i]=(seed/1073741824-1)*Math.exp(-(i-delay)/(context.sampleRate*.10));
     }
   }
   verb.buffer=ir;wet.gain.value=.10;
   master.connect(verb);verb.connect(wet);wet.connect(compressor);
   return master;
 }
 function schedule(context,master,s,when,prepared){
   for(const e of prepared.events){
     const source=context.createBufferSource(),gain=context.createGain(),start=when+e.at*s.beat;
     source.buffer=prepared.bank.get(e.file);source.playbackRate.value=e.rate;
     const natural=source.buffer.duration/e.rate;
     const hold=Math.min(e.dur*s.beat,Math.max(.008,natural-.012));
     const release=e.role==='bass'?.15:e.role==='drum'?.045:.25;
     const end=Math.min(natural,hold+release);
     const level={melody:.64,chord:.34,bass:1.65,drum:.43}[e.role]*e.velocity/75;
     const attack=Math.min(.004,hold/2);
     gain.gain.setValueAtTime(0,start);gain.gain.linearRampToValueAtTime(level,start+attack);
     gain.gain.setValueAtTime(level,start+hold);
     gain.gain.linearRampToValueAtTime(0,start+end);
     source.connect(gain);gain.connect(master);
     source.onended=()=>{source.disconnect();gain.disconnect();};
     source.start(start);source.stop(start+end+.002);
   }
 }
 function stop(){
   if(!playing)return;
   cancelAnimationFrame(playing.frame);playing.context.close().catch(()=>{});
   playing.rows.forEach(n=>{n.classList.remove('active-lyric');n.querySelectorAll('.active-word').forEach(w=>w.classList.remove('active-word'));});playing.buttons.forEach(b=>b.disabled=false);playing.stop.disabled=true;playing.status.textContent='';
   playing=null;
 }
 function saveFile(bytes,type,name){
   const url=URL.createObjectURL(new Blob([bytes],{type})),a=document.createElement('a');
   a.href=url;a.download=name;document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),20000);
 }
 function midi(s){
   const out=[],u16=n=>[(n>>8)&255,n&255],u32=n=>[(n>>>24)&255,(n>>>16)&255,(n>>>8)&255,n&255];
   const vlq=n=>{const a=[n&127];while(n>>=7)a.unshift((n&127)|128);return a;};
   const track=[],events=[],tempo=Math.round(60000000/s.tempo);
   events.push({time:0,order:0,bytes:[255,81,3,(tempo>>16)&255,(tempo>>8)&255,tempo&255]});
   events.push({time:0,order:0,bytes:[0xc0,0]},{time:0,order:0,bytes:[0xc1,0]},{time:0,order:0,bytes:[0xc2,32]});
   for(const e of s.events){
     const channel={melody:0,chord:1,bass:2,drum:9}[e.role];
     events.push({time:Math.round(e.at*480),order:2,bytes:[0x90|channel,e.note,e.velocity]});
     events.push({time:Math.round((e.at+e.dur)*480),order:1,bytes:[0x80|channel,e.note,0]});
   }
   events.sort((a,b)=>a.time-b.time||a.order-b.order);
   let previous=0;
   for(const e of events){track.push(...vlq(e.time-previous),...e.bytes);previous=e.time;}
   track.push(0,255,47,0);
   out.push(77,84,104,100,...u32(6),...u16(0),...u16(1),...u16(480),77,84,114,107,...u32(track.length),...track);
   return new Uint8Array(out);
 }
 async function wav(s){
   if(!Offline)throw Error('audio');
   const rate=32000,channels=2,context=new Offline(channels,Math.ceil(s.duration*rate),rate);
   const prepared=await prepare(context,s),master=studioMix(context);
   schedule(context,master,s,0,prepared);
   const buffer=await context.startRendering(),samples=Array.from({length:channels},(_,i)=>buffer.getChannelData(i));
   const size=buffer.length*channels*2,bytes=new ArrayBuffer(44+size),v=new DataView(bytes);
   const str=(pos,t)=>[...t].forEach((c,i)=>v.setUint8(pos+i,c.charCodeAt(0)));
   str(0,'RIFF');v.setUint32(4,36+size,true);str(8,'WAVE');str(12,'fmt ');v.setUint32(16,16,true);v.setUint16(20,1,true);v.setUint16(22,channels,true);
   v.setUint32(24,rate,true);v.setUint32(28,rate*channels*2,true);v.setUint16(32,channels*2,true);v.setUint16(34,16,true);str(36,'data');v.setUint32(40,size,true);
   for(let i=0;i<buffer.length;i++)for(let channel=0;channel<channels;channel++){
     v.setInt16(44+(i*channels+channel)*2,Math.round(Math.max(-1,Math.min(1,samples[channel][i]))*32767),true);
   }
   return bytes;
 }
 function mount(container,getSong,onArrangement=null){
   container.replaceChildren();container.classList.add('song-player');
   const song=getSong(),head=add(container,'h3',song.title||tr('Sing along','Canta con nosotros'));
   add(container,'p',tr('Follow the guide melody and highlighted words. The rhythm adapts to your lyrics.','Sigue la melodía guía y las palabras resaltadas. El ritmo se adapta a tu letra.'));
   const controls=add(container,'div',null,'music-controls');
   function select(label,values,initial){const l=add(controls,'label',label),s=add(l,'select');s.setAttribute('aria-label',label);for(const [value,text] of values)s.add(new Option(text,value));s.value=initial;return s;}
   const settings=song.music||{};
   const melody=select(tr('Melody','Melodía'),['frere','twinkle','ode','mary','classroom','chant','mellow'].map(id=>[id,tunes[id].name()]),settings.melody||'frere');
   const style=select(tr('Accompaniment','Acompañamiento'),[['calm',tr('Slow piano','Piano lento')],['bright',tr('Piano + upright bass','Piano y contrabajo')],['chant',tr('Rhythmic piano + bass','Piano y bajo rítmicos')]],settings.style||'calm');
   const key=select(tr('Key','Tonalidad'),[['60','C / Do'],['62','D / Re'],['65','F / Fa'],['67','G / Sol']],String(settings.key||65));
   const tempoLabel=add(controls,'label',tr('Tempo (BPM)','Tempo (PPM)')),tempo=add(tempoLabel,'input');Object.assign(tempo,{type:'number',min:60,max:140,step:1,value:settings.tempo||88});tempo.setAttribute('aria-label',tempoLabel.textContent);
   const mode=select(tr('Playback','Reproducción'),[['full',tr('Melody + accompaniment','Melodía y acompañamiento')],['melody',tr('Guide melody only','Solo melodía guía')],['backing',tr('Accompaniment only','Solo acompañamiento')]],settings.mix||'full');
   const description=add(container,'p','','music-tune-note');
   const updateDescription=()=>{
     const selected=tunes[melody.value]||tunes.frere;
     description.textContent=selected.detail();
     if(selected.source){const a=add(description,'a',' '+tr('Public-domain melody source','Fuente de melodía de dominio público'));a.href=selected.source;a.target='_blank';a.rel='noopener noreferrer';}
     const credits=add(description,'a',' · '+tr('Recorded instrument credits','Créditos de instrumentos grabados'));credits.href=new URL('CREDITS.txt',sampleRoot);credits.target='_blank';credits.rel='noopener noreferrer';
   };
   updateDescription();
   const actions=add(container,'div',null,'actions'),lyrics=add(container,'div',null,'music-lyrics'),status=add(container,'p','','music-status');status.setAttribute('role','status');
   const current=()=>score(getSong(),Math.min(140,Math.max(60,Number(tempo.value)||88)),style.value,key.value,melody.value,mode.value);
   let rows=[];
   function showLyrics(s){
     lyrics.replaceChildren();let heading;
     rows=s.lines.map(l=>{
       if(heading!==l.section){heading=l.section;add(lyrics,'strong',heading);}
       const row=add(lyrics,'p');l.words.forEach((word,i)=>{if(i)row.append(' ');add(row,'span',word.text,'music-word');});return row;
     });
   }
   showLyrics(current());
   const filename=()=>((getSong().title||'planea-tu-clase').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'').slice(0,80)||'planea-tu-clase');
   async function playScore(s,preview=false){
     stop();
     if(!preview)showLyrics(s);
     if(!Audio||(!preview&&!s.lines.length)){status.textContent=tr('Audio unavailable or lyrics empty.','Audio no disponible o letra vacía.');return;}
     const context=new Audio(),buttons=[play,listen];
     buttons.forEach(b=>b.disabled=true);stopButton.disabled=false;
     const state={context,rows,buttons,stop:stopButton,status,frame:0};playing=state;
     try{
       status.textContent=tr('Loading recorded instruments…','Cargando instrumentos grabados…');
       await context.resume();
       const prepared=await prepare(context,s);
       if(playing!==state)return;
       const master=studioMix(context);
       const when=context.currentTime+.08;schedule(context,master,s,when,prepared);
       const tick=()=>{
         if(playing!==state)return;
         if(!container.isConnected||context.currentTime-when>=s.duration){stop();return;}
         const elapsed=(context.currentTime-when)/s.beat;
         const message=preview?tr('Listen to the original tune.','Escucha la melodía original.'):elapsed<4?tr('Get ready…','Prepárate…'):'';
         if(status.textContent!==message)status.textContent=message;
         if(!preview)rows.forEach((row,i)=>{
           const line=s.lines[i],active=elapsed>=line.at&&elapsed<line.end;
           row.classList.toggle('active-lyric',active);
           row.querySelectorAll('.music-word').forEach((word,j)=>word.classList.toggle('active-word',active&&elapsed>=line.words[j].at&&elapsed<line.words[j].end));
         });
         state.frame=requestAnimationFrame(tick);
       };tick();
     }catch{
       if(playing===state){stop();status.textContent=tr('Could not load or play the instrument recordings. Try again.','No se pudieron cargar o reproducir los instrumentos. Inténtalo de nuevo.');}
       else context.close().catch(()=>{});
     }
   }
   const play=button(actions,tr('▶ Play song','▶ Reproducir canción'),()=>playScore(current()));
   const listen=button(actions,tr('Listen to tune','Escuchar melodía'),()=>playScore(tuneScore(Math.min(140,Math.max(60,Number(tempo.value)||88)),key.value,melody.value),true));
   const stopButton=button(actions,tr('Stop','Detener'),stop);stopButton.disabled=true;
   button(actions,tr('Download MIDI','Descargar MIDI'),()=>{const s=current();if(s.lines.length)saveFile(midi(s),'audio/midi',filename()+'.mid');else status.textContent=tr('Add lyrics first.','Agrega letra primero.');});
   const wavButton=button(actions,tr('Download WAV','Descargar WAV'),async()=>{const s=current();if(!s.lines.length)return;wavButton.disabled=true;status.textContent=tr('Rendering audio…','Generando audio…');
     try{saveFile(await wav(s),'audio/wav',filename()+'.wav');status.textContent='';}catch{status.textContent=tr('Could not render WAV in this browser.','No se pudo generar WAV en este navegador.');}finally{wavButton.disabled=false;}
   });
   for(const input of [tempo,key,style,melody,mode])input.onchange=()=>{
     stop();
     if(input===style)tempo.value=style.value==='calm'?88:style.value==='chant'?100:92;
     tempo.value=Math.round(Math.min(140,Math.max(60,Number(tempo.value)||88)));
     updateDescription();showLyrics(current());
     if(onArrangement)onArrangement({melody:melody.value,style:style.value,key:Number(key.value),tempo:Number(tempo.value),mix:mode.value});
   };
 }
 window.LFMusic={mount,stop};
 document.addEventListener('DOMContentLoaded',()=>document.querySelectorAll('[data-song]').forEach(container=>{const song=JSON.parse(container.dataset.song);mount(container,()=>song);}));
 window.addEventListener('pagehide',stop);
})();
