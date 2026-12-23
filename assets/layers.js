'use strict';
window.ChalkLayers=(()=>{
  async function request(data){
    const form=data instanceof FormData;
    const headers={'X-CSRF-Token':document.querySelector('[name=csrf]').content};
    if(data.action==='search')headers['X-Studio-Search']='1';
    if(!form)headers['Content-Type']='application/json';
    const res=await fetch(root+'workspace-api',{method:'POST',headers,body:form?data:JSON.stringify(data)});
    const value=await res.json().catch(()=>({error:'server'}));
    const messages={
      linked:tr('A lesson, shared revision or colleague still uses this clip.','Una clase, versión compartida o colega usa este archivo.'),
      catalog:tr('Search unavailable. Check the provider settings or try again.','Búsqueda no disponible. Revisa la configuración o inténtalo de nuevo.'),
      disabled:tr('The administrator must configure a media model first.','Falta configurar el modelo multimedia.'),
      media:tr('Use MP3, WAV, WebM, GIF, Ogg or MP4 within the upload limit.','Usa MP3, WAV, WebM, GIF, Ogg o MP4 dentro del límite.'),
      storage:tr('Media storage is full.','El almacenamiento está lleno.'),
      conflict:tr('A newer revision exists. Refresh and take a new working copy.','Ya existe una nueva versión. Actualiza y crea otra copia.'),
      code:tr('Check your invitation code.','Verifica el código de invitación.')
    };
    if(!res.ok||value.error)throw Error(messages[value.error]||errors[value.error]||errors.server);
    if(value.remaining!==undefined)document.querySelectorAll('[data-left]').forEach(n=>n.textContent=value.remaining);
    return value;
  }
  const make=(parent,tag,txt='',cls='')=>{
    const n=document.createElement(tag);n.textContent=txt;n.className=cls;parent.append(n);return n;
  };
  const clamp=(v,min,max)=>Math.min(max,Math.max(min,Math.round(v)));
  function geometry(n,o){
    Object.assign(n.style,{left:o.x/10+'%',top:o.y/10+'%',width:o.w/10+'%',height:o.h/10+'%',
      transform:'rotate('+o.angle+'deg)',color:'#'+o.color,fontSize:o.size/10+'cqw'});
  }
  function paint(page,layers=[],edit=null){
    page.querySelector(':scope > .object-surface')?.remove();
    const surface=make(page,'div','','object-surface');
    for(const [index,o] of layers.entries()){
      const n=make(surface,'div','','canvas-object');n.dataset.kind=o.type;n.dataset.motion=o.motion||'none';geometry(n,o);
      if(o.type==='image'||o.type==='art'||o.type==='gif'){
        const img=make(n,'img');
        img.src=o.type==='image'?'data:image/jpeg;base64,'+o.value:o.type==='art'?root+'assets/lesson-art/'+o.value+'.jpg':root+'studio-media/'+o.value;
        img.alt='';img.draggable=false;
      }else if(o.type==='video'||o.type==='audio'){
        const media=make(n,o.type);media.src=root+'studio-media/'+o.value;
        media.preload='none';media.controls=true;media.playsInline=true;
        media.onkeydown=e=>e.stopPropagation();
      }else if(o.type==='text')make(n,'div',o.value);
      else if(o.type==='table'){
        const table=make(n,'table');
        for(const line of o.value.split('\n')){
          const row=make(table,'tr');for(const v of line.split('|'))make(row,'td',v.trim());
        }
      }else make(n,'div','','object-geometry');
      if(edit)edit(n,o,index);
    }
    return surface;
  }
  async function jpeg(file){
    if(!file||file.size>12582912)throw Error(tr('Choose an image under 12 MB.','Selecciona una imagen de menos de 12 MB.'));
    const picture=await createImageBitmap(file);
    const canvas=document.createElement('canvas');canvas.width=640;canvas.height=480;
    const ctx=canvas.getContext('2d'),ratio=Math.min(640/picture.width,480/picture.height);
    const w=picture.width*ratio,h=picture.height*ratio;
    ctx.fillStyle='#ffffff';ctx.fillRect(0,0,640,480);
    ctx.drawImage(picture,(640-w)/2,(480-h)/2,w,h);picture.close();
    for(const q of [.9,.76,.6,.42,.28,.15]){
      const encoded=canvas.toDataURL('image/jpeg',q).split(',')[1];
      if(encoded.length<=48000)return encoded;
    }
    throw Error(tr('Image is too complex. Choose a simpler picture.','La imagen es demasiado compleja.'));
  }
  function studio({slide,frame,doc,getData,change,refresh,media=false,render}){
    const d=make(document.body,'dialog','','object-studio');
    const t=tr;
    let layers=structuredClone(slide.layers||[]),index=layers.length-1,free=!!slide.free_canvas;
    let pending=false,recorder,stream,recordTimer,videoId=slide.video_id;
    const history=[],future=[];
    const header=make(d,'div','','ws-row');
    make(header,'h2',t('Slide objects','Objetos de diapositiva'));
    const controls=make(d,'div','','ws-row');
    const work=make(d,'div','','studio-work');
    const board=frame.cloneNode(true);board.removeAttribute('title');work.append(board);
    board.querySelectorAll('a').forEach(a=>a.removeAttribute('href'));
    const page=board.querySelector('.slide-face');
    const vars=getComputedStyle(frame);
    for(const name of ['--tone','--sheet','--accent','--pop','--heading-font'])board.style.setProperty(name,vars.getPropertyValue(name));
    const inspector=make(work,'aside');
    const filePanel=make(d,'section','','studio-media');
    const status=make(d,'p');status.setAttribute('role','status');
    const btn=(p,text,fn,cls='soft')=>{
      const b=make(p,'button',text,cls);b.type='button';
      b.onclick=()=>{if(!pending)try{fn();}catch(e){status.textContent=e.message;}};return b;
    };
    function snapshot(){return {layers:structuredClone(layers),index,free};}
    function mark(before=snapshot()){history.push(before);if(history.length>25)history.shift();future.length=0;}
    function travel(from,to){
      if(!from.length)return;
      to.push(snapshot());({layers,index,free}=from.pop());draw();
    }
    const undo=btn(header,t('Undo object','Deshacer objeto'),()=>travel(history,future));
    const redo=btn(header,t('Redo object','Rehacer objeto'),()=>travel(future,history));
    btn(header,t('Cancel','Cancelar'),()=>d.close());
    btn(header,t('Apply objects','Aplicar objetos'),()=>{
      const content=getData(),old=slide.layers;
      if(layers.length)slide.layers=layers;else delete slide.layers;
      if(new TextEncoder().encode(JSON.stringify(content).replaceAll('/','\\/')).length>400000){
        if(old)slide.layers=old;else delete slide.layers;
        status.textContent=t('Lesson too large. Remove an image.','La clase es demasiado grande. Quita una imagen.');return;
      }
      const oldFree=!!slide.free_canvas;
      if(free&&layers.length)slide.free_canvas=true;else delete slide.free_canvas;
      if(videoId!==slide.video_id){
        slide.video_id=videoId;
        const input=frame.closest('.slide-layout').querySelector('input[type=url]');
        input.value='https://youtu.be/'+videoId;
        input.dispatchEvent(new Event('input',{bubbles:true}));
      }
      change();refresh();d.close();if(oldFree!==!!slide.free_canvas)render();
    },'primary');
    function add(type,value='-',extra={}){
      if(!d.open)return;
      if(layers.length>=30)throw Error(t('Limit of 30 objects per slide.','Máximo de 30 objetos por diapositiva.'));
      mark();index=layers.length;
      const offset=index%7*28;
      const o={type,value,x:70+offset,y:120+offset,w:230,h:230,angle:0,size:28,color:'127563',motion:'none',locked:false};
      if(type==='text')Object.assign(o,{w:440,h:160,color:'172f46'});
      if(type==='table')Object.assign(o,{w:420,h:280,size:20,color:'172f46'});
      if(['image','art','gif'].includes(type))Object.assign(o,{w:300,h:400});
      if(type==='audio')Object.assign(o,{x:90,y:790,w:500,h:135});
      if(type==='video')Object.assign(o,{x:440,y:150,w:480,h:480});
      layers.push(Object.assign(o,extra));draw();
    }
    const types={text:t('Text box','Cuadro de texto'),rect:t('Rectangle','Rectángulo'),ellipse:t('Oval','Óvalo'),
      arrow:t('Arrow','Flecha'),star:t('Star','Estrella'),table:t('Table','Tabla'),art:t('Artwork','Ilustración'),
      image:t('Picture','Imagen'),audio:t('Audio','Audio'),video:t('Video','Video'),gif:'GIF'};
    for(const key of ['text','rect','ellipse','arrow','star','table'])btn(controls,types[key],()=>{
      add(key,key==='text'?t('Your text','Tu texto'):key==='table'?t('Term | Meaning\nExample | Detail','Término | Significado\nEjemplo | Detalle'):'-');
    });
    btn(controls,t('Media library','Multimedia'),()=>{filePanel.hidden=!filePanel.hidden;if(!filePanel.hidden)filePanel.scrollIntoView({block:'nearest'});});
    const snap=make(make(controls,'label',t('Snap','Ajustar'),'toggle'),'input');snap.type='checkbox';snap.checked=true;
    const plain=make(make(controls,'label',t('Objects only','Solo objetos'),'toggle'),'input');plain.type='checkbox';
    plain.parentElement.hidden=!!slide.activity_type;
    plain.onchange=()=>{mark();free=plain.checked;draw();};
    if(!slide.activity_type)btn(controls,t('Split into objects','Separar en objetos'),()=>{
      const photo=frame.querySelector('.slide-area .lesson-art');
      if(slide.diagram||slide.shape)throw Error(t('Use layer controls to add shapes over a diagram.','Usa las capas para agregar formas sobre un diagrama.'));
      const count=1+slide.bullets.length+(photo?1:0)+(slide.check_question?1:0);
      if(slide.bullets.length>14||layers.length+count>30)throw Error(t('Too many blocks to split.','Demasiados bloques para separar.'));
      mark();free=true;
      const makeObject=(type,value,x,y,w,h,size)=>({type,value,x,y,w,h,size,color:'143f36',motion:'none',angle:0,locked:false});
      const base=[makeObject('text',slide.title,60,52,880,154,40)];
      const step=Math.floor(580/slide.bullets.length);

      slide.bullets.forEach((line,i)=>base.push(makeObject('text',line,50,215+i*step,photo?540:900,step,Math.max(10,Math.min(23,Math.floor(step/6))))));
      if(photo)base.push(makeObject(slide.photo?'image':'art',slide.photo||photo.src.split('/').pop().split('.')[0],618,240,340,480,22));
      if(slide.check_question)base.push(makeObject('text',slide.check_question,60,820,880,130,21));
      layers.unshift(...base);index=0;draw();
    });
    const round=v=>snap.checked?Math.round(v/10)*10:Math.round(v);
    function bound(o){
      o.w=clamp(o.w,40,1000);o.h=clamp(o.h,40,1000);
      o.x=clamp(o.x,0,1000-o.w);o.y=clamp(o.y,0,1000-o.h);
    }
    function interact(n,o,i){
      n.tabIndex=0;n.role='group';n.setAttribute('aria-label',types[o.type]+' '+(i+1));
      n.classList.toggle('selected',index===i);
      if(o.locked)n.classList.add('locked');
      else make(n,'i','','resize-corner');
      n.onpointerdown=e=>{
        if(e.button!==0)return;
        e.preventDefault();n.focus({preventScroll:true});
        index=i;
        for(const layer of n.parentElement.children)layer.classList.toggle('selected',layer===n);
        inspect();
        if(o.locked)return;
        const before=snapshot(),old={...o},resize=e.target.classList.contains('resize-corner'),bounds=board.getBoundingClientRect();
        n.setPointerCapture(e.pointerId);
        n.onpointermove=m=>{
          const dx=(m.clientX-e.clientX)*1000/bounds.width,dy=(m.clientY-e.clientY)*1000/bounds.height;
          if(resize){o.w=clamp(round(old.w+dx),40,1000-o.x);o.h=clamp(round(old.h+dy),40,1000-o.y);}
          else{o.x=round(old.x+dx);o.y=round(old.y+dy);bound(o);}
          geometry(n,o);
        };
        n.onlostpointercapture=()=>{
          n.onpointermove=n.onlostpointercapture=null;
          if(['x','y','w','h'].some(k=>o[k]!==old[k]))mark(before);
          inspect();
        };
      };
      n.onfocus=()=>{index=i;inspect();for(const other of n.parentElement.children)other.classList.toggle('selected',other===n);};
      n.onkeydown=e=>{
        if(o.locked)return;
        const dir={ArrowLeft:[-1,0],ArrowRight:[1,0],ArrowUp:[0,-1],ArrowDown:[0,1]}[e.key];
        if(dir){
          e.preventDefault();mark();const step=e.shiftKey?20:2;
          o.x+=dir[0]*step;o.y+=dir[1]*step;bound(o);geometry(n,o);inspect();
        }else if(['Delete','Backspace'].includes(e.key)){e.preventDefault();remove();}
      };
    }
    function remove(){mark();layers.splice(index,1);index=Math.min(index,layers.length-1);draw();}
    function renderBoard(){paint(page,layers,interact);}
    function draw(){plain.checked=free;page.dataset.canvas=free?'1':'0';renderBoard();inspect();}
    function inspect(){
      inspector.replaceChildren();undo.disabled=!history.length;redo.disabled=!future.length;
      const o=layers[index];
      if(!o){make(inspector,'p',t('Add an object, then drag it on the slide. Drag its corner to resize.','Agrega un objeto y arrástralo. Cambia el tamaño desde la esquina.'));return;}
      const chooser=make(make(inspector,'label',t('Layer','Capa')),'select');
      layers.forEach((l,i)=>make(chooser,'option',(i+1)+' · '+types[l.type]+(l.locked?' 🔒':'')).value=i);
      chooser.value=index;chooser.onchange=()=>{index=Number(chooser.value);draw();};
      btn(inspector,o.locked?t('Unlock','Desbloquear'):t('Lock','Bloquear'),()=>{mark();o.locked=!o.locked;draw();});
      if(o.locked)return;
      function bind(input,key,parse){
        let started=false;
        input.oninput=()=>{
          if(!started){mark();started=true;undo.disabled=false;redo.disabled=true;}
          o[key]=parse(input.value);bound(o);renderBoard();
        };
        input.onchange=()=>{started=false;if(input.type==='number')input.value=o[key];};
      }
      if(['text','table'].includes(o.type)){
        const value=make(make(inspector,'label',o.type==='text'?t('Object text','Texto del objeto'):t('Rows and cells (|)','Filas y celdas (|)')),'textarea');
        value.value=o.value;value.maxLength=1000;bind(value,'value',v=>v.trim()?v:'-');
      }
      if(!['image','art','video','audio','gif'].includes(o.type)){
        const color=make(make(inspector,'label',t('Color','Color')),'input');color.type='color';color.value='#'+o.color;bind(color,'color',v=>v.slice(1));
      }
      const motion=make(make(inspector,'label',t('Entrance','Entrada')),'select');
      for(const [k,label] of [['none',t('None','Ninguna')],['rise',t('Rise','Subir')],['fade',t('Fade','Fundido')],['pop',t('Pop','Ampliar')]])make(motion,'option',label).value=k;
      motion.value=o.motion||'none';bind(motion,'motion',v=>v);
      const props=make(inspector,'div','','object-props');
      for(const [key,label,min,max] of [['x','X',0,960],['y','Y',0,960],['w',t('Width','Ancho'),40,1000],['h',t('Height','Alto'),40,1000],['angle',t('Angle','Ángulo'),-180,180],['size',t('Font','Letra'),8,100]]){
        if(key==='size'&&!['text','table'].includes(o.type))continue;
        const input=make(make(props,'label',label),'input');Object.assign(input,{type:'number',min,max,value:o[key]});
        bind(input,key,v=>clamp(+v,min,max));
      }
      const actions=make(inspector,'div','','ws-row');
      for(const [step,label] of [[-1,t('Backward','Atrás')],[1,t('Forward','Adelante')]]){
        btn(actions,label,()=>{mark();layers.splice(index+step,0,...layers.splice(index,1));index+=step;draw();}).disabled=!layers[index+step];
      }
      btn(actions,t('Copy object','Duplicar objeto'),()=>add(o.type,o.value,{...o,x:Math.min(1000-o.w,o.x+25),y:Math.min(1000-o.h,o.y+25)}));
      btn(actions,t('Delete object','Eliminar objeto'),remove);
    }
    filePanel.hidden=!media;
    const tabs=make(filePanel,'div','','ws-row'),body=make(filePanel,'div');
    function stopMic(){
      clearTimeout(recordTimer);
      if(recorder?.state==='recording')recorder.stop();
      stream?.getTracks().forEach(track=>track.stop());
    }
    async function busyTask(fn){
      if(pending)return;
      pending=true;status.textContent=t('Preparing media…','Preparando multimedia…');d.setAttribute('aria-busy','true');
      try{await fn();status.textContent='';}
      catch(e){status.textContent=e.message||errors.server;}
      finally{pending=false;d.removeAttribute('aria-busy');}
    }
    function useFile(file){
      add(file.mime==='image/gif'?'gif':file.mime.startsWith('audio/')?'audio':'video',file.id);
    }
    async function upload(file){
      if(file.size>12582912)throw Error(t('Maximum 12 MB.','Máximo 12 MB.'));
      if(['image/jpeg','image/png','image/webp'].includes(file.type)){add('image',await jpeg(file));return;}
      const form=new FormData();form.append('clip',file);form.append('kind',file.type.split('/')[0]);
      useFile(await request(form));
    }
    function library(){
      const search=make(make(body,'label',t('Search illustrations','Buscar ilustraciones')),'input');search.type='search';
      const gallery=make(body,'div','','object-gallery');
      search.oninput=()=>{
        gallery.replaceChildren();
        for(const key of Object.keys(doc.artPatterns).filter(k=>(k+' '+doc.artPatterns[k]).toLowerCase().includes(search.value.toLowerCase()))){
          const b=btn(gallery,key,()=>add('art',key));const image=make(b,'img');image.src=root+'assets/lesson-art/'+key+'.jpg';image.alt='';
        }
      };
      search.oninput();
    }
    function uploadPanel(){
      const file=make(make(body,'label',t('Image, animated GIF, audio or video · 12 MB maximum','Imagen, GIF animado, audio o video · máximo 12 MB')),'input');
      file.type='file';file.accept='image/jpeg,image/png,image/webp,image/gif,audio/mpeg,audio/wav,audio/ogg,audio/webm,video/webm,video/mp4';
      file.onchange=()=>{if(file.files[0])busyTask(()=>upload(file.files[0]));};
      make(body,'small',t('Audio, video and GIFs play in signed-in presentations. Saved clips stay in My media.','Audio, video y GIF funcionan en presentaciones con sesión. Los archivos se guardan en Mis medios.'));
      if(window.MediaRecorder&&navigator.mediaDevices?.getUserMedia){
        const record=btn(body,t('Record audio','Grabar audio'),async()=>{
          if(recorder?.state==='recording'){stopMic();return;}
          record.disabled=true;
          try{
            stream=await navigator.mediaDevices.getUserMedia({audio:true});
            if(!record.isConnected||!d.open){stopMic();return;}
            recorder=new MediaRecorder(stream);
            const chunks=[];
            recorder.ondataavailable=e=>chunks.push(e.data);
            recorder.onstop=()=>{
              record.textContent=t('Record audio','Grabar audio');
              if(d.open&&record.isConnected)busyTask(()=>upload(new File(chunks,'Recording',{type:recorder.mimeType})));
            };
            recorder.start();record.textContent=t('Stop and add audio','Detener y agregar audio');recordTimer=setTimeout(stopMic,90000);
          }catch{stopMic();status.textContent=t('Microphone unavailable. Upload a file instead.','Micrófono no disponible. Sube un archivo.');}
          finally{record.disabled=false;}
        });
      }
    }
    function catalog(){
      const tools=make(body,'div','','ws-row');
      const query=make(make(tools,'label',t('Search terms','Búsqueda')),'input');
      query.maxLength=180;query.value=slide.title.slice(0,180);
      const kind=make(make(tools,'label',t('Source','Fuente')),'select');
      for(const [key,label] of [['image','Wikimedia Commons'],['gif','GIF · Commons'],['youtube','YouTube']]){
        const opt=make(kind,'option',label);opt.value=key;
        if(key==='youtube')opt.disabled=!doc.videoSearch;
      }
      const length=make(make(tools,'label',t('Duration','Duración')),'select');
      for(const [key,name] of [['any',t('Any','Cualquiera')],['short',t('Short','Corta')],['medium',t('Medium','Media')],['long',t('Long','Larga')]])make(length,'option',name).value=key;
      length.parentElement.hidden=true;kind.onchange=()=>length.parentElement.hidden=kind.value!=='youtube';
      const note=make(body,'small',t('Search sends these terms to the selected site. Preview results and check the source license and attribution before use.','La consulta se envía al sitio elegido. Revisa la licencia y atribución en la fuente antes de usar el contenido.'));
      if(!doc.videoSearch)make(body,'small',t('YouTube search requires a server key. The Video tool accepts links directly.','La búsqueda de YouTube requiere una clave. Video acepta enlaces directos.'));
      const results=make(body,'div','','catalog-results');
      btn(tools,t('Search','Buscar'),()=>busyTask(async()=>{
        results.replaceChildren();
        const found=await request({action:'search',kind:kind.value,query:query.value,length:length.value});
        if(!found.results.length)make(results,'p',t('No results.','Sin resultados.'));
        for(const hit of found.results){
          const card=make(results,'div');
          const a=make(card,'a',hit.title);
          a.href=hit.id?'https://youtu.be/'+hit.id:hit.source;a.target='_blank';a.rel='noopener noreferrer';
          if(hit.id){
            btn(card,t('Attach video','Adjuntar video'),()=>{videoId=hit.id;note.textContent=t('Selected · ','Seleccionado · ')+hit.title;});
          }else{
            const pic=make(card,'img');pic.src=hit.url;pic.loading='lazy';pic.alt='';card.prepend(pic);
            btn(card,t('Use file','Usar archivo'),()=>busyTask(async()=>{
              const res=await fetch(hit.url,{credentials:'omit',redirect:'error'});
              if(!res.ok)throw Error(t('Open the source to review this file.','Abre la fuente para revisar el archivo.'));
              const blob=await res.blob();
              await upload(new File([blob],hit.title,{type:blob.type}));
            }));
          }
        }
      }),'primary');
    }
    function generator(kind){
      const image=kind==='image';
      const prompt=make(make(body,'label',image?t('Describe an illustration','Describe una ilustración'):t('Narration script','Guion de narración')),'textarea');
      prompt.value=image?(slide.visual_suggestion||slide.title):[slide.title,...slide.bullets].join('\n');
      prompt.maxLength=image?1200:2500;prompt.value=prompt.value.slice(0,prompt.maxLength);
      const voice=make(make(body,'label',t('Voice','Voz')),'select');
      for(const v of ['alloy','nova','echo'])make(voice,'option',v);
      voice.parentElement.hidden=image;
      const enabled=image?doc.imageModel:doc.speechModel;
      const generate=btn(body,t('Generate · 1 generation','Generar · 1 generación'),()=>busyTask(async()=>{
        if(!prompt.value.trim())throw Error(errors.invalid);
        if(layers.length>=30||image&&new TextEncoder().encode(JSON.stringify(getData())).length>336000)throw Error(t('Remove a picture or object before generating.','Quita una imagen u objeto antes de generar.'));
        const result=await request({action:kind,prompt:prompt.value.trim(),voice:voice.value});
        if(image){
          const bytes=Uint8Array.from(atob(result.picture.split(',')[1]),c=>c.charCodeAt(0));
          add('image',await jpeg(new Blob([bytes])));
        }else useFile(result);
      }),'primary');
      generate.disabled=!enabled;
      make(body,'small',enabled?t('Only this text is sent to the configured provider.','Solo se envía este texto al proveedor.'):t('Configure the media model in runtime.php to enable generation.','Configura el modelo en runtime.php para generar.'));
    }
    for(const [label,fn] of [[t('Illustrations','Ilustraciones'),library],[t('Web search','Buscar en la web'),catalog],[t('Upload or record','Subir o grabar'),uploadPanel],
      [t('AI picture','Imagen IA'),()=>generator('image')],[t('AI narration','Narración IA'),()=>generator('speech')],
      [t('My media','Mis medios'),()=>busyTask(async()=>{
        const {files}=await request({action:'files'});
        if(!files.length)make(body,'p',t('No saved clips yet.','Aún no hay archivos.'));
        for(const file of files){
          const r=make(body,'div','','ws-row');
          btn(r,file.label+' · '+file.mime,()=>useFile(file));
          if(file.owned)btn(r,t('Delete unused clip','Borrar archivo sin usar'),()=>{
            if(layers.some(o=>o.value===file.id)||JSON.stringify(getData()).includes(file.id))throw Error(t('Remove this clip from the lesson first.','Primero quita el archivo de la clase.'));
            if(confirm(t('Permanently delete this unused file?','¿Borrar este archivo sin usar permanentemente?')))busyTask(async()=>{await request({action:'delete_file',id:file.id});r.remove();});
          });
        }
      })]]){
      btn(tabs,label,()=>{stopMic();body.replaceChildren();fn();});
    }
    d.oncancel=e=>{if(pending)e.preventDefault();};
    d.onclose=()=>{stopMic();d.remove();};
    d.showModal();library();draw();
    const copy=page.querySelector('.slide-copy');
    if(copy)copy.style.fontSize=frame.querySelector('.slide-copy').style.fontSize;
  }
  return {paint,studio,request};
})();
