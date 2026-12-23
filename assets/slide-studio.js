'use strict';

// Slide content lives in the ordinary document. Selections, speech, clipboard and reveals are ephemeral.
function slideStudio({editor,doc,el,button,field,pick,layoutNames,labels,getData,insert,generate,change,render,save,jumpTo,savedArtGrid,deckArtwork}){
  const formats={
    list:tr('Text and image','Texto e imagen'),cards:tr('Cards','Tarjetas'),
    steps:tr('Ordered steps','Pasos ordenados'),timeline:tr('Timeline','Línea del tiempo'),
    columns:tr('Two columns','Dos columnas'),table:tr('Table','Tabla')
  };
  const shapes={
    square:tr('Square','Cuadrado'),round:tr('Rounded rectangle','Rectángulo redondeado'),
    right:tr('Right arrow','Flecha derecha'),left:tr('Left arrow','Flecha izquierda'),
    chevron:tr('Chevron','Ángulo'),star:tr('Star','Estrella'),triangle:tr('Triangle','Triángulo'),circle:tr('Circle','Círculo')
  };
  const kinds={
    short:tr('Quick question','Pregunta rápida'),solve:tr('Try it, then reveal','Resuelve y comprueba'),
    choice:tr('Multiple choice','Opción múltiple'),multi:tr('Which are true?','¿Cuáles son verdaderas?'),
    poll:tr('Poll','Encuesta'),blank:tr('Fill in the blanks','Completar espacios'),
    match:tr('Vocabulary matching','Relacionar vocabulario'),image_match:tr('Image matching','Relacionar imágenes'),
    discussion:tr('Discussion prompt','Debate'),tf:tr('True or false and why','Verdadero o falso y por qué'),
    order:tr('Put in order','Ordenar'),sort:tr('Sort into groups','Clasificar en grupos'),
    label:tr('Label a diagram','Etiquetar un diagrama'),creative:tr('Creative task','Tarea creativa')
  };
  const open=new Set(['poll','creative','discussion']);
  const optionKinds=['choice','multi','tf','poll','order'];
  const artKeys=Object.keys(doc.artPatterns||{});
  const lang=doc.brief.language==='es'?'es':'en';
  let copied=null,speaking=null;
  function stop(){
    if(speaking){const voice=speaking;speechSynthesis.cancel();voice.onend();}
  }
  function speak(frame,b){
    if(speaking){stop();return;}
    const text=[...frame.querySelectorAll('.slide-heading,li,.slide-check,.term-deck,.solution,.canvas-object')].filter(n=>n.getClientRects().length).map(n=>n.textContent).join('. ');
    const voice=new SpeechSynthesisUtterance(text);
    voice.lang=lang==='es'?'es-MX':'en-US';voice.rate=.9;
    const reset=()=>{if(speaking===voice)speaking=null;b.textContent=tr('Read aloud','Leer en voz alta');};
    voice.onend=reset;voice.onerror=reset;speaking=voice;
    b.textContent=tr('Stop reading','Detener lectura');
    speechSynthesis.speak(voice);
  }
  function reader(parent,frame){
    if(!window.speechSynthesis||!window.SpeechSynthesisUtterance)return;
    const b=button(parent,tr('Read aloud','Leer en voz alta'),()=>speak(frame,b));
    return b;
  }
  function modal(title){
    const d=el(editor,'dialog','','studio-dialog');
    d.setAttribute('aria-label',title);
    const row=el(d,'div','','studio-header');
    el(row,'h2',title);
    button(row,'×',()=>d.close()).setAttribute('aria-label',tr('Close','Cerrar'));
    d.onclose=()=>d.remove();
    return d;
  }
  function create(k,i){
    const d=modal(tr('Add slide','Añadir diapositiva'));
    const prompt=el(el(d,'label',tr('What should this slide cover?','¿Qué debe cubrir esta diapositiva?')),'textarea');
    prompt.rows=2;prompt.maxLength=500;prompt.placeholder=tr('A surprising example or a step in a process','Un ejemplo sorprendente o un paso del proceso');
    const grid=el(d,'div','','studio-grid');
    const layout=pick(grid,tr('Layout','Diseño'),layoutNames,'standard',()=>{});
    const format=pick(grid,tr('Content','Contenido'),formats,'list',()=>{});
    const actions=el(d,'div','','actions');
    const settings=()=>({layout:layout.value,...(format.value==='list'?{}:{format:format.value})});
    button(actions,tr('Blank slide','Diapositiva en blanco'),()=>{
      d.close();
      const lines=format.value==='table'?[tr('Heading | Detail','Título | Detalle'),tr('Item | Value','Elemento | Valor')]:[''];
      insert(k,i,{title:prompt.value.trim().slice(0,250),bullets:lines,notes:tr('Pause for questions.','Haz una pausa para preguntas.'),...settings()});
    });
    button(actions,tr('Create with AI · 1 generation','Crear con IA · 1 generación'),()=>{
      if(!prompt.value.trim()){prompt.focus();return;}
      d.close();
      generate('replace',['lessons',k,'slides',i],prompt.value.trim(),{insert:true,...settings()});
    },'primary');
    d.showModal();
  }
  function activities(k,i){
    const d=modal(tr('Add activity','Añadir actividad'));
    const unit=getData().lessons[k];
    const quiz=getData().quiz?.questions||[];
    function add(kind,q){
      const type=kinds[kind],term=unit.vocabulary?.slice(0,4)||[];
      const check=unit.slides[i].check_question;
      let lines=[check||tr('Explain your thinking.','Explica tu razonamiento.')],solution='';
      const slide={title:type,activity_type:kind,notes:tr('Invite students to justify their thinking.','Pide que justifiquen su razonamiento.'),format:'cards'};
      if(q){
        const items=q.task_items||[],targets=q.task_targets||[];
        slide.title=q.prompt.length<=250?q.prompt:type;
        if(q.prompt.length>250)slide.check_question=q.prompt;
        lines=q.kind==='tf'?[tr('True','Verdadero'),tr('False','Falso')]:[...q.choices,...items];
        if(targets.length&&['sort','match','image_match','label'].includes(kind))slide.bank=targets.slice();
        else if(targets.length)lines.push(targets.join('  ·  '));
        if(!lines.length)lines=[tr('Think, then share your answer.','Piensa y comparte tu respuesta.')];
        solution=q.answer;
      }else if(kind==='match'&&term.length>=2){
        lines=term.map(t=>t.term);
        slide.bank=term.map(t=>t.definition).reverse();
        solution=term.map(t=>t.definition).join('\n');
        slide.format='columns';
      }else if(kind==='order'&&unit.activity?.steps.length>1){
        const steps=unit.activity.steps.slice(0,5);
        lines=[...steps.slice(1),steps[0]];
        solution=steps.map((s,n)=>(n+1)+'. '+s).join('\n');
      }else if(kind==='short'&&unit.exit_ticket?.length){
        lines=[unit.exit_ticket[0].prompt];solution=unit.exit_ticket[0].answer;
      }else if(optionKinds.includes(kind)){
        if(check&&check.length<=250&&kind==='choice')slide.title=check;
        lines=kind==='tf'?[tr('True','Verdadero'),tr('False','Falso')]:['',''];
      }else if(kind==='image_match'){
        lines=['book','music','globe'];
        slide.bank=[tr('Music','Música'),tr('Earth','Tierra'),tr('Book','Libro')];
        solution=[slide.bank[2],slide.bank[0],slide.bank[1]].join('\n');
      }else if(kind==='sort'||kind==='match'){
        lines=kind==='sort'?[tr('Rain','Lluvia'),tr('Ice','Hielo'),tr('Snow','Nieve')]:[tr('Rain','Lluvia'),tr('Ice','Hielo')];
        slide.bank=[tr('Solid','Sólido'),tr('Liquid','Líquido')];
        solution=lines.map((_,n)=>slide.bank[n?0:1]).join('\n');
      }else if(kind==='label'){
        slide.diagram={type:'labeled-parts',nodes:['1','2','3'],labels:[]};
        lines=[tr('Takes in water','Absorbe agua'),tr('Supports leaves','Sostiene hojas'),tr('Captures light','Captura luz')];
        slide.bank=[tr('Leaf','Hoja'),tr('Root','Raíz'),tr('Stem','Tallo')];
        solution=[slide.bank[1],slide.bank[2],slide.bank[0]].join('\n');
      }else if(kind==='blank')lines=['____'];
      else if(kind==='creative')lines=[tr('Draw a model and explain it to a partner.','Dibuja un modelo y explícalo a un compañero.')];
      slide.bullets=lines;
      if(!open.has(kind))slide.solution=solution;
      d.close();insert(k,i,slide);
    }
    if(quiz.length){
      const select=pick(d,tr('Reuse a quiz question','Usar una pregunta de evaluación'),
        Object.fromEntries([['pick',tr('Choose a question…','Selecciona una pregunta…')],...quiz.map((q,n)=>[n,q.prompt])]),
        'pick',n=>{if(quiz[n])add(quiz[n].kind,quiz[n]);});
      select.className='reuse-question';
    }
    el(d,'p',tr('Choose a template. Edit the prompt, blocks and answer on the slide.','Elige una plantilla. Edita la consigna, los bloques y la respuesta.'));
    const grid=el(d,'div','','studio-grid');
    for(const [key,title] of Object.entries(kinds))button(grid,title,()=>{
      const sampleKey=key==='solve'?'short':key;
      const samples=doc.localActivitySamples||{};
      const sample=doc.localReplay&&Object.hasOwn(samples,sampleKey)?samples[sampleKey]:null;
      if(sample){
        const question=structuredClone(sample);
        if(key==='order'&&question.task_items.length>1)question.task_items.push(question.task_items.shift());
        add(key,question);
      }else add(key);
    });
    d.showModal();
  }
  function mount({box,frame,fields,style,slide,k,i,list,refresh,bar}){
    const rail=el(box,'div','','canvas-tools');
    const group=el(rail,'div','','studio-actions');
    const more=el(rail,'details','','studio-more');
    el(more,'summary',tr('Slide actions','Acciones de diapositiva')+' ▾');
    const menu=el(more,'div');
    more.addEventListener('focusout',e=>{if(e.relatedTarget&&!more.contains(e.relatedTarget))more.open=false;});
    function focus(target){jumpTo(target,'center');target.focus({preventScroll:true});}
    function set(name,value){
      if(!value)delete slide[name];else slide[name]=value;
      change();refresh();box.dispatchEvent(new Event('input'));
    }
    const answer=el(rail,'div','','answer-switch');
    if(slide.solution===undefined)answer.remove();
    if(slide.solution!==undefined){
      const show=value=>{
        frame.dataset.revealed=value?'1':'0';
        question.setAttribute('aria-pressed',String(!value));key.setAttribute('aria-pressed',String(value));refresh();
      };
      const question=button(answer,tr('Question','Pregunta'),()=>show(false));
      const key=button(answer,tr('Answer','Respuesta'),()=>show(true));
      question.setAttribute('aria-pressed','true');key.setAttribute('aria-pressed','false');
      rail.prepend(answer);
      box.hideAnswer=()=>show(false);
    }
    pick(style,tr('Content','Contenido'),formats,slide.format||'list',v=>set('format',v==='list'?null:v));
    pick(style,tr('Transition','Transición'),{none:tr('None','Ninguna'),fade:tr('Fade','Fundido'),push:tr('Push','Deslizar')},slide.transition||'none',v=>set('transition',v==='none'?null:v));
    if(slide.activity_type){
      el(style,'strong',kinds[slide.activity_type]);
      if(slide.bank){
        field(style,slide,'bank',tr('Answer options','Opciones'),true);
        el(style,'small',tr('Enter one answer per block in order. Copy each answer exactly from the options. Only sorting allows repeated answers.','Escribe una respuesta exacta por bloque, en orden. Solo la clasificación permite repetir respuestas.'));
      }
      if(!open.has(slide.activity_type))field(style,slide,'solution',tr('Answer to reveal','Respuesta para mostrar'));
      if(slide.activity_type==='image_match')el(style,'small',tr('Use one image name per block.','Usa un nombre de imagen por bloque.')+' '+artKeys.join(', '));
    }
    const tableHint=el(style,'small',tr('One row per block. Separate cells with |.','Una fila por bloque. Separa las celdas con |.'));
    tableHint.className='table-hint';
    button(group,tr('Text','Texto'),()=>{
      const edit=box.closest('.slides-group').querySelectorAll('.edit-slide')[i];
      if(!box.matches('.editing-slide'))edit.click();
      fields.querySelector('.slide-blocks > button').click();
    });
    function picker(mode){
      const art=mode==='art';
      const d=modal(art?tr('Choose an image','Elige una imagen'):tr('Shape','Forma'));
      if(art){
        const upload=el(el(d,'label',tr('Upload a picture · up to 8 MB','Subir una imagen · máximo 8 MB')),'input');
        upload.type='file';upload.accept='image/jpeg,image/png,image/webp';
        const hint=el(d,'small',tr('A compressed copy is saved in this lesson.','Se guardará una copia comprimida en esta clase.'));
        hint.setAttribute('role','status');
        upload.onchange=async()=>{
          const file=upload.files[0];if(!file)return;
          upload.disabled=true;
          try{
            if(file.size>8*1024*1024||!['image/jpeg','image/png','image/webp'].includes(file.type))throw Error();
            const bitmap=await createImageBitmap(file);
            const canvas=document.createElement('canvas');canvas.width=640;canvas.height=480;
            const context=canvas.getContext('2d'),scale=Math.min(640/bitmap.width,480/bitmap.height);
            context.fillStyle='white';context.fillRect(0,0,640,480);
            const w=scale*bitmap.width,h=scale*bitmap.height;
            context.drawImage(bitmap,(640-w)/2,(480-h)/2,w,h);bitmap.close();
            let photo='';
            for(const quality of [.82,.65,.48,.3,.18]){
              photo=canvas.toDataURL('image/jpeg',quality).split(',')[1];
              if(photo.length<=48000)break;
            }
            if(!d.open)return;
            const size=new TextEncoder().encode(JSON.stringify(getData()).replaceAll('/','\\/')).length;
            if(!photo||photo.length>48000||size-(slide.photo?.length||0)+photo.length*1.08>396000){
              hint.textContent=tr('This picture exceeds the lesson size limit. Try a simpler image.','Se supera el límite de la clase. Prueba una imagen más sencilla.');
              return;
            }
            if(slide.diagram&&!confirm(tr('Replace this diagram?','¿Reemplazar este diagrama?')))return;
            delete slide.art;delete slide.shape;delete slide.diagram;
            set('photo',photo);d.close();render();
          }catch{
            hint.textContent=tr('Use a readable JPG, PNG or WebP up to 8 MB.','Usa una imagen JPG, PNG o WebP de hasta 8 MB.');
          }finally{upload.disabled=false;upload.value='';}
        };
      }
      const reset=button(d,art?tr('Automatic image','Imagen automática'):tr('No shape','Sin forma'),()=>{if(art)delete slide.photo;set(mode,null);d.close();if(art)render();});
      function select(key){
        if(slide.diagram&&!confirm(tr('Replace the diagram on this slide?','¿Reemplazar el diagrama de esta diapositiva?')))return;
        delete slide.diagram;
        if(art){delete slide.shape;delete slide.photo;}
        set(mode,key);d.close();render();
      }
      if(art)savedArtGrid(d,slide,deckArtwork(slide,labels.slide),select,'art-grid');
      else {
        const grid=el(d,'div','','studio-grid');
        for(const [key,title] of Object.entries(shapes)){
          const b=button(grid,title,()=>select(key));
          b.setAttribute('aria-pressed',String(slide[mode]===key));
          const glyph=el(b,'i','','slide-shape');glyph.dataset.shape=key;b.prepend(glyph);
        }
      }
      d.showModal();reset.focus();
    }
    button(group,tr('Images','Imágenes'),()=>picker('art'));
    button(group,tr('Shape','Forma'),()=>picker('shape'));
    button(group,tr('Table','Tabla'),()=>{
      set('format','table');
      const format=style.querySelectorAll('select')[2];format.value='table';
      focus(fields.querySelector('.block-row textarea'));
    });
    button(group,tr('Video','Video'),()=>focus(fields.querySelector('input[type=url]')));
    const objects=media=>ChalkLayers.studio({slide,frame,doc,getData,change,refresh,media,render});
    button(group,tr('Objects','Objetos'),()=>objects(false));
    button(group,tr('Media','Multimedia'),()=>objects(true));
    reader(group,frame);
    button(group,tr('Teacher notes','Notas docentes'),()=>{
      const d=modal(tr('Teacher notes','Notas docentes'));
      el(d,'p',(i+1)+' / '+list.length+' · '+slide.title);
      const input=el(d,'textarea');input.maxLength=3000;input.rows=7;input.value=slide.notes;
      input.setAttribute('aria-label',tr('Speaker notes','Notas del docente'));
      const bound=fields.querySelector('.speaker-field');
      input.oninput=()=>{bound.value=input.value;bound.dispatchEvent(new Event('input',{bubbles:true}));};
      const actions=el(d,'div','','actions');
      button(actions,tr('Download notes PDF','Descargar notas PDF'),()=>{
        d.close();
        run(tr('Saving…','Guardando…'),async()=>{await save();location.assign(root+'export/'+doc.id+'?format=pdf&scope=notes');});
      });
      button(actions,tr('Done','Listo'),()=>d.close(),'primary');
      d.showModal();input.focus();
    });
    button(menu,tr('Copy slide','Copiar diapositiva'),()=>{
      copied=structuredClone(slide);more.open=false;
      editor.querySelectorAll('.paste-slide').forEach(b=>b.disabled=b.dataset.full==='1');
      notify(tr('Copied. Paste after any slide in this editor.','Copia lista. Pega después de cualquier diapositiva en este editor.'));
    });
    const paste=button(menu,tr('Paste slide','Pegar diapositiva'),()=>insert(k,i,structuredClone(copied)),'soft paste-slide');
    paste.dataset.full=list.length>=60?'1':'0';paste.disabled=!copied||list.length>=60;
    button(menu,slide.skip?tr('Show in presentation','Mostrar al presentar'):tr('Skip slide','Omitir diapositiva'),()=>{
      set('skip',!slide.skip);render();
    }).disabled=!slide.skip&&list.filter(s=>!s.skip).length===1;
    box.dataset.skipped=slide.skip?'1':'0';
    // Reuse the canonical actions so menu items and keyboard operations share one history.
    for(const b of [...bar.querySelectorAll('button')].slice(2)){
      if(slide.skip&&b.textContent===tr('Start here','Presentar desde aquí'))b.disabled=true;
      if((slide.activity_type||slide.free_canvas)&&[tr('Regenerate','Regenerar'),tr('Edit with AI','Editar con IA')].includes(b.textContent))b.remove();
      else menu.append(b);
    }
    const duplicate=[...menu.children].find(b=>b.textContent===tr('Duplicate','Duplicar'));
    if(duplicate)group.append(duplicate);
    const start=[...menu.children].find(b=>b.textContent===tr('Start here','Presentar desde aquí'));
    if(start)group.append(start);
  }
  return {create,activities,mount,stop,reader,kinds};
}
