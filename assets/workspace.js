'use strict';
(()=>{
  const host=document.getElementById('workspace');
  if(!host)return;
  const t=tr, page=host.dataset.page;
  const param=new URLSearchParams(location.search);
  const state={school:Number(param.get('school')),item:Number(param.get('item'))};
  const node=(parent,tag,text='',cls='')=>{
    const n=document.createElement(tag);n.textContent=text;n.className=cls;parent.append(n);return n;
  };
  function action(parent,title,fn,cls='soft'){
    const b=node(parent,'button',title,cls);b.type='button';
    b.onclick=async()=>{
      if(b.disabled)return;
      b.disabled=true;
      try{await fn();}catch(e){report(e);}finally{b.disabled=false;}
    };
    return b;
  }
  function input(parent,title,value='',max=100){
    const n=node(node(parent,'label',title),'input');n.value=value;n.maxLength=max;n.required=true;return n;
  }
  function select(parent,title,list,value){
    const n=node(node(parent,'label',title),'select');
    list.forEach(([key,name])=>node(n,'option',name).value=key);
    if(value!==undefined)n.value=value;
    return n;
  }
  const row=p=>node(p,'div','','ws-row'),panel=p=>node(p,'section','','panel ws-panel');
  function report(err){
    const msg=err.message||errors.server;
    if(host.querySelector('dialog[open]'))host.querySelector('dialog[open] [role=status]').textContent=msg;
    else{notify(msg);const loading=host.querySelector(':scope > [role=status]');if(loading)loading.textContent=msg;}
  }
  const request=(action,fields={})=>ChalkLayers.request({action,...state,...fields});
  let home;
  const levels=[['viewer',t('Viewer','Lector')],['editor',t('Editor','Editor')]];
  const role=key=>key==='owner'?t('Owner','Propietario'):levels.find(([k])=>k===key)?.[1];
  const library=()=>home.resources.map(r=>[r.id,r.title]);
  function title(name,sub){
    host.replaceChildren();
    node(host,'h1',name);node(host,'p',sub);
  }
  function link(parent,text,href){
    const a=node(parent,'a',text,'soft');a.href=root+href;return a;
  }
  async function schools(){
    state.school=state.item=0;
    home=await request('home');
    title(t('Your schools','Tus escuelas'),t('Share a teaching copy with your colleagues. Your personal library stays private.','Comparte una copia con tus colegas. Tu biblioteca personal sigue siendo privada.'));
    const grid=node(host,'div','','ws-grid');
    home.spaces.forEach(s=>{
      const card=panel(grid);node(card,'small',role(s.access_level),'ws-caption');node(card,'h2',s.name);
      action(card,t('Open library','Abrir biblioteca'),()=>school(s.id),'primary');
    });
    const form=panel(grid);form.classList.add('new-school');
    node(form,'h2',t('Create a school','Crear escuela'));
    const name=input(form,t('School name','Nombre de la escuela'));
    action(form,t('Create school','Crear escuela'),async()=>{
      if(!name.reportValidity())return;
      const result=await request('create',{name:name.value});home=result;return school(result.school);
    },'primary');
    for(const invite of home.invites){
      const card=panel(grid);node(card,'h2',invite.name);node(card,'p',role(invite.access_level));
      const code=input(card,t('Invitation code from the owner','Código del propietario'));
      const tools=row(card);
      for(const [key,label] of [['accept',t('Join school','Unirme')],['decline',t('Decline','Rechazar')]]){
        action(tools,label,async()=>{await request(key,{invite:invite.id,code:code.value.trim()});await schools();});
      }
    }
  }
  async function school(id){
    state.school=Number(id);state.item=0;
    const info=await request('list'),owner=info.access==='owner';
    const space=home.spaces.find(s=>Number(s.id)===state.school);
    title(space.name,role(info.access));
    const nav=row(host);
    action(nav,t('All schools','Todas las escuelas'),schools);
    action(nav,t('Refresh','Actualizar'),()=>school(id));
    if(!owner)action(nav,t('Leave school','Salir de la escuela'),async()=>{
      if(confirm(t('Leave this school?','¿Salir de esta escuela?'))){await request('leave');await schools();}
    });
    const grid=node(host,'div','','ws-columns'),main=node(grid,'div'),sidebar=node(grid,'aside');
    if(info.access!=='viewer'&&home.resources.length){
      const form=panel(main);
      node(form,'h2',t('Share a copy','Compartir copia'));
      node(form,'p',t('Includes teacher notes, answers and media. Members can keep copies after leaving.','Incluye notas, respuestas y multimedia. Los miembros pueden conservar copias al salir.'));
      const resource=select(form,t('From my library','De mi biblioteca'),library());
      action(form,t('Publish to school','Publicar en la escuela'),async()=>{
        const reply=await request('publish',{resource:Number(resource.value)});await item(reply.item);
      },'primary');
    }
    node(main,'h2',t('Shared resources','Recursos compartidos'));
    if(!info.items.length)node(main,'p',t('No shared resources yet.','Aún no hay recursos compartidos.'));
    for(const doc of info.items){
      const card=panel(main);node(card,'small','v'+doc.version+' · '+doc.updated+' UTC · '+(doc.email||''));
      node(card,'h3',doc.title);action(card,t('Review and discuss','Revisar y comentar'),()=>item(doc.id));
    }
    if(owner){
      const form=panel(sidebar);node(form,'h2',t('Invite colleagues','Invitar colegas'));
      const email=input(form,t('Account email','Correo de la cuenta'),'',254);email.type='email';
      const level=select(form,t('Access','Acceso'),levels);
      node(form,'small',t('Send the code yourself. It expires in seven days. No email is sent.','Comparte el código por tu cuenta. Caduca en siete días. No se envía correo.'));
      action(form,t('Create invitation','Crear invitación'),async()=>{
        if(!email.reportValidity())return;
        const {code}=await request('invite',{email:email.value.trim(),level:level.value});
        await school(id);
        const notice=panel(host);nav.after(notice);
        node(notice,'strong',t('Copy this code now for ','Copia ahora el código para ')+email.value);
        const out=input(notice,t('One-time code','Código de un solo uso'),code);out.readOnly=true;out.select();
      },'primary');
      for(const pending of info.pending){
        const r=row(form);node(r,'small',pending.email+' · '+role(pending.access_level));
        action(r,t('Revoke','Revocar'),async()=>{await request('cancel',{invite:pending.id});await school(id);});
      }
    }
    const roster=panel(sidebar);node(roster,'h2',t('People','Miembros'));
    for(const m of info.members){
      node(roster,'p',m.email);
      if(!owner||m.access_level==='owner'){node(roster,'small',role(m.access_level));continue;}
      const r=row(roster),level=select(r,t('Role','Rol'),levels,m.access_level);
      action(r,t('Apply','Aplicar'),async()=>{await request('role',{member:m.member,level:level.value});await school(id);});
      action(r,t('Remove','Eliminar'),async()=>{
        if(confirm(t('Remove access for ','¿Retirar acceso a ')+m.email+'?')){await request('remove',{member:m.member});await school(id);}
      });
    }
  }
  async function item(id){
    state.item=Number(id);
    const data=await request('detail'),v=data.version;
    const owner=data.access==='owner',write=data.access!=='viewer';
    title(data.preview.title,t('School revision ','Versión escolar ')+v);
    const nav=row(host);action(nav,t('Back to school','Volver a la escuela'),()=>school(state.school));
    action(nav,t('Refresh','Actualizar'),()=>item(id));
    async function take(revision){
      const result=await request('checkout',{revision});location.assign(root+'edit/'+result.id+'?school='+state.school+'&item='+id);
    }
    action(nav,write?t('Edit a working copy','Editar una copia de trabajo'):t('Save a personal copy','Guardar copia personal'),()=>take(v),'primary');
    if(owner)action(nav,t('Withdraw','Retirar'),async()=>{
      if(confirm(t('Remove this shared copy, its history and discussion?','¿Eliminar la copia compartida, su historial y comentarios?'))){await request('withdraw');await school(state.school);}
    });
    const grid=node(host,'div','','ws-columns'),main=node(grid,'div'),side=node(grid,'aside');
    if(write){
      const card=panel(main);node(card,'h2',t('Your working copies','Tus copias de trabajo'));
      node(card,'p',t('Save edits in the editor. Return here to publish a new revision. Older copies stay in your library.','Guarda los cambios en el editor. Regresa para publicar una versión. Conservas tus copias anteriores.'));
      for(const draft of data.drafts){
        const r=row(card);link(r,draft.title,'edit/'+draft.resource+'?school='+state.school+'&item='+id);node(r,'small','v'+draft.base_version);
        if(draft.base_version===v)action(r,t('Publish revision','Publicar versión'),async()=>{
          await request('push',{resource:draft.resource});await item(id);
        },'primary');
        else node(r,'small',t('Out of date. Take a new copy.','Versión anterior. Obtén otra copia.'));
      }
    }
    const preview=panel(main);node(preview,'h2',t('Preview','Vista previa'));
    for(const unit of data.preview.lessons||[]){
      node(preview,'h3',unit.title);
      for(const slide of unit.slides){
        const d=node(preview,'details');node(d,'summary',slide.title);
        slide.bullets.forEach(text=>node(d,'p',text));node(d,'small',slide.notes);
      }
    }
    for(const group of Object.values(data.preview)){
      const entries=group?.questions||(Array.isArray(group)?group:[]);
      for(const entry of entries){
        if(entry?.slides)continue;
        if(typeof entry==='string')node(preview,'p',entry);
        else if(entry&&typeof entry==='object')node(preview,'p',Object.values(entry).filter(x=>typeof x==='string').join(' · '));
      }
    }
    const comments=panel(side);node(comments,'h2',t('Discussion','Comentarios'));
    for(const c of data.comments){
      const block=node(comments,'div','',c.resolved?'ws-resolved':'');
      node(block,'small',(c.email||'')+' · v'+c.revision);node(block,'p',c.message);
      if(write)action(block,c.resolved?t('Reopen','Reabrir'):t('Resolve','Resolver'),async()=>{
        await request('resolve',{comment:c.id});await item(id);
      });
    }
    const msg=node(node(comments,'label',t('Comment','Comentario')),'textarea');msg.maxLength=1200;
    action(comments,t('Post comment','Publicar comentario'),async()=>{await request('comment',{message:msg.value});await item(id);},'primary');
    const history=panel(side);node(history,'h2',t('Version history','Historial de versiones'));
    for(const r of data.versions){
      node(history,'p','v'+r.revision+' · '+r.created+' UTC');node(history,'small',r.email);
      if(r.revision===v)continue;
      const actions=row(history);action(actions,t('Copy version','Copiar versión'),()=>take(r.revision));
      if(owner)action(actions,t('Restore version','Restaurar versión'),async()=>{
        await request('restore',{revision:r.revision,version:v});await item(id);
      });
    }
  }
  function shuffle(list){
    const a=list.slice();
    for(let i=a.length-1;i>0;i--){const j=Math.floor(Math.random()*(i+1));[a[i],a[j]]=[a[j],a[i]];}
    return a;
  }
  function gameBuilder(){
    title(t('Make a game','Crea un juego'),t('Create a reusable set of prompts and answers. It also appears in your library as flashcards.','Crea pares de preguntas y respuestas. También se guardan como tarjetas en tu biblioteca.'));
    const panelForm=panel(host),name=input(panelForm,t('Game title','Título del juego'),'',250);
    const pairs=node(panelForm,'div');
    function pair(){
      const line=row(pairs);
      input(line,t('Prompt','Pregunta'),'',3000);input(line,t('Answer','Respuesta'),'',3000);
      action(line,t('Remove','Quitar'),()=>line.remove());
    }
    pair();pair();
    const actions=row(panelForm);
    action(actions,t('Add pair','Agregar par'),()=>{if(pairs.children.length<60)pair();});
    action(actions,t('Save game','Guardar juego'),async()=>{
      const cards=[...pairs.children].map(r=>{
        const [front,back]=r.querySelectorAll('input');return {front:front.value.trim(),back:back.value.trim()};
      });
      if(cards.length<2||new Set(cards.map(c=>c.back)).size<2)throw Error(t('Add at least two different answers.','Agrega al menos dos respuestas diferentes.'));
      const result=await request('game',{title:name.value,cards});await games(result.id);
    },'primary');
    action(actions,t('Cancel','Cancelar'),()=>games());
  }
  const modes=[
    ['race',t('Quick quiz','Reto rápido'),t('Pick the right answer before time runs out.','Elige la respuesta antes de que termine el tiempo.')],
    ['memory',t('Memory pairs','Memoria'),t('Flip two cards to find a matching pair.','Voltea dos tarjetas para encontrar un par.')],
    ['match',t('Match up','Relaciona'),t('Connect each prompt to its answer.','Relaciona cada pregunta con su respuesta.')],
    ['spell',t('Type the answer','Escribe la respuesta'),t('Recall the answer without choices.','Recuerda la respuesta sin opciones.')],
    ['board',t('Team challenge','Reto por equipos'),t('Pick a point value and reveal the answer. The teacher scores the turn.','Elige un puntaje y muestra la respuesta. El docente evalúa cada turno.')]
  ];
  async function games(selected=0){
    home=await request('library');
    title(t('Classroom games','Juegos de clase'),t('Play on this screen or start a live room with student devices.','Juega en esta pantalla o inicia una sala en vivo con dispositivos.'));
    const nav=row(host);
    action(nav,t('New game','Nuevo juego'),gameBuilder,'primary');
    link(nav,t('Generate a set with AI','Generar tarjetas con IA'),'?game=1#create');
    const sources=home.resources.filter(r=>['quiz','worksheet','flashcards','lesson','series','reading'].includes(r.kind));
    if(!sources.length){node(host,'p',t('Create a set to start playing.','Crea un conjunto para empezar.'));return;}
    const settings=panel(host);settings.classList.add('game-settings');
    const source=select(settings,t('Question set','Conjunto de preguntas'),sources.map(r=>[r.id,r.title]),selected||sources[0].id);
    const opts=row(settings);
    const teamCount=select(opts,t('Teams','Equipos'),[1,2,3,4].map(i=>[i,i===1?t('Solo','Individual'):i]));
    const seconds=select(opts,t('Seconds per turn','Segundos por turno'),[[0,t('No limit','Sin límite')],[15,15],[30,30],[60,60]]);
    const rounds=select(opts,t('Questions','Preguntas'),[4,6,8,12,20].map(i=>[i,i]),6);
    const links=row(settings);
    action(links,t('Edit set','Editar conjunto'),()=>location.assign(root+'edit/'+source.value));
    action(links,t('Host live','Clase en vivo'),()=>location.assign(root+'teach?resource='+source.value));
    const grid=node(host,'div','','ws-grid');
    const modeArt={race:'quiz',memory:'flashcards',match:'organiser',spell:'worksheet',board:'lesson'};
    modes.forEach(([mode,label,desc])=>{
      const card=panel(grid);card.classList.add('ws-mode');const art=node(card,'img');
      art.src=root+'assets/'+modeArt[mode]+'.svg';art.alt='';art.width=58;
      node(card,'h2',label);node(card,'p',desc);
      action(card,t('Play ','Jugar ')+label,async()=>{
        const set=await request('play',{resource:Number(source.value)});
        const seen=new Set(),answers=new Set();
        const pool=shuffle(set.cards).filter(c=>{
          if(!c.front||!c.back||seen.has(c.front)||answers.has(c.back))return false;
          seen.add(c.front);answers.add(c.back);return true;
        });
        if(pool.length<2)throw Error(t('Choose a set with at least two distinct pairs.','Elige al menos dos pares diferentes.'));
        play(mode,label,pool,+teamCount.value,+seconds.value,+rounds.value,source.value);
      });
    });
  }
  function play(mode,label,pool,teams,seconds,n,id){
    const cards=shuffle(pool).slice(0,Math.min(n,['memory','match'].includes(mode)?8:20));
    const scores=Array(teams).fill(0);
    let turn=0,count=0,clock,timeout,locked=false,first,secondsLeft;
    title(label,t('Classroom round','Ronda de clase'));
    const tools=row(host),scoreboard=row(host),area=panel(host),feedback=node(host,'p','','ws-feedback');
    feedback.setAttribute('role','status');
    const timer=node(tools,'strong');
    const stop=()=>{clearInterval(clock);clearTimeout(timeout);};
    action(tools,t('End game','Terminar juego'),()=>{stop();return games(id);});
    action(tools,t('Full screen','Pantalla completa'),()=>document.fullscreenElement?document.exitFullscreen():host.requestFullscreen());
    const team=i=>t('Team ','Equipo ')+(i+1);
    function scoresView(){
      scoreboard.replaceChildren();
      scores.forEach((score,i)=>node(scoreboard,'strong',team(i)+' · '+score,i===turn?'ws-turn':''));
    }
    function finish(){
      stop();area.replaceChildren();timer.textContent='';feedback.textContent='';
      const best=Math.max(...scores);
      node(area,'h2',t('Round complete','Ronda completada'));
      node(area,'p',scores.map((v,i)=>v===best?team(i):'').filter(Boolean).join(' + ')+' · '+best+' pts');
      action(area,t('Play again','Jugar de nuevo'),()=>play(mode,label,pool,teams,seconds,n,id),'primary');
    }
    function tick(){
      clearInterval(clock);secondsLeft=seconds;
      timer.textContent=seconds?secondsLeft+' s':'';
      if(!seconds)return;
      clock=setInterval(()=>{
        timer.textContent=--secondsLeft+' s';
        if(secondsLeft<=0)respond(false,t('Time is up','Se acabó el tiempo'));
      },1000);
    }
    let points=100,selected=[];
    function respond(correct,explanation=''){
      if(locked)return;
      if(!correct&&!explanation&&!['match','memory'].includes(mode))explanation=cards[count].back;
      locked=true;clearInterval(clock);
      if(correct)scores[turn]+=points;
      feedback.textContent=(correct?t('Correct! ','¡Correcto! '):t('Try again. ','Inténtalo de nuevo. '))+explanation;
      scoresView();
      const pairs=mode==='memory'||mode==='match';
      selected.forEach(b=>b.classList.add(correct?'ws-win':'ws-miss'));
      if(!pairs||correct)count++;
      timeout=setTimeout(()=>{
        if(pairs){
          selected.forEach(b=>{
            b.classList.remove('ws-miss','ws-chosen');
            if(correct)b.disabled=true;else if(mode==='memory')b.textContent=b.dataset.cover;
          });
          first=null;selected=[];
        }
        turn=(turn+1)%teams;locked=false;scoresView();feedback.textContent='';
        if(count===cards.length)return finish();
        if(pairs)tick();else if(mode==='board')board();else question(cards[count]);
      },correct?850:2300);
    }
    function pairs(){
      const grid=node(area,'div','','ws-tiles');
      const tiles=[...cards.map((c,i)=>[i,c.front,0]),...shuffle(cards.map((c,i)=>[i,c.back,1]))];
      for(const [j,[i,value,side]] of (mode==='memory'?shuffle(tiles):tiles).entries()){
        const b=action(grid,mode==='memory'?String(j+1):value,()=>{
          if(locked||selected.includes(b))return;
          b.textContent=value;b.classList.add('ws-chosen');selected.push(b);
          if(!first){first={i,side};return;}
          respond(first.i===i&&first.side!==side);
        },'soft ws-tile'+(mode==='match'&&side?' ws-answer':''));
        b.dataset.cover=String(j+1);
      }
      tick();
    }
    const used=new Set();
    function board(){
      area.replaceChildren();timer.textContent='';
      const grid=node(area,'div','','ws-tiles');
      cards.forEach((c,i)=>{
        const amount=100*(1+(i%4));
        const pick=action(grid,amount+' pts',()=>{
          if(locked)return;
          used.add(i);points=amount;question(c);
        },'soft ws-tile');
        pick.disabled=used.has(i);
      });
    }
    function question(c){
      area.replaceChildren();node(area,'small',(count+1)+' / '+cards.length);node(area,'h2',c.front);
      const options=node(area,'div','','ws-tiles');
      if(mode==='board'){
        action(options,t('Reveal','Mostrar'),()=>{
          if(locked)return;
          clearInterval(clock);options.replaceChildren();node(area,'h3',c.back);
          action(options,t('Correct','Correcto'),()=>respond(true),'primary');
          action(options,t('Pass','Pasar'),()=>respond(false));
        });
      }else if(mode==='spell'){
        const text=input(options,t('Your answer','Tu respuesta'),'',3000);
        const clean=s=>s.trim().toLocaleLowerCase().replace(/\s+/g,' ');
        const submit=action(options,t('Check','Comprobar'),()=>respond(clean(text.value)===clean(c.back),c.back),'primary');
        text.onkeydown=e=>{if(e.key==='Enter')submit.click();};text.focus();
      }else{
        const others=c.choices?.includes(c.back)?c.choices:pool.map(x=>x.back);
        for(const answer of shuffle([c.back,...shuffle(others.filter(a=>a!==c.back)).slice(0,3)])){
          const b=action(options,answer,()=>{if(!locked){selected=[b];respond(answer===c.back,c.back);}},'soft ws-tile');
        }
      }
      tick();
    }
    scoresView();
    if(['memory','match'].includes(mode))pairs();else if(mode==='board')board();else question(cards[0]);
  }
  (async()=>{
    if(page==='games')return games(Number(param.get('resource')));
    await schools();
    if(param.has('school'))await school(Number(param.get('school')));
    if(param.has('item'))await item(Number(param.get('item')));
  })().catch(report);
})();
