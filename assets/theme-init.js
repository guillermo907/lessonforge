(()=>{
 const roles=['bg','surface','text','accent','section','highlight','muted'];
 const aliases={forest:'ocean',candy:'sunset',lavender:'paper',ember:'neon'};
 const hex=v=>typeof v==='string'&&/^#[\da-f]{6}$/i.test(v);
 const rgb=v=>v.slice(1).match(/../g).map(x=>parseInt(x,16));
 const hexRGB=values=>'#'+values.map(x=>Math.round(x).toString(16).padStart(2,'0')).join('').toUpperCase();
 const mix=(a,b,amount)=>hexRGB(rgb(a).map((x,i)=>x+(rgb(b)[i]-x)*amount));
 const luminance=v=>rgb(v).map(x=>x/255).map(x=>x<=.04045?x/12.92:((x+.055)/1.055)**2.4).reduce((sum,x,i)=>sum+x*[.2126,.7152,.0722][i],0);
 const contrast=(a,b)=>(Math.max(luminance(a),luminance(b))+.05)/(Math.min(luminance(a),luminance(b))+.05);
 function fitBase(color,dark){
   const limit=dark?.105:.56,good=x=>dark?luminance(x)<=limit:luminance(x)>=limit;
   if(good(color))return color;
   const edge=dark?'#000000':'#FFFFFF';
   for(let i=1;i<=100;i++){const candidate=mix(color,edge,i/100);if(good(candidate))return candidate;}
   return edge;
 }
 function safe(color,backgrounds,dark,target=4.5){
   const good=x=>backgrounds.every(bg=>contrast(x,bg)>=target);
   if(good(color))return color;
   const edge=dark?'#FFFFFF':'#000000';
   for(let i=1;i<=100;i++){const candidate=mix(color,edge,i/100);if(good(candidate))return candidate;}
   return edge;
 }
 function resolve(raw){
   if(!raw||!roles.every(k=>hex(raw[k])))throw Error('palette');
   const dark=raw.dark===true,bg=fitBase(raw.bg,dark),surface=fitBase(raw.surface,dark);
   const raised=fitBase(mix(surface,dark?'#ffffff':'#000000',dark?.05:.025),dark);
   const header=fitBase(mix(surface,bg,.35),dark);
   const room=fitBase(mix(bg,raw.section,dark?.24:.13),dark);
   const roomEnd=fitBase(mix(bg,raw.accent,dark?.19:.12),dark);
   const mint=fitBase(mix(surface,raw.accent,.12),dark),secondaryWash=fitBase(mix(surface,raw.section,.13),dark),highlightWash=fitBase(mix(surface,raw.highlight,.15),dark);
   const surfaceAlt=fitBase(mix(surface,bg,.55),dark);
   const classic=raw.style==='classic';
   const gradients=typeof raw.gradients==='boolean'?raw.gradients:!classic;
   const backgrounds=[bg,surface,raised,header,room,roomEnd,mint,secondaryWash,highlightWash,surfaceAlt];
   const text=safe(raw.text,backgrounds,dark),muted=safe(raw.muted,backgrounds,dark);
   const accent=safe(raw.accent,backgrounds,dark),section=safe(raw.section,backgrounds,dark),highlight=safe(raw.highlight,backgrounds,dark);
   const onAccent=contrast(accent,'#000000')>=contrast(accent,'#FFFFFF')?'#000000':'#FFFFFF';
   const onSection=contrast(section,'#000000')>=contrast(section,'#FFFFFF')?'#000000':'#FFFFFF';
   const onHighlight=contrast(highlight,'#000000')>=contrast(highlight,'#FFFFFF')?'#000000':'#FFFFFF';
   const tokens={
     'paper':bg,'surface':surface,'ink':text,'green':accent,'accent':accent,'secondary':section,'highlight':highlight,'muted':muted,
     'accent-raw':raw.accent,'secondary-raw':raw.section,'highlight-raw':raw.highlight,
     'wash-accent':hex(raw.wash_colors?.accent)?raw.wash_colors.accent:raw.accent,
     'wash-section':hex(raw.wash_colors?.section)?raw.wash_colors.section:raw.section,
     'wash-highlight':hex(raw.wash_colors?.highlight)?raw.wash_colors.highlight:raw.highlight,
     'surface-raised':raised,'surface-alt':surfaceAlt,'header':header,'deep':header,
     'header-ink':text,'on-accent':onAccent,'on-secondary':onSection,'on-highlight':onHighlight,
     'control-edge':safe(mix(surface,text,.48),[surface,raised,surfaceAlt,bg],dark,3.05),
     'line':mix(surface,text,dark?.22:.21),'strong-line':mix(surface,text,dark?.38:.36),
     'mint':mint,'secondary-wash':secondaryWash,'highlight-wash':highlightWash,
     'lime':highlight,'room-start':room,'room-end':roomEnd,'radius':'18px',
     'danger':safe(dark?'#FFAE9C':'#A13732',backgrounds,dark)
   };
   if(classic){
     const original=dark?bg==='#111727'&&surface==='#202A40'&&text==='#F0F3FF':bg==='#F7F5EF'&&surface==='#FFFFFF'&&text==='#22352F';
     const deep=dark?mix(bg,'#000000',.04):text;
     Object.assign(tokens,{
       paper:bg,surface,ink:text,green:accent,accent,muted,
       deep,header:deep,'header-ink':'#FFFFFF',
       line:original?(dark?'#40516F':'#D4DDD5'):mix(surface,text,dark?.22:.21),
       mint:dark?bg:mint,lime:safe(raw.highlight,[deep],true),radius:'16px',
       'room-start':bg,'room-end':bg
     });
   }
   // Keep the silhouette close to the wordmark, with a single saturated page.
   tokens['owl-ink']=safe(mix(text,accent,.14),[surface,bg],dark,7);
   tokens['owl-page']=safe(accent,[surface,bg],dark,4.5);
   tokens['owl-brow']=safe(mix(accent,text,.52),[surface,bg],dark,5);
   return {dark,gradients,bg,surface,text,accent,section,highlight,muted,tokens};
 }
 function apply(node,raw){
   const resolved=resolve(raw);
   for(const [key,value] of Object.entries(resolved.tokens))node.style.setProperty('--'+key,value);
   node.dataset.dark=resolved.dark?'1':'0';
   node.dataset.gradients=resolved.gradients?'1':'0';
   node.style.setProperty('--pattern-opacity',(raw.pattern_opacity??100)/100);
   node.dataset.backgroundShapes=raw.background_shapes||'theme';
   node.dataset.themeStyle=raw.style==='classic'?'classic':'modern';
   if(!resolved.dark&&raw.finish)node.dataset.lightFinish=raw.finish;
   else delete node.dataset.lightFinish;
   if(node===document.documentElement){
     const modern=document.getElementById('modern-theme-css');
     if(modern)modern.media=raw.style==='classic'?'not all':'all';
   }
   node.style.colorScheme=resolved.dark?'dark':'light';
   return resolved;
 }
 function paintSwatch(node,palette){
   node.dataset.swatchGradients=palette.gradients?'1':'0';
   const label=node.querySelector('[data-swatch-style]');
   if(label)label.textContent=palette.gradients?label.dataset.gradientLabel:label.dataset.solidLabel;
   for(const [name,value] of Object.entries({bg:palette.bg,surface:palette.surface,a:palette.accent,b:palette.section,c:palette.highlight}))node.style.setProperty('--swatch-'+name,value);
 }
 function normalize(id,config,fallback){id=aliases[id]||id;return config[id]?id:config[fallback]?fallback:Object.keys(config)[0];}
 const root=document.documentElement;
 window.ForgePalette={resolve,apply,paintSwatch,normalize,contrast,roles};
 try{
   const config=JSON.parse(root.dataset.themes),pref=JSON.parse(root.dataset.preference);
   let id=pref.theme;
   if(root.dataset.signed==='0'){try{const saved=JSON.parse(localStorage.getItem('forge-theme'));if(saved?.theme)id=saved.theme;}catch{}}
   id=normalize(id,config,normalize(pref.theme,config,'paper'));
   apply(root,config[root.dataset.themePreview]||config[id]);
   window.forgeTheme={theme:id};
 }catch{}
})();
