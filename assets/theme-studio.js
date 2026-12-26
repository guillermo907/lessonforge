'use strict';
(()=>{
 const studio=document.getElementById('theme-studio');if(!studio||!window.ForgePalette)return;
 const palette=window.ForgePalette,stock=JSON.parse(studio.dataset.stock),saved=JSON.parse(studio.dataset.saved),draft=JSON.parse(studio.dataset.draft);
 const form=document.getElementById('palette-form'),status=document.getElementById('palette-status'),preview=document.getElementById('preview-entire-theme');
 const config=JSON.parse(document.documentElement.dataset.themes),selected=form.elements.theme.value;
 const tiles=document.querySelectorAll('[data-studio-theme]');
 const opacity=document.getElementById('pattern-opacity');
 const percentage=form.querySelector('.studio-opacity output');
 opacity.oninput=()=>{draft.pattern_opacity=Number(opacity.value);draw();};
 const washes=form.querySelector('.studio-wash-colors');
 const washPickers=[...washes.querySelectorAll('[data-wash-picker]')];
 const resetWashes=document.getElementById('reset-wash-colors');
 draft.wash_colors={...draft.wash_colors};
 const tr=(en,es)=>document.documentElement.lang==='es'?es:en;
 let submitting=false;
 const dirty=()=>draft.pattern_opacity!==saved.pattern_opacity||draft.gradients!==saved.gradients||draft.background_shapes!==saved.background_shapes||
   washPickers.some(({dataset})=>draft.wash_colors[dataset.washPicker]!==saved.wash_colors[dataset.washPicker])||
   palette.roles.some(role=>form.querySelector('[data-color-role="'+role+'"]').value.toUpperCase()!==saved[role].toUpperCase());
 tiles.forEach(tile=>{const theme=config[tile.dataset.studioTheme];if(theme)palette.paintSwatch(tile,palette.resolve(theme));});
 function restorePersonalTheme(){
   const original=config[window.forgeTheme?.theme];
   if(original)palette.apply(document.documentElement,original);
 }
 function draw(){
   const pattern=draft.background_shapes;
   form.elements.pattern_opacity.value=draft.pattern_opacity;
   percentage.value=draft.pattern_opacity+'%';
   opacity.disabled=pattern==='none'||(pattern==='theme'&&(!draft.gradients||!draft.finish));
   washes.hidden=!(pattern==='washes'||(pattern==='theme'&&draft.finish==='botanical'&&draft.gradients));
   for(const picker of washPickers){
     const role=picker.dataset.washPicker;
     form.elements.namedItem('wash_colors['+role+']').value=draft.wash_colors[role]??'';
     picker.value=draft.wash_colors[role]??draft[role];
   }
   resetWashes.disabled=Object.keys(draft.wash_colors).length===0;
   // The same resolver renders the real app, theme picker and unsaved edits.
   const effective=preview.checked?palette.apply(document.documentElement,draft):palette.resolve(draft);
   for(const role of palette.roles){
     const adjusted=studio.querySelector('[data-adjusted="'+role+'"]');
     adjusted.textContent=effective[role].toUpperCase()===draft[role].toUpperCase()?'':tr('Applied: ','Aplicado: ')+effective[role];
   }
   for(const tile of tiles)if(tile.dataset.studioTheme===selected)palette.paintSwatch(tile,effective);
   status.textContent=dirty()?tr('Unpublished changes','Cambios sin publicar'):tr('All changes published','Todos los cambios publicados');
 }
 function updateField(role,color){
   draft[role]=color.toUpperCase();
   form.querySelector('[data-picker="'+role+'"]').value=color;
   form.querySelector('[data-color-role="'+role+'"]').value=draft[role];
 }
 function set(role,color){
   if(!/^#[0-9a-f]{6}$/i.test(color))return;
   updateField(role,color);draw();
 }
 form.querySelectorAll('[data-picker]').forEach(input=>input.addEventListener('input',()=>set(input.dataset.picker,input.value)));
 form.querySelectorAll('[data-color-role]').forEach(input=>input.addEventListener('input',()=>{if(/^#[0-9a-f]{6}$/i.test(input.value))set(input.dataset.colorRole,input.value);else status.textContent=tr('Enter a valid hex color','Introduce un color hexadecimal válido');}));
 form.elements.gradients.onchange=()=>{draft.gradients=form.elements.gradients.value==='1';draw();};
 form.elements.background_shapes.onchange=()=>{draft.background_shapes=form.elements.background_shapes.value;draw();};
 washPickers.forEach(picker=>picker.addEventListener('input',()=>{
   draft.wash_colors[picker.dataset.washPicker]=picker.value.toUpperCase();
   draw();
 }));
 resetWashes.onclick=()=>{draft.wash_colors={};draw();};
 document.getElementById('theme-reset').onclick=()=>{
   draft.gradients=stock.gradients;
   form.elements.gradients.value=stock.gradients?'1':'0';
   draft.pattern_opacity=Number(opacity.value=stock.pattern_opacity);
   draft.background_shapes=form.elements.background_shapes.value=stock.background_shapes;
   draft.wash_colors={};
   for(const role of palette.roles)updateField(role,stock[role]);
   draw();
 };
 preview.onchange=()=>{if(preview.checked)draw();else restorePersonalTheme();};
 document.addEventListener('forge:theme-changed',()=>{preview.checked=false;draw();});
 form.addEventListener('submit',()=>{submitting=true;});
 window.addEventListener('beforeunload',e=>{if(!submitting&&dirty()){e.preventDefault();e.returnValue='';}});
 draw();
})();
