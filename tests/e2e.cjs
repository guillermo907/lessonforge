// Run with npm run dev already serving the isolated, socket-only local MySQL instance.
const {chromium}=require('playwright');
const {execFileSync,spawn}=require('node:child_process');
const {createHash,randomBytes}=require('node:crypto');
const {readFileSync,writeFileSync,mkdirSync}=require('node:fs');
const http=require('node:http');
const assert=require('node:assert/strict');
const {resolve}=require('node:path');
const root=resolve(__dirname,'..')+'/';
process.chdir(root);
const socket='/tmp/chalkraft-'+createHash('sha256').update(root).digest('hex').slice(0,12)+'.sock';
const db='chalkraft_test_'+randomBytes(8).toString('hex');
function sql(input,global=false){
  return execFileSync('mysql',['--no-defaults','--socket='+socket,'-uroot','-BN',...(global?[]:[db])],{input,encoding:'utf8'}).trim();
}
const dir='.dev/test-results';
mkdirSync(dir,{recursive:true});
const example=JSON.parse(execFileSync('php',['-r','require "app/examples.php";echo json_encode(baseExampleCatalog()["en/water-cycle"]["content"]);']));
delete example.theme;
example.alignment=[];
example.lessons[0].song=null;
for(const section of [example.quiz,example.worksheet]){
  for(const q of section.questions){q.task_items=[];q.task_targets=[];}
}
for(const s of example.lessons[0].slides)s.diagram??=null;
let requests=[],mode='retry';
const provider=http.createServer(async(req,res)=>{
  let raw='';
  for await(const chunk of req)raw+=chunk;
  const request=JSON.parse(raw);
  requests.push(request);
  if(req.url==='/images/generations'){
    if(request.prompt.includes('unavailable')){res.statusCode=503;res.end();return;}
    res.end(JSON.stringify({data:[{b64_json:readFileSync('assets/lesson-art/book.jpg').toString('base64')}]}));return;
  }
  if(req.url==='/audio/speech'){
    const wav=Buffer.alloc(1644);
    wav.write('RIFF');wav.writeUInt32LE(1636,4);wav.write('WAVEfmt ',8);wav.writeUInt32LE(16,16);wav.writeUInt16LE(1,20);
    wav.writeUInt16LE(1,22);wav.writeUInt32LE(8000,24);wav.writeUInt32LE(16000,28);wav.writeUInt16LE(2,32);wav.writeUInt16LE(16,34);
    wav.write('data',36);wav.writeUInt32LE(1600,40);res.end(wav);return;
  }
  let result=request.response_format.json_schema.name==='teaching_outline'?
    {outline:'1. Observe a puddle.\n2. Explain evaporation.',key_terms:'vapor, evaporation'}:example;
  if(process.env.THEMES_ONLY || request.response_format.json_schema.name==='typed_quiz'){
    const fixture=JSON.parse(execFileSync('php',['scripts/dev-provider.php'],{input:raw,encoding:'utf8'}));
    result=JSON.parse(fixture.choices[0].message.content);
    if(mode==='quiz-invalid') result.groups.choice[0].correct_index=99;
  }
  if(request.response_format.json_schema.schema.properties.bullets)result={
    title:'Tracking a snowflake',bullets:['Snow collects on mountain peaks.','Melting snow feeds rivers.','Rivers bring fresh water to farms.'],
    diagram:null,notes:'Compare the water in winter and spring.',check_question:'Why might a river rise in spring?',visual_suggestion:'A snowy peak over a stream.'};
  if(mode==='retry'&&result===example){result={};mode='ok';}
  const text=JSON.stringify(result);
  if(!request.stream){
    res.setHeader('Content-Type','application/json');
    res.end(JSON.stringify({choices:[{message:{content:text},finish_reason:'stop'}]}));return;
  }
  res.setHeader('Content-Type','text/event-stream');
  const send=item=>res.write('data: '+JSON.stringify(item)+'\r\n\r\n');
  for(let i=0;i<text.length;i+=400){
    send({choices:[{delta:{content:text.slice(i,i+400)}}]});
    await new Promise(done=>setTimeout(done,6));
  }
  if(mode==='cut'){res.end();return;}
  send({choices:[{finish_reason:'stop'}]});
  send({choices:[],usage:{prompt_tokens:73,completion_tokens:121}});
  res.end('data: [DONE]\n\n');
});
async function listen(server){
  await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
  return server.address().port;
}
async function main(){
  let php,browser,p;
  const errors=[];
  sql('CREATE DATABASE '+db+' CHARACTER SET utf8mb4',true);
  try{
    sql(readFileSync('schema.sql'));
    sql(readFileSync('workspaces.sql'));
    sql(readFileSync('folders.sql'));
    const temp=http.createServer();
    const port=await listen(temp);
    temp.close();
    const baseURL='http://127.0.0.1:'+port;
    const env={...process.env,TEST_DB:db,TEST_PORT:port,TEST_PROVIDER:await listen(provider),
      CHALKRAFT_DEV_SOCKET:socket,CHALKRAFT_DEV_CONFIG:resolve('tests/runtime.php')};
    php=spawn('php',['-S','127.0.0.1:'+port,'-t',root,'scripts/dev-router.php'],{env});
    php.stderr.on('data',chunk=>{
      for(const line of String(chunk).split('\n'))if(/Warning|Chalkraft: |Fatal|Deprecated/.test(line))errors.push(line);
    });
    browser=await chromium.launch({channel:'chrome',headless:true});
    const context=await browser.newContext({baseURL,viewport:{width:1400,height:920}});p=await context.newPage();
    p.setDefaultTimeout(6000);
    p.on('pageerror',e=>{errors.push(e.stack);console.error(e.message);});
    const one=s=>p.locator(s);
    const click=name=>p.getByRole('button',{name,exact:true}).click();
    const wiki=()=>p.locator('.slide-strip button[aria-pressed=true]').innerText();
    const status=()=>p.locator('.toolbar [role=status]').innerText();
    const saved=()=>p.waitForFunction(()=>document.querySelector('.toolbar [role=status]')?.textContent==='Saved');
    const api=(payload,stream=true,page=p)=>page.evaluate(async({payload,stream})=>{
      const r=await fetch('/api',{method:'POST',body:JSON.stringify(payload),headers:{
        'X-CSRF-Token':document.querySelector('[name=csrf]').content,'Content-Type':'application/json',
        Accept:stream?'application/x-ndjson':'application/json'}});
      return (await r.text()).trim().split('\n').map(line=>JSON.parse(line));
    },{payload,stream});
    await p.goto('/');
    assert.equal(await one('.homepage-examples').count(),0);
    assert.match(await one('.site-links a[href*="/gallery/"]').getAttribute('href'),/\/gallery\/en$/);
    assert.ok(await one('.showcase').isVisible());
    assert.ok(await one('.hero-teacher').evaluate(img=>img.naturalWidth>0 && !img.inert));
    assert.ok(await one('.lesson-demo').evaluate(el=>el.inert));
    await p.click('.hero-motion');
    assert.equal(await one('.hero-motion').getAttribute('data-paused'),'true');
    await one('#hero-topic').fill('Ecosystems');
    await p.click('.hero-switch button:nth-child(3)');
    await one('.hero-phrase textarea').waitFor({state:'visible'});
    assert.ok(await one('.lesson-starter').isHidden());
    await p.click('.hero-switch button:last-child');
    assert.ok(await one('.lesson-starter').isVisible());
    assert.equal(await one('#hero-topic').inputValue(),'Ecosystems');
    assert.equal(await one('.hero-switch button:last-child').getAttribute('aria-pressed'),'true');
    await p.click('.hero-switch button:nth-child(2)');
    await one('.lesson-demo').waitFor({state:'hidden'});
    await p.click('.hero-ideas [data-idea="1"]');
    assert.equal(await one('.demo-cover:visible strong').innerText(),'Pizza fractions');
    await p.click('.demo-options button[data-correct="1"]:visible');
    assert.equal(await one('.demo-check [role=status]:visible').innerText(),'Correct!');
    await p.click('.site-links [href="#pricing"]');
    await p.selectOption('#billing','annual');
    assert.ok(await one('#pricing .price').evaluateAll(nodes=>nodes.length>0&&nodes.every(n=>n.textContent===n.dataset.yearPrice)));
    await p.goto('/gallery/es');
    const changeLocale=async locale=>{
      await p.click('.locale button[value="'+locale+'"]');
      await one('html[lang="'+locale+'"] .locale button[aria-pressed=true][value="'+locale+'"]').waitFor();
    };
    assert.equal(await one('.locale').count(),1);
    assert.equal(await one('.gallery-languages').count(),0);
    await p.selectOption('.gallery-search select[name=type]','quiz');
    await p.click('.gallery-search button');
    await p.waitForURL(/type=quiz/);
    const resultTypes=await one('.gallery-results .gallery-resource-type').allTextContents();
    assert.ok(resultTypes.length && resultTypes.every(t=>t.includes('Evaluación')));
    await changeLocale('en');
    assert.equal(new URL(p.url()).pathname,'/gallery/en');
    assert.equal(await one('.gallery-search select[name=type]').inputValue(),'quiz');
    assert.ok(await one('.gallery-results a[href$="/example/en/world-war-i"]').count());
    await changeLocale('es');
    assert.ok(await one('.gallery-results a[href$="/example/es/world-war-i"]').count());
    await p.fill('.gallery-search input','nogallerytestresult');
    await p.click('.gallery-search button');
    await one('main .empty').waitFor();
    await changeLocale('en');
    assert.equal(await one('.gallery-search input').inputValue(),'nogallerytestresult');
    await changeLocale('es');
    await p.click('.clear-gallery');
    await p.waitForURL('**/gallery/es');
    assert.ok(await one('.gallery-results article').count()>1);
    await p.click('.gallery-results a[href$="/example/es/world-war-i"]');
    await changeLocale('en');
    assert.equal(new URL(p.url()).pathname,'/example/es/world-war-i');
    assert.equal(await one('.public-resource-intro h1').getAttribute('lang'),'es');
    await p.goto('/gallery');
    assert.equal(await one('html').getAttribute('lang'),'en');
    await p.goto('/register');
    await p.fill('input[type=email]','teacher@chalkraft.test');
    await p.fill('input[type=password]','ChalkraftLocal2026!');
    await p.press('input[type=password]','Enter');await p.waitForURL('**/');
    assert.equal(await one('[data-left]').first().textContent(),'5');
    sql("UPDATE users SET created_at=UTC_TIMESTAMP()-INTERVAL 7 DAY WHERE email='teacher@chalkraft.test'");
    await p.reload();
    assert.equal(await one('[data-left]').first().textContent(),'10');
    const trialRequest={action:'outline',type:'lesson',topic:'Water',grade:'Grade 2',subject:'Science',language:'en',slide_count:5};
    sql("INSERT INTO generations(user_id,action_name,model,prompt_hash,status) SELECT id,'outline','test',REPEAT('a',64),'done' FROM users CROSS JOIN (SELECT 1 n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5) numbers WHERE email='teacher@chalkraft.test'");
    sql("UPDATE users SET created_at=UTC_TIMESTAMP()-INTERVAL 6 DAY WHERE email='teacher@chalkraft.test'");
    assert.equal((await api(trialRequest,false))[0].error,'limit');
    sql("UPDATE users SET created_at=UTC_TIMESTAMP()-INTERVAL 90 DAY WHERE email='teacher@chalkraft.test'");
    await p.reload();
    assert.equal(await one('[data-left]').first().textContent(),'5');
    sql("INSERT INTO generations(user_id,action_name,model,prompt_hash,status) SELECT user_id,action_name,model,prompt_hash,status FROM generations");
    assert.equal((await api(trialRequest,false))[0].error,'limit');
    assert.equal(requests.length,0);
    sql("DELETE FROM generations WHERE model='test'");
    sql("UPDATE users SET plan='max' WHERE email='teacher@chalkraft.test'");
    await p.reload();
    assert.equal(await one('.lesson-demo').count(),0);
    await changeLocale('es');
    assert.equal(await one('#create select[name=language]').inputValue(),'es');
    if(await p.locator('#plan-settings').isVisible())await p.click('#plan-settings');
    await p.selectOption('#create select[name=language]','en');
    await p.fill('#topic','Rivers and lakes');
    await changeLocale('en');
    await changeLocale('es');
    assert.equal(await one('#create select[name=language]').inputValue(),'en');
    assert.equal(await one('#topic').inputValue(),'Rivers and lakes');
    await changeLocale('en');
    await p.reload();
    console.log('PASS one site language switch, localized gallery filters, original examples and independent draft language');
    const examples=one('.homepage-examples');
    const examplesToggle=one('.homepage-examples > summary');
    const panelPattern=()=>examples.evaluate(panel=>getComputedStyle(panel).backgroundImage);
    assert.ok(await examplesToggle.isVisible());
    assert.equal(await examples.getAttribute('open'),null);
    assert.ok(!await one('.homepage-example-list').isVisible());
    await examplesToggle.click();
    assert.ok(await one('.homepage-example-list').isVisible());
    assert.ok(await one('.homepage-examples-all').isVisible());
    for(const width of [1400,390]){
      await p.setViewportSize({width,height:920});
      const expanded=await panelPattern();
      assert.match(expanded,/repeating-linear-gradient/);
      await examplesToggle.click();
      assert.equal(await panelPattern(),expanded);
      await examplesToggle.click();
      const card=one('.homepage-example').first();
      const thumbnail=await card.locator('.homepage-example-image').boundingBox();
      assert.equal(thumbnail.width,width===390?72:96);
      assert.equal(thumbnail.height,thumbnail.width);
      assert.ok(thumbnail.x-(await card.boundingBox()).x>=9);
      await p.waitForFunction(()=>[...document.querySelectorAll('.homepage-example-type use')].every(icon=>icon.getBBox().width>0));
      assert.equal(await one('.homepage-example-type .icon').count(),6);
      await examples.screenshot({path:dir+'/example-thumbnails-'+width+'.png'});
      assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
    }
    await p.setViewportSize({width:1400,height:920});
    assert.match(await one('.homepage-example[href$="/world-war-i"] img').getAttribute('src'),/wwiverdun\.jpg$/);
    const exampleFills=await one('.homepage-example').evaluateAll(cards=>cards.map(card=>getComputedStyle(card).backgroundImage));
    assert.ok(exampleFills.every(fill=>fill==='none'));
    await examples.screenshot({path:dir+'/classroom-examples.png'});
    for(const theme of ['midnight','chalkboard','classic-dark','neon']){
      await p.evaluate(id=>{
        const root=document.documentElement;
        ForgePalette.apply(root,JSON.parse(root.dataset.themes)[id]);
      },theme);
      for(const width of [390,1400]){
        await p.setViewportSize({width,height:920});
        assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
        assert.ok(await examples.evaluate(panel=>{
          const styles=getComputedStyle(panel);
          const color=role=>getComputedStyle(document.documentElement).getPropertyValue(role).trim();
          return ForgePalette.contrast(color('--ink'),color('--surface'))>=4.5 &&
            styles.backgroundImage.includes('repeating-linear-gradient');
        }));
        if(theme==='midnight') await examples.screenshot({path:dir+'/classroom-examples-dark-'+width+'.png'});
      }
    }
    await p.evaluate(()=>{
      const root=document.documentElement;
      ForgePalette.apply(root,JSON.parse(root.dataset.themes)[window.forgeTheme.theme]);
    });
    await examplesToggle.press('Enter');
    assert.ok(!await one('.homepage-example-list').isVisible());
    await p.click('header .profile summary');
    await p.click('header .profile a[href$="/homepage"]');
    await p.waitForURL('**/homepage');
    assert.ok(await one('.hero-teacher').isVisible());
    assert.equal(await one('.homepage-examples').count(),0);
    const appearancePath='/admin/themes?tab=appearance';
    assert.equal((await p.request.get(appearancePath)).status(),403);
    sql("UPDATE users SET role='master_admin' WHERE email='teacher@chalkraft.test'");
    await p.goto(appearancePath);
    const groups=one('[name="appearance[art_styles][]"]');
    assert.equal(await groups.count(),4);
    await one('.admin-section:has([name="appearance[art_styles][]"]) > summary').click();
    await groups.filter({visible:true}).first().waitFor();
    for(const box of await groups.all()) if(await box.inputValue()!=='editorial')await box.uncheck();
    await one('input[value=top]').check();
    await one('.admin-section:has([name="appearance[panel_border]"]) > summary').click();
    const panelBorder=one('input[name="appearance[panel_border]"]');
    const controlBorder=one('input[name="appearance[control_border]"]');
    const borderIsZero=selector=>one(selector).first().evaluate(el=>{
      const computed=getComputedStyle(el);
      return ['Top','Right','Bottom','Left'].every(side=>computed['border'+side+'Width']==='0px');
    });
    await panelBorder.fill('1.50');
    await controlBorder.fill('0.75');
    await one('input[name="appearance[radius]"]').fill('24');
    await one('select[name="appearance[shadow]"]').selectOption('raised');
    assert.equal(await one('.appearance-example').getAttribute('data-navigation'),'top');
    assert.equal(await one('.appearance-example-card').evaluate(el=>getComputedStyle(el).getPropertyValue('--site-panel-border').trim()),'1.5px');
    await p.screenshot({path:dir+'/site-appearance.png'});
    await click('Publish appearance');
    await p.waitForURL('**/admin/themes?tab=appearance&saved=1');
    await p.reload();
    assert.equal(await panelBorder.inputValue(),'1.5');
    assert.equal(await controlBorder.inputValue(),'0.75');
    assert.equal(await one('input[name="appearance[radius]"]').inputValue(),'24');
    await one('.admin-section:has(input[name="appearance[panel_border]"]) > summary').click();
    await panelBorder.fill('2.01');
    assert.ok(await panelBorder.evaluate(el=>el.validity.rangeOverflow));
    await panelBorder.fill('0');
    await controlBorder.fill('0');
    assert.ok(await borderIsZero('.appearance-example-card'));
    assert.ok(await borderIsZero('.appearance-example-field'));
    await click('Publish appearance');
    await p.waitForURL('**/admin/themes?tab=appearance&saved=1');
    assert.ok(await borderIsZero('#appearance-form'));
    assert.ok(await borderIsZero('#reset-appearance'));
    await p.goto('/');
    await one(".homepage-examples > summary").click();
    const warCover=one('.homepage-example[href$="world-war-i"] img');
    await warCover.scrollIntoViewIfNeeded();
    assert.match(await warCover.getAttribute('src'), /^data:image\/jpeg;base64,/);
    await warCover.evaluate(img=>img.decode());
    assert.deepEqual(await one('select[name=illustration_style] option').evaluateAll(opts=>opts.map(x=>x.value)),['auto','editorial']);
    assert.equal(await one('body').getAttribute('data-navigation'),'top');
    assert.ok(await one('#teacher-nav').isVisible());
    assert.equal(await one('#teacher-nav').evaluate(el=>getComputedStyle(el).flexDirection),'row');
    for (const selector of ['body > header','#teacher-nav','#create .create','#create .type','#create .topic-box','.locale']) {
      assert.ok(await borderIsZero(selector),selector+' should have no border');
    }
    await p.goto('/homepage');
    for (const selector of ['.hero-entry','.site-more > summary','.hero-switch','#pricing .cards .panel','#pricing .soft']) {
      assert.ok(await borderIsZero(selector),selector+' should have no border');
    }
    await p.goto('/');
    await p.setViewportSize({width:390,height:844});
    await click('Navigation');
    assert.ok(await one('#teacher-nav').isVisible());
    await p.goto(appearancePath);
    assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
    await p.screenshot({path:dir+'/site-appearance-mobile.png'});
    await click('Reset to defaults');
    await click('Publish appearance');
    await p.waitForURL('**/admin/themes?tab=appearance&saved=1');
    assert.equal(await one('body').getAttribute('data-navigation'),'sidebar');
    assert.equal(await one('select[name="appearance[background_shapes]"]').count(),0);
    await p.click('.theme-menu > summary');
    await p.click('button[data-theme-choice=midnight]');
    await p.waitForFunction(()=>window.forgeTheme?.theme==='midnight');
    await p.click('.admin-sections a[href$="/admin/themes"]');
    await p.waitForURL('**/admin/themes');
    assert.equal(await one('.studio-theme[aria-current=page]').getAttribute('data-studio-theme'),'midnight');
    assert.equal(await one('html').getAttribute('data-theme-preview'),'midnight');
    for(const width of [390,1440]){
      await p.setViewportSize({width,height:844});
      const style=await one('select[name="gradients"]').boundingBox();
      const pattern=await one('select[name="background_shapes"]').boundingBox();
      assert.ok(pattern.width<=280.5 && Math.abs(pattern.width-style.width)<1);
      if(width===1440)assert.ok(Math.abs(pattern.y-style.y)<1);
    }
    await p.setViewportSize({width:390,height:844});
    await p.click('.theme-menu > summary');
    await p.click('button[data-theme-choice=paper]');
    await p.waitForFunction(()=>window.forgeTheme?.theme==='paper');
    await p.goto('/admin/themes?theme=paper');
    const shapes=one('select[name="background_shapes"]');
    assert.equal(await shapes.inputValue(),'theme');
    assert.ok(await one('.admin-sections a[aria-current] use[href$="#palette"]').count());
    await shapes.selectOption('washes');
    assert.equal(await one('html').getAttribute('data-background-shapes'),'washes');
    const washAccent=one('[data-wash-picker=accent]');
    const washToken=()=>one('html').evaluate(el=>el.style.getPropertyValue('--wash-accent'));
    assert.equal((await washAccent.inputValue()).toUpperCase(),'#164BEA');
    await washAccent.fill('#913a59');
    assert.equal(await washToken(),'#913A59');
    await click('Use theme colors');
    assert.equal(await washToken(),'#164BEA');
    await washAccent.fill('#913a59');
    await click('Publish palette');
    await p.waitForURL('**/admin/themes?theme=paper&saved=1');
    await p.reload();
    assert.equal(await shapes.inputValue(),'washes');
    assert.equal(await washToken(),'#913A59');
    assert.equal(await washAccent.inputValue(),'#913a59');
    await p.goto('/admin/themes?theme=ocean');
    assert.equal(await shapes.inputValue(),'theme');
    assert.ok(await washAccent.isVisible());
    assert.equal(await washToken(),'#00714D');
    await shapes.selectOption('none');
    await click('Publish palette');
    await p.waitForURL('**/admin/themes?theme=ocean&saved=1');
    assert.equal(await shapes.inputValue(),'none');
    await p.goto('/homepage');
    const heroBackground=()=>one('.growth-hero').evaluate(el=>getComputedStyle(el,'::before').backgroundImage);
    assert.equal((await heroBackground()).match(/radial-gradient\(/g)?.length,3);
    assert.equal(await washToken(),'#913A59');
    await p.click('.theme-menu > summary');
    await p.click('button[data-theme-choice=ocean]');
    await p.waitForFunction(()=>document.documentElement.dataset.backgroundShapes==='none');
    assert.ok(((await heroBackground()).match(/radial-gradient\(/g)?.length??0)<3);
    assert.equal(await one('option[value^=stripes]').count(),0);
    await p.goto(appearancePath);
    await one('.admin-section:has([name="appearance[examples_enabled]"]) > summary').click();
    const stripeToggle=one('[name="appearance[examples_enabled]"]');
    const stripeStyle=one('[name="appearance[examples_style]"]');
    const intensity=one('#examples-intensity');
    const sample=()=>one('.example-stripe-preview').evaluate(el=>getComputedStyle(el).backgroundImage);
    const fills=new Set();
    for(const style of ['diagonal','reverse','horizontal','vertical','bold']){
      await stripeStyle.selectOption(style);
      fills.add(await sample());
    }
    assert.equal(fills.size,5);
    await intensity.fill('72');
    await stripeToggle.uncheck();
    assert.equal(await sample(),'none');
    await click('Publish appearance');
    await p.waitForURL('**/admin/themes?tab=appearance&saved=1');
    await p.goto('/');
    assert.equal(await panelPattern(),'none');
    await p.goto(appearancePath);
    assert.equal(await intensity.inputValue(),'72');
    assert.equal(await stripeStyle.inputValue(),'bold');
    await one('.admin-section:has(#examples-intensity) > summary').click();
    await stripeToggle.check();
    await click('Publish appearance');
    await p.waitForURL('**/admin/themes?tab=appearance&saved=1');
    await p.goto('/');
    assert.match(await panelPattern(),/repeating-linear-gradient/);
    assert.equal(await examples.getAttribute('data-example-stripes'),'bold');
    assert.equal(await one('html').getAttribute('data-background-shapes'),'none');
    console.log('PASS global examples only, five stripes, intensity and toggle');
    console.log('PASS per-theme background pattern, live preview, publishing and switching');
    sql("UPDATE users SET role='teacher' WHERE email='teacher@chalkraft.test'");
    await p.goto('/homepage');
    console.log('PASS master-admin appearance, live preview, persistence, workspace navigation and mobile layout');
    assert.ok(await one('.hero-note a').isVisible());
    await p.setViewportSize({width:390,height:844});
    await one('.tour-shots button').first().click();
    await p.waitForFunction(()=>document.querySelector('#tour dialog[open] img')?.naturalWidth>0);
    await p.keyboard.press('Escape');
    assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
    await p.click('.hero-note a');
    await p.waitForURL('**/');
    await p.setViewportSize({width:1400,height:920});
    assert.ok(await one('#teacher-nav').isVisible());
    console.log('PASS homepage, interactive preview, pricing, authenticated return and mobile screenshot viewer');
    assert.equal(await one('.showcase-card').count(),6);
    assert.ok(!await one('.homepage-example').first().isVisible());
    await examplesToggle.click();
    assert.ok(await one('.homepage-example').first().isVisible());
    await one('.showcase-card[data-type=worksheet]').click();
    assert.equal(await one('#topic').inputValue(),'Pizza shop fractions');
    assert.equal(await one('input[name=type]:checked').inputValue(),'worksheet');
    assert.equal(await one('[name=grade] option:checked').innerText(),'Grade 3');
    await p.reload();
    if(process.env.THEMES_ONLY){
      await p.fill('#topic','Water cycle');
      if(await p.locator('#plan-settings').isVisible())await p.click('#plan-settings');
      await p.selectOption('[name=subject]',{label:'Science'});
      await p.selectOption('[name=grade]',{label:'Grade 3'});
      await one('[name=type][value=lesson]').check({force:true});
      await p.fill('[name=slide_count]','5');
      await p.click('#create-next');await p.click('#create-next');
      const previews=one('#create .resource-theme-preview');
      assert.equal(await previews.count(),20);
      const choices=await one('#create [name=resource_theme]').evaluateAll(nodes=>nodes.map(n=>n.value));
      assert.equal(new Set(await previews.evaluateAll(nodes=>nodes.map(n=>getComputedStyle(n).backgroundImage))).size,20);
      await p.selectOption('#create [name=illustration_style]','editorial');
      await one('#create [name=resource_theme][value=blueprint]').check();
      assert.equal(await one('[name=resource_font]:checked').inputValue(),'mono');
      await one('#create .resource-theme-options').screenshot({path:dir+'/theme-gallery.png'});
      mode='ok';await p.click('#create-generate');await p.waitForURL('**/edit/1');
      assert.equal(await one('#editor').getAttribute('data-resource-design'),'blueprint');
      const lessonData=JSON.parse(sql('SELECT content FROM resources WHERE id=1'));
      assert.equal(lessonData.illustration_style,'editorial');
      const pictures=await one('#editor img.lesson-art[src*="/lesson-art/"]').evaluateAll(imgs=>imgs.map(img=>img.src));
      assert.ok(pictures.length && pictures.every(src=>/lesson-art\/(editorial|showcase)/.test(src)),JSON.stringify(pictures));
      console.log('PASS global collection limits, selected style and consistent artwork');
      for(const theme of choices){
        await click('Settings');
        await one('#editor [data-theme="'+theme+'"]').click();
        await p.locator('.lesson-tabs button').filter({hasText:'Slides'}).click();
        const face=one('.slides-group .item:not(.work-away) .slide-face').first();
        assert.equal(await face.getAttribute('data-resource-design'),theme);
        assert.match(await face.evaluate(n=>getComputedStyle(n).backgroundImage),new RegExp(theme+'-(light|dark)\\.jpg'));
        if(['cosmos','deepsea','evergreens','aurora'].includes(theme)){
          assert.equal(await face.evaluate(n=>getComputedStyle(n).color),'rgb(255, 255, 255)');
          await face.screenshot({path:dir+'/theme-'+theme+'.png'});
        }
      }
      await click('Settings');await one('#editor [data-theme="deepsea"]').click();
      await p.locator('.lesson-tabs button').filter({hasText:'Worksheet'}).click();
      const paper=one('.student-paper:visible').first();
      await p.waitForFunction(()=>Array.from(document.querySelectorAll('.student-paper')).some(paper=>
        paper.getClientRects().length && /deepsea-band\.jpg/.test(getComputedStyle(paper).backgroundImage)));
      await click('Save');await saved();
      await p.locator('.lesson-tabs button').filter({hasText:'Worksheet'}).click();
      await paper.scrollIntoViewIfNeeded();
      await p.screenshot({path:dir+'/theme-worksheet.png'});
      await p.reload();
      assert.equal(await one('#editor').getAttribute('data-resource-design'),'deepsea');
      const stored=JSON.parse(sql('SELECT content FROM resources WHERE id=1'));
      assert.equal(stored.theme,'deepsea');assert.equal(stored.font,'rounded');
      for(const format of ['html','docx','pptx','pdf']){
        const r=await p.request.get('/export/1?format='+format+'&appendix=1');
        assert.equal(r.status(),200);
        const buffer=await r.body(),path=dir+'/theme-deepsea.'+format;
        writeFileSync(path,buffer);
        if(format==='html')assert.match(buffer.toString(),/data:image\/jpeg;base64,/);
        if(format==='pdf')assert.equal(buffer.subarray(0,5).toString(),'%PDF-');
        if(['docx','pptx'].includes(format)){
          execFileSync('unzip',['-t',path]);
          const entries=execFileSync('unzip',['-Z1',path],{encoding:'utf8'});
          assert.match(entries,format==='docx'?/word\/media\/theme-band.jpg/:/ppt\/media\/theme-dark.jpg/);
          const xml=execFileSync('unzip',['-p',path,'*.xml'],{encoding:'utf8',maxBuffer:8000000});
          assert.match(xml,/Trebuchet MS/);
        }
      }
      assert.deepEqual(errors,[]);
      console.log('PASS 20 theme previews, actual slide styles, editable paper, persistence and four exports');
      return;
    }
    async function quizChecks(page) {
      const kinds=['sort','label','poll','choice','multi','tf','blank','match','image_match','order','short'];
      await page.goto('/');
      await page.fill('#topic','Water cycle');
      if(await page.locator('#plan-settings').isVisible())await page.click('#plan-settings');
      await page.selectOption('[name=subject]',{label:'Science'});
      await page.selectOption('[name=grade]',{label:'Grade 2'});
      await page.locator('[name=type][value=quiz]').check({force:true});
      await page.click('#create-next');
      await page.locator('[name=quiz_types\\[\\]][value=short]').check();
      await page.click('#create-next');
      const before=requests.length;
      await page.click('#create-generate');
      await page.waitForURL('**/edit/*');
      const id=Number(page.url().split('/').at(-1));
      const data=JSON.parse(sql('SELECT content FROM resources WHERE id='+id));
      assert.equal(data.quiz.questions.length,10);
      assert.ok(data.quiz.questions.some(q=>q.kind==='blank'));
      assert.ok(data.quiz.questions.some(q=>q.kind==='short'));
      assert.equal(requests.length-before,1,'valid quiz must make just one provider call');
      assert.equal(sql('SELECT output_tokens FROM generations WHERE resource_id='+id),'121');
      assert.equal(await page.locator('#quiz-0').count(),1);
      const payload={action:'create',type:'quiz',topic:'Water cycle',subject:'Science',grade:'Grade 3',
        language:'en',question_count:11,quiz_types:kinds};
      const result=(await api(payload,true,page)).at(-1);
      assert.ok(result.id,JSON.stringify(result));
      const answers=JSON.parse(sql('SELECT content FROM resources WHERE id='+result.id)).quiz.questions;
      assert.equal(answers.length,11);assert.deepEqual(new Set(answers.map(x=>x.kind)),new Set(kinds));
      assert.equal(answers.find(q=>q.kind==='choice').choices.length,4);
      mode='quiz-invalid';
      const failed=(await api(payload,true,page)).at(-1);
      assert.equal(failed.error,'format');
      assert.equal(sql("SELECT CONCAT(status,':',input_tokens,':',output_tokens,':',COALESCE(resource_id,'none')) FROM generations ORDER BY id DESC LIMIT 1"),'failed:146:242:none');
      mode='ok';
      assert.equal(sql("SELECT COUNT(*) FROM generations WHERE action_name='create_quiz' AND status='failed' AND resource_id IS NULL"),'1');
      console.log('PASS quiz wizard, 11 kinds, grade counts, single successful call and failed usage accounting');
    }
    if(process.env.QUIZ_ONLY){await quizChecks(p);assert.deepEqual(errors,[]);return;}
    if(process.env.STUDIO_ONLY){
      const data=JSON.stringify(example).replaceAll("'","''");
      const brief=JSON.stringify({type:'lesson',topic:'Water',grade:'Grade 2',subject:'Science',language:'en',source:'',objective:''});
      sql("INSERT INTO resources(user_id,title,brief,content) VALUES(1,'Water','"+brief+"','"+data+"')");
      const visitor=await browser.newPage({baseURL});
      await visitor.goto('/register');await visitor.fill('input[type=email]','other@chalkraft.test');
      await visitor.fill('input[type=password]','ChalkraftLocal2026!');
      await visitor.press('input[type=password]','Enter');await visitor.waitForURL('**/');
      await require('./workspaces.cjs')({p,visitor,sql,dir,baseURL,errors});
      assert.deepEqual(errors,[]);return;
    }
    await p.fill('#topic','Water cycle');
    if(await p.locator('#plan-settings').isVisible())await p.click('#plan-settings');
    await p.selectOption('[name=subject]',{label:'Science'});
    await p.selectOption('[name=grade]',{label:'Grade 2'});
    await p.setViewportSize({width:390,height:844});
    await p.click('#type-switch');
    await p.click('.type.series');
    assert.equal(await one('#type-switch').getAttribute('aria-expanded'),'false');
    assert.match(await one('#type-switch').innerText(),/Lesson series/);
    assert.equal(await one('#topic').inputValue(),'Water cycle');
    await p.setViewportSize({width:1400,height:920});
    assert.equal(await one('[name=slide_count]').inputValue(),'3');
    await one('[name=type][value=lesson]').check({force:true});
    assert.equal(await one('[name=slide_count]').inputValue(),'10');
    await p.fill('[name=slide_count]','5');
    await p.click('#create-next');
    assert.ok(await one('#create-refine-title:focus').count());
    await p.selectOption('[name=framework]','5e');
    await p.click('#draft-outline');
    await p.waitForFunction(()=>document.querySelector('[name=outline]').value.includes('Observe'));
    await p.click('#create-next');
    assert.ok(await one('[data-create-stage="3"] h2:focus').count());
    await p.click('#create-back');
    assert.match(await one('[name=key_terms]').inputValue(),/vapor/);
    await p.click('#create-next');
    const events=[];
    await p.route('**/api',async route=>{
      const response=await route.fetch();
      events.push(...(await response.text()).trim().split('\n').map(line=>JSON.parse(line).event));
      await route.fulfill({response});
    },{times:1});
    await p.click('#create-generate');
    await p.waitForURL('**/edit/1');
    assert.ok(['writing','retrying','checking','saving','result'].every(name=>events.includes(name)),events.join(','));
    assert.equal(events.filter(e=>e==='slide').length,5);
    assert.ok(events.lastIndexOf('slide')<events.lastIndexOf('checking'));
    assert.ok(requests[1].messages[0].content.includes('Engage'));
    assert.ok(requests[1].messages[1].content.includes('Observe a puddle'));
    assert.equal(sql("SELECT SUM(output_tokens) FROM generations WHERE status='done'"),'363');
    await p.waitForURL('**/edit/1');
    console.log('PASS creation, outline, back, SSE retry, usage and NDJSON');
    assert.equal(await one('.slide-strip button').count(),5);
    const stale=await p.context().newPage();
    await stale.goto(baseURL+'/edit/1');
    await p.click('.item:not(.work-away) .slide-copy li:first-child');
    const active='.slides-group .item:not(.work-away) ';
    const block=one(active+'.block-row textarea').first();
    await block.fill('Rainwater returns to the ocean.');
    await click('Undo');assert.ok(!(await block.inputValue()).startsWith('Rainwater'));
    await click('Redo');assert.match(await block.inputValue(),/Rainwater/);
    await one(active+'[aria-label="Duplicate block"]').first().click();
    await one(active+'[aria-label="Move block down"]').nth(1).click();
    await one(active+'[aria-label="Remove block"]').nth(2).click();
    await saved();
    assert.match(sql('SELECT content FROM resources WHERE id=1'),/Rainwater returns/);
    await p.screenshot({path:dir+'/editing.png'});
    await one('.slide-strip button').first().dragTo(one('.slide-strip button').nth(1));
    assert.match(await wiki(),/Puddle/);
    assert.match(await one('.slide-strip button').nth(1).innerText(),/Puddle/);
    await click('Duplicate');assert.equal(await one('.slide-strip button').count(),6);
    await click('Undo');assert.equal(await one('.slide-strip button').count(),5);
    await click('Save');await saved();
    await p.reload();assert.match(await one('.slide-strip button').nth(1).innerText(),/Puddle/);
    await one('.slide-strip button').first().press('ArrowRight');assert.match(await wiki(),/Puddle/);
    await click('Present');await p.keyboard.press('ArrowRight');await p.keyboard.press('Escape');
    await stale.locator('.slide-strip button').first().click();
    await stale.locator('.edit-slide:visible').click();
    await stale.locator('.block-row textarea:visible').first().fill('Stale text');
    await stale.waitForFunction(()=>document.querySelector('.toolbar [role=status]').textContent.includes('another tab'),null,{timeout:5000});
    assert.doesNotMatch(sql('SELECT content FROM resources WHERE id=1'),/Stale text/);
    await stale.close();
    console.log('PASS content editing, undo/redo, drag, keyboard, save/reload, presenter and stale version');
    await p.locator('.lesson-tabs button').filter({hasText:'Worksheet'}).click();
    await p.locator('#worksheet-0 details > summary').click();
    if(!await one('#worksheet-0 textarea').first().isVisible())await p.locator('#worksheet-0 details > summary').click();
    await one('#worksheet-0 button').filter({hasText:'Section before'}).click();
    await p.getByLabel('Section heading').fill('Field notes');
    await p.getByLabel('Reading or directions').fill('Read the rain gauge before answering.');
    await click('Save');await saved();
    assert.match(sql('SELECT content FROM resources WHERE id=1'),/rain gauge/);
    await p.locator('.lesson-tabs button').filter({hasText:'Quiz'}).click();
    await one('#quiz-0 textarea').first().fill('Which observation shows runoff?');
    await saved();
    assert.match(sql('SELECT content FROM resources WHERE id=1'),/observation shows runoff/);
    console.log('PASS worksheet sections and quiz autosave');
    await click('Settings');
    await one('#resource-title .toggle input').last().check();
    await click('Export');
    assert.equal(await p.getByLabel('Include answer keys').isChecked(),false);
    await p.getByLabel('Orientation').selectOption('landscape');
    await p.reload();await click('Export');
    assert.equal(await p.getByLabel('Orientation').inputValue(),'landscape');
    const download=p.waitForEvent('download');
    await click('Download PDF');
    const pdf=await download;
    assert.match(pdf.url(),/keys=0/);
    await pdf.saveAs(dir+'/student.pdf');
    assert.equal(readFileSync(dir+'/student.pdf').subarray(0,5).toString(),'%PDF-');
    for(const format of ['html','copy','print','docx','pptx']){
      for(const teacher of [0,1]){
        const r=await p.request.get('/export/1?format='+format+'&keys='+teacher+'&notes='+teacher+'&appendix=1');
        assert.equal(r.status(),200);
        const buffer=await r.body();
        if(['docx','pptx'].includes(format)){
          const path=dir+'/'+(teacher?'teacher':'student')+'.'+format;
          writeFileSync(path,buffer);
          execFileSync('unzip',['-t',path]);
          const xml=execFileSync('unzip',['-p',path,'*.xml'],{encoding:'utf8',maxBuffer:8000000});
          assert.equal(xml.includes('Answer key'),!!teacher);
          assert.equal(xml.includes('Speaker notes'),!!teacher);
          assert.ok(xml.includes('Rainwater returns'));
          assert.ok(xml.includes('Field notes'));
        }else{
          assert.equal(buffer.toString().includes('Answer key'),!!teacher);
          assert.equal(buffer.toString().includes('Speaker notes'),!!teacher);
        }
      }
    }
    console.log('PASS page setup, student PDF, Word, PowerPoint, HTML, copy and print');
    await p.goto('/teach?resource=1');
    assert.equal(await one('#live').getAttribute('data-teacher'),'1');
    await p.goto('/teach');
    assert.equal(await one('#teacher-nav [aria-current]').innerText(),'Live classes');
    await p.getByRole('link',{name:'Choose a resource'}).click();
    await p.waitForURL('**/library');
    await p.setViewportSize({width:390,height:844});
    await p.click('.nav-toggle');
    assert.ok(await one('#teacher-nav').isVisible());
    await p.keyboard.press('Escape');
    assert.ok(await one('.nav-toggle').evaluate(b=>b===document.activeElement&&b.ariaExpanded==='false'));
    await p.click('.library-menu summary');
    await p.keyboard.press('Escape');
    assert.equal(await one('.library-menu[open]').count(),0);
    assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
    await p.setViewportSize({width:1400,height:920});
    console.log('PASS live reports, workspace navigation, mobile library and keyboard dismissal');
    await p.goto('/library');
    p.once('dialog',d=>d.accept('Science'));
    await Promise.all([p.waitForNavigation(),p.click('#new-folder')]);
    await p.click('.library-menu summary');
    await click('Move');
    await p.selectOption('#filing select','1');
    await Promise.all([p.waitForNavigation(),p.click('#filing [value=move]')]);
    await p.locator('.folder-strip a').last().click();
    assert.equal(await one('.cards article').count(),1);
    await p.click('.library-menu summary');
    p.once('dialog',d=>d.accept('Water study'));
    await Promise.all([p.waitForNavigation(),click('Rename')]);
    await p.getByRole('link',{name:'Export',exact:true}).click();
    assert.ok(await one('#export').isVisible());
    await p.setViewportSize({width:390,height:844});
    await click('Slides');await click('Edit slide');
    await p.screenshot({path:dir+'/mobile.png'});
    assert.ok(await p.evaluate(()=>document.body.scrollWidth<=innerWidth+1));
    await p.setViewportSize({width:1400,height:920});
    await click('Resource assistant');
    await one('#resource-assistant textarea').first().fill('Rewrite the title');
    await one('.assistant-source summary').click();
    await one('.assistant-source input').setInputFiles({name:'notes.txt',mimeType:'text/plain',buffer:Buffer.from('Topic notes for revision')});
    await p.waitForFunction(()=>document.querySelector('.assistant-source textarea').value.includes('Topic notes'));
    await click('Apply changes');
    await p.waitForFunction(()=>document.querySelector('.assistant-message'));
    assert.match(requests.at(-1).messages[1].content,/Topic notes for revision/);
    await click('Undo');await saved();
    assert.equal(sql('SELECT title FROM resources WHERE id=1'),'Water study');
    console.log('PASS library, folder, rename, direct export, mobile, AI revision and undo');
    mode='cut';
    const input={action:'create',type:'lesson',topic:'Water',grade:'Grade 2',subject:'Science',language:'en',slide_count:5};
    const cut=await api(input);
    assert.equal(cut.at(-1).error,'provider');
    assert.equal(sql("SELECT COUNT(*) FROM generations WHERE status='failed'"),'1');
    assert.equal(sql('SELECT COUNT(*) FROM resources'),'1');
    mode='ok';
    assert.equal((await api({...input,activity_slides:'yes'},false))[0].id,2);
    assert.equal(sql("SELECT JSON_LENGTH(content,'$.lessons[0].slides') FROM resources WHERE id=2"),'7');
    assert.equal(sql("SELECT JSON_UNQUOTE(JSON_EXTRACT(content,'$.lessons[0].slides[6].activity_type')) FROM resources WHERE id=2"),'choice');
    assert.equal((await api({...input,activity_slides:'maybe'})).at(-1).error,'invalid');
    assert.equal((await api({...input,framework:'unknown'})).at(-1).error,'invalid');
    console.log('PASS interrupted stream rolls back, JSON fallback and invalid brief');
    await p.goto('/edit/1');
    await p.click('.item:not(.work-away) .slide-copy li:first-child');
    await block.fill('');
    await p.reload();
    await click('Restore');
    await one('.slide-strip button').first().click();
    if(!(await block.isVisible()))await click('Edit slide');
    assert.equal(await block.inputValue(),'');
    await click('Undo');
    assert.ok((await block.inputValue()).length);
    assert.equal(await status(),'Saved');
    console.log('PASS reload recovery of unfinished edit');
    const baseline=sql('SELECT version FROM resources WHERE id=1');
    if(!(await block.isVisible()))await click('Edit slide');
    const original=await block.inputValue();
    let release,started;
    const arriving=new Promise(done=>started=done);
    const gate=new Promise(done=>release=done);
    await p.route('**/api',async route=>{
      const response=await route.fetch();
      started();
      await gate;
      await route.fulfill({response});
    },{times:1});
    await block.fill('In flight');
    await Promise.race([arriving,new Promise((_,reject)=>setTimeout(()=>reject(Error('no autosave')),4500))]);
    await click('Undo');
    release();
    await p.waitForFunction(()=>document.querySelector('.toolbar [role=status]').textContent==='Saved');
    assert.equal(Number(sql('SELECT version FROM resources WHERE id=1')),Number(baseline)+2);
    assert.equal(await block.inputValue(),original);
    assert.doesNotMatch(sql('SELECT content FROM resources WHERE id=1'),/In flight/);
    console.log('PASS undo during delayed save');
    await p.goto('/edit/1');
    await click('+ Add slide');
    await one('.studio-dialog textarea').fill('Winter and snow');
    await one('.studio-dialog select').last().selectOption('steps');
    await click('Create with AI · 1 generation');
    await p.waitForFunction(()=>document.querySelectorAll('.slide-strip button').length===6);
    assert.match(await wiki(),/snowflake/);
    assert.match(requests.at(-1).messages[1].content,/Winter and snow/);
    assert.equal(await one(active+'.slide-frame .slide-face').getAttribute('data-format'),'steps');
    await click('Edit slide');
    await one(active+'.slide-frame li').first().click();
    await one(active+'.inline-slide-text').fill('Snow covers the high peaks.');
    await p.keyboard.press('Enter');
    assert.equal(await block.inputValue(),'Snow covers the high peaks.');
    await click('Images');
    await one('.saved-art-controls input').fill('book');
    await one('.art-grid button:has(img[src$="/book.jpg"])').click();
    await click('Teacher notes');
    await one('.studio-dialog textarea').fill('Facilitator sentinel');
    const downloadNotes=p.waitForEvent('download');
    await click('Download notes PDF');await (await downloadNotes).saveAs(dir+'/notes.pdf');
    await one(active+'.studio-more summary').click();await click('Copy slide');
    await one(active+'.studio-more summary').click();await click('Paste slide');
    assert.equal(await one('.slide-strip button').count(),7);
    await one(active+'.studio-more summary').click();await click('Skip slide');
    assert.equal(await one('.slide-strip .is-skipped').count(),1);
    await click('+ Add activity');await click('Quick question');
    await click('Images');
    await one('.studio-dialog input[type=file]').setInputFiles('assets/lesson-art/globe.jpg');
    await one(active+'.slide-frame img[src^="data:image/jpeg"]').waitFor();
    await click('Shape');await click('Star');
    await one(active+'.slide-frame [data-shape=star]').waitFor();
    await click('Undo');
    await one(active+'.slide-frame img[src^="data:image/jpeg"]').waitFor();
    if(!await one(active+'.slide-options textarea').isVisible())await click('Edit slide');
    await one(active+'.slide-options textarea').fill('Solution sentinel');
    await one(active+'.slide-options select').last().selectOption('fade');
    await click('Save');await saved();
    await click('Answer');
    assert.equal(await one(active+'.solution').innerText(),'Solution sentinel');
    await click('Question');
    await click('Start here');
    assert.equal(await one('.presenter .solution').count(),0);
    const popup=p.waitForEvent('popup');
    await click('Presenter view');
    const presenter=await popup;
    assert.match(await presenter.locator('main').innerText(),/Solution sentinel/);
    await presenter.getByRole('button',{name:'Reveal answer'}).click();
    assert.equal(await one('.presenter .solution').innerText(),'Solution sentinel');
    await p.keyboard.press('ArrowLeft');
    assert.equal(await one('.presenter .solution').count(),0);
    assert.match(await one('.presenter .slide-heading').innerText(),/snowflake/);
    assert.equal(await one('.presenter select option').filter({hasText:'Tracking a snowflake'}).count(),1);
    await p.keyboard.press('ArrowRight');
    assert.equal(await one('.presenter .solution').count(),0);
    await p.keyboard.press('Escape');
    await p.reload();
    assert.equal(await one('.slide-strip button').count(),8);
    assert.equal(await one('.slide-strip .is-skipped').count(),1);
    await one('.slide-strip button').nth(3).click();
    await p.screenshot({path:dir+'/activity.png'});
    for(const keys of [0,1]){
      for(const format of ['html','pptx','docx','pdf']){
        const r=await p.request.get('/export/1?scope=slides&format='+format+'&keys='+keys);
        assert.equal(r.status(),200);
        const path=dir+'/slides-'+keys+'.'+format;
        writeFileSync(path,await r.body());
        if(format==='pdf')continue;
        const xml=format==='html'?readFileSync(path,'utf8'):execFileSync('unzip',['-p',path,'*.xml'],{encoding:'utf8',maxBuffer:8000000});
        if(format==='html')assert.match(xml,/data:image\/jpeg;base64,/);
        else assert.match(execFileSync('unzip',['-Z1',path],{encoding:'utf8'}),/media\/photo-\d+.jpg/);
        assert.equal(xml.includes('Solution sentinel'),!!keys);
        assert.ok(!xml.includes('Facilitator sentinel'));
        assert.equal(xml.split('>Tracking a snowflake<').length,2);
        if(format==='pptx'){assert.match(xml,/p:fade/);assert.match(execFileSync('unzip',['-Z1',path],{encoding:'utf8'}),/lesson-book.jpg/);}
      }
    }
    await click('+ Add activity');await click('Put in order');
    await click('Start here');
    const opt=one('.presenter li[role=button]');
    await opt.nth(1).click();await opt.first().click();
    assert.equal(await opt.first().getAttribute('data-rank'),'2');
    await p.keyboard.press('Escape');
    await click('Undo');await saved();
    console.log('PASS AI insertion, art, private notes, copy/paste, skip, presenter window, answer reset, ordered responses and exports');
    const visitor=await browser.newPage({baseURL});
    await visitor.goto('/');
    const beforeGuest=requests.length;
    const csrf=await visitor.locator('meta[name=csrf]').getAttribute('content');
    for(const action of ['plan-start','outline','create','replace','revise','add_song']){
      for(const accept of ['application/json','application/x-ndjson']){
        const response=await visitor.request.post('/api',{
          headers:{'X-CSRF-Token':csrf,Accept:accept},data:{...input,action}
        });
        assert.equal(response.status(),401);
        assert.deepEqual(await response.json(),{error:'auth_required'});
      }
    }
    assert.equal(requests.length,beforeGuest);
    await visitor.goto('/register');
    await visitor.fill('input[type=email]','other@chalkraft.test');
    await visitor.fill('input[type=password]','ChalkraftLocal2026!');
    await visitor.press('input[type=password]','Enter');await visitor.waitForURL(baseURL+'/');
    for(const payload of [{action:'move',id:3,folder:1},{action:'move',id:1,folder:0},{action:'rename',id:1,name:'Other',version:1}]){
      assert.equal((await api(payload,false,visitor))[0].error,'missing');
    }
    assert.equal((await visitor.request.get('/export/1?format=pdf')).status(),404);
    await require('./workspaces.cjs')({p,visitor,sql,dir,baseURL,errors});
    await visitor.close();
    console.log('PASS anonymous generation blocked, cross-account isolation');
    const quizTeacher=await browser.newPage({baseURL});
    quizTeacher.on('pageerror',e=>errors.push(e.stack));
    await quizTeacher.goto('/register');
    await quizTeacher.fill('input[type=email]','quiz@chalkraft.test');
    await quizTeacher.fill('input[type=password]','ChalkraftLocal2026!');
    await quizTeacher.press('input[type=password]','Enter');await quizTeacher.waitForURL('**/');
    await quizChecks(quizTeacher);
    await quizTeacher.close();
    assert.deepEqual(errors,[]);
  } catch(e) {
    console.error(errors.slice(-8));
    if(p&&!p.isClosed()){
      console.error(p.url(),await p.locator('#toast').textContent({timeout:800}).catch(()=>''),await p.locator('.toolbar [role=status]').textContent({timeout:800}).catch(()=>''));
      await p.screenshot({path:dir+'/failure.png'}).catch(()=>{});
    }
    throw e;
  } finally {
    await browser?.close();php?.kill();provider.close();
    // This unique database was created above specifically for this test run.
    sql('DROP DATABASE '+db,true);
  }
}
main().catch(e=>{console.error(e);process.exitCode=1;});
