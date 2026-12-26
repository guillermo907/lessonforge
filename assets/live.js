(()=>{
'use strict';
const d=document, body=d.body, {root,code}=body.dataset, teacher=body.dataset.teacher==='1',
 setup=JSON.parse(body.dataset.setup), stage=d.querySelector('#stage'), alert=d.querySelector('#live-error'),
 tr=(en,es)=>d.documentElement.lang==='es'?es:en;
let room=Number(body.dataset.room),seat,revision=null,timer,busy=false,epoch=0;
const names={
 sort:tr('Sort into groups','Clasificar en grupos'),
 choice:tr('Multiple choice','Opción múltiple'),multi:tr('Select all that apply','Selecciona todas las respuestas correctas'),
 tf:tr('True or false with a reason','Verdadero o falso con justificación'),blank:tr('Fill the blank','Completa el espacio'),
 match:tr('Matching','Relaciona las columnas'),order:tr('Put in order','Ordena los elementos'),
 poll:tr('Poll','Encuesta'),cloud:tr('Word cloud','Nube de palabras'),short:tr('Short answer','Respuesta breve')
};
const errors={
 invalid:tr('Check all fields. Use distinct options and valid answer numbers. Avoid contact details.','Revisa los campos. Usa opciones distintas y números válidos. Evita datos de contacto.'),
 reload:tr('Reload the page to continue.','Recarga la página para continuar.'),
 limit:tr('Too many attempts. Wait one minute.','Demasiados intentos. Espera un minuto.'),
 code:tr('Check the code or ask if the class has ended.','Revisa el código o pregunta si la clase terminó.'),
 full:tr('This class is full.','La clase está llena.'),changed:tr('The class has moved on.','La clase ya avanzó.'),
 closed:tr('Class unavailable.','Clase no disponible.')
};
function node(parent,tag,text,cls){
 const el=d.createElement(tag);
 if(text!=null) el.textContent=text;
 if(cls) el.className=cls;
 parent.append(el); return el;
}
function btn(parent,text,click,cls='soft'){
 const el=node(parent,'button',text,cls);
 el.type=click?'button':'submit'; if(click) el.onclick=click;
 return el;
}
function field(parent,label,tag='input',attrs={}){
 const wrap=node(parent,'label',label);
 return Object.assign(node(wrap,tag),{required:true},attrs);
}
function option(select,text,value){select.add(new Option(text,value))}
function error(e){alert.textContent=errors[e.message]||tr('Connection interrupted. Please try again.','Se perdió la conexión. Inténtalo de nuevo.')}
async function api(action,extra={}){
 const response=await fetch(root+'live-api',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':d.querySelector('[name=csrf]').content},
 body:JSON.stringify({action,room,teacher,revision,...extra})});
 const data=await response.json();
 if(data.error) throw Error(data.error);
 return data;
}
function prepare(){
 node(stage,'h1',setup.title);
 node(stage,'p',tr('Choose what to present. Add up to 20 questions at the end.','Elige qué presentar. Agrega hasta 20 preguntas al final.'));
 const layout=node(stage,'div',null,'live-grid'), list=node(layout,'section',null,'panel');
 const toggle=btn(list,tr('Clear selection','Quitar selección'),()=>{
  const all=checks.every(c=>c.checked);checks.forEach(c=>c.checked=!all);sync();
 });
 function sync(){toggle.textContent=checks.every(c=>c.checked)?tr('Clear selection','Quitar selección'):tr('Select all','Seleccionar todo')}
 const checks=setup.cards.map(([kind,prompt])=>{
  const row=node(list,'label',null,'pick'),box=Object.assign(node(row,'input'),{type:'checkbox',checked:true,onchange:sync});
  const title=node(row,'span');node(title,'small',names[kind]||tr('Slide','Diapositiva'));node(title,'span',prompt);return box;
 });
 const side=node(layout,'aside'), custom=[], added=node(side,'div'), form=node(side,'form',null,'panel');
 node(form,'h2',tr('New question','Nueva pregunta'));
 const kind=field(form,tr('Format','Formato'),'select');
 Object.entries(names).forEach(([value,label])=>option(kind,label,value));
 const prompt=field(form,tr('Question','Pregunta'),'textarea',{maxLength:1000});
 const extra=node(form,'div');
 let items,key;
 kind.onchange=()=>{
  extra.replaceChildren(); items=key=null;
  const k=kind.value;
  if(['match','order','choice','multi','poll'].includes(k)){
   items=field(extra,k==='match'?tr('One pair per line (term = definition)','Un par por línea (término = definición)'):
    k==='order'?tr('One step per line, in the correct order','Un paso por línea, en el orden correcto'):
    tr('2–10 options, one per line','De 2 a 10 opciones, una por línea'),'textarea',{rows:5,maxLength:4000});
  }
  if(['choice','multi','blank','short'].includes(k)){
   key=field(extra,({choice:tr('Correct option number','Número de la opción correcta'),multi:tr('Correct numbers, e.g. 1,3','Números correctos, por ejemplo 1,3'),
    blank:tr('Exact answer','Respuesta exacta'),short:tr('Model answer (optional)','Respuesta modelo (opcional)')})[k],'input',{required:k!=='short',maxLength:500});
  }
  if(k==='tf'){
   key=field(extra,tr('Correct answer','Respuesta correcta'),'select');
   option(key,tr('True','Verdadero'),'0');option(key,tr('False','Falso'),'1');
  }
 };
 kind.onchange();
 btn(form,tr('Add question','Agregar pregunta'));
 function renderAdded(){
  added.replaceChildren();
  custom.forEach((q,i)=>{
   const row=node(added,'div',null,'panel');node(row,'small',names[q.kind]);node(row,'p',q.prompt);
   btn(row,tr('Remove','Quitar'),()=>{custom.splice(i,1);renderAdded()});
  });
 }
 form.onsubmit=e=>{
  e.preventDefault();
  const q={kind:kind.value,prompt:prompt.value.trim(),items:items?.value.trim()||'',key:key?.value.trim()||''};
  const lines=q.items.split(/\r?\n/).map(s=>s.trim()),ids=q.key.split(',').map(s=>s.trim());
  if(custom.length>=20||!q.prompt||(items&&(lines.length<2||lines.length>10||lines.some(s=>!s||s.length>500)||new Set(lines).size!==lines.length))||
    (q.kind==='match'&&[0,1].some(i=>{const col=lines.map(s=>s.split('=')[i]?.trim());return col.some(v=>!v)||new Set(col).size!==col.length}))||
    (['multi','choice'].includes(q.kind)&&(ids.some(n=>!/^\d+$/.test(n)||+n<1||+n>lines.length)|| (q.kind==='multi'?new Set(ids.map(Number)).size<2:ids.length!==1)))){
    error(Error('invalid'));return;
  }
  custom.push(q);renderAdded();prompt.value='';kind.onchange();alert.textContent='';
 };
 const bar=node(stage,'div',null,'live-row dock');
 node(bar,'span',tr('2 hours · 100 seats · No AI credits','2 horas · 100 lugares · Sin gastar créditos de IA'));
 const start=btn(bar,tr('Open classroom','Abrir aula'),async()=>{
  if(prompt.value.trim()&&!confirm(tr('Start without adding this draft?','¿Iniciar sin agregar este borrador?')))return;
  start.disabled=true;
  try{
   const data=await api('start',{resource:setup.resource,version:setup.version,selected:checks.flatMap((c,i)=>c.checked?[i]:[]),custom});
   location.assign('?room='+data.room);
  }catch(e){error(e);start.disabled=false}
 },'primary');
}
function join(){
 const form=node(stage,'form',null,'panel join-card');
 node(form,'h1',tr('Join your class','Entra a tu clase'));
 node(form,'p',tr('No name or account needed.','No necesitas nombre ni cuenta.'));
 const input=field(form,tr('Class code (7 digits)','Código de clase (7 dígitos)'),'input',{inputMode:'numeric',pattern:'[0-9]{7}',maxLength:7,value:code,autocomplete:'off'});
 const send=btn(form,tr('Join','Entrar'),null,'primary');
 form.onsubmit=async e=>{
  e.preventDefault();send.disabled=true;
  try{
   const data=await api('join',{code:input.value});room=data.room;seat=data.seat;
   history.replaceState(null,'','?code='+input.value);
   body.querySelector('.livebar a').href='?code='+input.value+'&lang='+tr('es','en');
   alert.textContent='';stage.replaceChildren();poll();
  }catch(e){error(e);send.disabled=false}
 };
}
function qr(parent,code){
 try{
  const matrix=new window.liveQR(-1,1);matrix.addData(root+'join?code='+code);matrix.make();
  const n=matrix.getModuleCount(),canvas=node(parent,'canvas'),ctx=canvas.getContext('2d');
  canvas.width=canvas.height=(n+8)*8;ctx.fillStyle='#fff';ctx.fillRect(0,0,canvas.width,canvas.height);
  ctx.fillStyle='#101d25';
  for(let i=0;i<n;i++)for(let j=0;j<n;j++)if(matrix.isDark(i,j))ctx.fillRect((j+4)*8,(i+4)*8,8,8);
 }catch{ /* The printed URL and class code remain available. */ }
}
function response(card){
 const form=node(stage,'form',null,'panel live-form'),k=card.kind, controls=[];
 let text,reason;
 if(['short','cloud','blank'].includes(k)){
  text=field(form,k==='cloud'?tr('One word','Una palabra'):tr('Your answer','Tu respuesta'),k==='short'?'textarea':'input',{maxLength:k==='cloud'?32:500});
  if(k==='cloud')text.pattern='\\S+';
 }else if(['match','order','sort'].includes(k)){
  (k==='sort'?card.left:card.options).forEach((_,i)=>{
   const select=field(form,card.left[i]||tr('Step ','Paso ')+(i+1),'select');
   option(select,tr('Choose…','Elige…'),'');card.options.forEach((v,j)=>option(select,v,j));controls.push(select);
  });
  if(k!=='sort')node(form,'p',tr('Use each option once.','Usa cada opción una vez.'));
 }else{
  const choices=k==='tf'?[tr('True','Verdadero'),tr('False','Falso')]:card.options;
  choices.forEach((v,i)=>{
   const row=node(form,'label',null,'pick');
   controls.push(Object.assign(node(row,'input'),{type:k==='multi'?'checkbox':'radio',name:'answer',value:i,required:k!=='multi'}));
   node(row,'span',v);
  });
  if(k==='tf')reason=field(form,tr('Explain why','Explica por qué'),'textarea',{maxLength:500});
 }
 if(text||reason)node(form,'small',tr('No names or personal details.','No incluyas nombres ni datos personales.'));
 btn(form,tr('Submit answer','Enviar respuesta'),null,'primary');
 form.onsubmit=e=>{
  e.preventDefault();
  const values=controls.filter(el=>el.checked||el.tagName==='SELECT').map(el=>Number(el.value));
  act('answer',{value:text?text.value:k==='tf'?String(values[0]):values,reason:reason?.value});
 };
}
function leaders(parent,rows){
 if(!rows?.some(row=>Number(row[1])))return;
 const block=node(parent,'section',null,'panel scores');
 node(block,'h2',tr('Leaderboard','Clasificación'));
 rows.forEach(([id,points])=>node(block,'span','#'+id+' · '+points+' pts'));
}
function report(s){
 window.LFMusic?.stop();stage.replaceChildren();revision=null;
 node(stage,'h1',s.title);
 if(!teacher){node(stage,'p',tr('Class finished. Thanks for joining!','La clase terminó. ¡Gracias por participar!'));return}
 const r=s.report;
 const row=node(stage,'div',null,'live-row');
 node(row,'strong',r.participants+tr(' participants',' participantes'));
 btn(row,tr('Print report','Imprimir informe'),()=>window.print());
 node(row,'a',tr('All reports','Todos los informes')).href=root+'teach';
 leaders(stage,r.leaders);
 r.items.forEach((item,i)=>{
  const card=node(stage,'section',null,'panel');
  node(card,'h2',(i+1)+'. '+item.prompt);
  node(card,'strong',item.count+tr(' responses · ',' respuestas · ')+(item.graded?
    Math.round(item.right*100/item.graded)+'% '+tr('correct','de aciertos')+' ('+item.right+'/'+item.graded+')':tr('Unscored','Sin calificación')));
  if(Object.keys(item.wrong).length){
   node(card,'h3',tr('Most common mistakes','Errores más frecuentes'));
   Object.entries(item.wrong).sort((a,b)=>b[1]-a[1]).forEach(([label,n])=>node(card,'p',n+' × '+label));
  }
 });
}
function results(parent,s){
 const k=s.card.kind;
 const cloud=k==='cloud',container=node(parent,'div',null,cloud?'cloud':'tally');
 Object.entries(s.counts||{}).sort((a,b)=>b[1]-a[1]).forEach(([label,n])=>{
  const entry=node(container,'span',label+' × '+n);
  if(cloud)entry.style.fontSize=(1+2*n/s.count)+'rem';
  else entry.style.setProperty('--share',100*n/s.count+'%');
 });
 s.texts?.forEach(t=>node(parent,'p',t));
}
function updateStats(s){
 const count=d.querySelector('#count');
 count.textContent=s.participants+tr(' joined',' participantes');
 if(!s.card||s.card.kind==='slide')return;
 count.textContent=s.count+'/'+s.participants+tr(' responses',' respuestas');
 const output=d.querySelector('#distribution');
 output.replaceChildren();results(output,s);
}
function draw(s){
 const q=s.card,question=q&&q.kind!=='slide';
 if(revision===s.revision){if(teacher)updateStats(s);return}
 revision=s.revision;
 window.LFMusic?.stop();
 stage.replaceChildren();
 const bar=node(stage,'div',null,'live-row status');
 node(bar,'strong',teacher?tr('Code ','Código ')+s.code:tr('Seat #','Lugar #')+seat);
 if(q)node(bar,'span',(s.pos+1)+' / '+s.total);
 if(teacher){
  node(bar,'strong').id='count';
  if(d.documentElement.requestFullscreen)btn(bar,tr('Full screen','Pantalla completa'),()=>d.fullscreenElement?d.exitFullscreen():d.documentElement.requestFullscreen());
 }
 const slide=node(stage,'section',null,'board'+(!q?' lobby':''));
 slide.dataset.resourceDesign=s.design||'grove';
 s.palette.forEach((hex,i)=>slide.style.setProperty('--c'+i,'#'+hex));
 if(!q){
  const intro=node(slide,'div');
  node(intro,'h1',s.title);
  if(teacher){
   node(intro,'p',root+'join');node(intro,'strong',s.code);qr(slide,s.code);
  }else node(intro,'p',tr('You’re in! Waiting for your teacher…','¡Ya entraste! Espera a que comience la clase…'));
 }else{
  node(slide,'small',names[q.kind]||s.title);
  node(slide,'h1',q.prompt);
  const wrap=node(slide,'div',null,q.svg?'diagram':'');
  if(q.song&&teacher&&window.LFMusic){
   window.LFMusic.mount(node(wrap,'div',null,'panel'),()=>q.song);
  }else if(!question||q.kind==='short'||teacher||s.shown||s.submitted){
   const list=node(wrap,'ul');
   if(q.kind==='tf')node(list,'li',tr('True or false? Explain your choice.','¿Verdadero o falso? Justifica tu respuesta.'));
   if(q.left.length)node(list,'li',q.left.join(' · '));
   q.options.forEach(v=>node(list,'li',v));
  }
  if(q.images){
   const images=node(wrap,'div',null,'live-question-images');
   q.images.forEach((key,i)=>{
    const fig=node(images,'figure');const img=node(fig,'img');
    img.src=root+'assets/lesson-art/'+key+'.jpg';img.alt=tr('Illustration ','Ilustración ')+(i+1);
    node(fig,'figcaption',String(i+1));
   });
  }
  // Only the PHP diagram renderer supplies SVG markup.
  if(q.svg)node(wrap,'div').innerHTML=q.svg;
  if(s.shown){
   const message=s.correct===undefined?tr('Responses closed','Se cerraron las respuestas'):s.correct?tr('Correct!','¡Correcto!'):tr('Review your answer','Revisa tu respuesta');
   node(slide,'strong',message+(s.solution?' · '+s.solution:''),'solution');
   if(!teacher&&q.kind==='poll')results(stage,s);
  }else if(question&&!teacher){
   if(s.submitted)node(stage,'p',tr('Answer received.','Respuesta recibida.'),'panel');
   else response(q);
  }
 }
 if(teacher){
  const actions=node(stage,'div',null,'live-row dock');
  if(question&&!s.shown)btn(actions,tr('Close & reveal','Cerrar y mostrar'),()=>act('reveal'),'primary');
  if(s.pos+1<s.total)btn(actions,!q?tr('Begin','Comenzar'):tr('Next','Siguiente'),()=>act('next'),question&&!s.shown?'soft':'primary');
  btn(actions,tr('End & save report','Terminar y guardar informe'),()=>{
   if(confirm(tr('End this class for everyone?','¿Terminar la clase para todos?')))act('end');
  });
  if(question){
   const detail=node(stage,'details',null,'panel');
   node(detail,'summary',tr('View live responses on this screen','Ver respuestas en vivo en esta pantalla'));
   node(detail,'div').id='distribution';
  }
  updateStats(s);
 }
 if(s.shown)leaders(stage,s.leaders);
 window.scrollTo(0,0);
}
async function poll(){
 const turn=++epoch;
 clearTimeout(timer);
 try{
  const s=await api('state');
  if(turn!==epoch)return;
  if(alert.dataset.network){alert.textContent='';delete alert.dataset.network}
  if(s.ended){report(s);return}
  if(!s.same)draw(s);
 }catch(e){
  if(turn!==epoch)return;
  error(e);if(['reload','closed'].includes(e.message))return;
  alert.dataset.network='1';
 }
 timer=setTimeout(poll,d.hidden?10000:teacher?2500:3500+Math.random()*500);
}
async function act(action,extra={}){
 if(busy)return;
 busy=true;clearTimeout(timer);epoch++;
 alert.textContent='';
 try{
  await api(action,extra);revision=null;
 }catch(e){error(e);if(e.message==='changed'||!errors[e.message])revision=null}
 finally{busy=false;poll()}
}
if(setup)prepare();
else if(!teacher)join();
else if(room)poll();
})();
