'use strict';
(()=>{
 const $=id=>document.getElementById(id),tr=(en,es)=>document.documentElement.lang==='es'?es:en;
 if(!$('class-timer'))return;
 const element=(parent,tag,text)=>{const node=document.createElement(tag);node.textContent=text;parent.append(node);return node;};
 const bounded=(value,min,max)=>Math.min(max,Math.max(min,Math.floor(Number(value)||0)));
 const minutes=$('timer-minutes'),seconds=$('timer-seconds'),display=$('timer-display'),progress=$('timer-progress'),start=$('timer-start'),pause=$('timer-pause'),status=$('timer-status');
 let remaining=300000,total=300000,deadline=null,interval=null,audio;
 function draw(){const n=Math.ceil(remaining/1000),m=Math.floor(n/60);display.textContent=String(m).padStart(2,'0')+':'+String(n%60).padStart(2,'0');progress.max=Math.max(1,total);progress.value=remaining;}
 function clear(){clearInterval(interval);interval=null;deadline=null;start.disabled=false;pause.disabled=true;}
 const presets=$('timer-presets').querySelectorAll('button');
 function reset(){
   clear();
   minutes.value=bounded(minutes.value,0,180);
   seconds.value=bounded(seconds.value,0,59);
   remaining=total=(Number(minutes.value)*60+Number(seconds.value))*1000;
   for(const preset of presets) preset.setAttribute('aria-pressed',String(total===Number(preset.dataset.minutes)*60000));
   status.textContent='';
   draw();
 }
 function chime(){if(!$('timer-sound').checked||!audio||audio.state!=='running')return;for(const [i,f] of [523.25,659.25,783.99].entries()){
   const osc=audio.createOscillator(),gain=audio.createGain(),now=audio.currentTime+i*.17;osc.frequency.value=f;gain.gain.setValueAtTime(0,now);gain.gain.linearRampToValueAtTime(.15,now+.03);gain.gain.exponentialRampToValueAtTime(.001,now+.25);osc.connect(gain);gain.connect(audio.destination);osc.start(now);osc.stop(now+.26);
 }}
 function tick(){if(deadline===null)return;remaining=Math.max(0,deadline-performance.now());draw();if(remaining===0){clear();status.textContent=tr('Time is up!','¡Se acabó el tiempo!');chime();}}
 start.onclick=()=>{
   if(remaining<=0)reset();
   if(!remaining){status.textContent=tr('Set a time first.','Configura un tiempo primero.');return;}
   if($('timer-sound').checked)try{const Audio=window.AudioContext||window.webkitAudioContext;if(Audio){audio??=new Audio();audio.resume().catch(()=>{});}}catch{}
   deadline=performance.now()+remaining;start.disabled=true;pause.disabled=false;status.textContent='';interval=setInterval(tick,150);tick();
 };
 pause.onclick=()=>{tick();clear();if(remaining)status.textContent=tr('Paused','Pausado');};
 $('timer-reset').onclick=reset;minutes.onchange=reset;seconds.onchange=reset;
 presets.forEach(b=>b.onclick=()=>{minutes.value=b.dataset.minutes;seconds.value=0;reset();});
 $('timer-fullscreen').onclick=async()=>{try{if(document.fullscreenElement)await document.exitFullscreen();else await $('class-timer').requestFullscreen();}catch{status.textContent=tr('Full screen is unavailable.','Pantalla completa no disponible.');}};
 const names=$('class-names'),picked=$('picked-name'),history=$('picked-history'),pickerStatus=$('picker-status'),groupResults=$('group-results'),groupStatus=$('group-status');
 let roster=[],pool=[],picks=[],groups=[];
 // Uniform random integer using rejection sampling, no repeated picks until reset.
 function randomIndex(n){const max=0x100000000-Math.floor(0x100000000%n),a=new Uint32Array(1);do{crypto.getRandomValues(a);}while(a[0]>=max);return a[0]%n;}
 function shuffle(list){const copy=[...list];for(let i=copy.length-1;i>0;i--){const j=randomIndex(i+1);[copy[i],copy[j]]=[copy[j],copy[i]];}return copy;}
 function refreshPicker(){pool=[...roster];picks=[];picked.textContent='—';history.replaceChildren();pickerStatus.textContent=pool.length+' '+tr('remaining','restantes');$('pick-name').disabled=!pool.length;}
 function updateRoster(){
   roster=[...new Set(names.value.split(/\r?\n/).map(s=>s.trim()).filter(Boolean))].slice(0,200);
   $('class-count').textContent=roster.length+' '+tr('unique names (maximum 200)','nombres únicos (máximo 200)');
   refreshPicker();groups=[];groupResults.replaceChildren();groupStatus.textContent='';$('copy-groups').disabled=true;
 }
 names.oninput=updateRoster;
 $('reset-picker').onclick=refreshPicker;
 $('pick-name').onclick=()=>{if(!pool.length)return;const name=pool.splice(randomIndex(pool.length),1)[0];picks.push(name);picked.textContent=name;element(history,'li',name);pickerStatus.textContent=pool.length?pool.length+' '+tr('remaining','restantes'):tr('Everyone has been picked. Reset to start again.','Todos fueron seleccionados. Reinicia para comenzar de nuevo.');$('pick-name').disabled=!pool.length;};
 $('make-groups').onclick=()=>{
   if(!roster.length){groupStatus.textContent=tr('Enter class names first.','Escribe los nombres primero.');return;}
   const number=bounded($('group-number').value,1,200);$('group-number').value=number;
   const count=$('group-mode').value==='size'?Math.ceil(roster.length/number):Math.min(roster.length,number);
   groups=Array.from({length:count},()=>[]);shuffle(roster).forEach((name,i)=>groups[i%count].push(name));
   groupResults.replaceChildren();groups.forEach((group,i)=>{const card=element(groupResults,'section','');card.className='class-group';element(card,'h3',tr('Group ','Equipo ')+(i+1));const list=element(card,'ul','');group.forEach(name=>element(list,'li',name));});
   groupStatus.textContent=count+' '+tr('groups','equipos')+' · '+roster.length+' '+tr('students','estudiantes');$('copy-groups').disabled=false;
 };
 $('copy-groups').onclick=async()=>{const text=groups.map((group,i)=>tr('Group ','Equipo ')+(i+1)+'\n'+group.join('\n')).join('\n\n');try{await navigator.clipboard.writeText(text);groupStatus.textContent=tr('Groups copied.','Equipos copiados.');}catch{groupStatus.textContent=tr('Select the groups to copy them manually.','Selecciona los equipos para copiarlos manualmente.');}};
 updateRoster();reset();
})();
