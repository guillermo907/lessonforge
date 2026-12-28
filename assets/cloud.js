'use strict';
window.ChalkCloud=(()=>{
  const t=(en,es)=>document.documentElement.lang==='es'?es:en;
  const root=document.body.dataset.root;
  const messages={
    video:t('Enter a valid YouTube link.','Escribe un enlace válido de YouTube.'),
    consent:t('Google authorization was denied or expired. Try again.','La autorización de Google se rechazó o venció. Vuelve a intentarlo.'),
    session:t('Sign in again before continuing.','Vuelve a iniciar sesión antes de continuar.'),
    conflict:t('The saved resource changed. Reload it before exporting.','El recurso cambió. Vuelve a cargarlo antes de exportar.'),
    drive:t('Google could not import this file. Check Drive access or download the Office version.','Google no pudo importar el archivo. Revisa el acceso a Drive o descarga la versión de Office.'),
    connection:t('Connection interrupted. Check Drive before repeating an export.','Se interrumpió la conexión. Revisa Drive antes de repetir la exportación.'),
    size:t('Choose a smaller section to export.','Elige una sección más pequeña para exportar.'),
    setup:t('This service needs administrator setup.','El administrador debe configurar este servicio.'),
    captions:t('No accessible captions. For channel imports, choose an account that can edit the subtitles. You can also upload SRT or VTT.','No hay subtítulos accesibles. Para tu canal, usa una cuenta que pueda editarlos. También puedes subir un archivo SRT o VTT.'),
    provider:t('Transcript unavailable. Check the video or import an SRT or VTT file.','No se pudo obtener la transcripción. Revisa el video o importa un archivo SRT o VTT.'),
    rate:t('Import quota reached. Try later.','Se alcanzó el límite de importaciones. Inténtalo después.'),
    expired:t('The import expired. Start again.','La importación venció. Vuelve a empezar.'),
    waiting:t('Still processing. Press the import button again shortly to resume.','Sigue en proceso. Pulsa de nuevo el botón de importación en unos minutos para continuar.')
  };
  function videoId(raw) {
    let u;
    try{u=new URL(raw);}catch{return '';}
    if(u.protocol!=='https:')return '';
    const host=u.hostname.replace(/^(www|m|music)\./,'');
    const [,path,item]=u.pathname.split('/');
    const id=host==='youtu.be'?path:['youtube.com','youtube-nocookie.com'].includes(host)?
      (path==='watch'?u.searchParams.get('v'):['shorts','embed','live'].includes(path)?item:''):'';
    return /^[a-zA-Z0-9_-]{11}$/.test(id||'')?id:'';
  }
  const wait=ms=>new Promise(resolve=>setTimeout(resolve,ms));
  async function flow(title,work){
    const box=document.createElement('dialog');
    box.className='cloud-dialog';
    const add=(tag,text)=>{
      const node=document.createElement(tag);
      node.textContent=text;box.append(node);return node;
    };
    const heading=add('h2',title);
    heading.id='cloud-title';box.setAttribute('aria-labelledby',heading.id);
    const status=add('p',t('Connecting…','Conectando…'));status.setAttribute('role','status');
    const action=add('a','');action.target='_blank';action.rel='noopener noreferrer';action.className='primary';action.hidden=true;
    const close=add('button',t('Close','Cerrar'));close.className='soft';close.onclick=()=>box.close();
    box.onclose=()=>box.remove();
    document.body.append(box);box.showModal();
    async function post(data,url=root+'cloud'){
      if(!box.open)throw Error('expired');
      const headers={'X-CSRF-Token':document.querySelector('meta[name=csrf]').content};
      if(url!==root+'cloud')headers['X-Chalkraft-Destination']='drive';
      const response=await fetch(url,{method:'POST',headers,body:new URLSearchParams(data)});
      if(response.redirected)throw Error('session');
      const result=await response.json();
      if(!response.ok||result.error)throw Error(result.error||'connection');
      if(!box.open)throw Error('expired');
      return result;
    }
    async function consent(mode){
      const start=await post({action:'authorize',mode});
      if(start.ready)return;
      status.textContent=mode==='drive'?t('Choose the Google account where the new editable file should be saved.','Elige la cuenta de Google donde guardar el nuevo archivo editable.'):
        t('Choose the channel that manages this video.','Elige el canal que administra este video.');
      action.textContent=t('Continue with Google ↗','Continuar con Google ↗');
      action.href=start.authorize;action.hidden=false;action.focus();
      await new Promise(resolve=>{action.onclick=resolve;box.addEventListener('close',resolve,{once:true});});
      status.textContent=t('Waiting for Google…','Esperando a Google…');
      for(let i=0;i<240;i++){
        await wait(i<10?1200:2500);
        const check=await post({action:'status',mode});
        if(check.ready){action.hidden=true;return;}
        if(!check.pending)break;
      }
      throw Error('consent');
    }
    try{await work({post,consent,action,status,box,close});}
    catch(error){
      action.hidden=true;
      status.textContent=Object.hasOwn(messages,error.message)?messages[error.message]:messages.connection;
    }
  }
  function drive(url,save,extra={},classroom=false){
    const name=new URL(url).searchParams.get('format')==='pptx'?t('Google Slides','Presentaciones de Google'):'Google Docs';
    return flow(name,async({post,consent,action,status,box,close})=>{
      const options=save?{...extra,version:await save()}:{};
      await consent('drive');
      status.textContent=t('Creating an editable copy in Drive…','Creando una copia editable en Drive…');
      box.oncancel=e=>e.preventDefault();close.disabled=true;
      try{
        const result=await post(options,url);
        if(new URL(result.url).origin!=='https://docs.google.com')throw Error('drive');
        status.textContent=t('Saved to your Google Drive.','Guardado en tu Google Drive.');
        action.href=result.url;action.textContent=t('Open in ','Abrir en ')+name+' ↗';
        if(classroom){
          status.textContent=t('In Classroom, create an assignment and attach the new file from Drive.','En Classroom, crea una tarea y adjunta desde Drive el archivo recién guardado.');
          const link=document.createElement('a');
          link.href='https://classroom.google.com/';
          link.target='_blank';
          link.rel='noopener noreferrer';
          link.className='soft';
          link.textContent=t('Open Classroom','Abrir Classroom');
          box.insertBefore(link,close);
        }
        action.hidden=false;action.focus();
      }finally{close.disabled=false;box.oncancel=null;}
    });
  }
  document.querySelectorAll('[data-drive-url]').forEach(b=>b.onclick=()=>drive(b.dataset.driveUrl));
  document.querySelectorAll('[data-captions]').forEach(b=>b.onclick=()=>{
    const f=b.form.elements;
    const video=videoId(f.video_url.value);
    const note=document.getElementById('caption-status');
    if(!video){note.textContent=messages.video;f.video_url.focus();return;}
    if(f.source.value.trim()&&!confirm(t('Replace the current source text?','¿Reemplazar el texto de referencia actual?')))return;
    const mode=b.dataset.captions;
    if(mode==='transcribe'&&!confirm(t('If captions are missing, Supadata may charge for the full video duration. Continue?','Si faltan subtítulos, Supadata puede cobrar por toda la duración del video. ¿Continuar?')))return;
    flow(t('YouTube transcript','Transcripción de YouTube'),async({post,consent,status,box})=>{
      if(mode==='youtube')await consent('youtube');
      const request={mode:mode==='youtube'?'youtube':'public',video,language:f.language.value};
      status.textContent=t('Looking for a transcript…','Buscando una transcripción…');
      let result=await post({...request,action:mode==='transcribe'?'transcribe':'import'});
      for(let i=0;result.pending&&i<60;i++){
        status.textContent=t('Processing video. Closing this window does not cancel the provider job.','Procesando video. Cerrar esta ventana no cancela el trabajo del proveedor.');
        await wait(5000);result=await post({...request,action:'poll'});
      }
      if(result.pending)throw Error('waiting');
      f.source.value=Array.from(result.text).slice(0,10000).join('');
      note.textContent=(result.language||'')+' · '+(result.truncated?t('First 10,000 characters imported.','Se importaron los primeros 10 000 caracteres.'):t('Transcript imported.','Transcripción importada.'));
      box.close();f.source.focus();f.source.scrollIntoView({block:'center'});
      notify(note.textContent);
    });
  });
  return {drive,videoId};
})();
