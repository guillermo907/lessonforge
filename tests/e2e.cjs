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
  if(request.response_format.json_schema.name==='typed_quiz'){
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
    await p.goto('/register');
    await p.fill('input[type=email]','teacher@chalkraft.test');
    await p.fill('input[type=password]','ChalkraftLocal2026!');
    await p.press('input[type=password]','Enter');await p.waitForURL('**/');
    async function quizChecks(page) {
      const kinds=['sort','label','poll','choice','multi','tf','blank','match','image_match','order','short'];
      await page.goto('/');
      await page.fill('#topic','Water cycle');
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
    await p.selectOption('[name=subject]',{label:'Science'});
    await p.selectOption('[name=grade]',{label:'Grade 2'});
    await one('[name=type][value=series]').check({force:true});
    assert.equal(await one('[name=slide_count]').inputValue(),'3');
    await one('[name=type][value=lesson]').check({force:true});
    assert.equal(await one('[name=slide_count]').inputValue(),'10');
    await p.fill('[name=slide_count]','5');
    await p.click('#create-next');
    await p.selectOption('[name=framework]','5e');
    await p.click('#draft-outline');
    await p.waitForFunction(()=>document.querySelector('[name=outline]').value.includes('Observe'));
    await p.click('#create-next');await p.click('#create-back');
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
    await p.goto('/library');
    p.once('dialog',d=>d.accept('Science'));
    await Promise.all([p.waitForNavigation(),p.click('#new-folder')]);
    await click('Move');
    await p.selectOption('#filing select','1');
    await Promise.all([p.waitForNavigation(),p.click('#filing [value=move]')]);
    await p.locator('.folder-strip a').last().click();
    assert.equal(await one('.cards article').count(),1);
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
    await click('Images');await one('.art-grid button').filter({hasText:/^book$/}).click();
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
    const guest=(await api(input,true,visitor)).at(-1);
    assert.equal(guest.guest,true,JSON.stringify(guest));
    await visitor.goto('/guest/'+guest.id);
    assert.ok(await visitor.locator('.public-resource').isVisible());
    await visitor.goto('/register');
    await visitor.fill('input[type=email]','other@chalkraft.test');
    await visitor.fill('input[type=password]','ChalkraftLocal2026!');
    await visitor.press('input[type=password]','Enter');await visitor.waitForURL('**/edit/3');
    for(const payload of [{action:'move',id:3,folder:1},{action:'move',id:1,folder:0},{action:'rename',id:1,name:'Other',version:1}]){
      assert.equal((await api(payload,false,visitor))[0].error,'missing');
    }
    assert.equal((await visitor.request.get('/export/1?format=pdf')).status(),404);
    await require('./workspaces.cjs')({p,visitor,sql,dir,baseURL,errors});
    await visitor.close();
    console.log('PASS guest creation and claim, cross-account isolation');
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
