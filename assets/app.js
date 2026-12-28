'use strict';
const $ = s => document.querySelector(s);
const {root, user} = document.body.dataset;
const tr = (en,es) => document.documentElement.lang==='es'?es:en;
const busy = $('#busy');
busy.oncancel = e => e.preventDefault();
// Keep the compact navigation and action menus keyboard-accessible.
const navToggle=$('.nav-toggle');
if(navToggle || $('.account details')){
  const nav=$('#teacher-nav');
  if(navToggle)navToggle.onclick=()=>toggleNavigation(!nav.classList.contains('open'));
  function toggleNavigation(open){
    navToggle.setAttribute('aria-expanded',String(open));
    nav.classList.toggle('open',open);
    if(open)nav.querySelector('a').focus({preventScroll:true});
  }
  function dismissMenus(event){
    const escape=event.key==='Escape';
    if(navToggle && nav.classList.contains('open')&&(escape||(!nav.contains(event.target)&&!navToggle.contains(event.target)))){
      toggleNavigation(false);
      if(escape)navToggle.focus();
    }
    for(const menu of document.querySelectorAll('.account details[open],.library-menu[open]')){
      if(escape||!menu.contains(event.target)){
        menu.open=false;
        if(escape)menu.querySelector('summary').focus();
      }
    }
  }
  document.addEventListener('click',dismissMenus);
  document.addEventListener('focusin',dismissMenus);
  document.addEventListener('keydown',event=>{if(event.key==='Escape')dismissMenus(event);});
}
let toastTimer;
function notify(text) {
  const toast = $('#toast');
  toast.textContent = text;
  toast.hidden = false;
  clearTimeout(toastTimer);
  toastTimer = setTimeout(()=>toast.hidden=true,6000);
}
const errors = {
  fixture:tr('No saved local response matches this request. Try Water cycle, Grade 2 or 3, or a smaller question or slide count. No AI request was sent.','No hay una respuesta local para esta solicitud. Prueba Ciclo del agua, grado 2 o 3, o reduce la cantidad de preguntas o diapositivas. No se envió una solicitud de IA.'),
  language:tr('Choose lessons in the same language.','Elige clases en el mismo idioma.'),
  seriesSize:tr('This series is too large. Choose fewer lessons.','Esta serie es demasiado extensa. Elige menos clases.'),
  source:tr('Could not extract readable text. Try a smaller text-based file, a direct article URL, or paste the text.','No fue posible extraer texto. Prueba un archivo de texto más pequeño, una URL directa o pega el texto.'),
  captcha:tr('Reload the page to complete the verification.','Recarga la página para completar la verificación.'),
  diagram:tr('Use 2–6 nodes and either one label per node or none. Limit each to 32 characters.',
    'Usa de 2 a 6 elementos y una etiqueta por elemento o ninguna. Máximo 32 caracteres por texto.'),
  video:tr('Enter a YouTube video link or clear the field.','Escribe un enlace de video de YouTube o borra el campo.'),
  options:tr('Use the indicated number of choices, one per line.','Escribe la cantidad indicada de opciones, una por línea.'),
  session:tr('Session expired. Sign in again in another tab.','Sesión expirada. Vuelve a entrar en otra pestaña.'),
  invalid:tr('Fill in every required field. Keep titles under 251 and text fields under 3,001 characters.','Completa todos los campos obligatorios. Máximo 250 caracteres por título y 3000 por texto.'),
  missing:tr('Resource unavailable.','Recurso no disponible.'),
  limit:tr('Generation limit reached. See Upgrade for plan options.','Has alcanzado tu límite. Consulta Mejorar plan.'),
  rate:tr('Another generation is running or you are going too fast. Wait a minute.','Hay otra solicitud en curso o demasiadas solicitudes. Espera un minuto.'),
  conflict:tr('This resource changed in another tab. Copy your changes before reloading.','Otro editor cambió el recurso. Copia tus cambios antes de recargar.'),
  timeout:tr('Generation timed out. Try a shorter request.','Se agotó el tiempo. Prueba con una solicitud más corta.'),
  key:tr('The AI key is missing or invalid. Contact the administrator.','Falta la clave de IA o es inválida. Contacta con administración.'),
  busy:tr('The AI provider is at capacity or out of credit. Try later.','El proveedor de IA está saturado o sin saldo. Inténtalo más tarde.'),
  provider:tr('AI unavailable. Ask the administrator to check the provider and model.','IA no disponible. Solicita que se revisen el proveedor y el modelo.'),
  format:tr('The AI response failed validation. Your settings are still here. No Planea tu Clase generation credit was used, but the AI provider may bill for its response.','La respuesta de IA no pasó la validación. Tus ajustes siguen aquí. No se descontó un crédito de Planea tu Clase, pero el proveedor podría cobrar por su respuesta.'),
  length:tr('The provider reached its output limit before finishing. Reduce the requested size or ask your administrator to raise the generation limit.','El proveedor alcanzó el límite de salida. Reduce el tamaño o pide al administrador aumentar el límite de generación.'),
  server:tr('Unable to complete the request. Check the connection and try again.','No se pudo completar la solicitud. Revisa tu conexión e inténtalo de nuevo.')
};
async function generationResult(response) {
  const reader=response.body.getReader(), decoder=new TextDecoder();
  const draft=document.createElement('section');
  draft.className='writing-preview';
  const card=document.createElement('article'), strip=document.createElement('nav');
  function preview(item){
    if(!draft.isConnected){draft.append(card,strip);busy.append(draft);}
    busy.querySelector('b').textContent=tr('Writing slide ','Escribiendo diapositiva ')+item.number+' / '+item.total;
    busy.querySelector('small').textContent=tr('Draft · checking before saving','Borrador · revisando antes de guardar');
    const b=document.createElement('button');
    b.type='button';b.textContent=item.number;b.title=item.title;
    b.onclick=()=>{
      card.replaceChildren();
      const heading=document.createElement('h3');heading.textContent=item.title;card.append(heading);
      for(const text of item.bullets){const p=document.createElement('p');p.textContent=text;card.append(p);}
      for(const child of strip.children)child.setAttribute('aria-pressed',String(child===b));
      strip.scrollLeft=b.offsetLeft-strip.clientWidth/2;
    };
    strip.append(b);b.click();
  }
  const messages={
    preparing:tr('Preparing your brief…','Preparando tu solicitud…'),
    generating:tr('Drafting with AI…','Creando con IA…'),
    writing:tr('Writing content','Redactando contenido'),
    checking:tr('Checking the draft…','Verificando el borrador…'),
    retrying:tr('Correcting the draft…','Corrigiendo el borrador…'),
    saving:tr('Saving your resource…','Guardando tu recurso…')
  };
  let buffer='';
  try {
    while(true){
      const {done,value}=await reader.read();
      buffer+=decoder.decode(value,{stream:!done});
      const lines=buffer.split('\n');
      buffer=lines.pop();
      for(const line of lines){
        if(!line.trim())continue;
        const item=JSON.parse(line);
        if(item.event==='result'||item.event==='error')return item;
        if(item.event==='retrying'){draft.remove();strip.replaceChildren();}
        if(item.event==='slide')preview(item);
        if(item.event==='writing'&&draft.isConnected)continue;
        if(Object.hasOwn(messages,item.event)){
          busy.querySelector('b').textContent=messages[item.event];
          busy.querySelector('small').textContent=item.bytes?(item.bytes/1024).toFixed(1)+' KB':'';
        }
      }
      if(done)throw new Error(errors.server);
    }
  } finally {draft.remove();reader.releaseLock();}
}
async function api(payload) {
  if(user==='0'){
    storeDraft();
    location.assign(root+'register');
    throw new Error(errors.session);
  }
  const stream=['create','outline','replace','revise','add_song'].includes(payload.action)&&window.ReadableStream;
  const res=await fetch(root+'api',{method:'POST',headers:{
    'Content-Type':'application/json','X-CSRF-Token':$('meta[name=csrf]').content,
    Accept:stream?'application/x-ndjson':'application/json'
  },body:JSON.stringify(payload)});
  const data=res.headers.get('Content-Type')?.includes('application/x-ndjson')?await generationResult(res):await res.json();
  if(!res.ok || data.error) throw new Error(errors[data.error]||errors.server);
  return data;
}
async function run(label,task) {
  if(busy.open) return;
  busy.querySelector('b').textContent=label;
  busy.querySelector('small').textContent='';
  busy.showModal();
  try { await task(); }
  catch(err) { notify(Object.values(errors).includes(err.message)?err.message:errors.server); }
  finally { busy.close(); }
}
const creating=tr('Building your resource…','Creando tu recurso…');
const saving=tr('Saving changes…','Guardando cambios…');
const form=$('#create');
const draftKey=root+'draft';
// Until the teacher chooses an output language, new resources follow the UI.
let resourceLanguageChosen=false;
function storeDraft() {
  if(!form) return;
  try {
    const submitted=new FormData(form);
    const values=Object.fromEntries(submitted);
    if(!resourceLanguageChosen)delete values.language;
    for(const box of form.querySelectorAll('input[type=checkbox][name]:not(:disabled)')){
      if(!box.checked && box.name!=='quiz_types[]')values[box.name]='';
    }
    values.quiz_types=submitted.getAll('quiz_types[]');
    delete values['quiz_types[]'];
    delete values.csrf;
    sessionStorage.setItem(draftKey,JSON.stringify({...values,user,step:form.dataset.step}));
  } catch {}
}
$('.locale').addEventListener('submit',event=>{
  if(event.submitter?.getAttribute('aria-pressed')==='true'){
    event.preventDefault();
    return;
  }
  if(form && $('#hero-topic')?.value.trim())form.elements.topic.value=$('#hero-topic').value;
  storeDraft();
});
async function sourceText(file,url) {
  let text='';
  if(file && file.name.toLowerCase().endsWith('.pdf')) {
    if(file.size>10*1024*1024) throw new Error(errors.source);
    try {
      const pdfjs=await import(root+'assets/pdf-source.mjs');
      pdfjs.GlobalWorkerOptions.workerSrc=root+'assets/pdf-source-worker.mjs';
      const document=await pdfjs.getDocument({data:await file.arrayBuffer(),isEvalSupported:false,disableFontFace:true}).promise;
      try { for(let i=1;i<=Math.min(document.numPages,80)&&text.length<10000;i++){
        const page=await document.getPage(i); const content=await page.getTextContent();
        text+=content.items.map(item=>item.str+(item.hasEOL?'\n':' ')).join('')+'\n';
      }} finally {await document.destroy();}
    } catch {throw new Error(errors.source);}
  } else {
    const payload=new FormData(); if(file)payload.append('file',file);else payload.append('url',url);
    const response=await fetch(root+'source-import',{method:'POST',headers:{'X-CSRF-Token':$('meta[name=csrf]').content},body:payload});
    const data=await response.json(); if(!response.ok||!data.text) throw new Error(errors[data.error]||errors.source);
    text=data.text;
  }
  if(!text.trim()) throw new Error(errors.source);
  return Array.from(text.trim()).slice(0,10000).join('');
}
if(form) {
  const fields=form.elements;
  const quick=$('#quick-plan');
  const settings=$('#plan-settings');
  let started=false;
  function markStarted(){
    if(user==='0' || started || !fields.topic.value.trim())return;
    started=true;
    api({action:'plan-start'}).catch(()=>{started=false;});
  }
  fields.topic.addEventListener('input',markStarted);
  const continuation=$('#continue-plan');
  let advanced=!!continuation || (fields.type.value==='lesson' && !!fields.subject.value);
  settings.onclick=()=>{
    advanced=true;
    if(document.body.dataset.user==='0')$('#type-switch').hidden=true;
    showStep(1);
    fields.subject.focus();
  };
  fields.language.addEventListener('change',()=>{resourceLanguageChosen=true;});
  let draftStep=1;
  if(fields.illustration_style){
    const previewStyle=()=>{
      const style=fields.illustration_style.value;
      for(const sample of form.querySelectorAll('[data-style-example]')) sample.hidden=style!=='auto'&&style!==sample.dataset.styleExample;
    };
    fields.illustration_style.onchange=previewStyle;
    form.addEventListener('reset',()=>queueMicrotask(previewStyle));
    window.addEventListener('pageshow',previewStyle);
    previewStyle();
  }
  for(const option of form.querySelectorAll('[name=resource_theme]')){
    option.addEventListener('change',()=>{
      if(option.checked&&fields.resource_font)fields.resource_font.value=option.dataset.themeFont;
    });
  }
  function custom(name) {
    const other=fields[name+'Text'];
    other.hidden=fields[name].value!=='other';
    other.required=!other.hidden;
  }
  try {
    const draft=JSON.parse(sessionStorage.getItem(draftKey));
    if(draft && (draft.user==='0'||draft.user===user)) {
      // One-sentence plans use readable names. The full planner stores option IDs.
      for(const name of ['grade','subject']){
        const value=draft[name], options=Array.from(fields[name].options);
        if(!value || options.some(option=>option.value===value))continue;
        const match=options.find(option=>option.text===value);
        draft[name]=match?.value??'other';
        if(!match)draft[name+'Text']=value;
      }
      resourceLanguageChosen=Boolean(draft.language);
      if(['2','3'].includes(draft.step))draftStep=Number(draft.step);
      for(const [k,v] of Object.entries(draft)) if(fields[k]) {if(fields[k].type==='checkbox')fields[k].checked=v==='yes';else fields[k].value=v;}
      if(Array.isArray(draft.quiz_types)&&draft.quiz_types.length) form.querySelectorAll('[name="quiz_types[]"]').forEach(box=>box.checked=draft.quiz_types.includes(box.value));
      $('.sources').open=Boolean(draft.source);
      if($('.objectives'))$('.objectives').open=Boolean(draft.objective);
    }
    sessionStorage.removeItem(draftKey);
  } catch {}
  for(const name of ['grade','subject']) {
    fields[name].onchange=()=>custom(name);
    custom(name);
  }
  const wizardTypes=['lesson','series','quiz'];
  const progress=form.querySelector('.create-progress'),stages=[...form.querySelectorAll('[data-create-stage]')];
  const back=$('#create-back'),next=$('#create-next'),generate=$('#create-generate');
  const checks=[...form.querySelectorAll('[name="quiz_types[]"]')];
  let step=1;
  function quizSelectionValid(){
    const invalid=fields.type.value==='quiz'&&!checks.some(box=>box.checked);
    $('#quiz-type-message').textContent=invalid?tr('Select at least one question type.','Selecciona al menos un tipo de pregunta.'):'';
    if(invalid)checks[0].focus();
    return !invalid;
  }
  function showStep(value,scroll=false){
    const wizard=wizardTypes.includes(fields.type.value);
    step=wizard?value:1;
    const simple=fields.type.value==='lesson' && step===1 && !advanced;
    form.classList.toggle('quick-lesson',simple);
    quick.hidden=settings.hidden=!simple;
    fields.subject.required=!simple;
    progress.hidden=!wizard||simple;
    form.dataset.step=step;
    for(const panel of stages) panel.hidden=wizard?Number(panel.dataset.createStage)!==step:Number(panel.dataset.createStage)===3;
    for(const button of progress.querySelectorAll('[data-create-go]')){
      const n=Number(button.dataset.createGo);
      button.disabled=n>=step;
      if(n===step)button.setAttribute('aria-current','step');else button.removeAttribute('aria-current');
    }
    back.hidden=!wizard||step===1;next.hidden=!wizard||step===3||simple;generate.hidden=wizard&&step!==3;
    if(scroll){
      const target=step===1 ? $('#topic-label') : form.querySelector('[data-create-stage="'+step+'"] h2');
      if(target){
        target.tabIndex=-1;
        target.focus({preventScroll:true});
      }
      form.scrollIntoView({block:'start'});
    }
  }
  function validateStep(){
    if(step===1&&!fields.topic.value.trim()){
      fields.topic.focus();notify(tr('Enter a topic to continue.','Escribe un tema para continuar.'));return false;
    }
    if(step===2&&!quizSelectionValid())return false;
    for(const panel of stages.filter(panel=>!panel.hidden)){
      for(const field of panel.querySelectorAll('input, select, textarea')){
        if(!field.checkValidity()){if(field.closest('details'))field.closest('details').open=true;field.reportValidity();return false;}
      }
    }
    return true;
  }
  checks.forEach(box=>box.addEventListener('change',quizSelectionValid));
  back.onclick=()=>showStep(step-1,true);
  next.onclick=()=>{if(validateStep())showStep(step+1,true);};
  progress.querySelectorAll('[data-create-go]').forEach(button=>button.onclick=()=>showStep(Number(button.dataset.createGo),true));
  form.addEventListener('invalid',event=>{
    const containing=event.target.closest('[data-create-stage]');
    if(wizardTypes.includes(fields.type.value) && containing?.hidden)showStep(Number(containing.dataset.createStage),true);
    if(event.target.closest('details'))event.target.closest('details').open=true;
  },true);
  const lengths={lesson:'10',series:'3'};
  if(new URLSearchParams(location.search).get('game')==='1')fields.type.value='flashcards';
  const typeSwitch=$('#type-switch');
  if(typeSwitch){
    const options=$('#resource-types');
    typeSwitch.hidden=false;
    typeSwitch.onclick=()=>typeSwitch.setAttribute('aria-expanded',String(typeSwitch.getAttribute('aria-expanded')!=='true'));
    const collapseTypes=()=>{
      if(!typeSwitch.getClientRects().length)return;
      typeSwitch.setAttribute('aria-expanded','false');
      typeSwitch.focus({preventScroll:true});
    };
    options.addEventListener('click',event=>{if(event.target.name==='type'&&event.detail)collapseTypes();});
    options.addEventListener('keydown',event=>{if(event.key==='Escape')collapseTypes();});
  }
  let previousType=fields.type.value;
  function syncResourceType(){
    const type=fields.type.value,privateDraft=['email','comment'].includes(type),forLesson=['lesson','series'].includes(type);
    if(typeSwitch){
      typeSwitch.hidden=document.body.dataset.user==='0' && (type!=='lesson'||advanced);
      const choice=form.querySelector('.type:has(input:checked)');
      typeSwitch.querySelector('span').replaceChildren(choice.querySelector('img').cloneNode(),choice.querySelector('b').textContent);
    }
    for (const group of form.querySelectorAll('[data-for-types]')) {
      group.hidden=!group.dataset.forTypes.split(' ').includes(type);
      for (const control of group.querySelectorAll('input,select,textarea,button')) control.disabled=group.hidden;
    }
    if(previousType!==type){
      if(Object.hasOwn(lengths,previousType))lengths[previousType]=fields.slide_count.value;
      if(forLesson)fields.slide_count.value=lengths[type];
      previousType=type;
    }
    fields.slide_count.max=type==='series'?10:35;
    fields.slide_count.placeholder=type==='series'?'3':'10';
    if(type==='series'&&Number(fields.slide_count.value)>10) fields.slide_count.value=10;
    $('#include-song').hidden=!forLesson;fields.song.disabled=!forLesson;
    $('#communication-hint').hidden=!privateDraft;$('#idea').hidden=privateDraft;$('.topic-examples').hidden=privateDraft;
    $('#topic-label').textContent=privateDraft?tr('Situation or evidence','Situación o evidencia'):tr('Topic','Tema');
    fields.topic.placeholder=privateDraft?tr('Describe the purpose, observed strengths and next steps (no student names).','Describe el propósito, fortalezas observadas y siguientes pasos (sin nombres).'):tr('What would you like to teach?','¿Qué quieres enseñar?');
    if(privateDraft) $('.sources').open=true;
    $('#create-refine-title').textContent=type==='quiz'?tr('Set up your quiz','Configura tu evaluación'):tr('Refine your resource','Ajusta tu recurso');
    progress.querySelector('[data-create-go="2"] b').textContent=type==='quiz'?tr('Setup','Configuración'):tr('Refine','Ajustes');
    showStep(1);
    quizSelectionValid();
  }
  form.querySelectorAll('[name=type]').forEach(radio=>radio.addEventListener('change',syncResourceType));syncResourceType();
  if(draftStep>1){
    advanced=true;
    showStep(draftStep,true);
  }
  if(continuation){
    const previous=JSON.parse(continuation.dataset.plan);
    fields.type.value='lesson';
    syncResourceType();
    for(const key of ['subject','grade']){
      const match=[...fields[key].options].find(option=>option.text===previous[key]);
      fields[key].value=match?.value??'other';
      fields[key+'Text'].value=match?'':previous[key];
      custom(key);
    }
    fields.language.value=previous.language;
    resourceLanguageChosen=true;
    fields.duration.value=previous.duration;
    fields.objective.value=previous.objective;
    fields.objective.closest('details').open=true;
    fields.topic.value=tr('Next lesson after ','Siguiente clase después de ')+previous.title;
    fields.source_resource.value=previous.id;
    fields.topic.focus();
  }
  fields.source_resource?.addEventListener('change',()=>{
    const selected=fields.source_resource.selectedOptions[0];
    if(!selected.value)return;
    fields.topic.value=selected.dataset.topic;
    fields.topic.dispatchEvent(new Event('input'));
    for(const name of ['subject','grade']){
      const option=[...fields[name].options].find(option=>option.text===selected.dataset[name]);
      fields[name].value=option?.value??'other';
      fields[name+'Text'].value=option?'':selected.dataset[name];
      custom(name);
    }
    fields.language.value=selected.dataset.language;
    resourceLanguageChosen=true;
    fields.standard.value=selected.dataset.standard;
  });
  document.querySelectorAll('[data-topic-example]').forEach(chip=>chip.onclick=()=>{fields.topic.value=chip.dataset.topicExample;fields.topic.dispatchEvent(new Event('input'));fields.topic.focus();});
  const sampleButton=$('#local-use-sample');
  if(sampleButton)sampleButton.onclick=()=>{
    const type=fields.type.value;
    const spanish=fields.language.value==='es';
    fields.topic.value=spanish?'Ciclo del agua':'Water cycle';
    fields.subject.value=sampleButton.dataset.science;
    fields.grade.value='4'; // grade 3, after Preschool and Kindergarten
    custom('subject');custom('grade');
    fields.objective.value='';fields.source.value='';
    if(fields.outline)fields.outline.value='';
    if(fields.key_terms)fields.key_terms.value='';
    if(fields.standard)fields.standard.value='';
    if(fields.template)fields.template.value=type==='worksheet'?'reading_comprehension':'mixed';
    if(fields.slide_count)fields.slide_count.value=type==='series'?'3':'10';
    if(fields.unit_count)fields.unit_count.value='3';
    if(fields.question_count)fields.question_count.value='10';
    if(fields.worksheet_count)fields.worksheet_count.value='5';
    if(fields.illustration_style)fields.illustration_style.value='auto';
    if(fields.resource_theme)fields.resource_theme.value='lagoon';
    if(fields.resource_font)fields.resource_font.value='modern';
    if(fields.activity_slides)fields.activity_slides.checked=['lesson','series'].includes(type);
    if(fields.song)fields.song.checked=['lesson','series'].includes(type);
    checks.forEach(box=>box.checked=box.value!=='poll');
    quizSelectionValid();
    fields.topic.dispatchEvent(new Event('input'));
    fields.topic.focus();
  };
  const onboarding=$('#onboarding-card');
  if(onboarding){
    const key=root+'onboarding-dismissed-'+onboarding.dataset.onboardingUser;
    try{onboarding.hidden=localStorage.getItem(key)==='1';}catch{}
    onboarding.querySelector('.onboarding-dismiss').onclick=()=>{onboarding.hidden=true;try{localStorage.setItem(key,'1');}catch{}};
    onboarding.querySelectorAll('[data-resource-select]').forEach(pill=>pill.onclick=()=>{
      const radio=form.querySelector('[name="type"][value="'+pill.dataset.resourceSelect+'"]');
      if(radio){radio.checked=true;radio.dispatchEvent(new Event('change',{bubbles:true}));radio.focus({preventScroll:true});form.scrollIntoView({block:'start'});}
    });
  }
  const ideas=[
    [tr('The water cycle','El ciclo del agua'),12,6],
    [tr('Fractions in a recipe','Fracciones en una receta'),8,5],
    [tr('Life in ancient Egypt','La vida en el antiguo Egipto'),6,7],
    [tr('How plants turn sunlight into food','Cómo las plantas convierten la luz en alimento'),1,8],
    [tr('Finding the main idea in a short story','La idea principal de un cuento'),7,4]
  ];

  async function importSource(file,url) {
    fields.source.value=await sourceText(file,url);
    notify(tr('Source text imported. Review it before generating.','Texto importado. Revísalo antes de generar.'));
  }
  $('#source-file')?.addEventListener('change',event=>{const file=event.target.files[0];if(file)run(creating,()=>importSource(file,''));});
  $('#source-fetch')?.addEventListener('click',()=>{const url=$('#source-url').value.trim();if(url)run(creating,()=>importSource(null,url));});

  let i=0;
  $('#idea').onclick=()=>applyIdea(ideas[i++%ideas.length]);
  function applyIdea([topic,subject,grade]) {
    fields.topic.value=topic;
    fields.topic.dispatchEvent(new Event('input'));
    if(!fields.subject.value||fields.subject.dataset.suggested===fields.subject.value) {
      fields.subject.value=subject;
      fields.subject.dataset.suggested=String(subject);
    }
    if(!fields.grade.value||fields.grade.dataset.suggested===fields.grade.value) {
      fields.grade.value=grade;
      fields.grade.dataset.suggested=String(grade);
    }
  }
  const starter=$('.lesson-starter');
  if(starter){
    const topic=$('#hero-topic');
    topic.value=fields.topic.value;
    fields.topic.addEventListener('input',()=>{topic.value=fields.topic.value;});
    starter.querySelectorAll('[data-idea]').forEach(button=>{
      button.onclick=()=>{
        applyIdea(ideas[button.dataset.idea]);
        topic.value=fields.topic.value;
        topic.focus();
      };
    });
    starter.onsubmit=event=>{
      event.preventDefault();
      if(topic.value.trim())fields.topic.value=topic.value.trim();
      showStep(1,true);
      form.querySelector('[name=type]:checked')?.focus({preventScroll:true});
    };
  }
  document.querySelectorAll('.signin, a[data-keep-draft]').forEach(link=>{
    link.addEventListener('click',()=>{
      const topic=$('#hero-topic')?.value.trim();
      if(topic)fields.topic.value=topic;
      storeDraft();
    });
  });
  function briefData(){
    const submitted=new FormData(form);
    const data=Object.fromEntries(submitted);
    delete data['quiz_types[]'];
    if(data.type==='quiz')data.quiz_types=submitted.getAll('quiz_types[]');
    if(data.type==='worksheet') data.question_count=data.worksheet_count;
    delete data.worksheet_count;
    for(const name of ['grade','subject']) data[name]=data[name]==='other'?data[name+'Text']:fields[name].selectedOptions[0].text;
    if(!fields.subject.value) data.subject=data.language==='es'?'Interdisciplinaria':'Cross-curricular';
    if(continuation && fields.source_resource.value) data.follow_up=true;
    if(!quick.hidden) data.slide_count=Math.max(3,Math.min(12,Math.round(Number(data.duration)/5)));
    delete data.csrf;
    return data;
  }
  $('#draft-outline')?.addEventListener('click',()=>{
    if(!validateStep())return;
    run(creating,async()=>{
      const plan=await api({...briefData(),action:'outline'});
      fields.outline.value=plan.outline;
      if(!fields.key_terms.value.trim())fields.key_terms.value=plan.key_terms;
      document.querySelectorAll('[data-left]').forEach(n=>n.textContent=plan.remaining);
      notify(tr('Review the outline before continuing.','Revisa el esquema antes de continuar.'));
    });
  });
  form.onsubmit=event=>{
    event.preventDefault();
    if(user==='0'){
      storeDraft();
      location.assign(root+'register');
      return;
    }
    markStarted();
    if(!quick.hidden && !validateStep())return;
    if(quick.hidden && wizardTypes.includes(fields.type.value)&&step!==3){
      if(validateStep())showStep(step+1,true);
      return;
    }
    if(!quizSelectionValid())return;
    const data=briefData();
    run(creating,async()=>{
      if(data.video_url) {
        const id=ChalkCloud.videoId(data.video_url);
        if(!id)throw new Error(errors.video);
        if(['lesson','series'].includes(data.type))data.video_id=id;
        else if(!data.source.trim())throw new Error(errors.source);
      }
      delete data.video_url;
      const result=await api({...data,action:'create'});
      location.assign(root+'edit/'+result.id+(result.cached?'?cached=1':''));
    });
  };
}
const libraryUpdate=tr('Updating library…','Actualizando biblioteca…');
$('#new-folder')?.addEventListener('click',()=>{
  const name=prompt(tr('Folder name (up to 80 characters)','Nombre de carpeta (máximo 80 caracteres)'))?.trim();
  if(!name)return;
  run(libraryUpdate,async()=>{
    await api({action:'folder',name});location.reload();
  });
});
const filing=$('#filing');
if(filing)filing.onclose=()=>{
  if(filing.returnValue!=='move')return;
  const folder=Number(filing.querySelector('select').value);
  run(libraryUpdate,async()=>{
    await api({action:'move',id:filing.dataset.id,folder});location.reload();
  });
};
document.querySelectorAll('[data-action]').forEach(button=>{
  button.onclick=()=>{
    const {action}=button.dataset;
    const {id,version,folder}=button.closest('[data-id]').dataset;
    const menu=button.closest('.library-menu');
    if(menu)menu.open=false;
    if(action==='move'){
      filing.dataset.id=id;filing.returnValue='';
      filing.querySelector('select').value=folder;
      filing.showModal();return;
    }
    let name;
    if(action==='rename'){
      name=prompt(tr('Resource title','Título del recurso'),button.closest('article').querySelector('h2').textContent)?.trim();
      if(!name)return;
    }
    if(action==='delete'&&!confirm(tr('Permanently delete this resource?','¿Eliminar el recurso permanentemente?'))) return;
    run(libraryUpdate,async()=>{
      const result=await api({action,id,version:Number(version),name});
      if(result.id) location.assign(root+'edit/'+result.id);
      else location.reload();
    });
  };
});
const resourceIllustrations=new Set(['lesson','worksheet','quiz','series','booklet','organiser','poster','rubric','flashcards','reading','song','email','comment']);
function resourceIconName(container,heading=null) {
  if(container.dataset.sectionIcon||heading?.dataset.sectionIcon)return container.dataset.sectionIcon||heading.dataset.sectionIcon;
  const id=container.id;
  const extra={pages:'booklet',sections:'organiser',panels:'poster',criteria:'rubric',cards:'flashcards',levels:'reading',verses:'song',messages:'email',comments:'comment',vocabulary:'book',alignment:'target',support_plan:'hands'};
  if(id.startsWith('extra-'))return extra[id.split('-')[1]]||'book';
  if(id==='resource-title')return 'book';
  if(id==='export')return 'download';
  if(id==='worksheet'||id==='quiz')return id;
  if(/^slide-/.test(id))return 'slide';
  if(/^(worksheet|quiz)-/.test(id))return 'question';
  const section={lesson:'lesson',slides:'slide',objectives:'target',hook:'spark',vocabulary:'book',activity:'hands',music:'song',exit:'exit-ticket'};
  return section[id.split('-')[0]]||'book';
}
function resourceIconElement(name) {
  if(resourceIllustrations.has(name)) {
    const image=document.createElement('img');
    image.className='resource-section-icon illustration';
    image.src=root+'assets/'+name+'.svg';
    image.alt='';
    image.setAttribute('aria-hidden','true');
    return image;
  }
  const svg=document.createElementNS('http://www.w3.org/2000/svg','svg');
  svg.setAttribute('class','icon resource-section-icon');
  svg.setAttribute('aria-hidden','true');
  const use=document.createElementNS(svg.namespaceURI,'use');
  use.setAttribute('href',root+'assets/icons.svg#'+name);
  svg.append(use);
  return svg;
}
function resourceIconLabel(parent,name,title) {
  const label=document.createElement('span');
  label.className='resource-section-label';
  label.textContent=title;
  parent.replaceChildren(resourceIconElement(name),label);
  return label;
}
// Keep collapsed content in the DOM so editing, validation and saving use the same fields.
function resourceFold(container, title, open, onToggle, heading=null) {
  const details=document.createElement('details');
  details.className='resource-fold';
  const summary=document.createElement('summary');
  resourceIconLabel(summary,resourceIconName(container,heading),title);
  const body=document.createElement('div');
  body.className='resource-fold-body';
  if(heading) heading.remove();
  body.append(...container.childNodes);
  details.append(summary,body);
  details.open=open;
  container.append(details);
  container.classList.add('fold-container');
  if(onToggle)details.addEventListener('toggle',()=>{if(details.isConnected)onToggle(details.open);});
  return details;
}
// Keep the original fields mounted so changing sections never discards a draft.
function lessonWorkspace(root,nav,initial,remember,refresh) {
  const editing=root.id==='editor';
  const panels=[...root.querySelectorAll(':scope > section')];
  const lessons=panels.filter(p=>p.matches('[id^="lesson-"],[data-section-icon=lesson]'));
  if(!lessons.length)return;
  root.classList.add('lesson-work');
  nav.classList.add('lesson-nav');
  const rail=document.createElement('div');
  rail.className='lesson-tabs';
  nav.prepend(rail);
  const pages=[];
  function tab(panel,slides,title){
    const b=document.createElement('button');
    b.type='button';b.textContent=title;
    rail.append(b);
    const page={panel,slides,b};
    pages.push(page);
    b.onclick=()=>{activate(page);nav.closest('.toolbar,.public-index').scrollIntoView({block:'start'});};
  }
  for(const p of panels){
    if(p.id==='export')continue;
    const i=lessons.indexOf(p);
    if(i<0){
      const name=p.querySelector('.resource-section-label')?.textContent||(p.id==='resource-assistant'?tr('Resource assistant','Asistente de recursos'):null);
      tab(p,null,name||tr('Settings','Ajustes'));continue;
    }
    const prefix=lessons.length>1?(i+1)+' · ':'';
    const slides=p.querySelector('.slides-group,.public-subsection:has(article)');
    tab(p,null,prefix+tr('Lesson plan','Plan de clase'));
    if(!slides)continue;
    tab(p,slides,prefix+tr('Slides','Diapositivas'));
    const body=slides.querySelector(':scope > details > .resource-fold-body');
    const items=[...body.querySelectorAll(':scope > .item,:scope > article')];
    const strip=document.createElement('div');
    strip.className='slide-strip';
    let dragging;
    strip.setAttribute('role','group');
    strip.setAttribute('aria-label',tr('Slides','Diapositivas'));
    body.prepend(strip);
    items.forEach((item,n)=>{
      const b=document.createElement('button');
      b.type='button';b.textContent=n+1;
      const label=item.querySelector('.resource-section-label');
      const sync=()=>{b.title=label.textContent;b.setAttribute('aria-label',b.title);};
      sync();item.addEventListener('input',sync);
      if(editing){
        const caption=document.createElement('span');
        const mini=document.createElement('div');
        mini.className='mini-slide';
        mini.setAttribute('aria-hidden','true');
        b.classList.toggle('is-skipped',item.dataset.skipped==='1');
        b.append(caption,mini);
        b.draggable=true;
        b.setAttribute('aria-keyshortcuts','ArrowLeft ArrowRight Alt+ArrowLeft Alt+ArrowRight');
        b.ondragstart=event=>{
          dragging=n;event.dataTransfer.effectAllowed='move';
          event.dataTransfer.setData('text/plain',String(n+1));
        };
        b.ondragend=()=>{dragging=undefined;};
        b.ondragover=event=>{if(dragging!==undefined)event.preventDefault();};
        b.ondrop=event=>{
          if(dragging===undefined)return;
          event.preventDefault();items[dragging].moveSlide(n);dragging=undefined;
        };
        b.onkeydown=event=>{
          const dir=event.key==='ArrowRight'?1:event.key==='ArrowLeft'?-1:0;
          if(!dir)return;
          event.preventDefault();
          if(event.altKey)item.moveSlide(n+dir);
          else strip.children[n+dir]?.click();
        };
        const update=()=>{
          caption.textContent=item.querySelector('.slide-heading').textContent||tr('Untitled','Sin título');
          const source=item.querySelector('.slide-face');
          if(!source||item.querySelector('.slide-frame').dataset.revealed==='1')return;
          const copy=source.cloneNode(true);
          for(const n of copy.querySelectorAll('a,button,.slide-check,.slide-head'))n.remove();
          for(const n of copy.querySelectorAll('[id]'))n.removeAttribute('id');
          copy.querySelector('.slide-copy').style.fontSize='4cqw';
          mini.replaceChildren(copy);
        };
        item.updateThumbnail=update;
        item.addEventListener('input',update);update();
      }
      strip.append(b);
      b.onclick=()=>{slides.selectItem(item);b.focus({preventScroll:true});};
      if(editing){
        const layout=item.querySelector('.slide-layout');
        const edit=document.createElement('button');
        edit.type='button';edit.className='soft edit-slide';
        edit.textContent=tr('Edit slide','Editar diapositiva');
        edit.setAttribute('aria-expanded','false');
        edit.onclick=()=>{
          const open=item.classList.toggle('editing-slide');
          item.rememberEditing(open);
          edit.setAttribute('aria-expanded',String(open));
          edit.textContent=open?tr('Done','Listo'):tr('Edit slide','Editar diapositiva');
          refresh();
        };
        layout.before(edit);
        if(item.wasEditing)edit.click();
      }
    });
    if(editing){
      const tools=document.createElement('div');
      tools.className='slide-tools';
      tools.append(...body.querySelectorAll('.edit-slide'),...body.querySelectorAll(':scope > button'));
      body.append(tools);
    }
    slides.selectItem=target=>{
      const selected=items.find(item=>item.contains(target))||slides.current||items[0];
      if(slides.current&&slides.current!==selected){
        slides.current.querySelectorAll('audio,video').forEach(n=>n.pause());
        slides.current.hideAnswer?.();
        slides.current.querySelector('.studio-more')?.removeAttribute('open');
        slides.current.stopReading?.();
      }
      slides.current=selected;
      items.forEach((item,n)=>{
        const active=item===selected;
        item.classList.toggle('work-away',!active);
        const b=strip.children[n];
        const edit=editing&&body.querySelector('.slide-tools').children[n];
        if(edit)edit.classList.toggle('work-away',!active);
        b.setAttribute('aria-pressed',String(active));
        if(active){
          item.querySelector('details').open=true;
          strip.scrollLeft=b.offsetLeft-strip.clientWidth/2+b.offsetWidth/2;
          strip.scrollTop=b.offsetTop-strip.clientHeight/2+b.offsetHeight/2;
          if(target.matches('input,textarea,select')&&!item.matches('.editing-slide'))edit?.click();
        }
      });
      remember(selected?.id||slides.id);refresh();
    };
  }
  function activate(page,target=page.slides||page.panel){
    const {panel,slides}=page;
    panels.forEach(p=>p.classList.toggle('work-away',p!==panel));
    pages.forEach(p=>p.b.setAttribute('aria-pressed',String(page===p)));
    if(page.b)rail.scrollLeft=page.b.offsetLeft+page.b.offsetWidth/2-rail.clientWidth/2;
    const fold=panel.querySelector(':scope > details.resource-fold');
    if(fold)fold.open=true;
    if(lessons.includes(panel)){
      const body=fold.querySelector(':scope > .resource-fold-body');
      for(const child of body.children){
        const deck=child.matches('.slides-group,.public-subsection:has(article)');
        child.classList.toggle('work-away',deck!==Boolean(slides));
        if(child===slides)child.querySelector('details').open=true;
      }
      panel.classList.toggle('deck-view',!!slides);
    }
    if(slides)slides.selectItem(target);
    else remember(panel.id);
    refresh();
  }
  root.focusPart=target=>{
    const panel=panels.find(p=>p.contains(target));
    if(!panel)return;
    activate(pages.find(p=>p.slides?.contains(target))||pages.find(p=>p.panel===panel)||{panel},target);
  };
  const saved=initial&&document.getElementById(initial);
  if(saved&&root.contains(saved))root.focusPart(saved);
  else activate(pages.find(p=>p.slides)||pages[0]);
}

function revealResource(target, block='start') {
  if(!target) return;
  target.closest(".lesson-work")?.focusPart(target);
  const panels=[];
  for(let node=target;node;node=node.parentElement) {
    if(node.matches('.fold-container')) {
      const details=node.querySelector(':scope > .resource-fold');
      if(details) panels.push(details);
    }
  }
  panels.reverse().forEach(details=>details.open=true);
  requestAnimationFrame(()=>target.scrollIntoView({block}));
}
function resourceJump(select,target,label) {
  const option=document.createElement('option');
  option.value=target.id;
  option.textContent=label;
  select.append(option);
}
function foldButtons(parent,container) {
  for(const open of [true,false]) {
    const button=document.createElement('button');
    button.type='button';
    button.className='soft fold-all';
    button.textContent=open?tr('Expand all','Expandir todo'):tr('Collapse all','Contraer todo');
    button.onclick=()=>container.querySelectorAll('.resource-fold').forEach(details=>details.open=open);
    parent.append(button);
  }
}
function publicPresentation(resource) {
  const start = document.querySelector('[data-present-lesson]');
  const cover = document.querySelector('#public-deck-cover');
  if (!start || !cover) return;
  const deck = [cover.content.querySelector('.sample-frame')];
  const units = [...resource.querySelectorAll(':scope > section[data-section-icon=lesson]')];
  units.forEach((unit, index) => {
    deck.push(document.querySelector(`[data-unit-start="${index}"]`).content.querySelector('.sample-frame'));
    deck.push(...unit.querySelectorAll('.public-slide .sample-frame'));
    deck.push(...[...document.querySelectorAll(`[data-unit-end="${index}"]`)].map(template=>template.content.querySelector('.sample-frame')));
  });
  const dialog = document.createElement('dialog');
  dialog.className = 'public-presenter';
  dialog.setAttribute('aria-label', tr('Lesson presentation','Presentación de clase'));
  const stage = document.createElement('div');
  stage.className = 'public-presenter-stage';
  const controls = document.createElement('div');
  controls.className = 'public-presenter-controls';
  function button(label, handler) {
    const element = document.createElement('button');
    element.type = 'button';
    element.textContent = label;
    element.onclick = handler;
    controls.append(element);
    return element;
  }
  const previous = button('← '+tr('Previous','Anterior'), () => show(index-1));
  const select = document.createElement('select');
  select.setAttribute('aria-label',tr('Go to slide','Ir a diapositiva'));
  deck.forEach((frame,i) => select.append(new Option((i+1)+' · '+frame.querySelector('.slide-heading').textContent,i)));
  select.onchange = () => show(Number(select.value));
  controls.append(select);
  const next = button(tr('Next','Siguiente')+' →', () => show(index+1));
  const reveal=button(tr('Reveal answer','Mostrar respuesta'),()=>{
    const face=stage.querySelector('.slide-face');
    if(!face?.dataset.solution)return;
    const old=face.querySelector('.public-answer');
    if(old){old.remove();reveal.textContent=tr('Reveal answer','Mostrar respuesta');}
    else{
      const answer=document.createElement('p');answer.className='public-answer';
      answer.textContent=face.dataset.solution;
      face.querySelector('.slide-copy').append(answer);
      reveal.textContent=tr('Hide answer','Ocultar respuesta');
    }
    fitCurrent();
  });
  button(tr('Close','Cerrar')+' ×', () => dialog.close());
  const counter = document.createElement('span');
  counter.className = 'presentation-count';
  counter.setAttribute('aria-live','polite');
  controls.append(counter);
  dialog.append(stage,controls);
  document.body.append(dialog);
  let index=0;
  function show(value) {
    index=Math.max(0,Math.min(value,deck.length-1));
    stage.replaceChildren(deck[index].cloneNode(true));
    const face=stage.querySelector('.slide-face');
    reveal.hidden=!face?.dataset.solution;
    reveal.textContent=tr('Reveal answer','Mostrar respuesta');
    setupActivity(face);
    stage.scrollTop=0;
    select.value=String(index);
    counter.textContent=(index+1)+' / '+deck.length;
    if(dialog.open)fitCurrent();
    previous.disabled=index===0;
    next.disabled=index===deck.length-1;
  }
  function setupActivity(face) {
    if(!face?.dataset.activity)return;
    const rows=[...face.querySelectorAll('.slide-copy li')];
    const kind=face.dataset.activity;
    const bank=JSON.parse(face.dataset.bank||'[]');
    if(['image_match','match','sort','label'].includes(kind)&&bank.length){
      const selectors=rows.map((row,i)=>{
        const field=document.createElement('select');
        field.className='public-pair-choice';
        field.setAttribute('aria-label',tr('Answer ','Respuesta ')+(i+1));
        field.append(new Option('…',''));
        bank.forEach(value=>field.append(new Option(value,value)));
        field.onchange=()=>delete row.dataset.correct;
        row.append(field);
        return field;
      });
      if(face.dataset.solution){
        const check=document.createElement('button');
        check.className='public-activity-check';check.textContent=tr('Check pairs','Comprobar parejas');
        check.onclick=()=>{
          const answers=face.dataset.solution.split(/\r?\n/).map(value=>value.trim());
          selectors.forEach((field,i)=>rows[i].dataset.correct=String(field.value===answers[i]));
        };
        face.querySelector('.slide-copy').append(check);
      }
    }else if(['order','poll','choice','multi'].includes(kind)){
      const selected=[];
      rows.forEach(row=>{
        row.tabIndex=0;row.setAttribute('role','button');
        row.onclick=()=>{
          const index=selected.indexOf(row);
          if(kind==='poll'||kind==='choice')selected.length=0;
          if(index>=0&&kind!=='poll'&&kind!=='choice')selected.splice(index,1);else selected.push(row);
          rows.forEach(item=>{
            const rank=selected.indexOf(item);
            item.setAttribute('aria-pressed',String(rank>=0));
            if(kind==='order'){
              if(rank>=0)item.dataset.rank=rank+1;else delete item.dataset.rank;
            }
          });
        };
        row.onkeydown=event=>{if(event.key==='Enter'||event.key===' '){event.preventDefault();row.click();}};
      });
    }
  }
  function fitCurrent() {
    const copy=stage.querySelector('.slide-copy');
    if(!copy)return;
    copy.style.fontSize='';
    if(matchMedia('(max-width:600px) and (orientation:portrait)').matches)return;
    const frame=stage.querySelector('.sample-frame');
    let pixels=parseFloat(getComputedStyle(copy).fontSize);
    const minimum=frame.clientWidth*.0175;
    while(copy.scrollHeight>copy.clientHeight+1 && pixels>minimum) {
      pixels-=0.5;
      copy.style.fontSize=pixels+'px';
    }
  }
  window.addEventListener('resize',()=>{if(dialog.open)fitCurrent();});
  function open(value, trigger) {
    show(value);
    dialog.showModal();
    fitCurrent();
    next.focus({preventScroll:true});
    dialog.addEventListener('close',()=>trigger.focus({preventScroll:true}),{once:true});
  }
  start.onclick=()=>open(0,start);
  resource.querySelectorAll('.public-slide').forEach(article=>{
    const section = article.closest('.public-subsection');
    const navigation = section.querySelector('.slide-strip');
    if (!navigation || navigation.nextElementSibling?.classList.contains('public-deck-toolbar')) return;
    const toolbar=document.createElement('div');
    toolbar.className='public-deck-toolbar';
    const play=document.createElement('button');
    play.type='button';
    play.className='primary';
    play.textContent='▶ '+tr('Present from here','Presentar desde aquí');
    play.onclick=()=>{
      const frame=section.querySelector('.public-slide:not(.work-away) .sample-frame');
      open(Math.max(0,deck.indexOf(frame)),play);
    };
    toolbar.append(play);
    navigation.after(toolbar);
  });
  dialog.addEventListener('keydown',event=>{
    if(event.target===select||event.target.closest('.public-pair-choice'))return;
    if(event.key==='ArrowRight'||event.key==='PageDown'){event.preventDefault();show(index+1);}
    if(event.key==='ArrowLeft'||event.key==='PageUp'){event.preventDefault();show(index-1);}
  });
  let touchStart;
  stage.addEventListener('touchstart',event=>{touchStart=event.changedTouches[0];},{passive:true});
  stage.addEventListener('touchend',event=>{
    if(!touchStart)return;
    const end=event.changedTouches[0];
    const dx=end.clientX-touchStart.clientX;
    const dy=end.clientY-touchStart.clientY;
    if(Math.abs(dx)>Math.max(55,2*Math.abs(dy)))show(index+(dx<0?1:-1));
    touchStart=null;
  },{passive:true});
}

function presentQuiz(quiz,palette,design='grove'){
  const dialog=document.createElement('dialog');
  dialog.className='presenter quiz-presenter';
  dialog.setAttribute('aria-label',tr('Quiz presentation','Presentación de evaluación'));
  document.body.append(dialog);
  const add=(parent,tag,text,className='')=>{
    const element=document.createElement(tag);element.textContent=text;element.className=className;parent.append(element);return element;
  };
  const stage=add(dialog,'section','','quiz-present-frame');
  stage.dataset.resourceDesign=design;
  palette.forEach((color,i)=>stage.style.setProperty('--quiz-'+['ink','accent','paper','highlight'][i],'#'+color));
  const actions=add(dialog,'div','','actions');
  const previous=add(actions,'button','← '+tr('Previous','Anterior'),'soft');
  const count=add(actions,'span','');
  const reveal=add(actions,'button',tr('Reveal answer','Mostrar respuesta'),'primary');
  const next=add(actions,'button',tr('Next','Siguiente')+' →','soft');
  const close=add(actions,'button',tr('Close','Cerrar'),'soft');
  let index=0,shown=false;
  function draw(){
    const q=quiz.questions[index];stage.replaceChildren();
    count.textContent=(index+1)+' / '+quiz.questions.length;
    previous.disabled=index===0;next.disabled=index===quiz.questions.length-1;
    reveal.hidden=q.kind==='poll';
    reveal.textContent=shown?tr('Hide answer','Ocultar respuesta'):tr('Reveal answer','Mostrar respuesta');
    add(stage,'small',quiz.instructions,'quiz-present-instructions');
    add(stage,'h2',q.prompt);
    const matching=q.kind==='image_match';
    stage.classList.toggle('picture-match',matching);
    const visual=add(stage,'div','','quiz-present-options');
    if(matching)visual.style.setProperty('--columns',q.task_items.length===4?2:Math.min(3,q.task_items.length));
    if(q.kind==='image_match'){
      for(const [i,key] of (q.task_items||[]).entries()){
        if(!/^[a-z]+$/.test(key))continue;
        const figure=add(visual,'figure','');const image=add(figure,'img','');
        image.src=root+'assets/lesson-art/'+key+'.jpg';image.alt=tr('Illustration ','Ilustración ')+(i+1);
        add(figure,'figcaption',String(i+1));
        if(shown)add(figure,'strong',q.answer.split(/\r?\n/)[i]||'');
      }
    }else if(q.task_items?.length){
      for(const [i,item] of q.task_items.entries())add(visual,'div',(i+1)+'. '+item,'quiz-present-option');
    }
    const choices=q.kind==='tf'?[tr('True','Verdadero'),tr('False','Falso')]:[...q.choices,...(q.task_targets||[])];
    if(matching&&shown)return;
    const bank=matching?add(stage,'div','','picture-bank'):visual;
    for(const option of choices)add(bank,'div',option,'quiz-present-option');
    if(shown)add(stage,'div',tr('Answer','Respuesta')+'\n'+q.answer,'quiz-present-answer');
  }
  previous.onclick=()=>{index--;shown=false;draw();};
  next.onclick=()=>{index++;shown=false;draw();};
  reveal.onclick=()=>{shown=!shown;draw();};
  close.onclick=()=>dialog.close();
  dialog.addEventListener('close',()=>dialog.remove());
  dialog.addEventListener('keydown',event=>{
    if(event.key==='ArrowLeft'&&!previous.disabled){event.preventDefault();previous.click();}
    if(event.key==='ArrowRight'&&!next.disabled){event.preventDefault();next.click();}
  });
  draw();dialog.showModal();
}
document.querySelectorAll('[data-present-quiz]').forEach(button=>button.onclick=()=>presentQuiz(JSON.parse(button.dataset.presentQuiz),JSON.parse(button.dataset.quizPalette),button.dataset.quizDesign));

function publicResourceNavigation() {
  const resource=$('.public-resource');
  if(!resource)return;
  const nav=document.createElement('div');
  nav.className='resource-index public-index';
  const select=document.createElement('select');
  select.setAttribute('aria-label',tr('Jump to section','Ir a la sección'));
  select.append(new Option(tr('Go to section…','Ir a sección…'),''));
  nav.append(select);
  foldButtons(nav,resource);
  resource.before(nav);
  let count=0,first=true;
  for(const panel of [...resource.children]) {
    const heading=panel.querySelector(':scope > h2');
    if(!heading)continue;
    panel.id='public-part-'+(++count);
    resourceJump(select,panel,heading.textContent);
    const headings=[...panel.querySelectorAll(':scope > h3')];
    for(const h of headings) {
      const section=document.createElement('section');
      section.className='public-subsection';
      section.id=panel.id+'-'+(++count);
      const title=h.textContent;
      h.before(section);
      let next=h.nextElementSibling;
      section.append(h);
      while(next&&!headings.includes(next)) {
        const following=next.nextElementSibling;
        section.append(next);next=following;
      }
      resourceJump(select,section,'  '+title);
      for(const [index,article] of [...section.querySelectorAll(':scope > article')].entries()) {
        const title=article.querySelector(':scope > h3');
        if(!title)continue;
        article.id=section.id+'-slide-'+index;
        resourceJump(select,article,'    '+(index+1)+' · '+title.textContent);
        resourceFold(article,title.textContent,index===0,null,title);
      }
      resourceFold(section,title,section===panel.querySelector('.public-subsection'),null,h);
    }
    resourceFold(panel,heading.textContent,first,null,heading);first=false;
  }
  function fitPublicSlides() {
    requestAnimationFrame(() => {
      for (const copy of resource.querySelectorAll('.sample-frame .slide-copy')) {
        if (!copy.getClientRects().length) continue;
        copy.style.fontSize='';
        if (matchMedia('(max-width:600px) and (orientation:portrait)').matches) continue;
        let size=2.45;
        while (size>1.7 && copy.scrollHeight>copy.clientHeight+1) {
          size-=.1;
          copy.style.fontSize=size+'cqw';
        }
      }
    });
  }
  lessonWorkspace(resource,nav,null,()=>{},fitPublicSlides);
  window.addEventListener('resize',fitPublicSlides);
  document.fonts?.ready.then(fitPublicSlides);
  publicPresentation(resource);
  select.onchange=()=>{revealResource(document.getElementById(select.value));select.value='';};
}
for(const slide of document.querySelectorAll('.slide-face[data-objects]'))ChalkLayers.paint(slide,JSON.parse(slide.dataset.objects));
publicResourceNavigation();

const editor=$('#editor');
if(editor) edit(JSON.parse(editor.dataset.resource));
function edit(doc) {
  const {id,brief}=doc;
  let data=doc.content, version=doc.version, dirty=false, answers=false, notes=false, appendix=false;
  let status;
  if(data.lessons?.length && $('.share-resource'))editor.after($('.share-resource'));
  let currentPart;
  const foldStates=new Map();
  let resizePending=false;
  function refreshEditorLayout(){
    if(resizePending)return;
    resizePending=true;
    requestAnimationFrame(()=>{resizePending=false;resizeAll();paginateDocuments();fitPreviews();});
  }
  function editorFold(container,title,initial=true,heading=null,key=container.id) {
    return resourceFold(container,title,foldStates.get(key)??initial,open=>{
      foldStates.set(key,open);
      if(open)refreshEditorLayout();
    },heading);
  }
  function jumpTo(target,block='start') {revealResource(target,block);refreshEditorLayout();}
  const originalCounts=new WeakMap();
  function rememberChoices() {
    for(const part of ['quiz','worksheet']) for(const q of data[part]?.questions||[]) originalCounts.set(q,q.choices.length);
  }
  rememberChoices();
  const cached=tr('Reused a recent result. No generation charged.','Se reutilizó un resultado reciente sin consumir una generación.');
  if(location.search==='?cached=1') notify(cached);
  const labels={
    title:tr('Title','Título'),objectives:tr('Objectives','Objetivos'),slides:tr('Slides','Diapositivas'),
    activities:tr('Activities','Actividades'),exitTicket:tr('Exit ticket','Pregunta de cierre'),exitAnswer:tr('Exit answer','Respuesta de cierre'),
    quiz:tr('Quiz','Evaluación'),worksheet:tr('Worksheet','Hoja de trabajo'),instructions:tr('Instructions','Instrucciones'),
    sort:tr('Sort into groups','Clasificar en grupos'),label:tr('Label a diagram','Etiquetar un diagrama'),poll:tr('Poll','Encuesta'),multi:tr('Select all true statements','Selecciona las afirmaciones verdaderas'),tf:tr('True or false with explanation','Verdadero o falso con explicación'),match:tr('Vocabulary matching','Relacionar vocabulario'),image_match:tr('Image matching','Relacionar imágenes'),order:tr('Put in order','Ordenar'),
    choice:tr('Multiple choice','Opción múltiple'),short:tr('Short answer','Respuesta corta'),blank:tr('Fill in the blank','Completar'),
    notes:tr('Speaker notes','Notas del docente'),bullets:tr('Bullet points','Viñetas'),choices:tr('Choices','Opciones'),
    prompt:tr('Question','Pregunta'),key:tr('Answer key','Clave de respuestas'),slide:tr('Slide','Diapositiva'),
    hook:tr('Opening hook','Para empezar'),vocabulary:tr('Vocabulary','Vocabulario'),term:tr('Term','Término'),
    definition:tr('Definition','Definición'),activity:tr('Hands-on activity','Actividad práctica'),
    materials:tr('Materials','Materiales'),steps:tr('Steps','Pasos'),support:tr('Support','Apoyo'),
    extension:tr('Extension','Para profundizar'),check_question:tr('Quick check','Comprueba'),
    visual_suggestion:tr('Suggested visual','Imagen sugerida'),
    lesson:tr('Lesson','Clase'),save:tr('Save','Guardar'),saved:tr('Saved','Guardado')
  };
  const history=new ResourceHistory(data);
  const draftKey=root+'editor:'+user+':'+id;
  const recoverable=!['email','comment'].includes(brief.type);
  let saveFailed=false;
  let timer, pending, conflict=false, undoButton, redoButton, recovery;
  if(recoverable) try {
    const saved=JSON.parse(sessionStorage.getItem(draftKey));
    if(saved?.content && JSON.stringify(saved.content)!==history.current) recovery=saved;
  } catch {}
  function statusUpdate(){
    undoButton.disabled=!history.past.length;
    redoButton.disabled=!history.future.length;
    editor.querySelector('.download-draft').hidden=!conflict;
    status.textContent=conflict?errors.conflict:pending?saving:saveFailed?tr('Save failed · Retry Save','Error al guardar · Vuelve a guardar'):dirty?tr('Unsaved changes','Cambios sin guardar'):labels.saved;
  }
  function persistDraft(){
    if(!recoverable||recovery)return;
    try {
      if(dirty)sessionStorage.setItem(draftKey,JSON.stringify({version,content:data,part:currentPart}));
      else sessionStorage.removeItem(draftKey);
    } catch {}
  }
  function downloadDraft(content){
    const link=document.createElement('a');
    const url=URL.createObjectURL(new Blob([JSON.stringify(content,null,2)],{type:'application/json'}));
    link.href=url;link.download='draft-'+id+'.json';link.click();
    setTimeout(()=>URL.revokeObjectURL(url),1000);
  }
  function schedule(){
    clearTimeout(timer);
    dirty=history.dirty;
    if(!dirty)saveFailed=false;
    persistDraft();
    statusUpdate();
    if(reviewBox)reviewBox.hidden=true;
    if(!dirty||conflict)return;
    timer=setTimeout(async()=>{
      try { await save(true); }
      catch(err){
        if(dirty && !conflict)status.textContent=tr('Save failed','Error al guardar')+' · '+(Object.values(errors).includes(err.message)?err.message:errors.server);
      }
    },1300);
  }
  function change(input=null){
    if(history.record(data,currentPart,input))schedule();
  }
  function travel(forward){
    const entry=history.move(forward,currentPart);
    if(!entry)return;
    data=entry.content;currentPart=entry.part;
    rememberChoices();
    schedule();render();
  }
  function acceptRevision(result){
    data=result.content;
    history.record(data,currentPart);
    history.acknowledge(history.current);
    version=result.version;review=result.review||[];dirty=false;
    persistDraft();rememberChoices();
  }
  window.addEventListener('keydown',event=>{
    if(!(event.metaKey||event.ctrlKey)||event.altKey||document.querySelector('dialog[open]'))return;
    const key=event.key.toLowerCase();
    if(key==='s'){event.preventDefault();run(saving,save);return;}
    if(!['z','y'].includes(key)||event.target.closest('input,textarea,select,[contenteditable]'))return;
    event.preventDefault();
    travel(key==='y'||event.shiftKey);
  });
  window.addEventListener('beforeunload',ev=>{if(dirty){ev.preventDefault();ev.returnValue='';}});
  function el(parent,tag,txt='',cls='') {
    const node=document.createElement(tag);
    node.textContent=txt;
    node.className=cls;
    parent.append(node);
    return node;
  }
  function button(parent,txt,handler,cls='soft') {
    const b=el(parent,'button',txt,cls);
    b.onclick=handler;
    return b;
  }
  function resize(area) {
    if(!area.getClientRects().length)return;
    area.style.height='auto';
    area.style.height=(area.scrollHeight+4)+'px';
  }
  function field(parent,obj,key,title=labels[key],list=false,cls='') {
    const label=el(parent,'label',title+(list?tr(' · one per line',' · uno por línea'):''));
    const area=el(label,'textarea','',cls);
    area.dataset.content='1';area.rows=1;
    area.maxLength=key==='title'?250:list?30000:3000;
    area.value=list?obj[key].join('\n'):obj[key];
    area.oninput=()=>{
      obj[key]=list?area.value.split('\n').map(s=>s.trim()).filter(Boolean):area.value;
      resize(area);
      change(area);
    };
    return area;
  }
  function resizeAll(){editor.querySelectorAll('textarea').forEach(resize);}
  window.addEventListener('resize',refreshEditorLayout);
  async function save(background=false) {
    clearTimeout(timer);
    if(pending)await pending;
    if(conflict)throw new Error(errors.conflict);
    if(!dirty)return;
    if(pending)return save(background);
    const json=history.current;
    saveFailed=false;
    pending=saveSnapshot(json,background);
    statusUpdate();
    try { await pending; }
    catch(err) {
      saveFailed=true;
      if(err.message===errors.conflict)conflict=true;
      throw err;
    } finally {
      pending=null;
      statusUpdate();
    }
    // Undo can return to the old baseline while its replacement is in flight.
    if(dirty){
      if(background)schedule();
      else await save();
    }
  }
  async function saveSnapshot(json,background) {
    const missingAnswer=['quiz','worksheet'].some(key=>data[key]?.questions.some(q=>!q.answer.trim())) ||
      data.lessons?.some(unit=>unit.exit_ticket?unit.exit_ticket.some(q=>!q.answer.trim()):!unit.exitAnswer.trim());
    if(missingAnswer && !answers && !background){ answers=true; render(); }
    if(data.lessons?.some(unit=>unit.slides.some(slide=>slide.video_id===''))) {
      if(!background)jumpTo(editor.querySelector('[aria-invalid=true]'),'center');
      throw new Error(errors.video);
    }
    const empty=[...editor.querySelectorAll('[data-content]')].find(area=>!area.dataset.optional&&!(area.value??area.innerText).trim());
    if(empty) {
      if(!background)jumpTo(empty,'center');
      throw new Error(errors.invalid);
    }
    for(const lesson of data.lessons||[]) for(const {diagram:d} of lesson.slides) {
      if(d && (d.nodes.length<2 || d.nodes.length>6 || (d.labels.length && d.labels.length!==d.nodes.length) ||
        [...d.nodes,...d.labels].some(x=>Array.from(x).length>32))) {
        throw new Error(errors.diagram);
      }
    }
    for(const part of ['quiz','worksheet']) for(const q of data[part]?.questions||[]) {
      if(['choice','multi','poll'].includes(q.kind) && ![doc.choices,originalCounts.get(q)].includes(q.choices.length)) throw new Error(errors.options);
    }
    const result=await api({action:'save',id,version,content:JSON.parse(json)});
    version=result.version;
    history.acknowledge(json);
    dirty=history.dirty;
    if(!dirty)rememberChoices();
    persistDraft();review=result.review||[];reviewPanel();
  }
  function generate(action,target,instruction='',options={}) {
    run(target?tr('Rewriting one item…','Regenerando un elemento…'):creating,async()=>{
      await save();
      const result=await api({action,id,version,target,instruction,...options});
      if(!target) {
        location.assign(root+'edit/'+result.id+(result.cached?'?cached=1':''));
        return;
      }
      if(options.insert)target[3]++;
      acceptRevision(result);
      document.querySelectorAll('[data-left]').forEach(n=>n.textContent=result.remaining);
      render();
      if(action==='replace')jumpTo(document.getElementById(target[0]==='lessons'?'slide-'+target[1]+'-'+target[3]:target[0]+'-'+target[2]));
      if(action==='add_song')jumpTo(document.getElementById('music-'+target[0]));
      notify(result.cached?cached:tr('Updated and saved','Actualizado y guardado'));
    });
  }
  const layoutNames={standard:tr('Classic','Clásica'),reverse:tr('Visual first','Imagen primero'),
    contrast:tr('Dark background','Fondo oscuro'),split:tr('Title panel','Título lateral')};
  const iconNames={subject:tr('Subject','Asignatura'),idea:tr('Idea','Idea'),ask:tr('Discuss','Diálogo'),
    explore:tr('Explore','Exploración'),practice:tr('Practice','Práctica'),goal:tr('Goal','Objetivo')};
  const cardNames={tint:tr('Shaded','Sombreado'),outline:tr('Outline','Contorno'),plain:tr('Plain','Sin borde')};
  const alignNames={left:tr('Left','Izquierda'),center:tr('Center','Centro'),right:tr('Right','Derecha')};
  let ink=false,scope='all',paper='auto',orientation='portrait',nameDate=true,fontSize='standard',lineSpacing=1.45,margins={top:43,right:43,bottom:48,left:43},sameMargins=false,review=doc.review,reviewBox;
  // Page setup can be reused. Teacher material must be requested for each editing session.
  let exportKeys=false;
  const setupKey=root+'page-setup:'+user+':'+id;
  try {
    const setup=JSON.parse(sessionStorage.getItem(setupKey));
    if(setup){
      if(['auto','letter','a4'].includes(setup.paper))paper=setup.paper;
      if(['portrait','landscape'].includes(setup.orientation))orientation=setup.orientation;
      if(['small','standard','large','huge'].includes(setup.fontSize))fontSize=setup.fontSize;
      if(setup.lineSpacing>=1&&setup.lineSpacing<=2)lineSpacing=Number(setup.lineSpacing);
      for(const edge of Object.keys(margins)){
        const val=setup.margins?.[edge];
        if(Number.isInteger(val)&&val>=18&&val<=90)margins[edge]=val;
      }
      sameMargins=setup.sameMargins===true;
      nameDate=setup.nameDate!==false;
      ink=setup.ink===true;
    }
  } catch {}
  function rememberSetup(){
    applyPaperSetup(editor);refreshEditorLayout();
    try{sessionStorage.setItem(setupKey,JSON.stringify({paper,orientation,fontSize,lineSpacing,margins,sameMargins,nameDate,ink}));}catch{}
  }
  function pick(parent,label,values,value,apply) {
    const select=el(el(parent,'label',label),'select');
    for(const [key,name] of Object.entries(values)) el(select,'option',name).value=key;
    select.value=value;
    select.onchange=()=>apply(select.value);
    return select;
  }
  function typography() {
    const design=doc.themeDesigns[data.theme||'grove'];
    const font=doc.fonts[data.font||design.font];
    editor.style.setProperty('--heading-font',font);
    editor.style.setProperty('--paper-heading',font);
    editor.style.setProperty('--paper-body',doc.fonts[design.body]);
    refreshEditorLayout();
    editor.style.setProperty('--card-align',data.card_align||design.align);
    editor.dataset.cards=data.card_style||design.card;
  }
  function designOptions(parent) {
    const design=doc.themeDesigns[data.theme||'grove'];
    const details=el(parent,'details','','design-options');
    el(details,'summary',tr('Customize design','Personalizar diseño'));
    const row=el(details,'div','','design-grid');
    const fontPicker=el(row,'fieldset','','font-picker');
    el(fontPicker,'legend',tr('Heading font','Fuente de los títulos'));
    const previews=el(fontPicker,'div','','font-preview-grid');
    for(const [key,font] of Object.entries(doc.fonts)){
      const label=el(previews,'label');
      const input=el(label,'input');
      Object.assign(input,{type:'radio',name:'editor-heading-font',value:key,checked:key===(data.font||doc.themeDesigns[data.theme||'grove'].font)});
      const sample=el(label,'span','Aa Bb 123','font-sample');
      sample.style.fontFamily=font;
      el(label,'span',font);
      input.onchange=()=>{data.font=key;typography();change();fitPreviews();};
    }
    const accent=el(el(row,'label',tr('Highlight color','Color de realce')),'input');
    accent.type='color';
    accent.value='#'+(data.highlight||doc.themes[data.theme||'grove'][3]);
    accent.oninput=()=>{data.highlight=accent.value.slice(1);setTheme(data.theme||'grove');change();};
    button(row,tr('Reset color','Restablecer color'),()=>{
      delete data.highlight;accent.value='#'+doc.themes[data.theme||'grove'][3];
      setTheme(data.theme||'grove');change();
    });
    if(data.lessons?.some(unit=>!unit.activities)) {
      pick(row,tr('Vocabulary cards','Tarjetas de vocabulario'),cardNames,data.card_style||design.card,value=>{
        data.card_style=value;typography();change();
      });
      pick(row,tr('Card alignment','Alineación del texto'),alignNames,data.card_align||design.align,value=>{
        data.card_align=value;typography();change();
      });
    }
    if(Object.keys(doc.artPatterns).length) {
      pick(row,tr('Image style','Estilo de imágenes'),doc.artStyles,Object.hasOwn(doc.artStyles,data.illustration_style)?data.illustration_style:'auto',value=>{
        data.illustration_style=value;change();render();
        editor.querySelector('.design-options').open=true;
      });
    }
    const presets=el(details,'div','','preset-row');
    const key=root+'designs:'+user;
    const keys=['theme','highlight','font','card_style','card_align','illustration_style'];
    let items=[];
    try {
      const stored=JSON.parse(localStorage.getItem(key));
      if(Array.isArray(stored)) items=stored.filter(v=>typeof v?.name==='string' &&
        Object.hasOwn(doc.themes,v.theme) && Object.hasOwn(doc.fonts,v.font) &&
        Object.hasOwn(cardNames,v.card_style) && Object.hasOwn(alignNames,v.card_align) &&
        (!v.highlight||/^[0-9a-f]{6}$/i.test(v.highlight)));
    } catch {}
    const list=el(presets,'select');
    list.setAttribute('aria-label',tr('Saved designs','Diseños guardados'));
    const store=()=>{
      try {localStorage.setItem(key,JSON.stringify(items));}
      catch {notify(tr('Cannot save on this device','No se puede guardar en este dispositivo'));return;}
      draw();
    };
    button(presets,tr('Save design on device','Guardar diseño en el dispositivo'),()=>{
      const name=prompt(tr('Design name','Nombre del diseño'))?.trim().slice(0,60);
      if(!name)return;
      if(items.some(v=>v.name===name)&&!confirm(tr('Replace saved design?','¿Reemplazar el diseño guardado?')))return;
      items=items.filter(v=>v.name!==name);
      items.unshift({name,theme:data.theme||'grove',font:data.font||doc.themeDesigns[data.theme||'grove'].font,highlight:data.highlight,
        card_style:data.card_style||design.card,card_align:data.card_align||design.align,illustration_style:data.illustration_style||'auto'});
      store();
    });
    const apply=button(presets,tr('Apply','Aplicar'),()=>{
      const item=items[list.selectedIndex];
      for(const k of keys) if(item[k])data[k]=item[k];else delete data[k];
      change();render();editor.querySelector('.design-options').open=true;
    });
    const remove=button(presets,tr('Forget design','Olvidar diseño'),()=>{
      if(!confirm(tr('Remove this saved design?','¿Eliminar este diseño guardado?')))return;
      items.splice(list.selectedIndex,1);store();
    });
    function draw(){
      list.replaceChildren();
      items.forEach(v=>el(list,'option',v.name));
      list.hidden=apply.hidden=remove.hidden=!items.length;
    }
    draw();
    typography();
  }
  function mathTools(bar) {
    const panel=el(bar,'details','','math-tools');
    const summary=el(panel,'summary','ƒx');
    summary.setAttribute('aria-label',tr('Math and science notation','Notación matemática y científica'));
    const menu=el(panel,'div','','symbol-menu');
    const help=el(menu,'small',tr('Place the cursor in a text field or select a number.','Coloca el cursor en un campo de texto o selecciona un número.'));
    let area=null;
    editor.onfocusin=e=>{if(e.target.tagName==='TEXTAREA') area=e.target;};
    const higher='⁰¹²³⁴⁵⁶⁷⁸⁹', lower='₀₁₂₃₄₅₆₇₈₉';
    const digits=(s,set)=>s.replace(/[0-9]/g,n=>set[Number(n)]);
    function insert(symbol) {
      if(!area?.isConnected) {help.focus();return;}
      const a=area.selectionStart,b=area.selectionEnd;
      const selected=area.value.slice(a,b);
      if(symbol==='x²'||symbol==='x₂') {
        symbol=digits(selected||'2',symbol==='x²'?higher:lower);
      } else if(symbol==='½') {
        const pair=selected.trim().match(/^([0-9]+)\s*\/\s*([0-9]+)$/);
        if(pair) symbol=digits(pair[1],higher)+'⁄'+digits(pair[2],lower);
      }
      if(area.value.length-b+a+symbol.length>area.maxLength) return;
      area.setRangeText(symbol,a,b,'end');
      area.dispatchEvent(new Event('input',{bubbles:true}));
      panel.open=false;
      area.focus();
    }
    help.tabIndex=-1;
    for(const symbol of ['+','−','×','÷','=','≠','≤','≥','±','∑','√','π','∞','≈','°','→','x²','x₂','½','△','∠','⊥','∥','Δ']) {
      button(menu,symbol,()=>insert(symbol)).onmousedown=e=>e.preventDefault();
    }
    el(menu,'small',tr('Select 3/4 and use ½ for a stacked fraction.','Selecciona 3/4 y pulsa ½ para dar formato a la fracción.'));
    panel.onkeydown=e=>{if(e.key==='Escape') {panel.open=false;summary.focus();}};
    panel.onfocusout=e=>{if(!panel.contains(e.relatedTarget)) panel.open=false;};
  }
  function emphasized(parent,text,phrase) {
    if(!phrase) {parent.textContent=text;return;}
    const escaped=phrase.replace(/[.*+?^${}()|[\]\\]/g,'\\$&');
    text.split(new RegExp('('+escaped+')','giu')).forEach((chunk,i)=>{
      if(i%2) el(parent,'mark',chunk);else parent.append(document.createTextNode(chunk));
    });
  }
  function pageBreak(parent,obj) {
    const label=el(parent,'label','','toggle');
    const input=el(label,'input');
    input.type='checkbox';
    input.checked=!!obj.page_before;
    input.onchange=()=>{obj.page_before=input.checked;change();};
    el(label,'span',tr('Start a new print page','Empezar en una página nueva al imprimir'));
  }
  function exitSection(parent,unit,k) {
    const exit=group(parent,'exit',labels.exitTicket);
    exit.id='exit-'+k;
    const items=unit.exit_ticket;
    if(!items) {
      field(exit,unit,'exitTicket',labels.prompt);
      if(answers) field(el(exit,'div','','keys'),unit,'exitAnswer');
      return;
    }
    items.forEach((q,i)=>{
      const row=el(exit,'div','','exit-pair');
      const bar=el(row,'div','','actions');
      el(bar,'strong',labels.prompt+' '+(i+1));
      for(const [dir,symbol] of [[-1,'↑'],[1,'↓']]) {
        const b=button(bar,symbol,()=>{
          [items[i],items[i+dir]]=[items[i+dir],q];change();render();
        });
        b.disabled=!items[i+dir];
        b.setAttribute('aria-label',dir<0?tr('Move up','Subir'):tr('Move down','Bajar'));
      }
      button(bar,tr('Remove','Quitar'),()=>{
        if(confirm(tr('Remove the item and its answer?','¿Quitar la pregunta y su respuesta?'))) {
          items.splice(i,1);change();render();
        }
      },'delete').disabled=items.length===1;
      field(row,q,'prompt');
      if(answers) field(el(row,'div','','keys'),q,'answer',labels.exitAnswer);
    });
    button(exit,tr('+ Add exit question','+ Añadir pregunta de cierre'),()=>{
      items.push({prompt:'',answer:''});answers=true;change();render();
    }).disabled=items.length>=3;
  }
  function reviewPanel() {
    reviewBox.replaceChildren();
    const targets=dirty?[]:review.filter(id=>document.getElementById(id));
    reviewBox.hidden=!targets.length;
    if(!targets.length) return;
    el(reviewBox,'strong',tr('Check for repeated ideas','Revisa estas posibles repeticiones'));
    for(const id of targets) {
      const [kind,i,j]=id.split('-');
      const lesson=labels.lesson+' '+(Number(i)+1);
      const caption=kind==='slide'?lesson+' · '+labels.slide+' '+(Number(j)+1):
        kind==='exit'?lesson+' · '+labels.exitTicket:labels[kind]+' '+(Number(i)+1);
      button(reviewBox,caption,()=>jumpTo(document.getElementById(id)));
    }
  }
  function exportOptions(output) {
    output.addEventListener('change',rememberSetup);
    const areas={all:tr('Entire resource','Recurso completo')};
    if(data.lessons) {
      areas.lessons=tr('Lessons only','Solo clases');
      areas.slides=labels.slides;
      areas.notes=tr('Teacher notes only','Solo notas docentes');
      if(data.lessons.some(u=>!u.activities)) areas.vocabulary=labels.vocabulary;
      areas.activity=labels.activity;
      areas.exit=labels.exitTicket;
      if(data.lessons.length>1) data.lessons.forEach((u,i)=>areas['lesson-'+i]=labels.lesson+' '+(i+1)+' · '+u.title);
    }
    for(const part of ['worksheet','quiz']) if(data[part]) areas[part]=labels[part];
    if(!Object.hasOwn(areas,scope))scope='all';
    if(!['all','worksheet','quiz','exit','lessons','slides'].includes(scope)&&!scope.startsWith('lesson-'))exportKeys=false;
    if(!['all','slides','lessons'].includes(scope)&&!scope.startsWith('lesson-'))notes=false;
    const row=el(output,'div','','design-grid');
    const select=pick(row,tr('Export section','Sección para exportar'),areas,scope,value=>{
      scope=value;exportKeys=false;notes=false;render();document.querySelector('#export select').focus({preventScroll:true});
    });
    select.disabled=Object.keys(areas).length<=1;
    pick(row,tr('Paper for print and Word','Papel para impresión y Word'),
      {auto:tr('Printer default','Predeterminado'),a4:'A4',letter:tr('US Letter','Carta')},paper,value=>paper=value);
    {
      pick(row,tr('Orientation','Orientación'),{portrait:tr('Portrait','Vertical'),landscape:tr('Landscape','Horizontal')},orientation,value=>orientation=value);
      pick(row,tr('Text size','Tamaño del texto'),{small:tr('Small','Pequeño'),standard:tr('Standard','Estándar'),large:tr('Large','Grande'),huge:tr('Huge','Muy grande')},fontSize,value=>fontSize=value);
      if(data.worksheet||data.quiz||['booklet','reading'].includes(brief.type))toggle(output,tr('Include name and date','Incluir nombre y fecha'),nameDate,value=>nameDate=value);
      const spacing=el(el(row,'label',tr('Line spacing','Interlineado')),'input');
      Object.assign(spacing,{type:'number',required:true,min:1,max:2,step:0.05,value:lineSpacing});
      spacing.onchange=()=>{if(spacing.checkValidity())lineSpacing=Number(spacing.value);else spacing.value=lineSpacing;};
      const marginGroup=el(output,'fieldset');
      el(marginGroup,'legend',tr('Page margins (points)','Márgenes de página (puntos)'));
      const marginGrid=el(marginGroup,'div','','design-grid');
      for(const [edge,label] of Object.entries({top:tr('Top','Superior'),right:tr('Right','Derecho'),bottom:tr('Bottom','Inferior'),left:tr('Left','Izquierdo')})){
        const input=el(el(marginGrid,'label',label),'input');
        Object.assign(input,{type:'number',required:true,min:18,max:90,step:1,value:margins[edge]});
        input.onchange=()=>{
          if(!input.checkValidity()){input.value=margins[edge];return;}
          margins[edge]=Number(input.value);
          if(sameMargins){for(const name of Object.keys(margins))margins[name]=Number(input.value);for(const field of marginGrid.querySelectorAll('input'))field.value=input.value;}
        };
      }
      const same=el(marginGroup,'label','','toggle'),sameBox=el(same,'input');sameBox.type='checkbox';sameBox.checked=sameMargins;
      el(same,'span',tr('Same on every side','Iguales en todos los lados'));
      sameBox.onchange=()=>{sameMargins=sameBox.checked;if(sameMargins){for(const name of Object.keys(margins))margins[name]=margins.top;for(const field of marginGrid.querySelectorAll('input'))field.value=margins.top;}};
    }
    if(['all','worksheet','quiz','exit','lessons','slides'].includes(scope)||scope.startsWith('lesson-'))
      toggle(output,scope==='slides'?tr('Include answer slides','Incluir diapositivas de respuestas'):tr('Include answer keys','Incluir respuestas'),exportKeys,v=>exportKeys=v);
    if(data.lessons && (['all','slides','lessons'].includes(scope)||scope.startsWith('lesson-')))
      toggle(output,tr('Include speaker notes','Incluir notas del docente'),notes,v=>notes=v);
    if(data.lessons && scope==='all') toggle(output,tr('PowerPoint · append worksheet and quiz','PowerPoint · anexar hoja de trabajo y evaluación'),appendix,v=>appendix=v);
  }
  function fitCopy(node) {
    if(!node.getClientRects().length)return;
    let size=2.75;
    node.style.fontSize=size+'cqw';
    while(size>1.5 && node.scrollHeight>node.clientHeight+1) {
      size-=.125;
      node.style.fontSize=size+'cqw';
    }
    const warning=node.closest('.slide-layout')?.querySelector('.overflow-warning');
    if(warning)warning.hidden=node.scrollHeight<=node.clientHeight+1;
  }
  function fitPreviews(){editor.querySelectorAll('.slide-copy').forEach(fitCopy);}
  const diagrams={cycle:tr('Cycle','Ciclo'),sequence:tr('Sequence','Secuencia'),comparison:tr('Comparison','Comparación'),'labeled-parts':tr('Labeled parts','Partes etiquetadas')};
  function setTheme(name) {
    const palette=[...doc.themes[name]];
    editor.dataset.resourceDesign=name;
    editor.querySelectorAll('.slide-face').forEach(face=>face.dataset.resourceDesign=name);
    if(data.highlight) palette[3]=data.highlight.match(/../g).map(v=>Math.round(parseInt(v,16)*.35+255*.65).toString(16).padStart(2,'0')).join('');
    const color=editor.querySelector('.design-options input[type=color]');
    if(color) color.value='#'+(data.highlight||palette[3]);
    palette.forEach((value,i)=>editor.style.setProperty('--'+['tone','resource-accent','sheet','pop'][i],'#'+value));
    editor.style.setProperty('--paper-ink','#'+palette[0]);
    editor.style.setProperty('--paper-accent','#'+palette[1]);
    editor.style.setProperty('--paper-tint','#'+palette[2]);
    editor.querySelectorAll('[data-theme]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.theme===name)));
  }
  function themePicker(parent) {
    const row=el(parent,'div','','resource-theme-picker');
    el(row,'h2',tr('Resource theme','Diseño del recurso'));
    const gallery=el(row,'div','','resource-theme-options');
    for(const [name,colors] of Object.entries(doc.themes)) {
      const design=doc.themeDesigns[name];
      const b=button(gallery,'',()=>{
        if(data.theme===name)return;
        data.theme=name;
        data.font=design.font;
        data.card_style=design.card;
        data.card_align=design.align;
        delete data.highlight;
        change();render();
      },'theme-button resource-theme-choice');
      b.dataset.theme=name;
      b.dataset.resourceDesign=name;
      for(const [i,key] of ['ink','accent','paper','highlight'].entries())b.style.setProperty('--theme-'+key,'#'+colors[i]);
      const sample=el(b,'span','','resource-theme-preview');
      el(sample,'b',design.name);
      el(sample,'span',tr('Sample text','Texto de ejemplo'));
      el(sample,'i',tr('Key idea','Idea clave'));
      el(b,'small',design.description);
      b.setAttribute('aria-label',design.name);
    }
    setTheme(data.theme||'grove');
  }
  function subjectIcon(parent,icon) {
    const svg=document.createElementNS('http://www.w3.org/2000/svg','svg');
    svg.setAttribute('viewBox','0 0 24 24');
    svg.setAttribute('class','icon');
    svg.setAttribute('aria-hidden','true');
    const path=document.createElementNS(svg.namespaceURI,'path');
    path.setAttribute('d',doc.icons[icon]||doc.path);
    svg.append(path);
    parent.prepend(svg);
  }
  function drawDiagram(parent,spec) {
    const template=document.getElementById('diagram-'+spec.type+'-'+spec.nodes.length);
    if(!template) return;
    const svg=template.content.firstElementChild.cloneNode(true);
    svg.setAttribute('aria-label',diagrams[spec.type]+': '+spec.nodes.map((v,i)=>[v,spec.labels[i]].filter(Boolean).join(' — ')).join(', '));
    const boxes=svg.querySelectorAll('rect');
    svg.querySelectorAll('text').forEach((t,i)=>{
      const j=Math.floor(i/2), sub=i%2, value=(sub?spec.labels:spec.nodes)[j]||'';
      const width=Number(boxes[j].getAttribute('width'));
      t.textContent=value;
      t.setAttribute('font-size',Math.min(sub?22:25,Math.floor((width-16)/(.63*Math.max(1,Array.from(value).length)))));
    });
    if(spec.type==='comparison') spec.nodes.forEach((value,i)=>{
      const m=value.match(/^(\d{1,2})\s*\/\s*(\d{1,2})$/);
      if(!m || Number(m[1])>Number(m[2]) || Number(m[2])>24 || !Number(m[2])) return;
      const box=boxes[i],width=240/Number(m[2]);
      const left=Number(box.getAttribute('x'))+Number(box.getAttribute('width'))/2-120;
      const top=Number(box.getAttribute('y'))+Number(box.getAttribute('height'))/2+30;
      for(let j=0;j<Number(m[2]);j++) {
        const rect=document.createElementNS(svg.namespaceURI,'rect');
        for(const [key,val] of Object.entries({x:left+j*width,y:top,width,height:16,stroke:'var(--tone)',fill:j<Number(m[1])?'var(--accent)':'white'})) rect.setAttribute(key,val);
        svg.append(rect);
      }
    });
    parent.append(svg);
  }
  const videoDrafts=new WeakMap();
  function videoField(parent,slide) {
    const label=el(parent,'label',tr('YouTube video link (optional)','Enlace de video de YouTube (opcional)'));
    const input=el(label,'input');
    input.type='url';input.maxLength=1024;
    input.value=videoDrafts.get(slide)??(slide.video_id?'https://youtu.be/'+slide.video_id:'');
    const hint=el(label,'small',errors.video);
    function sync() {
      hint.hidden=slide.video_id!=='';
      input.setAttribute('aria-invalid',String(!hint.hidden));
    }
    sync();
    input.oninput=()=>{
      const value=input.value.trim();
      if(!value) delete slide.video_id;
      else {
        slide.video_id='';
        try {
          const url=new URL(value);
          const host=url.hostname.replace(/^(www|m)\./,'');
          const parts=url.pathname.split('/');
          const id=host==='youtu.be'?parts[1]:host==='youtube.com'?
            (parts[1]==='watch'?url.searchParams.get('v'):['shorts','embed','live'].includes(parts[1])?parts[2]:''):'';
          if(url.protocol==='https:' && /^[a-zA-Z0-9_-]{11}$/.test(id||'')) slide.video_id=id;
        } catch {}
      }
      if(slide.video_id==='') videoDrafts.set(slide,input.value);else videoDrafts.delete(slide);
      sync();change();
    };
  }
  function diagramEditor(parent,slide,refresh) {
    const label=el(parent,'label',tr('Diagram','Diagrama'));
    const select=el(label,'select');
    el(select,'option',tr('None','Ninguno')).value='';
    for(const [type,name] of Object.entries(diagrams)) el(select,'option',name).value=type;
    select.value=slide.diagram?.type||'';
    const fields=el(parent,'div','','diagram-fields');
    function buildFields() {
      fields.replaceChildren();
      if(!slide.diagram) return;
      if(slide.diagram.type==='comparison') el(fields,'small',tr('Enter fractions such as 2/3 and 3/4 to draw fraction bars.','Escribe fracciones como 2/3 y 3/4 para verlas en barras.'));
      field(fields,slide.diagram,'nodes',tr('2–6 nodes · max 32 characters each','2–6 elementos · máx. 32 caracteres cada uno'),true);
      const labelsArea=field(fields,slide.diagram,'labels',tr('Optional labels · one per node','Etiquetas opcionales · una por elemento'),true);
      labelsArea.dataset.optional='1';
    }
    select.onchange=()=>{
      slide.diagram=select.value?{type:select.value,nodes:slide.diagram?.nodes||[],labels:slide.diagram?.labels||[]}:null;
      buildFields();
      change();refresh();resizeAll();
    };
    buildFields();
  }
  const siblings=new Map();
  for(const group of Object.values(doc.artGroups||{})) for(const id of group)siblings.set(id,group);
  const artwork = (doc.artSearchKeys||[]).filter(key=>Object.hasOwn(doc.artPatterns,key)).map(key=>[key,doc.artPatterns[key]]).map(([name, pattern]) =>
    [name, new RegExp('\\b(?:' + pattern + ')\\b')]);
  function allowedArt(key){
    const collection=doc.artCollections[key];
    const style=Object.hasOwn(doc.artStyles,data.illustration_style)?data.illustration_style:'auto';
    return Object.hasOwn(doc.artStyles,collection) && (style==='auto'||collection===style);
  }
  function styledArt(key){
    if(!key)return '';
    if(allowedArt(key))return key;
    const alternative=siblings.get(key)?.find(allowedArt);
    if(alternative)return alternative;
    for(const [base,variant] of Object.entries(doc.artVariants)){
      if(key===base && allowedArt(variant))return variant;
      if(key===variant && allowedArt(base))return base;
    }
    return '';
  }
  function relatedArt(key,used={}) {
    const candidates=[key,...(siblings.get(key)||[])];
    if(['showcasewater','raindrop','lake'].includes(key)) candidates.push(...doc.waterArt);
    else {
      for(const [base,variant] of Object.entries(doc.artVariants||{})) {
        if(key===base||key===variant)candidates.push(base,variant);
      }
      if(['space','editorialspace','showcasespace'].includes(key))candidates.push('space','editorialspace','showcasespace');
    }
    return [...new Set(candidates)].filter(allowedArt).sort((a,b)=>(used[a]||0)-(used[b]||0))[0]||'';
  }
  function savedArtGrid(parent,context,selected,onSelect,gridClass='paper-art-grid') {
    const text=[context.title,context.bullets?.join(' '),data.title,brief.topic,brief.subject].filter(Boolean).join(' ')
      .toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
    const contextual=slideArtwork(context,'');
    const related=new Set([contextual,selected]);
    for(const [key,pattern] of artwork)if(pattern.test(text))related.add(key);
    for(const [base,variant] of Object.entries(doc.artVariants||{})){
      if(related.has(base)||related.has(variant)){related.add(base);related.add(variant);}
    }
    if((doc.waterArt||[]).some(key=>related.has(key)))for(const key of doc.waterArt)related.add(key);
    for(const name of [...related]) for(const variant of siblings.get(name)||[]) related.add(variant);
    const keys=Object.keys(doc.artPatterns).filter(allowedArt);
    const order=[...new Set([contextual,selected,...keys.filter(key=>related.has(key)),...keys])].filter(key=>keys.includes(key));
    el(parent,'p',tr('Saved illustrations · free to reuse','Ilustraciones guardadas · reutilización gratuita'),'saved-art-note');
    const credits=el(parent,'a',tr('Artwork credits','Créditos de imágenes'));
    credits.href=root+'assets/lesson-art/CREDITS.txt';
    credits.target='_blank';credits.rel='noopener';
    const controls=el(parent,'div','','saved-art-controls');
    const search=el(controls,'input');search.type='search';
    search.placeholder=tr('Search illustrations','Buscar ilustraciones');
    search.setAttribute('aria-label',search.placeholder);
    const filter=el(controls,'select');filter.setAttribute('aria-label',tr('Illustration collection','Colección de ilustraciones'));
    el(filter,'option',tr('All saved images · related first','Todas las imágenes guardadas · relacionadas primero')).value='all';
    el(filter,'option',tr('Related to this resource','Relacionadas con este recurso')).value='related';
    for(const [id,name] of Object.entries(doc.artStyles)){
      if(id!=='auto' && keys.some(key=>doc.artCollections[key]===id)) el(filter,'option',name).value=id;
    }
    const gallery=el(parent,'div','',gridClass);
    const status=el(parent,'small');status.setAttribute('role','status');
    let limit=36;
    function redraw(){
      gallery.replaceChildren();
      const query=search.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').trim();
      const filtered=order.filter(key=>(filter.value==='all'||(filter.value==='related'?related.has(key):doc.artCollections[key]===filter.value))&&
        (!query||(key+' '+doc.artPatterns[key]).toLowerCase().includes(query)));
      for(const key of filtered.slice(0,limit)){
        const topic=doc.artPatterns[key].split('|')[document.documentElement.lang==='es'?1:0]||key;
        const label=doc.artGroups && siblings.has(key)?topic.replace(/s\?$/,''):key;
        const card=button(gallery,label,()=>onSelect(key));
        const img=el(card,'img');img.src=root+'assets/lesson-art/'+key+'.jpg';img.alt='';img.loading='lazy';card.prepend(img);
        card.setAttribute('aria-pressed',String(selected===key));
        card.title=doc.artStyles[doc.artCollections[key]]+' · '+key;
        card.setAttribute('aria-label',card.title);
      }
      if(filtered.length>limit)button(gallery,tr('Show more','Ver más'),()=>{limit+=36;redraw();});
      status.textContent=filtered.length?tr('Saved images: ','Imágenes guardadas: ')+filtered.length:tr('No saved images match. Try another search.','No hay imágenes. Prueba otra búsqueda.');
    }
    search.oninput=filter.onchange=()=>{limit=36;redraw();};redraw();
  }
  function documentArtwork(item={title:brief.topic}) {
    if(data.paper_art==='none')return null;
    if(Object.hasOwn(doc.artPatterns,data.paper_art))return styledArt(data.paper_art);
    const key=slideArtwork(item,'');
    return key==='ideas'?null:key;
  }
  function slideArtwork(slide, section, used={}) {
    if (slide.art && Object.hasOwn(doc.artPatterns,slide.art))return styledArt(slide.art);
    const topic=[brief.topic,data.title].join(' ').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
    for(const group of doc.warArt){
      if(artwork.find(([name])=>name===group[0])?.[1].test(topic)){
        return group.filter(allowedArt).sort((a,b)=>(used[a]||0)-(used[b]||0))[0]||'';
      }
    }
    if (section === labels.objectives) return styledArt('goal');
    if (section === labels.activity || section === labels.activities) return styledArt('task');
    if (section === labels.exitTicket) return styledArt('ideas');
    if (slide.terms) return styledArt('book');
    for (const field of [slide.title, slide.bullets?.join(' '), data.title, brief.topic, brief.subject]) {
      if (!field) continue;
      const text = field.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/^(?:science|ciencias?|math|matematicas|english|ingles|historia|history|geography|geografia):\s+/u,'');
      let first = Infinity, match;
      for (const [name, pattern] of artwork) {
        const position = text.search(pattern);
        if (position >= 0 && position < first) {
          first = position;
          match = name;
        }
      }
      if (match) return relatedArt(match,used);
    }
    return styledArt('ideas');
  }
  function deckArtChoice(target,section) {
    const cover=documentArtwork();
    if(target.cover)return {key:cover,variant:0};
    if(section!==labels.slide)return {key:slideArtwork(target,section),variant:0};
    const used=cover?{[cover]:1}:{};
    for(const lesson of (data.lessons||[])) {
      for(const slide of lesson.slides) {
        const art=slideArtwork(slide,labels.slide,used);
        if(slide===target)return {key:art,variant:slide.art?0:(used[art]||0)%4};
        if(!slide.skip&&!slide.free_canvas&&!slide.diagram&&!slide.shape&&!slide.photo&&
           (slide.art||(!slide.activity_type&&!['table','columns','timeline'].includes(slide.format)))) {
          used[art]=(used[art]||0)+1;
        }
      }
    }
    return {key:slideArtwork(target,section),variant:0};
  }
  function deckArtwork(target,section){return deckArtChoice(target,section).key;}
  function preview(parent,slide,number,section=labels.slide) {
    parent.classList.add('illustrated-frame');
    parent.replaceChildren();
    const page=el(parent,'div','','slide-face'+(slide.cover?' cover':''));
    page.dataset.resourceDesign=data.theme||'grove';
    const head=el(page,'div','','slide-head');
    page.dataset.layout=slide.layout||'standard';
    page.dataset.format=slide.format||'list';
    if(slide.free_canvas)page.dataset.canvas='1';
    if(slide.activity_type)page.dataset.activity=slide.activity_type;
    if(parent.closest('.presenter'))page.dataset.transition=slide.transition||'none';
    const revealed=parent.dataset.revealed==='1'&&slide.solution;
    subjectIcon(head,slide.icon);
    el(head,'span',brief.subject+'  /  '+brief.grade);
    if(slide.video_id) {
      const watch=el(head,'a',tr('▶ Video','▶ Video'),'slide-video');
      watch.href='https://youtu.be/'+slide.video_id;
      watch.target='_blank';watch.rel='noopener noreferrer';
    }
    el(head,'b',(studio.kinds[slide.activity_type]||section)+'  '+number);
    const area=el(page,'div','','slide-area');
    const content=el(area,'div','','slide-copy');
    el(content,'div',slide.title,'slide-heading');
    if(slide.terms) {
      const cards=el(content,'div','','term-deck');
      for(const v of slide.terms) {
        const card=el(cards,'div');
        el(card,'strong',v.term);
        el(card,'div',v.definition);
      }
    }
    if(revealed){
      el(content,'strong',tr('Answer','Respuesta'),'solution-label');
      const answer=slide.bank?slide.solution.split('\n').map((s,i)=>(i+1)+'. '+s).join('\n'):slide.solution;
      el(content,'div',answer,'solution');
    }else if(slide.bullets?.length){
      const list=el(content,'ul');
      for(const bullet of slide.bullets){
        const row=el(list,'li');
        if(slide.format==='table'){
          for(const cell of bullet.split('|'))el(row,'span',cell.trim());
        }else if(slide.activity_type==='image_match'&&Object.hasOwn(doc.artPatterns,bullet)){
          const pic=el(row,'img');pic.alt=tr('Picture ','Imagen ')+list.children.length;
          pic.src=root+'assets/lesson-art/'+bullet+'.jpg';
        }else emphasized(row,bullet,slide.emphasis);
      }
    }
    if(slide.bank&&!revealed){
      if(parent.closest('.presenter')){
        const key=slide.solution.split(/\r?\n/).map(v=>v.trim()).filter(Boolean);
        const controls=[];
        content.querySelectorAll('li').forEach((row,i)=>{
          const input=el(row,'select','','pair-choice');
          input.setAttribute('aria-label',tr('Answer ','Respuesta ')+(i+1));
          el(input,'option','…').value='';
          for(const v of slide.bank)el(input,'option',v).value=v;
          input.onchange=()=>{delete row.dataset.correct;};
          input.onkeydown=e=>e.stopPropagation();controls.push(input);
        });
        button(content,tr('Check pairs','Comprobar pares'),()=>{
          controls.forEach((input,i)=>input.parentElement.dataset.correct=String(input.value===key[i]));
        });
      }else el(content,'p',slide.bank.join('   ·   '),'word-bank');
    }
    if(slide.diagram) drawDiagram(area,slide.diagram);
    else if(slide.shape)el(area,'div','','slide-shape').dataset.shape=slide.shape;
    else if(slide.photo){
      const image=el(area,'img','','lesson-art');image.alt=slide.title;
      image.src='data:image/jpeg;base64,'+slide.photo;
    }
    else if(slide.art||(!slide.activity_type&&![ 'table','columns','timeline'].includes(slide.format))) {
      const {key:art,variant}=deckArtChoice(slide,section);
      if(art){
        const image=el(area,'img','','lesson-art');
        image.alt='';
        image.src=root+'assets/lesson-art/'+art+'.jpg';
        if(variant)image.dataset.artVariant=variant;
      }
    }
    if(slide.check_question) {
      const check=el(page,'div','','slide-check');
      el(check,'strong',labels.check_question);
      el(check,'span',slide.check_question);
    }
    if(slide.layers&&!revealed)ChalkLayers.paint(page,slide.layers);
    fitCopy(content);
  }
  function presentation(start=null) {
    const deck=[{title:data.title,cover:true,section:labels.title}];
    for(const unit of data.lessons) {
      deck.push({title:unit.title,bullets:[...unit.objectives,...(unit.activities?[]:[unit.hook])],section:labels.objectives});
      deck.push(...unit.slides.filter(slide=>!slide.skip));
      if(unit.activities) deck.push({title:labels.activities,bullets:unit.activities,section:labels.activities});
      else {
        for(let i=0;i<unit.vocabulary.length;i+=3) deck.push({title:labels.vocabulary,section:labels.vocabulary,
          terms:unit.vocabulary.slice(i,i+3)});
        const a=unit.activity;
        deck.push({title:labels.activity,section:labels.activity,bullets:[labels.materials+' · '+a.materials.join(', '),...a.steps,
          labels.support+' · '+a.support,labels.extension+' · '+a.extension]});
      }
      if(unit.song)deck.push({title:unit.song.title,song:unit.song});
      deck.push({title:labels.exitTicket,bullets:unit.exit_ticket?.map((q,i)=>(i+1)+'. '+q.prompt)??unit.exitTicket.split('\n'),section:labels.exitTicket});
    }
    let index=0;
    const dialog=el(editor,'dialog','','presenter');
    dialog.setAttribute('aria-label',tr('Presentation','Presentación'));
    const stage=el(dialog,'div','','slide-frame');
    const songStage=el(dialog,'div','','panel presenter-song');songStage.hidden=true;
    const controls=el(dialog,'div','','actions');
    const jump=el(controls,'select');
    jump.setAttribute('aria-label',tr('Go to slide','Ir a la diapositiva'));
    deck.forEach((slide,i)=>el(jump,'option',(i+1)+' · '+slide.title).value=i);
    jump.onchange=()=>show(Number(jump.value));
    const prev=button(controls,'← '+tr('Previous','Anterior'),()=>show(index-1));
    const counter=el(controls,'span');
    counter.setAttribute('aria-live','polite');
    const next=button(controls,tr('Next','Siguiente')+' →',()=>show(index+1));
    let remote=null,revealed=false;
    const reveal=button(controls,'',()=>{revealed=!revealed;show(index,true);},'primary');
    const read=studio.reader(controls,stage);
    function presenterView(){
      if(remote&&!remote.closed){remote.focus();return;}
      remote=window.open('','_blank','popup,width=560,height=720');
      if(!remote){notify(tr('Allow pop-ups for presenter view.','Permite ventanas emergentes para la vista del docente.'));return;}
      const doc=remote.document;
      doc.title=tr('Teacher notes','Notas docentes');
      doc.documentElement.lang=document.documentElement.lang;
      doc.body.style.cssText='margin:32px;font:18px/1.5 system-ui;background:#f2f7f4;color:#172c2a;overflow-wrap:anywhere';
      const navigation=el(doc.body,'nav');
      for(const main of [prev,reveal,next]){
        const action=el(navigation,'button',main.textContent);
        action.style.cssText='font:inherit;margin:0 6px 10px 0;padding:8px;border-radius:9px;border:1px solid #a0bbb1;background:white;cursor:pointer';
        action.onclick=()=>main.click();
      }
      el(doc.body,'main');
      remote.onkeydown=e=>{
        if(e.key==='ArrowRight')next.click();
        if(e.key==='ArrowLeft')prev.click();
      };
      refreshRemote();
    }
    function refreshRemote(){
      if(!remote||remote.closed)return;
      try{
        const body=remote.document.body,main=body.querySelector('main');
        if(!main)return;
        [prev,reveal,next].forEach((source,n)=>{
          const target=body.querySelectorAll('button')[n];
          target.textContent=source.textContent;target.hidden=source.hidden;target.disabled=source.disabled;
        });
        main.replaceChildren();
        const slide=deck[index];
        el(main,'small',counter.textContent);
        el(main,'h2',slide.title);
        el(main,'p',slide.notes||tr('No notes on this slide.','Sin notas para esta diapositiva.')).style.whiteSpace='pre-wrap';
        if(slide.solution)el(main,'p',tr('Answer · ','Respuesta · ')+slide.solution).style.whiteSpace='pre-wrap';
        if(deck[index+1])el(main,'strong',tr('Next · ','Siguiente · ')+deck[index+1].title);
      }catch{remote=null;}
    }
    button(controls,tr('Presenter view','Vista del docente'),presenterView);
    button(controls,tr('Close','Cerrar'),()=>dialog.close());
    function show(i,keepAnswer=false) {
      editor.querySelectorAll('audio,video').forEach(n=>n.pause());
      index=Math.max(0,Math.min(i,deck.length-1));
      studio.stop();window.LFMusic?.stop();
      if(!keepAnswer)revealed=false;
      const slide=deck[index],song=slide.song;
      stage.hidden=Boolean(song);songStage.hidden=!song;
      if(read)read.hidden=Boolean(song);
      stage.dataset.revealed=revealed?'1':'0';
      reveal.hidden=!slide.solution;
      reveal.textContent=revealed?tr('Hide answer','Ocultar respuesta'):tr('Reveal answer','Mostrar respuesta');
      if(song)window.LFMusic?.mount(songStage,()=>({...song,language:brief.language}));
      else {
        songStage.replaceChildren();preview(stage,slide,index+1,slide.section);
        if(!revealed&&['poll','choice','multi','tf','order'].includes(slide.activity_type)){
          const rows=[...stage.querySelectorAll('li')];
          const ordered=[];
          for(const row of rows){
            row.tabIndex=0;row.setAttribute('role','button');row.setAttribute('aria-pressed','false');
            row.onclick=()=>{
              if(slide.activity_type==='order'){
                const pos=ordered.indexOf(row);
                if(pos<0)ordered.push(row);else ordered.splice(pos,1);
                for(const r of rows){
                  const n=ordered.indexOf(r);
                  r.dataset.rank=n<0?'':n+1;r.setAttribute('aria-pressed',String(n>=0));
                }
              }else{
                const pressed=row.getAttribute('aria-pressed')==='true';
                if(slide.activity_type!=='multi')for(const r of rows)r.setAttribute('aria-pressed','false');
                row.setAttribute('aria-pressed',String(!pressed));
              }
            };
            row.onkeydown=e=>{if(['Enter',' '].includes(e.key)){e.preventDefault();row.click();}};
          }
        }
      }
      jump.value=String(index);
      counter.textContent=(index+1)+' / '+deck.length;
      prev.disabled=index===0;
      next.disabled=index===deck.length-1;
      refreshRemote();
    }
    let origin;
    stage.ontouchstart=e=>origin=e.touches[0];
    stage.ontouchend=e=>{
      if(!origin) return;
      const dx=e.changedTouches[0].clientX-origin.clientX;
      const dy=e.changedTouches[0].clientY-origin.clientY;
      if(Math.abs(dx)>Math.max(50,Math.abs(dy)*2)) show(index+(dx<0?1:-1));
      origin=null;
    };
    dialog.onkeydown=e=>{
      if(e.target===jump && !['ArrowLeft','ArrowRight'].includes(e.key)) return;
      if(e.key==='Home'||e.key==='End') {e.preventDefault();show(e.key==='Home'?0:deck.length-1);}
      if(['ArrowLeft','ArrowRight','PageUp','PageDown'].includes(e.key)){
        e.preventDefault();
        show(index+(['ArrowLeft','PageUp'].includes(e.key)?-1:1));
      }
    };
    const fit=()=>{const copy=stage.querySelector('.slide-copy');if(copy)fitCopy(copy);};
    window.addEventListener('resize',fit);
    dialog.onclose=()=>{studio.stop();remote?.close();window.LFMusic?.stop();window.removeEventListener('resize',fit);dialog.remove();};
    if(user!=='0') fetch(root+'checklist/teach',{method:'POST',body:new URLSearchParams({csrf:document.querySelector('meta[name=csrf]').content})});
    dialog.showModal();
    show(start?deck.indexOf(start):0);
    next.focus();
  }
  function group(parent,key,title=labels[key]) {
    const section=el(parent,'div','','lesson-group');
    section.style.setProperty('--section','#'+doc.colors[key]);
    if(title) el(section,'h3',title);
    return section;
  }
  function structured(parent,unit,k) {
    if(unit.activities) {
      const legacy=group(parent,'activity','');legacy.id='activity-'+k;
      field(legacy,unit,'activities',labels.activities,true);
      editorFold(legacy,labels.activities,false);
      return;
    }
    const vocab=group(parent,'vocabulary');vocab.id='vocabulary-'+k;
    const cards=el(vocab,'div','','definitions');
    unit.vocabulary.forEach((v,i)=>{
      const card=el(cards,'div','','definition');
      field(card,v,'term');
      field(card,v,'definition');
      button(card,tr('Remove term','Quitar término'),()=>{
        unit.vocabulary.splice(i,1);change();render();
      },'delete').disabled=unit.vocabulary.length===1;
    });
    button(vocab,tr('+ Add term','+ Añadir término'),()=>{
      unit.vocabulary.push({term:'',definition:''});change();render();
    }).disabled=unit.vocabulary.length>=60;
    editorFold(vocab,labels.vocabulary+' · '+unit.vocabulary.length,false,vocab.querySelector('h3'));
    const activity=group(parent,'activity');activity.id='activity-'+k;
    for(const key of ['materials','steps','support','extension']) field(activity,unit.activity,key,labels[key],['materials','steps'].includes(key));
    editorFold(activity,labels.activity,false,activity.querySelector('h3'));
  }
  function blockEditor(parent,slide,refresh){
    const group=el(parent,'fieldset','','slide-blocks');
    el(group,'legend',tr('Content blocks','Bloques de contenido'));
    const rows=el(group,'div');
    const add=button(group,tr('+ Add block','+ Añadir bloque'),()=>{
      slide.bullets.push('');
      redraw(slide.bullets.length-1);
    });
    const blocks=slide.bullets;
    function move(from,to){
      if(from===to||to<0||to>=blocks.length)return;
      blocks.splice(to,0,...blocks.splice(from,1));
      redraw(to);
    }
    function redraw(focus){
      rows.replaceChildren();
      let dragging;
      blocks.forEach((line,i)=>{
        const row=el(rows,'div','','block-row');
        const input=field(row,blocks,i,tr('Block ','Bloque ')+(i+1));
        input.maxLength=3000;
        const actions=el(row,'div','','block-actions');
        const handle=el(actions,'span','⠿','block-handle');
        handle.title=tr('Drag to reorder','Arrastra para reordenar');
        handle.draggable=true;
        handle.ondragstart=event=>{dragging=i;event.dataTransfer.setData('text/plain',String(i+1));};
        handle.ondragend=()=>{dragging=undefined;};
        row.ondragover=event=>{if(dragging!==undefined)event.preventDefault();};
        row.ondrop=event=>{
          if(dragging===undefined)return;
          event.preventDefault();move(dragging,i);dragging=undefined;
        };
        const control=(symbol,label,fn,disabled)=>{
          const b=button(actions,symbol,fn);
          b.disabled=disabled;b.title=label;b.setAttribute('aria-label',label);
        };
        control('↑',tr('Move block up','Subir bloque'),()=>move(i,i-1),i===0);
        control('↓',tr('Move block down','Bajar bloque'),()=>move(i,i+1),i===blocks.length-1);
        control('⧉',tr('Duplicate block','Duplicar bloque'),()=>{
          blocks.splice(i+1,0,blocks[i]);redraw(i+1);
        },blocks.length>=60);
        control('×',tr('Remove block','Quitar bloque'),()=>{
          blocks.splice(i,1);redraw(Math.min(i,blocks.length-1));
        },blocks.length<=1);
      });
      add.disabled=blocks.length>=60;
      if(focus!==undefined){
        change();refresh();resizeAll();
        rows.children[focus]?.querySelector('textarea').focus();
      }
    }
    redraw();
    return rows;
  }
  const editingSlides=new WeakSet();
  function insert(k,i,slide){
    const list=data.lessons[k].slides;
    if(list.length>=60)return;
    list.splice(i+1,0,slide);editingSlides.add(slide);
    change();currentPart='slide-'+k+'-'+(i+1);render();
    const title=document.getElementById(currentPart).querySelector('.slide-inputs textarea');
    jumpTo(title,'center');title.focus({preventScroll:true});
  }
  const studio=slideStudio({editor,doc,el,button,field,pick,layoutNames,labels,getData:()=>data,insert,generate,change,render,save,jumpTo,savedArtGrid,deckArtwork});
  function item(parent,list,index,path,isSlide) {
    const obj=list[index];
    const box=el(parent,'div','','item');
    box.id=isSlide?'slide-'+path[1]+'-'+index:path[0]+'-'+index;
    if(isSlide){
      box.wasEditing=editingSlides.has(obj);
      box.rememberEditing=open=>open?editingSlides.add(obj):editingSlides.delete(obj);
      box.moveSlide=to=>{
        if(to===index||to<0||to>=list.length)return;
        list.splice(to,0,...list.splice(index,1));
        change();currentPart='slide-'+path[1]+'-'+to;render();
        document.getElementById(currentPart)?.closest('.slides-group')?.querySelector('[aria-pressed=true]')?.focus();
      };
    }
    const bar=el(box,'div','','actions');
    if(isSlide)el(bar,'strong',labels.slide+' '+(index+1));
    for(const [dir,symbol] of [[-1,'↑'],[1,'↓']]) {
      const b=button(bar,symbol,()=>{
        if(isSlide)return box.moveSlide(index+dir);
        [list[index],list[index+dir]]=[list[index+dir],obj];change();render();
        jumpTo(document.getElementById(path[0]+'-'+(index+dir)));
      });
      b.disabled=!list[index+dir];
      b.setAttribute('aria-label',dir===-1?tr('Move up','Subir'):tr('Move down','Bajar'));
    }
    if(isSlide) {
      button(bar,tr('Start here','Presentar desde aquí'),()=>presentation(obj));
      button(bar,tr('Duplicate','Duplicar'),()=>{
        const copy=structuredClone(obj);editingSlides.add(copy);
        list.splice(index+1,0,copy);change();render();
        jumpTo(document.getElementById('slide-'+path[1]+'-'+(index+1)));
      }).disabled=list.length>=60;
    }
    button(bar,tr('Regenerate · 1 generation','Regenerar · 1 generación'),()=>generate('replace',[...path,index]));
    button(bar,tr('Edit with AI','Editar con IA'),()=>{
      const dialog=el(editor,'dialog','','rewrite-dialog');
      const label=el(dialog,'label',tr('What should change?','¿Qué quieres cambiar?'));
      const input=el(label,'textarea');
      input.dataset.optional='1';input.maxLength=500;
      input.rows=4;
      input.placeholder=tr('Use a real-world example from sports','Usa un ejemplo cotidiano de deportes');
      const suggestions=el(dialog,'div','','actions');
      const requests=[tr('Use an example from Mexico','Usa un ejemplo de México'),tr('Use simpler language','Explícalo con palabras más sencillas')];
      if(path[0]==='lessons')requests.push(tr('Add a five-minute activity','Agrega una actividad de 5 minutos'));
      for(const request of requests)button(suggestions,request,()=>{
        input.value=[input.value.trim(),request].filter(Boolean).join('. ').slice(0,500);
        input.focus();
      });
      const actions=el(dialog,'div','','actions');
      button(actions,tr('Cancel','Cancelar'),()=>dialog.close());
      button(actions,tr('Rewrite · 1 generation','Reescribir · 1 generación'),()=>{
        if (!input.value.trim()) return input.focus();
        dialog.close();
        generate('replace',[...path,index],input.value.trim());
      },'primary');
      dialog.onclose=()=>dialog.remove();
      dialog.showModal();
    });
    button(bar,tr('Remove','Quitar'),()=>{
      if(confirm(tr('Remove this item?','¿Quitar este elemento?'))) {
        list.splice(index,1);
        if(isSlide&&list.every(s=>s.skip))delete list[0].skip;
        change();
        if(isSlide)currentPart='slide-'+path[1]+'-'+Math.min(index,list.length-1);
        render();
      }
    },'delete').disabled=list.length===1;
    if(isSlide) {
      const layout=el(box,'div','','slide-layout');
      const frame=el(layout,'div','','slide-frame');
      const fields=el(layout,'div','','slide-inputs');
      const warning=el(layout,'small',tr('Some text needs scrolling. Move a block to another slide for presentation.','Hace falta desplazarse para leer todo. Pasa un bloque a otra diapositiva para presentar.'),'overflow-warning');
      warning.hidden=true;
      const refresh=()=>{
        preview(frame,obj,index+1);
        box.updateThumbnail?.();
      };
      const style=el(fields,'div','','slide-options');
      pick(style,tr('Layout','Diseño'),layoutNames,obj.layout||'standard',value=>{
        obj.layout=value;change();refresh();
      });
      pick(style,tr('Icon','Ícono'),iconNames,obj.icon||'subject',value=>{
        if(value==='subject') delete obj.icon;else obj.icon=value;
        change();refresh();
      });
      const title=field(fields,obj,'title');
      const rows=blockEditor(fields,obj,refresh);
      frame.title=tr('Click the title, a block or the check to edit it','Haz clic en el título, un bloque o la pregunta para editar');
      frame.onclick=event=>{
        if(event.target.closest('a,textarea,.canvas-object'))return;
        const li=event.target.closest('li');
        const target=li?rows.children[[...li.parentElement.children].indexOf(li)]?.querySelector('textarea'):
          event.target.closest('.slide-check')?fields.querySelector('.check-field'):
          event.target.closest('.solution')?[...style.querySelectorAll('textarea')].at(-1):title;
        if(!target)return;
        const node=event.target.closest('li,.slide-check,.solution,.slide-heading');
        if(node&&box.matches('.editing-slide')){
          // Keep the original field as the source of validation and undo while typing on canvas.
          const original=target.value, rect=node.getBoundingClientRect(),bounds=frame.getBoundingClientRect();
          const input=el(frame,'textarea','','inline-slide-text');
          input.maxLength=target.maxLength;input.value=original;
          input.setAttribute('aria-label',tr('Edit on slide','Editar en diapositiva'));
          input.style.left=Math.max(0,rect.left-bounds.left-4)+'px';
          input.style.width=Math.min(bounds.right-rect.left,Math.max(155,rect.width+8))+'px';
          input.style.fontSize=Math.max(14,parseFloat(getComputedStyle(node).fontSize))+'px';
          function position(){
            input.style.height='auto';
            const h=Math.min(bounds.height,input.scrollHeight+8);
            input.style.height=h+'px';input.style.top=Math.min(bounds.height-h,Math.max(0,rect.top-bounds.top-6))+'px';
          }
          input.oninput=e=>{
            e.stopPropagation();target.value=input.value;target.oninput();position();
          };
          input.onkeydown=e=>{
            if(e.key==='Escape'){target.value=original;target.oninput();input.blur();}
            if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();input.blur();}
          };
          input.onblur=()=>{input.remove();target.dispatchEvent(new Event('input',{bubbles:true}));};
          position();input.focus({preventScroll:true});input.select();
        }else{jumpTo(target,'center');target.focus({preventScroll:true});}
      };
      const emphasis=el(el(fields,'label',tr('Highlight a word or phrase in the bullets (optional)','Resaltar una palabra o frase en las viñetas (opcional)')),'input');
      emphasis.maxLength=70;
      emphasis.value=obj.emphasis||'';
      emphasis.oninput=()=>{
        if(emphasis.value.trim()) obj.emphasis=emphasis.value.trim();else delete obj.emphasis;
        change();
      };
      if('check_question' in obj) {
        field(fields,obj,'check_question',labels.check_question,false,'check-field');
        button(fields,tr('Remove quick check','Quitar pregunta de comprobación'),()=>{
          delete obj.check_question;change();render();
        });
      }
      else button(fields,tr('+ Add quick check','+ Añadir pregunta de comprobación'),()=>{
        obj.check_question='';change();render();
        jumpTo(document.getElementById(box.id));
      });
      diagramEditor(fields,obj,refresh);
      videoField(fields,obj);
      if('visual_suggestion' in obj) field(fields,obj,'visual_suggestion');
      field(fields,obj,'notes',labels.notes,false,'speaker-field');
      box.stopReading=studio.stop;
      studio.mount({box,frame,fields,style,slide:obj,k:path[1],i:index,list,refresh,bar});
      pageBreak(fields,obj);
      fields.addEventListener('input',refresh);
      refresh();
    } else {
      box.classList.add('paper-task','editable-question');
      const controls=el(box,'div','','question-tools');
      controls.append(bar);
      if(path[0]==='worksheet'){
        if(obj.section){
          const section=el(box,'div','','worksheet-section paper-passage');
          paperField(section,obj.section,'title',tr('Section heading','Título de sección'),false,'paper-heading-field');
          paperField(section,obj.section,'instructions',tr('Reading or directions','Lectura o indicaciones'));
          button(section,tr('Remove section heading and directions','Quitar título e indicaciones'),()=>{
            delete obj.section;change();render();jumpTo(document.getElementById(box.id));
          });
        }else button(bar,tr('+ Section before','+ Sección anterior'),()=>{
          obj.section={title:'',instructions:''};
          change();render();
          const heading=document.getElementById(box.id).querySelector('.worksheet-section textarea');
          jumpTo(heading,'center');heading.focus({preventScroll:true});
        });
      }
      const select=el(el(controls,'label',tr('Question type','Tipo de pregunta')),'select');
      for(const kind of (path[0]==='quiz'?['choice','multi','tf','blank','match','image_match','order','sort','label','poll','short']:['choice','short','blank'])) {
        el(select,'option',labels[kind]).value=kind;
      }
      select.value=obj.kind;
      select.onchange=()=>{
        obj.kind=select.value;
        obj.choices=['choice','multi','poll'].includes(obj.kind)?Array(doc.choices).fill(''):[];obj.task_items=[];obj.task_targets=[];obj.answer='';
        answers=true;change();render();
      };
      const prompt=el(box,'div','','paper-prompt');
      el(prompt,'b',String(index+1)+'.');
      paperField(prompt,obj,'prompt',labels.prompt);
      if(path[0]==='worksheet'&&!['image_match','label'].includes(obj.kind)){
        if(obj.art&&obj.art!=='none')paperArt(box,obj.art);
        button(box,tr('Change question illustration','Cambiar ilustración de la pregunta'),()=>chooseDocumentArt({
          item:obj,context:{title:obj.prompt},current:obj.art,optional:true
        }),'paper-art-button');
      }
      if(obj.kind==='tf')el(box,'p',tr('○ True     ○ False','○ Verdadero     ○ Falso'),'paper-bank');
      if((path[0]==='worksheet' && (doc.worksheetTemplate!=='mixed'||obj.task_items?.length||obj.task_targets?.length)) || ['sort','label','match','image_match','order'].includes(obj.kind)) {
        obj.task_items??=[];obj.task_targets??=[];
        if(obj.kind==='image_match'){
          const row=el(box,'div','','quiz-image-preview paper-pictures');
          for(const [i,name] of obj.task_items.entries()){
            if(!Object.hasOwn(doc.artPatterns,name))continue;
            const figure=el(row,'figure');
            const image=el(figure,'img');image.src=root+'assets/lesson-art/'+name+'.jpg';image.alt=name;
            el(figure,'figcaption',(i+1)+'. '+name);
            button(figure,tr('Remove','Quitar'),()=>{obj.task_items.splice(i,1);change();render();jumpTo(document.getElementById(box.id));});
          }
          const chooser=el(el(controls,'label',tr('Add an original illustration','Añadir una ilustración original')),'select');
          el(chooser,'option',tr('Choose an illustration','Elige una ilustración')).value='';
          for(const name of Object.keys(doc.artPatterns).filter(key=>allowedArt(key)&&!obj.task_items.includes(key)))el(chooser,'option',name).value=name;
          chooser.disabled=obj.task_items.length>=6;
          chooser.onchange=()=>{if(chooser.value){obj.task_items.push(chooser.value);change();render();jumpTo(document.getElementById(box.id));}};
          el(controls,'small',tr('Use 2–6 illustrations. In the answer key, enter the correct label for each image in the displayed order, one per line.','Usa 2–6 ilustraciones. En la clave de respuestas, escribe la etiqueta correcta de cada imagen en el orden mostrado, una por línea.'));
        }else paperField(obj.task_items.length?box:controls,obj,'task_items',tr('Items / clues','Elementos / pistas'),true,'paper-list-field',true).dataset.optional='1';
        if(obj.kind!=='order')paperField(obj.task_targets.length?box:controls,obj,'task_targets',tr('Options / word bank','Opciones / banco de palabras'),true,'paper-bank-field',true).dataset.optional='1';
        if(['sort','label','match','order','multi','tf'].includes(obj.kind)) el(controls,'small',tr('Ensure the answer key follows the format for this question.','Verifica que la clave de respuestas coincida con el formato de esta pregunta.'));
      }
      const print=el(controls,'div','','question-print');
      if(!['choice','multi','poll'].includes(obj.kind)) {
        const numbers=Object.fromEntries(Array.from({length:8},(_,i)=>[i+1,String(i+1)]));
        pick(print,tr('Answer lines','Renglones para responder'),numbers,obj.response_lines||(obj.kind==='short'?3:1),value=>{
          obj.response_lines=Number(value);drawWritingLines();change();refreshEditorLayout();
        });
      }
      if(index>0) {
        pageBreak(print,obj);
        print.addEventListener('change',refreshEditorLayout);
      }
      const writing=el(box,'div','','paper-writing');
      function drawWritingLines(){
        writing.replaceChildren();
        if(['choice','multi','poll'].includes(obj.kind))return;
        for(let i=0;i<(obj.response_lines||(obj.kind==='short'?3:1));i++)el(writing,'div','','paper-line');
      }
      drawWritingLines();
      if(['choice','multi','poll'].includes(obj.kind)) {
        const options=el(box,'div','','paper-choice-grid');
        if(obj.choices.length) {
          obj.choices.forEach((choice,i)=>{
            const line=el(options,'div','','paper-prompt');
            el(line,'b',String.fromCharCode(65+i)+'.');
            paperField(line,obj.choices,i,labels.choices+' '+String.fromCharCode(65+i));
          });
        }else paperField(options,obj,'choices',labels.choices,true);
      }
      box.append(controls);
      const details=editorFold(controls,tr('Question settings','Configurar pregunta'),false,null,obj);
      details.addEventListener('toggle',refreshEditorLayout);
      box.addEventListener('input',()=>{
        const option=[...editor.querySelector('.jump-section').options].find(option=>option.value===box.id);
        if(option)option.textContent='  '+labels.prompt+' '+(index+1)+' · '+obj.prompt;
      });
      return box;
    }
    const caption=()=>(isSlide?labels.slide:labels.prompt)+' '+(index+1)+' · '+(isSlide?obj.title:(obj.section?.title?obj.section.title+' · ':'')+obj.prompt);
    const details=editorFold(box,caption(),index===0,null,obj);
    box.addEventListener('input',()=>{
      details.querySelector(':scope > summary > .resource-section-label').textContent=caption();
      const option=[...editor.querySelector('.jump-section').options].find(option=>option.value===box.id);
      if(option)option.textContent='  '+caption();
    });
  }
  function toggle(parent,label,value,set) {
    const wrap=el(parent,'label','','toggle');
    const input=el(wrap,'input');
    input.type='checkbox';input.checked=value;
    input.onchange=()=>{
      const index=[...editor.querySelectorAll('.toggle input')].indexOf(input);
      const before=input.getBoundingClientRect().top;
      set(input.checked);
      render();
      const next=editor.querySelectorAll('.toggle input')[index];
      window.scrollBy(0,next.getBoundingClientRect().top-before);
      next.focus({preventScroll:true});
    };
    el(wrap,'span',label);
  }
  const institution = {};
  function institutionalOptions(parent) {
    const details=el(parent,'details');
    el(details,'summary',tr('School header and checklist · Word / PDF','Encabezado y lista de cotejo · Word / PDF'));
    const fields=el(details,'div','','plan-options');
    const labels={
      school:tr('School','Escuela'), cct:'CCT', cycle:tr('School year','Ciclo escolar'),
      teacher:tr('Teacher','Docente'), signature:tr('Signature line','Firma (nombre o línea)'),
      criterion:tr('Checklist · one criterion per line','Lista de cotejo · un criterio por línea')
    };
    for(const [key,label] of Object.entries(labels)){
      const input=el(el(fields,'label',label),key==='criterion'?'textarea':'input');
      input.maxLength=key==='criterion'?800:90;
      input.value=institution[key]||'';
      if(key==='signature')input.placeholder='________________';
      input.oninput=()=>institution[key]=input.value;
    }
    el(details,'small',tr('Optional for this session. Leave blank to omit.','Opcional para esta sesión. Deja en blanco para omitir.'));
  }
  function exportDoc(format,toDrive=false,classroom=false) {
    rememberSetup();
    const route=root+'export/'+id+'?format='+format+'&keys='+Number(exportKeys)+'&notes='+Number(notes)+'&appendix='+Number(appendix)+'&scope='+encodeURIComponent(scope)+'&paper='+paper+'&ink='+Number(ink)+'&orientation='+orientation+'&name_date='+Number(nameDate)+'&font_size='+fontSize+'&line_spacing='+lineSpacing+'&margins='+Object.values(margins).join(',');
    const extra=['pdf','docx'].includes(format)?{...institution}:{};
    if(toDrive)return ChalkCloud.drive(route,async()=>{await save();return version;},extra,classroom);
    run(saving,async()=>{
      await save();
      if(Object.values(extra).some(value=>value.trim())){
        const download=el(document.body,'form');
        download.method='post';
        download.action=route;
        for(const [key,value] of Object.entries({...extra,csrf:$('meta[name=csrf]').content})){
          const input=el(download,'input');
          input.type='hidden';
          input.name=key;
          input.value=value;
        }
        download.submit();
        download.remove();
      } else if(format==='copy') {
        const reply=await fetch(route);
        if(!reply.ok || reply.redirected) throw new Error(errors.session);
        const html=await reply.text();
        const node=el(document.body,'div');
        node.style.cssText='position:fixed;left:-10000px;top:0;';
        // HTML is rendered exclusively by the escaping server-side export template.
        node.innerHTML=html;
        const text=node.innerText;
        try {
          await navigator.clipboard.write([new ClipboardItem({'text/html':new Blob([html],{type:'text/html'}),'text/plain':new Blob([text],{type:'text/plain'})})]);
          notify(tr('Copied. Paste into Google Docs.','Copiado. Pega en Google Docs.'));
        } catch {
          busy.close();
          const selection=getSelection();
          selection.selectAllChildren(node);
          if(document.execCommand('copy')) notify(tr('Copied','Copiado'));
          else location.assign(route.replace('format=copy','format=print'));
          selection.removeAllRanges();
        } finally {node.remove();}
      } else location.assign(route);
    });
  }
  const revisionHistory=[];
  let instructionDraft='',revisionSource='';
  function revisionPanel(parent){
    const panel=el(parent,'section','','panel resource-assistant');
    panel.id='resource-assistant';
    el(panel,'h2',tr('Resource assistant','Asistente de recursos'));
    if(doc.localReplay)el(panel,'p',tr('Local replay · Saved editing responses. Requests are simulated using the current resource and sample guidance, with zero API tokens.','Prueba local · Respuestas guardadas. Los cambios se simulan con el recurso actual y ejemplos, sin consumo de tokens.'),'notice');
    const conversation=el(panel,'div','','resource-conversation');
    conversation.setAttribute('aria-live','polite');
    for(const entry of revisionHistory){
      el(conversation,'p',entry.text,entry.role==='teacher'?'teacher-message':'assistant-message');
    }
    const text=el(el(panel,'label',tr('Ask how to change this resource','Indica cómo cambiar este recurso')),'textarea');
    text.value=instructionDraft;
    text.oninput=()=>{instructionDraft=text.value;};
    text.dataset.optional='1';text.rows=3;text.maxLength=1000;
    const source=el(panel,'details','','assistant-source');
    source.open=Boolean(revisionSource);
    el(source,'summary',tr('Add reference material','Añadir material de referencia'));
    const upload=el(el(source,'label',tr('Import PDF, Word, PowerPoint, text or subtitles','Importar PDF, Word, PowerPoint, texto o subtítulos')),'input');
    upload.type='file';upload.accept='.pdf,.docx,.pptx,.txt,.vtt,.srt';
    const excerpt=el(el(source,'label',tr('Reference text for this revision','Texto de referencia para esta revisión')),'textarea');
    excerpt.maxLength=10000;excerpt.rows=4;excerpt.value=revisionSource;
    excerpt.oninput=()=>{revisionSource=excerpt.value;};
    upload.onchange=()=>{
      const file=upload.files[0];
      if(file)run(tr('Reading file…','Leyendo archivo…'),async()=>{
        excerpt.value=revisionSource=await sourceText(file,'');
        resize(excerpt);
      });
    };
    el(source,'small',tr('Review the extracted text before applying changes. Leave out student information.','Revisa el texto antes de aplicar los cambios. Omite los datos de estudiantes.'));
    const suggestions=el(panel,'div','','actions');
    for(const suggestion of [
      tr('Add more practice activities','Añade más actividades de práctica'),
      tr('Make the language easier to read','Simplifica el lenguaje'),
      tr('Check the answer keys for accuracy','Comprueba que las respuestas sean correctas')
    ])button(suggestions,suggestion,()=>{text.value=instructionDraft=suggestion;text.focus();});
    button(panel,tr('Apply changes','Aplicar cambios'),()=>{
      const instruction=text.value.trim();
      if(!instruction)return text.focus();
      if(busy.open)return;
      run(tr('Revising your resource…','Revisando tu recurso…'),async()=>{
        await save();
        const updated=await api({action:'revise',id,version,instruction,reference:revisionSource.trim()});
        revisionHistory.push({role:'teacher',text:instruction},{role:'assistant',text:doc.localReplay?tr('Applied a saved local revision. Review the changes.','Se aplicó una revisión local guardada. Revisa los cambios.'):tr('Updated your resource. Review the changes before teaching.','Recurso actualizado. Revisa los cambios antes de enseñar.')});
        revisionSource=instructionDraft='';acceptRevision(updated);
        document.querySelectorAll('[data-left]').forEach(n=>n.textContent=updated.remaining);
        render();jumpTo(document.getElementById('resource-assistant'));
      });
    },'primary');
    el(panel,'small',tr('Each applied AI revision uses one generation.','Cada revisión aplicada con IA utiliza una generación.'));
  }
  function paperField(parent,obj,key,label,list=false,style='',visibleLabel=false) {
    const area=field(parent,obj,key,label,list);
    area.parentElement.classList.add('paper-edit-field');
    if(!visibleLabel)area.parentElement.classList.add('paper-label-hidden');
    if(style)area.parentElement.classList.add(style);
    area.addEventListener('blur',refreshEditorLayout);
    return area;
  }
  function passageTerms() {
    const terms=[...(data.vocabulary||[]),...(data.lessons||[]).flatMap(unit=>unit.vocabulary||[])].map(v=>v.term);
    if(/water|agua/i.test(brief.topic||data.title))terms.push('evaporation','condensation','precipitation','evaporación','condensación','precipitación');
    return [...new Set(terms.filter(Boolean))];
  }
  function drawProse(element,text,terms=[]) {
    element.replaceChildren();
    const vocabulary=new Set(terms.map(term=>term.toLowerCase()));
    const escaped=terms.sort((a,b)=>b.length-a.length).map(term=>term.replace(/[.*+?^{}$()|[\]\\]/g,'\\$&'));
    const pattern=escaped.length?new RegExp('(?<!\\p{L})('+escaped.join('|')+')(?!\\p{L})','giu'):null;
    for(const part of pattern?text.split(pattern):[text]){
      if(vocabulary.has(part.toLowerCase()))el(element,'strong',part);
      else element.append(document.createTextNode(part));
    }
  }
  function paperProse(parent,obj,key,label,highlight=false) {
    const prose=el(parent,'div','','paper-edit-prose');
    prose.contentEditable='plaintext-only';
    prose.setAttribute('role','textbox');
    prose.setAttribute('aria-multiline','true');
    prose.setAttribute('aria-label',label);
    prose.dataset.content='1';
    const draw=()=>drawProse(prose,obj[key],highlight?passageTerms():[]);
    draw();
    prose.oninput=()=>{
      const text=prose.innerText.replace(/\r\n/g,'\n');
      obj[key]=text.slice(0,3000);
      if(text.length>3000)draw();
      change(prose);
    };
    prose.onblur=()=>{draw();refreshEditorLayout();};
    return prose;
  }
  function paperArt(parent,key) {
    if(!key||!Object.hasOwn(doc.artPatterns,key))return;
    const image=el(parent,'img','','paper-artwork');
    image.src=root+'assets/lesson-art/'+key+'.jpg';
    image.alt='';
    return image;
  }
  function chooseDocumentArt({item=null,context={title:brief.topic},current=documentArtwork(),optional=false}={}){
    const dialog=el(document.body,'dialog','','paper-art-gallery');
    dialog.setAttribute('aria-label',tr('Choose an illustration','Elige una ilustración'));
    el(dialog,'h2',tr('Choose an illustration','Elige una ilustración'));
    const actions=el(dialog,'div','','actions');
    function select(key) {
      const target=item||data;
      const field=item?'art':'paper_art';
      if(key==='auto')delete target[field];
      else target[field]=key;
      dialog.close();change();render();
    }
    if(!optional)button(actions,tr('Automatic','Automática'),()=>select('auto'));
    button(actions,tr('No illustration','Sin ilustración'),()=>select('none'));
    button(actions,tr('Cancel','Cancelar'),()=>dialog.close());
    savedArtGrid(dialog,context,current,select);
    dialog.onclose=()=>dialog.remove();dialog.showModal();
  }
  function paperIdentity(parent) {
    const identity=el(parent,'div','','paper-identity');identity.hidden=!nameDate;
    el(identity,'span',tr('Name','Nombre'));
    el(identity,'span',tr('Date','Fecha'));
  }
  function paperDimensions(){
    const a4=paper==='a4'||(paper==='auto'&&brief.language==='es');
    const portrait=a4?[595.28,841.89]:[612,792];
    return orientation==='landscape'?[portrait[1],portrait[0]]:portrait;
  }
  function applyPaperSetup(rootElement){
    const [width,height]=paperDimensions();
    const pointSize={small:9,standard:10.5,large:13,huge:16}[fontSize]||10.5;
    rootElement.style.setProperty('--paper-ratio',height/width);
    rootElement.style.setProperty('--paper-text-size','clamp(15px,'+(pointSize*100/width)+'cqw,26px)');
    rootElement.style.setProperty('--paper-leading',lineSpacing);
    rootElement.style.setProperty('--paper-margins',[margins.top,margins.right,margins.bottom+12,margins.left].map(value=>(value*100/width)+'%').join(' '));
    rootElement.querySelectorAll('.paper-identity').forEach(node=>node.hidden=!nameDate);
  }
  function addPaper(stack) {
    const page=el(stack,'article','','student-paper');
    const footer=el(page,'footer','Planea tu Clase  ·  '+stack.childElementCount);
    footer.setAttribute('aria-hidden','true');
    return page;
  }
  // Reflow the existing editing nodes. Moving a live textarea while it has focus
  // interrupts typing, so page boundaries are recalculated after the edit.
  const paperLayouts=[];
  function mountPaper(parent,header,blocks,breakBefore=()=>false) {
    const stack=el(parent,'div','','paper-stack editor-paper-stack');
    const layout={stack,header,blocks,breakBefore};
    paperLayouts.push(layout);
    stack.addEventListener('focusout',refreshEditorLayout);
    addPaper(stack).append(header,...blocks);
    return stack;
  }
  function paginateDocuments(){
    for(const layout of paperLayouts){
      const {stack,header,blocks,breakBefore}=layout;
      if(!stack.isConnected||!stack.clientWidth||stack.contains(document.activeElement))continue;
      // Check the current arrangement before replacing any pages.
      const measurements=[paperDimensions().join(','),stack.clientWidth,header.offsetHeight,...blocks.map((block,i)=>block.offsetHeight+':'+breakBefore(i))].join(',');
      if(layout.measurements===measurements)continue;
      layout.measurements=measurements;
      const before=stack.getBoundingClientRect().top;
      stack.replaceChildren();
      let page=addPaper(stack);
      page.append(header);
      for(const [i,block] of blocks.entries()){
        page.append(block);
        const preceding=page.children.length>2;
        if(preceding&&(breakBefore(i)||page.offsetHeight>page.offsetWidth*(paperDimensions()[1]/paperDimensions()[0]) + 4)){
          page=addPaper(stack);
          page.append(block);
        }
      }
      const after=stack.getBoundingClientRect().top;
      if(before<0&&after!==before)window.scrollBy(0,after-before);
      layout.measurements=[paperDimensions().join(','),stack.clientWidth,header.offsetHeight,...blocks.map((block,i)=>block.offsetHeight+':'+breakBefore(i))].join(',');
    }
  }
  function documentHeader(parent,titleField,identity=true) {
    const header=el(parent,'div','','document-header');
    if(identity)paperIdentity(header);
    if(titleField){
      titleField.parentElement.classList.add('paper-edit-field','paper-label-hidden','paper-title-field');
      titleField.addEventListener('blur',refreshEditorLayout);
      header.append(titleField.parentElement);
    }else el(header,'h1',data.title);
    return header;
  }
  function sectionHeader(parent,titleField,group) {
    const header=documentHeader(parent,titleField,['levels','pages'].includes(group));
    if(!titleField||!['pages','panels','messages','comments'].includes(group))el(header,'h2',doc.extraLabels[group]||'');
    return header;
  }
  function studentPages(part) {
    const test=data[part];
    const dialog=el(document.body,'dialog','','paper-preview');
    dialog.setAttribute('aria-label',tr('Student preview','Vista del estudiante'));
    const controls=el(dialog,'div','','paper-controls');
    el(controls,'strong',labels[part]);
    button(controls,tr('Print','Imprimir'),()=>window.print());
    button(controls,tr('Back to editor','Volver al editor'),()=>dialog.close(),'primary');
    dialog.onclose=()=>dialog.remove();
    const palette=doc.themes[data.theme||'grove'],design=doc.themeDesigns[data.theme||'grove'];
    dialog.dataset.resourceDesign=data.theme||'grove';
    dialog.style.setProperty('--paper-heading',doc.fonts[data.font||design.font]);
    dialog.style.setProperty('--paper-body',doc.fonts[design.body]);
    applyPaperSetup(dialog);
    dialog.style.setProperty('--paper-ink','#'+palette[0]);
    dialog.style.setProperty('--paper-accent','#'+palette[1]);
    dialog.style.setProperty('--paper-tint','#'+palette[2]);
    const pages=el(dialog,'div','','paper-stack');
    function page(){
      const sheet=el(pages,'article','','student-paper');
      const footer=el(sheet,'footer','Planea tu Clase  ·  '+pages.childElementCount);
      footer.setAttribute('aria-hidden','true');
      return sheet;
    }
    let sheet=page();
    const identity=el(sheet,'div','','paper-identity');identity.hidden=!nameDate;
    el(identity,'span',tr('Name','Nombre'));
    el(identity,'span',tr('Date','Fecha'));
    el(sheet,'h1',data.title);
    const passage=el(sheet,'div','','paper-passage');
    const art=part==='worksheet'?documentArtwork():null;
    if(art){
      const img=el(passage,'img');
      img.src=root+'assets/lesson-art/'+art+'.jpg';
      img.alt='';
    }
    const story=doc.worksheetTemplate==='reading_comprehension'&&part==='worksheet';
    if(story)el(passage,'h2',tr('Read the story','Lee el cuento'));
    const passageText=el(passage,'div','','paper-preview-prose');
    drawProse(passageText,test.instructions,story?passageTerms():[]);
    const parts=[];
    for(const [i,q] of test.questions.entries()){
      const block=el(sheet,'section','','paper-task');
      if(q.section){
        el(block,'h2',q.section.title);
        el(block,'p',q.section.instructions);
      }else if(i===0)el(block,'h2',story?tr('Explore the story','Explora el cuento'):tr('Your turn','Tu turno'));
      const prompt=el(block,'p','','paper-prompt');
      el(prompt,'b',String(i+1));
      el(prompt,'span',q.prompt);
      if(part==='worksheet'&&!['image_match','label'].includes(q.kind)&&q.art&&q.art!=='none')paperArt(block,q.art);
      if(q.kind==='image_match'){
        const row=el(block,'div','','paper-pictures');
        for(const [n,key] of q.task_items.entries()){
          if(!Object.hasOwn(doc.artPatterns,key))continue;
          const figure=el(row,'figure');
          const img=el(figure,'img');
          img.src=root+'assets/lesson-art/'+key+'.jpg';
          img.alt='';
          el(figure,'figcaption',String(n+1));
        }
      }else if(q.task_items?.length)el(block,'p',q.task_items.join('  •  '));
      if(q.task_targets?.length)el(block,'p',q.task_targets.join('  /  '),'paper-bank');
      const options=q.kind==='tf'?[tr('True','Verdadero'),tr('False','Falso')]:q.choices;
      if(options.length){
        const list=el(block,'ol');
        for(const choice of options)el(list,'li',choice);
      }
      if(!options.length||q.kind==='tf'){
        const count=q.response_lines||(q.kind==='short'?3:1);
        for(let line=0;line<count;line++)el(block,'div','','paper-line');
      }
      parts.push(block);
    }
    dialog.showModal();
    // Measure at the actual display width so a question travels with its writing space.
    for(const block of parts)block.remove();
    for(const [i,block] of parts.entries()){
      sheet.append(block);
      if((i>0&&test.questions[i].page_before)||(sheet.children.length>2&&sheet.offsetHeight>sheet.offsetWidth*(paperDimensions()[1]/paperDimensions()[0])+4)){
        sheet=page();
        sheet.append(block);
      }
    }
  }
  function toolbarIcon(control,name){
    control.title=control.textContent;
    control.setAttribute('aria-label',control.textContent);
    control.replaceChildren(resourceIconElement(name));
  }
  function render() {
    studio.stop();window.LFMusic?.stop();
    const wasEditing=editor.querySelector('.item.editing-slide:not(.work-away)')?.id;
    if(wasEditing===currentPart && wasEditing){
      const [,unit,slide]=wasEditing.split('-');
      const active=data.lessons?.[unit]?.slides[slide];
      if(active)editingSlides.add(active);
    }
    editor.replaceChildren();
    const resourceName=$('.open-resource');
    if(resourceName)resourceName.textContent=data.title;
    applyPaperSetup(editor);
    paperLayouts.length=0;
    const privateDraft=['email','comment'].includes(brief.type);
    const bar=el(editor,'div','','toolbar');
    const back=el(bar,'a','← '+tr('Library','Biblioteca'));back.href=root+'library';
    const params=new URLSearchParams(location.search);
    if(Number(params.get('school'))&&Number(params.get('item'))){
      back.textContent='← '+tr('School review','Revisión escolar');
      back.href=root+'schools?school='+Number(params.get('school'))+'&item='+Number(params.get('item'));
      back.onclick=e=>{e.preventDefault();run(saving,async()=>{await save();location.assign(back.href);});};
    }
    status=el(bar,'small',dirty?tr('Unsaved changes','Cambios sin guardar'):labels.saved);
    status.setAttribute('role','status');
    if(doc.localReplay)el(bar,'small',tr('Local replay · 0 tokens','Prueba local · 0 tokens'));
    button(bar,tr('Download draft','Descargar borrador'),()=>downloadDraft(data),'soft download-draft');
    undoButton=button(bar,tr('Undo','Deshacer'),()=>travel(false));
    redoButton=button(bar,tr('Redo','Rehacer'),()=>travel(true));
    button(bar,tr('Versions','Versiones'),()=>run(saving,async()=>{
      await save();
      const result=await api({action:'versions',id,version});
      const dialog=el(editor,'dialog','','rewrite-dialog');
      el(dialog,'h2',tr('Previous versions','Versiones anteriores'));
      if(!result.versions.length)el(dialog,'p',tr('Previous versions appear after saving edits.','Aquí aparecerán las versiones al guardar cambios.'));
      for(const entry of result.versions){
        const row=el(dialog,'div','','actions');
        const time=new Date(entry.saved_at.replace(' ','T')+'Z');
        el(row,'span','#'+entry.version+' · '+time.toLocaleString());
        button(row,tr('Restore','Restaurar'),()=>{
          dialog.close();
          run(saving,async()=>{
            await api({action:'restore',id,version,snapshot:entry.version});
            location.reload();
          });
        });
      }
      button(dialog,tr('Close','Cerrar'),()=>dialog.close());
      dialog.onclose=()=>dialog.remove();
      dialog.showModal();
    }));
    toolbarIcon(undoButton,'undo');
    toolbarIcon(redoButton,'redo');
    statusUpdate();
    if(recovery){
      const restore=el(bar,'div','','actions');
      el(restore,'strong',tr('Unsaved draft in this tab','Borrador sin guardar en esta pestaña'));
      if(recovery.version!==version){
        el(restore,'small',tr('The server copy has changed.','La copia guardada ha cambiado.'));
        button(restore,tr('Download draft','Descargar borrador'),()=>downloadDraft(recovery.content));
      }else button(restore,tr('Restore','Restaurar'),()=>{
        data=recovery.content;currentPart=recovery.part;recovery=null;
        rememberChoices();change();render();
      });
      button(restore,tr('Discard','Descartar'),()=>{recovery=null;persistDraft();restore.remove();});
    }
    if(data.worksheet||data.quiz)button(bar,tr('Student preview','Vista del estudiante'),()=>{
      const quizActive=document.getElementById('quiz')?.getClientRects().length;
      studentPages(quizActive||!data.worksheet?'quiz':'worksheet');
    }).prepend(resourceIconElement('preview'));

    if(data.lessons) button(bar,tr('Present','Presentar'),()=>presentation(),'present-button');
    if(data.quiz&&!data.lessons) button(bar,tr('Present quiz','Presentar evaluación'),()=>presentQuiz(data.quiz,doc.themes[data.theme||'grove'],data.theme||'grove'),'present-button');
    if(!privateDraft) button(bar,tr('Teach live','Clase en vivo'),()=>run(saving,async()=>{
      await save();
      location.assign(root+'teach?resource='+id);
    }),'soft live-action');
    if(!privateDraft){
      const tools=el(bar,'details','','teacher-tools');
      el(tools,'summary',tr('Teacher tools','Herramientas docentes'));
      const menu=el(tools,'div');
      if(data.lessons)button(menu,tr('Continue with the next lesson','Continuar con la siguiente clase'),()=>run(saving,async()=>{
        await save();
        location.assign(root+'?continue='+id+'#create');
      }));
      if(data.quiz&&data.lessons)button(menu,tr('Present quiz','Presentar evaluación'),()=>{
        tools.open=false;
        presentQuiz(data.quiz,doc.themes[data.theme||'grove'],data.theme||'grove');
      });
      if(data.cards||data.quiz||data.worksheet)button(menu,tr('Play game','Jugar'),()=>run(saving,async()=>{
        await save();location.assign(root+'games?resource='+id);
      }));
      for(const [label,selector] of [[tr('Resource assistant','Asistente de recursos'),'#resource-assistant'],
        [tr('Differentiate a copy','Adaptar una copia'),'#adapt-copy'],[tr('Design','Diseño'),'.design-options'],
        [tr('Page setup','Configurar página'),'#export']]){
        button(menu,label,()=>{
          tools.open=false;
          const target=editor.querySelector(selector);
          if(target.tagName==='DETAILS')target.open=true;
          jumpTo(target);
        });
      }
      tools.onkeydown=e=>{if(e.key==='Escape')tools.open=false;};
      tools.onfocusout=e=>{if(!tools.contains(e.relatedTarget))tools.open=false;};
    }
    const exportButton=button(bar,tr('Export','Exportar'),()=>jumpTo(document.getElementById('export')));
    exportButton.prepend(resourceIconElement('download'));
    button(bar,labels.save,()=>run(saving,async()=>{await save();notify(labels.saved);}), 'primary');
    mathTools(bar);
    redoButton.classList.add('history-end');
    const indexBar=el(bar,'div','','resource-index');
    const nav=el(indexBar,'select','','jump-section');
    nav.setAttribute('aria-label',tr('Jump to section','Ir a la sección'));
    el(nav,'option',tr('Go to…','Ir a…')).value='';
    nav.onchange=()=>{if(nav.value) jumpTo(document.getElementById(nav.value));nav.value='';};
    foldButtons(indexBar,editor);
    const top=el(editor,'section','','panel');
    top.id='resource-title';
    el(nav,'option',labels.title).value=top.id;
    subjectIcon(el(top,'small',brief.subject+' · '+brief.grade+' · '+brief.language.toUpperCase(),'subject-line'));
    themePicker(top);designOptions(top);
    if(data.lessons) {
      const reuse=el(top,'div','','actions');
      el(reuse,'strong',tr('Save separately','Guardar por separado'));
      const parts={worksheet:labels.worksheet,quiz:labels.quiz};
      if(data.lessons.some(unit=>unit.vocabulary?.length)) parts.flashcards=tr('Vocabulary flashcards','Tarjetas de vocabulario');
      for (const [part,name] of Object.entries(parts)) {
        button(reuse,name,()=>run(saving,async()=>{
          await save();
          const result=await api({action:'extract',id,version,part});
          location.assign(root+'edit/'+result.id);
        }));
      }
      el(reuse,'small',tr('Uses no generation credits','Sin consumo de créditos'));
      button(top,tr('Use lesson as source for a new resource','Usar esta clase como fuente de otro recurso'),()=>run(saving,async()=>{
        await save();
        const lines=[data.title];
        for(const unit of data.lessons){
          lines.push(unit.title,...unit.objectives,unit.hook);
          for(const slide of unit.slides) lines.push(slide.title,...slide.bullets);
          for(const term of unit.vocabulary||[])lines.push(term.term+' — '+term.definition);
        }
        const draft={user,type:'quiz',topic:data.title,subject:'other',subjectText:brief.subject,
          grade:'other',gradeText:brief.grade,language:brief.language,source:Array.from(lines.filter(Boolean).join('\n')).slice(0,10000).join('')};
        sessionStorage.setItem(draftKey,JSON.stringify(draft));
        location.assign(root+'#create');
      }));
    }
    const titleField=field(top,data,'title',labels.title,false,'doc-title');
    if(resourceName)titleField.addEventListener('input',()=>{resourceName.textContent=titleField.value;});
    let documentTitle=data.lessons?null:titleField;
    if(!privateDraft) {const diff=el(top,'div','','actions');diff.id='adapt-copy';
    el(diff,'strong',tr('Differentiate a copy','Adaptar una copia'));
    button(diff,tr('Adapt with AI · 1 generation','Adaptar con IA · 1 generación'),()=>{
      const dialog=el(editor,'dialog','','studio-dialog');
      el(dialog,'h2',tr('Differentiate a new copy','Adaptar una copia nueva'));
      const level=pick(dialog,tr('Learning needs','Necesidades de aprendizaje'),{
        easier:tr('Simpler language and worked examples','Lenguaje sencillo y ejemplos resueltos'),
        harder:tr('Advanced reasoning and extension','Razonamiento avanzado y ampliación'),
        ell:tr('Language learners and vocabulary support','Aprendices de idiomas y apoyo de vocabulario'),
        support:tr('Short steps and concrete supports','Pasos cortos y apoyos concretos')},'easier',()=>{});
      const target=el(el(dialog,'label',tr('Specific needs (optional)','Necesidades específicas (opcional)')),'textarea');
      target.maxLength=600;
      const row=el(dialog,'div','','actions');
      button(row,tr('Cancel','Cancelar'),()=>dialog.close());
      button(row,tr('Generate copy','Generar copia'),()=>{
        const instruction='Adapt the complete resource for these learners, updating explanations, worked examples, assessments and answer keys. Keep its language and subject. '+level.selectedOptions[0].text+' '+target.value.trim();
        dialog.close();
        run(creating,async()=>{
          await save();
          const result=await api({action:'revise',id,version,instruction,as_copy:true});
          location.assign(root+'edit/'+result.id);
        });
      },'primary');
      dialog.onclose=()=>dialog.remove();dialog.showModal();
    });
    button(diff,tr('Easier','Más fácil'),()=>generate('easier'));
    button(diff,tr('Harder','Más difícil'),()=>generate('harder'));
    button(diff,tr('EAL / ELL','Aprendiz de otra lengua'),()=>generate('ell'));
    button(diff,tr('Special needs','Necesidades especiales'),()=>generate('special_needs'));
    button(diff,tr('Gifted','Altas capacidades'),()=>generate('gifted'));}
    else {
      el(top,'small',tr('Private draft. Review and personalize before sending.','Borrador privado. Revisa y personaliza antes de enviar.'));
      button(top,tr('Copy draft','Copiar borrador'),async()=>{
        const text=data.messages?data.messages[0].subject_line+'\n\n'+data.messages[0].body:data.comments[0].body;
        try{await navigator.clipboard.writeText(text);notify(tr('Draft copied','Borrador copiado'));}catch{notify(tr('Select the text and copy manually.','Selecciona el texto y cópialo manualmente.'));}
      });
    }
    el(top,'small',tr('Each new AI result uses one generation. Check accuracy before sharing.','Cada resultado nuevo de IA consume una generación. Revisa el contenido antes de compartir.'));
    if(!privateDraft) toggle(top,data.cards?tr('Show card backs','Mostrar reversos'):labels.key,answers,v=>answers=v);
    reviewBox=el(editor,'aside','','actions review-box');
    const extraLabels=doc.extraLabels||{};
    for(const [group,names] of Object.entries(doc.extraFields||{})) {
      const section=el(editor,'section','','panel');section.id='extra-'+group;
      el(nav,'option',extraLabels[group]).value=section.id;
      el(section,'h2',extraLabels[group]);
      section.classList.add('document-panel','document-'+group);
      const header=sectionHeader(section,documentTitle,group);
      documentTitle=null;
      if(['pages','sections','panels','levels'].includes(group))button(header,tr('Change illustration','Cambiar ilustración'),()=>chooseDocumentArt(),'paper-art-button');
      const cards=[];
      const usedArt={};
      data[group].forEach((item,index)=>{
        const card=el(section,'div','','item paper-resource-card');
        card.id=section.id+'-'+index;
        cards.push(card);
        const tools=el(card,'div','','question-tools');
        const actions=el(tools,'div','','actions');
        for(const [dir,symbol] of [[-1,'↑'],[1,'↓']]) button(actions,symbol,()=>{
          [data[group][index],data[group][index+dir]]=[data[group][index+dir],item];change();render();
        }).disabled=!data[group][index+dir];
        if(!['levels','messages','comments'].includes(group)) button(actions,tr('Remove','Quitar'),()=>{data[group].splice(index,1);change();render();}).disabled=data[group].length<2;
        const heading=names[0];
        paperField(card,item,heading,extraLabels[heading],false,'paper-heading-field');
        const body=el(card,'div','','paper-resource-content');
        if(['pages','sections','panels','levels','cards'].includes(group)){
          const context={title:item[heading],bullets:[item.text||item.back||'']};
          const optional=group==='cards';
          let art=item.art==='none'?'none':styledArt(item.art);
          if(!art&&!optional&&data.paper_art!=='none')art=index===0?documentArtwork(context):slideArtwork(context,'',usedArt);
          if(art&&art!=='none'&&(art!=='ideas'||item.art||data.paper_art==='ideas')){
            const image=paperArt(body,art);
            if(!item.art&&usedArt[art])image.dataset.artVariant=usedArt[art]%4;
            usedArt[art]=(usedArt[art]||0)+1;
            image.title=tr('Change this illustration','Cambiar esta ilustración');
            image.onclick=()=>chooseDocumentArt({item,context,current:art,optional});
          }
          button(body,tr('Change item illustration','Cambiar ilustración del elemento'),()=>chooseDocumentArt({item,context,current:art,optional}),'paper-art-button');
        }
        for(const name of names.slice(1)) {
          if(name==='back'&&!answers)continue;
          const labeled=['criteria','comments','cards'].includes(group);
          if(name==='text'){paperProse(body,item,name,extraLabels[name],group==='levels');continue;}
          paperField(body,item,name,extraLabels[name],['points','lines'].includes(name),
            name==='back'?'paper-bank-field':name==='points'?'paper-list-field':'',labeled);
        }
        card.append(tools);
        editorFold(tools,tr('Item settings','Configurar elemento'),false,null,item);
        const caption=()=>String(index+1)+' · '+(item[names[0]]||extraLabels[group]);
        resourceJump(nav,card,'  '+caption());
        card.addEventListener('input',()=>{
          const option=[...nav.options].find(option=>option.value===card.id);
          if(option)option.textContent='  '+caption();
        });
      });
      mountPaper(section,header,cards,i=>group==='pages'&&i>0);
      if(!['levels','messages','comments'].includes(group))button(section,tr('Add item','Agregar elemento'),()=>{
        data[group].push(Object.fromEntries(names.map(name=>[name,['points','lines'].includes(name)?[]:''])));if(group==='cards')answers=true;change();render();
        jumpTo(document.getElementById(section.id+'-'+(data[group].length-1)));
      }).disabled=data[group].length>=(group==='verses'?8:60);
      if(group==='verses')window.LFMusic?.mount(el(section,'div','','panel'),()=>({title:data.title,verses:data.verses,music:data.music,language:brief.language}),music=>{data.music=music;change();});
      editorFold(section,extraLabels[group],true,section.querySelector('h2'));
    }
    for(const key of ['alignment','support_plan']) if(data[key]?.length) {
      const section=el(editor,'section','','panel');section.id='extra-'+key;
      const title=extraLabels[key]||tr('Differentiation support','Apoyo para diferenciación');
      field(section,data,key,title,true);resourceJump(nav,section,title);editorFold(section,title,false);
    }
    data.lessons?.forEach((unit,k)=>{
      const section=el(editor,'section','','panel');
      section.id='lesson-'+k;
      section.classList.add('document-lesson-plan');
      el(nav,'option',labels.lesson+' '+(k+1)).value=section.id;
      el(section,'h2',labels.lesson+' '+(k+1));
      field(section,unit,'title');
      const objectives=group(section,'objectives','');objectives.id='objectives-'+k;
      field(objectives,unit,'objectives',labels.objectives,true);
      resourceJump(nav,objectives,'  '+labels.objectives);editorFold(objectives,labels.objectives,true);
      if(!unit.activities) {
        const hook=group(section,'hook','');hook.id='hook-'+k;
        field(hook,unit,'hook');resourceJump(nav,hook,'  '+labels.hook);editorFold(hook,labels.hook,true);
      }
      const slides=el(section,'div','','slides-group');slides.id='slides-'+k;
      resourceJump(nav,slides,'  '+labels.slides);
      unit.slides.forEach((slide,i)=>{
        item(slides,unit.slides,i,['lessons',k,'slides'],true);
        resourceJump(nav,document.getElementById('slide-'+k+'-'+i),'    '+labels.slide+' '+(i+1)+' · '+slide.title);
      });
      const selected=()=>Number(slides.current?.id.split('-')[2]||0);
      button(slides,tr('+ Add slide','+ Añadir diapositiva'),()=>studio.create(k,selected()),'primary').disabled=unit.slides.length>=60;
      button(slides,tr('+ Add activity','+ Añadir actividad'),()=>studio.activities(k,selected())).disabled=unit.slides.length>=60;
      editorFold(slides,labels.slides+' · '+unit.slides.length,true);
      structured(section,unit,k);
      for(const [part,title] of [['vocabulary',labels.vocabulary],['activity',labels.activity]]) {
        const target=document.getElementById(part+'-'+k);
        if(target)resourceJump(nav,target,'  '+title);
      }
      const music=group(section,'activity',tr('Song / chant','Canción / canto'));
      if(!unit.song) {
        button(music,tr('Generate song lyrics','Generar letra de canción'),()=>generate('add_song',[k]));
        el(music,'small',tr('Uses one generation. Playback and audio downloads are free.','Usa una generación. La reproducción y las descargas de audio son gratuitas.'));
        button(music,tr('Write lyrics myself','Escribir letra manualmente'),()=>{unit.song={title:unit.title,verses:[{heading:tr('Verse','Estrofa'),lines:['']}]};change();render();});
      } else {
        field(music,unit.song,'title',tr('Song title','Título de canción'));
        unit.song.verses.forEach((verse,i)=>{
          const card=el(music,'div','','item');field(card,verse,'heading',tr('Verse / chorus','Estrofa / estribillo'));field(card,verse,'lines',tr('Lyric lines','Líneas de letra'),true);
          button(card,tr('Remove verse','Quitar estrofa'),()=>{unit.song.verses.splice(i,1);change();render();}).disabled=unit.song.verses.length<=1;
        });
        button(music,tr('Add verse','Añadir estrofa'),()=>{unit.song.verses.push({heading:'',lines:[]});change();render();}).disabled=unit.song.verses.length>=8;
        button(music,tr('Regenerate lyrics','Regenerar letra'),()=>generate('add_song',[k]));
        button(music,tr('Remove song','Quitar canción'),()=>{delete unit.song;change();render();});
        window.LFMusic?.mount(el(music,'div','','panel'),()=>({...unit.song,language:brief.language}),music=>{unit.song.music=music;change();});
      }
      music.id='music-'+k;resourceJump(nav,music,'  '+tr('Song / chant','Canción / canto'));
      editorFold(music,tr('Song / chant','Canción / canto'),false,music.querySelector('h3'));
      exitSection(section,unit,k);
      const exit=document.getElementById('exit-'+k);resourceJump(nav,exit,'  '+labels.exitTicket);
      editorFold(exit,labels.exitTicket,false,exit.querySelector('h3'));
      editorFold(section,labels.lesson+' '+(k+1)+' · '+unit.title,k===0,section.querySelector('h2'));
    });
    for(const part of ['worksheet','quiz']) {
      if(!data[part]) continue;
      const section=el(editor,'section','','panel');
      section.id=part;
      el(nav,'option',labels[part]).value=part;
      section.classList.add('assessment','document-panel');
      section.style.setProperty('--section','#'+doc.colors[part]);
      el(section,'h2',labels[part]);
      const header=documentHeader(section,documentTitle);
      documentTitle=null;
      const passage=el(header,'div','','paper-passage');
      const story=doc.worksheetTemplate==='reading_comprehension'&&part==='worksheet';
      if(part==='worksheet')paperArt(passage,documentArtwork());
      if(part==='worksheet')button(passage,tr('Change illustration','Cambiar ilustración'),()=>chooseDocumentArt(),'paper-art-button');
      el(passage,'h2',story?tr('Read the story','Lee el cuento'):tr('Instructions','Indicaciones'));
      paperProse(passage,data[part],'instructions',labels.instructions,story);
      const qs=data[part].questions;
      const blocks=qs.map((q,i)=>{
        const block=item(section,qs,i,[part,'questions'],false);
        resourceJump(nav,block,'  '+labels.prompt+' '+(i+1)+' · '+q.prompt);
        return block;
      });
      mountPaper(section,header,blocks,i=>qs[i].page_before);
      button(section,tr('Preview student pages','Ver páginas del estudiante'),()=>studentPages(part));
      button(section,tr('+ Add question','+ Añadir pregunta'),()=>{
        qs.push({kind:'short',prompt:'',choices:[],answer:''});answers=true;change();render();
        jumpTo(document.getElementById(part+'-'+(qs.length-1)));
      }).disabled=qs.length>=60;
      toggle(section,labels.key,answers,v=>answers=v);
      if(answers) {
        const key=el(section,'div','','keys');
        qs.forEach((q,i)=>field(key,q,'answer',labels.prompt+' '+(i+1)));
      }
      editorFold(section,labels[part]+' · '+qs.length,!data.lessons,section.querySelector('h2'));
    }
    const output=el(editor,'section','','panel');
    if(!privateDraft){revisionPanel(editor);resourceJump(nav,document.getElementById('resource-assistant'),tr('Resource assistant','Asistente de recursos'));}
    output.id='export';resourceJump(nav,output,tr('Export','Exportar'));
    const exportHeading=el(output,'h2');resourceIconLabel(exportHeading,'download',tr('Export','Exportar'));exportHeading.classList.add('resource-heading-with-icon');
    exportOptions(output);
    institutionalOptions(output);
    toggle(output,tr('Ink-friendly printing','Impresión de bajo consumo de tinta'),ink,v=>ink=v);
    if(data.lessons&&scope!=='notes') el(output,'small',tr('PowerPoint puts selected speaker notes and exit answers in the Notes pane.','PowerPoint guarda las notas y las respuestas de cierre seleccionadas en el panel de notas.'));
    reviewPanel();
    const disclosure=el(output,'p','','export-disclosure');
    disclosure.textContent=scope==='notes'?tr('Private teacher notes for every slide, including skipped slides.','Notas privadas de todas las diapositivas, incluidas las omitidas.'):[exportKeys?tr('Answer keys included','Incluye respuestas'):'',
      notes?tr('Speaker notes included','Incluye notas docentes'):''].filter(Boolean).join(' · ')||
      tr('Answer keys and speaker notes are off.','Las respuestas y las notas docentes están desactivadas.');
    const buttons=el(output,'div','','actions');
    if(document.body.dataset.drive==='1'){
      if(!privateDraft)button(buttons,'Google Classroom · Drive',()=>exportDoc('docx',true,true));
      button(buttons,'Google Docs',()=>exportDoc('docx',true));
      button(buttons,tr('Google Slides','Presentaciones de Google'),()=>exportDoc('pptx',true));
    }
    for(const [fmt,label] of Object.entries({pdf:tr('Download PDF','Descargar PDF'),print:tr('Print','Imprimir'),docx:'Word (.docx)',pptx:'PowerPoint (.pptx)',html:'HTML',copy:tr('Copy to Google Docs','Copiar a Google Docs')})) {
      button(buttons,label,()=>exportDoc(fmt));
    }
    if(data.lessons?.length){
      const template=el(output,'details','','plan-template');
      el(template,'summary',tr('Lesson plan in Word','Planeación en Word'));
      const tools=el(template,'div','','actions');
      const feedback=el(template,'p');
      feedback.setAttribute('role','status');
      const download=async(mode,file)=>{
        feedback.textContent='';
        await save();
        const body=new FormData();
        body.set('id',id);
        body.set('version',version);
        body.set('mode',mode);
        if(file)body.set('file',file);
        const response=await fetch(root+'plan-word',{method:'POST',body,headers:{'X-CSRF-Token':$('meta[name=csrf]').content}});
        if(response.status===409)throw new Error(errors.conflict);
        if(!response.ok){
          feedback.textContent=tr('Use a Word .docx up to 1 MB with at least one field in the document body.','Usa un .docx de hasta 1 MB con al menos un campo en el cuerpo del documento.');
          return;
        }
        if(mode==='upload'||mode==='remove'){
          doc.hasTemplate=mode==='upload';
          use.hidden=remove.hidden=!doc.hasTemplate;
          feedback.textContent=doc.hasTemplate?tr('Template saved to your account.','Plantilla guardada en tu cuenta.'):tr('Template removed.','Plantilla eliminada.');
        }
        if(mode==='remove')return;
        const link=document.createElement('a');
        link.href=URL.createObjectURL(await response.blob());
        link.download=mode==='blank'?'plantilla.docx':'planeacion.docx';
        link.click();
        setTimeout(()=>URL.revokeObjectURL(link.href),30000);
      };
      const planButton=(text,mode)=>button(tools,text,()=>run(saving,()=>download(mode)));
      planButton(tr('Download lesson plan','Descargar planeación'),'default');
      const use=planButton(tr('Use my template','Usar mi plantilla'),'saved');
      const remove=button(tools,tr('Remove template','Eliminar plantilla'),()=>{
        if(confirm(tr('Remove the template from your account?','¿Eliminar la plantilla de tu cuenta?')))run(saving,()=>download('remove'));
      });
      use.hidden=remove.hidden=!doc.hasTemplate;
      planButton(tr('Download blank template','Descargar plantilla en blanco'),'blank');
      el(template,'p',tr('Copy these fields into your school’s Word document. Uploading replaces your saved template.','Copia estos campos en el formato de tu escuela. Al subirlo reemplazas la plantilla guardada.'));
      el(template,'code','{{tema}} {{grado}} {{materia}} {{duracion}} {{objetivos}} {{inicio}} {{materiales}} {{desarrollo}} {{cierre}} {{evaluacion}}');
      const file=el(el(template,'label',tr('School template (.docx, 1 MB)','Plantilla escolar (.docx, 1 MB)')),'input');
      file.type='file';
      file.accept='.docx';
      button(template,tr('Save template and download','Guardar plantilla y descargar'),()=>{
        if(!file.files.length)return file.click();
        run(saving,()=>download('upload',file.files[0]));
      });
      lessonWorkspace(editor,indexBar,currentPart,id=>currentPart=id,refreshEditorLayout);
      return;
    }
    if(!documentTitle){
      editorFold(top,tr('Design and settings','Diseño y configuración'),false);
      const option=[...nav.options].find(option=>option.value===top.id);
      if(option)option.textContent=tr('Design and settings','Diseño y configuración');
    }
    refreshEditorLayout();
  }
  render();
  if(location.hash==='#export')jumpTo(document.getElementById('export'));
  window.addEventListener('resize',fitPreviews);
  document.fonts?.ready.then(fitPreviews);
}

const assembly=$('#assemble');
if(assembly){
  const select=assembly.elements.lesson;
  const chosen=[];
  function refresh(){
    const list=assembly.querySelector('ol');
    list.replaceChildren();
    select.disabled=chosen.length>=25;
    for(const opt of select.options) opt.disabled=chosen.includes(opt);
    assembly.querySelector('.primary').disabled=chosen.length<2;
    chosen.forEach((option,i)=>{
      const li=document.createElement('li');
      li.textContent=option.textContent;
      list.append(li);
      for(const [delta,text,name] of [[-1,'↑',tr('Move up','Subir')],[1,'↓',tr('Move down','Bajar')],[0,'×',tr('Remove','Quitar')]]){
        const button=document.createElement('button');
        button.type='button';button.className='soft';button.textContent=text;
        button.setAttribute('aria-label',name+' '+option.textContent);
        button.disabled=!chosen[i+delta];
        button.onclick=()=>{
          chosen.splice(i,1);
          if(delta)chosen.splice(i+delta,0,option);
          refresh();
          select.focus();
        };
        li.append(button);
      }
    });
  }
  select.onchange=()=>{
    if(select.value)chosen.push(select.selectedOptions[0]);
    select.value='';refresh();
  };
  assembly.onsubmit=event=>{
    event.preventDefault();
    run(saving,async()=>{
      const result=await api({action:'assemble',ids:chosen.map(o=>Number(o.value)),title:assembly.elements.title.value});
      location.assign(root+'edit/'+result.id);
    });
  };
}

const gradeExpression=/\b(?:(?:primer[oa]?|segund[oa]|tercer[oa]?|cuart[oa]|quint[oa]|sext[oa]|s[ée]ptim[oa]|octav[oa]|noven[oa]|d[ée]cim[oa]|first|second|third|fourth|fifth|sixth|seventh|eighth|ninth|1[0-2]|[1-9])(?:\.?(?:º|°|ª|er|ro|do|to|st|nd|rd|th|o|a))?\s*(?:(?:grado|año)\s+(?:de\s+)?|de\s+)?(?:primaria|secundaria|preparatoria|bachillerato|preescolar|grado|grade)|(?:grado|grade|año)\s*(?:1[0-2]|[1-9])|primaria|secundaria|preescolar|preschool|k[ií]nder|universidad|college|bachillerato|preparatoria)\b/giu;
const durationExpression=/\b(?:(?:\d+(?:[.,]\d+)?|una?|one|dos|two)\s*[- ]?(?:horas?|hours?|hrs?|h)\b(?:\s+(?:y |and )?(?:media|a half|\d+\s*(?:minutos?|minutes?|mins?)))?|media hora|half an hour|(?:\d+|quince|veinte|treinta|cuarenta|cincuenta|sesenta)\s*[- ]?min(?:uto|ute)?s?)\b/giu;

function lessonTime(text){
  const matches=Array.from(text.matchAll(durationExpression));
  // Prefer the overall lesson length over individual timed tasks.
  const main=matches.find(match=>/\b(clase|lesson|sesión|session|duración|duration|total)\s*(?:de|of|:)?\s*$/i.test(text.slice(0,match.index)) ||
    /^\s*(?:de duración|en total|lesson|class)\b/i.test(text.slice(match.index+match[0].length)));
  if(main)return main;
  return matches.find(match=>!/(?:actividad|debate|cierre|evaluación|experimento|introducción|activity|quiz|discussion)\s*(?:de|of)?\s*$/i.test(text.slice(0,match.index)));
}

// Keep the full sentence for the model and use the same matches for editing and preview.
function sentenceLesson(request){
  const time=lessonTime(request);
  const text=request.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
  const words={quince:15,veinte:20,treinta:30,cuarenta:40,cincuenta:50,sesenta:60,dos:2,two:2};
  const timing=(time?.[0]??'').toLowerCase().replace(/\b[a-z]+\b/g,word=>words[word]??word);
  const ordinals=['primer','segund','tercer','cuart','quint','sext','septim','octav','noven','decim'];
  const normalized=text.replace(/\b(primer|segund|tercer|cuart|quint|sext|septim|octav|noven|decim)[oa]?\b/g,
    (_,stem)=>String(ordinals.indexOf(stem)+1));
  const level=normalized.match(/\b(1[0-2]|[1-9])\s*\.?(?:o|a|º|°|ª|er|ro|do|to|st|nd|rd|th)?\s*(?:grado\s*)?(?:de\s*)?(primaria|secundaria|bachillerato|preparatoria|preescolar|grade)\b/);
  const number=level?.[1]??normalized.match(/\b(?:grado|grade|ano)\s*(1[0-2]|[1-9])\b|\b([1-9])\s*(?:\.?(?:º|°|o|ro|to|er))?\s*grado\b/)?.slice(1).find(Boolean);
  let grade=Number(number)||3;
  if(/\bsecundaria\b/.test(text)&&(!number||grade<=3))grade=number?grade+6:7;
  if(/\b(bachillerato|preparatoria)\b/.test(text)&&(!number||grade<=3))grade=number?grade+9:10;
  const schoolLevel=grade<=6?grade+'.º de Primaria':grade<=9?(grade-6)+'.º de Secundaria':(grade-9)+'.º de Bachillerato';
  let gradeLabel=tr('Grade '+grade,schoolLevel);
  if(/preescolar|preschool|kinder/.test(text))gradeLabel=tr('Preschool','Preescolar');
  if(/universidad|universitari|college/.test(text))gradeLabel=tr('College','Universidad');
  const minutes=Number(timing.match(/\b(\d+)\s*[- ]?min(?:uto|ute)?s?\b/)?.[1]);
  const hours=timing.match(/\b(\d+(?:[.,]\d+)?|una?|one)\s*[- ]?(?:horas?|hours?|hrs?|h)\b/);
  const hourMinutes=hours?Math.round((Number(hours[1].replace(',','.'))||1)*60):0;
  const halfHour=/media hora|half an hour|horas? y media|hour and a half/.test(timing)?30:0;
  const duration=hourMinutes+(minutes||halfHour)||45;
  const count=Number(text.match(/\b(\d+)\s*(?:diapositivas?|slides?)\b/)?.[1]);
  const subjects=[
    [/matematic|fraccion|fractions?|geometr|multiplic|sumas?|algebra|\bmath/,tr('Mathematics','Matemáticas')],
    [/ciencia|science|agua|water|fotosintesis|plants?|ecosistem|planetas|energia/,tr('Science','Ciencias')],
    [/histori|history|guerra|revolucion|war\b|civilizac/,tr('History','Historia')],
    [/\barte?\b|color mixing|mezcla de colores/,tr('Art','Arte')],
    [/geograf|geography|continente/,tr('Geography','Geografía')],
    [/lectura|literatura|cuento|poesia|reading|espanol/,tr('Language arts','Lengua y literatura')],
    [/ingles|english/,tr('English','Inglés')]
  ];
  const subject=subjects.find(([pattern])=>pattern.test(text))?.[1]??tr('Cross-curricular','Interdisciplinaria');
  const language=/\b(en ingles|in english)\b/.test(text)?'en':/\b(en espanol|in spanish)\b/.test(text)?'es':document.documentElement.lang;
  return {type:'lesson',topic:Array.from(request).slice(0,500).join(''),objective:request,language,subject,
    grade:gradeLabel,duration,slide_count:count||Math.max(3,Math.min(12,Math.round(duration/5)))};
}

const phraseForm=$('#phrase-form');
if(phraseForm){
  const input=$('#phrase');
  let started=false;
  function previewSentence(){
    const request=input.value.trim();
    const plan=sentenceLesson(request);
    const error=!request?tr('Describe a lesson.','Describe una clase.'):
      plan.duration<10||plan.duration>180?tr('Choose 10–180 minutes.','Elige entre 10 y 180 minutos.'):
      plan.slide_count>35?tr('Choose up to 35 slides.','Elige hasta 35 diapositivas.'):'';
    input.setCustomValidity(error);
    $('#phrase-summary').textContent=error&&request?error:[plan.grade,plan.duration+' min',
      plan.slide_count+tr(' slides',' diapositivas'),plan.language==='es'?'Español':'English'].join(' · ');
    if(user!=='0'&&request&&!started){
      started=true;
      api({action:'plan-start'}).catch(()=>{started=false;});
    }
    return plan;
  }
  const chips=[...document.querySelectorAll('.phrase-ideas [data-phrase]')];
  const additions=new Map();
  function chipMatch(chip,text){
    const value=chip.dataset.phrase;
    if(chip.dataset.group==='time')return lessonTime(text);
    if(chip.dataset.group==='grade')return text.matchAll(gradeExpression).next().value;
    const start=text.toLowerCase().indexOf(value.toLowerCase());
    if(start>=0)return {index:start,0:text.slice(start,start+value.length)};
  }
  function refreshPrompt(){
    for(const chip of chips){
      const match=chipMatch(chip,input.value);
      let active=!!match;
      if(match && chip.dataset.group){
        const key=chip.dataset.group==='time'?'duration':'grade';
        active=sentenceLesson(match[0])[key]===sentenceLesson(chip.dataset.phrase)[key];
      }
      chip.setAttribute('aria-pressed',String(active));
    }
    previewSentence();
  }
  input.oninput=()=>{additions.clear();refreshPrompt();};
  for(const button of chips)button.onclick=()=>{
    const current=input.value;
    const match=chipMatch(button,current);
    const value=button.dataset.phrase;
    const active=button.getAttribute('aria-pressed')==='true';
    let updated=current;
    const appended=additions.get(button);
    if(active && appended && current.includes(appended)){
      updated=current.replace(appended,'').replace(/^,\s*/,'');
      additions.delete(button);
    }else if(match && button.dataset.group){
      if(active)return input.focus();
      const before=current.slice(0,match.index);
      const after=current.slice(match.index+match[0].length);
      updated=before+value+after;
    }else if(!active){
      const grade=button.dataset.group==='grade';
      const time=button.dataset.group==='time';
      const prefix=grade?tr('for ','para '):time?tr('lasting ','con una duración de '):'';
      const separator=!current || /\s$/.test(current)?'':/[.,;:!?]$/.test(current)||grade||time?' ':', ';
      const addition=separator+prefix+value;
      updated=current+addition;
      additions.set(button,addition);
    }else{
      const parts=current.split(',');
      const index=parts.findIndex(part=>part.trim().toLowerCase()===value.toLowerCase());
      if(index<0)return input.focus();
      parts.splice(index,1);
      updated=parts.join(',').trimStart();
    }
    if(updated.length>input.maxLength){
      notify(tr('Shorten the prompt to add this example.','Acorta la frase para añadir este ejemplo.'));
      return;
    }
    if(button.dataset.group && match && !active){
      for(const [chip,fragment] of additions){
        if(chip.dataset.group===button.dataset.group && fragment.includes(match[0])){
          additions.delete(chip);
          additions.set(button,fragment.replace(match[0],value));
        }
      }
    }
    input.value=updated;
    refreshPrompt();
    input.focus({preventScroll:true});
  };
  refreshPrompt();
  function rememberSentence(){
    const request=input.value.trim();
    if(!request)return;
    try {sessionStorage.setItem(draftKey,JSON.stringify({...sentenceLesson(request),user}));} catch {}
  }
  document.querySelectorAll('.signin, a[data-keep-draft]').forEach(link=>link.addEventListener('click',rememberSentence));
  phraseForm.onsubmit=event=>{
    event.preventDefault();
    const plan=previewSentence();
    if(!phraseForm.reportValidity())return;
    if(user==='0'){
      rememberSentence();
      location.assign(root+'register');
      return;
    }
    run(creating,async()=>{
      const result=await api({...plan,action:'create'});
      location.assign(root+'edit/'+result.id);
    });
  };
}
