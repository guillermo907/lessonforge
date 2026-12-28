const themeForm=document.querySelector('#theme-form');
if(themeForm){
 const config=JSON.parse(document.documentElement.dataset.themes);
 const current=window.forgeTheme;
 const buttons=themeForm.querySelectorAll('[data-theme-choice]');
 buttons.forEach(button=>{
  if(config[button.dataset.themeChoice]&&window.ForgePalette)window.ForgePalette.paintSwatch(button,window.ForgePalette.resolve(config[button.dataset.themeChoice]));
  button.setAttribute('aria-pressed',button.dataset.themeChoice===current?.theme?'true':'false');
  button.addEventListener('click',async()=>{
   const theme=button.dataset.themeChoice;
   if(!config[theme])return;
   if(document.body.dataset.user==='0'){
     try{localStorage.setItem('forge-theme',JSON.stringify({theme}));}catch{}
   }else {
     const payload=new FormData(themeForm);payload.set('theme',theme);
     try{const response=await fetch(themeForm.action,{method:'POST',body:payload});if(!response.ok)throw Error();}
     catch{themeForm.querySelector('[role=status]').textContent=document.documentElement.lang==='es'?'No se pudo guardar. Inténtalo de nuevo.':'Could not save. Try again.';return;}
   }
   window.ForgePalette.apply(document.documentElement,config[theme]);
   window.forgeTheme={theme};
   document.dispatchEvent(new CustomEvent('forge:theme-changed',{detail:{theme}}));
   buttons.forEach(b=>b.setAttribute('aria-pressed',b===button?'true':'false'));
   themeForm.closest('details').open=false;
  });
 });
}
document.querySelector('#billing')?.addEventListener('change',e=>{
 document.querySelectorAll('[data-billing-period]').forEach(input=>input.value=e.target.value);
 document.querySelectorAll('[data-month-action]').forEach(button=>button.textContent=e.target.value==='annual'?button.dataset.yearAction:button.dataset.monthAction);
 document.querySelectorAll('[data-month-price]').forEach(n=>n.textContent=e.target.value==='annual'?n.dataset.yearPrice:n.dataset.monthPrice);
});
document.querySelectorAll('[data-clipboard]').forEach(b=>b.onclick=async()=>{try{await navigator.clipboard.writeText(b.dataset.clipboard);b.textContent=document.documentElement.lang==='es'?'Copiado':'Copied';}catch{}});
document.querySelectorAll('[data-teach]').forEach(b=>b.addEventListener('click',()=>fetch(document.body.dataset.root+'checklist/teach',{method:'POST',body:new URLSearchParams({csrf:document.querySelector('meta[name=csrf]').content})})));

document.querySelectorAll('[data-public-copy]').forEach(button=>button.onclick=async()=>{
 try {
  const response=await fetch(button.dataset.publicCopy);
  if(!response.ok)throw Error();
  const html=await response.text();
  const parsed=new DOMParser().parseFromString(html,'text/html');
  await navigator.clipboard.write([new ClipboardItem({'text/html':new Blob([html],{type:'text/html'}),'text/plain':new Blob([parsed.body.textContent],{type:'text/plain'})})]);
  button.textContent=document.documentElement.lang==='es'?'Copiado':'Copied';
 }catch{location.assign(button.dataset.publicCopy.replace('format=copy','format=print'));}
});


document.querySelectorAll('.google-avatar').forEach(image=>{
 const reveal=()=>{if(image.naturalWidth>0)image.classList.add('loaded');};
 image.addEventListener('load',reveal);
 image.addEventListener('error',()=>image.classList.remove('loaded'));
 if(image.complete)reveal();
});

const showcase=document.querySelector('.showcase');
if(showcase){
  const track=showcase.querySelector('#showcase-track');
  const controls=showcase.querySelector('.showcase-controls');
  if(controls){
    const [previous,next]=controls.querySelectorAll('button');
    function updateControls(){
      previous.disabled=track.scrollLeft<2;
      next.disabled=track.scrollLeft+track.clientWidth>=track.scrollWidth-2;
    }
    function move(direction){
      const step=track.children[1].offsetLeft-track.children[0].offsetLeft;
      const reduced=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      track.scrollBy({left:direction*step,behavior:reduced?'instant':'smooth'});
    }
    previous.onclick=()=>move(-1);
    next.onclick=()=>move(1);
    controls.hidden=false;
    track.addEventListener('scroll',updateControls,{passive:true});
    window.addEventListener('resize',updateControls);
    updateControls();
  }
  const create=document.querySelector('#create');
  for(const card of track.querySelectorAll('.showcase-card')){
    card.onclick=()=>{
      const fields=create.elements;
      const type=create.querySelector('input[name="type"][value="'+card.dataset.type+'"]');
      type.checked=true;
      type.dispatchEvent(new Event('change',{bubbles:true}));
      fields.topic.value=card.querySelector('strong').textContent;
      fields.topic.dispatchEvent(new Event('input',{bubbles:true}));
      for(const field of ['subject','grade']){
        fields[field].value=card.dataset[field];
        fields[field].dataset.suggested=fields[field].value;
        fields[field].dispatchEvent(new Event('change',{bubbles:true}));
      }
      fields.topic.focus({preventScroll:true});
      fields.topic.scrollIntoView({block:'center'});
    };
  }
}
