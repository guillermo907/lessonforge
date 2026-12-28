// Run against the local npm run dev fixture only.
const {chromium}=require('playwright');
const assert=require('node:assert/strict');
(async()=>{
  const browser=await chromium.launch({channel:'chrome',headless:true});
  try {
    const context=await browser.newContext({baseURL:'http://127.0.0.1:8787'});
    const page=await context.newPage();
    const errors=[];
    page.on('pageerror',err=>errors.push(err.message));
    page.setDefaultTimeout(6000);
    await page.goto('/es');
    await page.locator('.site-links [href$="/recursos"]').click();
    assert.equal(await page.locator('.aula-card').count(),64);
    assert.equal(await page.locator('.aula-card img.aula-art').count(),64);
    const list=await page.locator('.aula-card').evaluateAll(cards=>cards.map(c=>[c.id,!c.querySelector('.aula-premium')]));
    await page.locator('.aula-free').click();
    assert.equal(await page.locator('.aula-card').count(),30);
    await page.fill('.aula [name=q]','MATEMATICAS fracciones');
    await page.selectOption('.aula [name=level]','2');
    await page.locator('.aula-filters button').click();
    assert.equal(await page.locator('.aula-card').count(),1);
    await page.locator('.aula-card').click();
    await page.click('.aula-actions [href="#guia"]');
    assert.equal(await page.locator('#guia[open]').count(),1);
    await page.locator('.aula > .aula-page .aula-illustration').evaluate(img=>img.decode());
    await page.click('#aula-show');
    assert.equal(await page.locator('dialog[open] .aula-page').count(),1);
    assert.doesNotMatch(await page.locator('dialog[open]').innerText(),/Evidencia esperada/);
    await page.keyboard.press('Escape');
    await page.click('.aula-back');
    assert.equal(await page.locator('.aula-card').count(),1);
    async function checkDownloads(slug,allowed) {
      for(const kind of ['alumno','guia','salida']) {
        const result=await page.request.get('/recursos/'+slug+'?pdf='+kind);
        assert.equal(result.status(),allowed?200:403);
        if (allowed) {
          assert.equal((await result.body()).subarray(0,5).toString(),'%PDF-');
          assert.match(result.headers()['cache-control'],/no-store/);
        }
      }
    }
    const snapshot=async key=>{
      if(process.env.AULA_PREVIEW) await page.locator('.aula-invite[open]').screenshot({path:'.dev/registro/'+key+'.png'});
    };
    const first='tiras-de-fracciones';
    const second='silabas';
    const guestStart=await page.context().storageState();
    const lateTab=await page.context().newPage();
    await lateTab.goto('/recursos/'+second);
    assert.equal(await lateTab.locator('#aula-join').count(),0);
    await page.request.head('/recursos/silabas?pdf=alumno');
    await checkDownloads(first,true);
    for (const [slug,free] of list) {
      if(!free) await checkDownloads(slug,false);
      else if(slug!==first) for(const kind of ['alumno','guia','salida']){
        const result=await page.request.get('/recursos/'+slug+'?pdf='+kind,{maxRedirects:0});
        assert.equal(result.status(),303);
        assert.equal(new URL(result.headers().location).pathname,'/recursos/'+slug);
        assert.equal(new URL(result.headers().location).search,'?unirse='+kind);
      }
    }
    await lateTab.click('[data-pdf=guia]');
    await lateTab.waitForSelector('#aula-join[open]');
    assert.equal(new URL(await lateTab.getAttribute('.invite-main','href')).searchParams.get('next'),'recursos/silabas?descarga=guia');
    await lateTab.close();
    await checkDownloads(first,true);
    const sample=(await page.context().cookies()).find(c=>c.name==='aula_sample');
    assert.ok(sample?.httpOnly && sample.value===first);
    const separate=await browser.newContext({baseURL:'http://127.0.0.1:8787',storageState:{...guestStart,cookies:[sample]}});
    assert.equal((await separate.request.get('/recursos/silabas?pdf=guia',{maxRedirects:0})).status(),303);
    await separate.close();
    await page.goto('/recursos');
    const premiumLink=page.locator('#decenas-sueltas');
    await premiumLink.click();
    await page.waitForSelector('#aula-paid[open]');
    assert.match(await page.innerText('#aula-paid'),/Pro.*Max/);
    await snapshot('premium');
    await page.keyboard.press('Escape');
    assert.equal(await page.evaluate(()=>document.activeElement.id),'decenas-sueltas');
    await premiumLink.click();
    await page.click('.invite-free');
    assert.ok(await page.locator('.aula-card').count()>0);
    assert.equal(await page.locator('.aula-premium').count(),0);
    assert.equal(await page.locator('.aula-card:not([data-subject=matematicas])').count(),0);
    await page.goto('/recursos/silabas');
    assert.equal(await page.locator('dialog[open]').count(),0);
    for (const width of [1440,390,320]) {
      await page.setViewportSize({width,height:780});
      await page.click('[data-pdf=guia]');
      await page.waitForSelector('#aula-join[open]');
      assert.match(await page.innerText('#aula-join'),/Sin tarjeta y sin cargos/);
      assert.ok(await page.locator('#aula-join').evaluate(el=>el.scrollWidth<=el.clientWidth+1 && el.getBoundingClientRect().width<=innerWidth));
      await snapshot('free-'+width);
      await page.click('.invite-later');
      assert.equal(await page.locator('dialog[open]').count(),0);
    }
    await page.click('[data-pdf=salida]');
    await page.click('.invite-main');
    assert.equal(new URL(page.url()).searchParams.get('next'),'recursos/silabas?descarga=salida');
    await page.click('.auth a[href*="signin"]');
    assert.equal(new URL(page.url()).searchParams.get('next'),'recursos/silabas?descarga=salida');
    await page.click('.auth a[href*="register"]');
    const email='recursos-'+Date.now()+'@chalkraft.test';
    await page.fill('.auth input[type=email]',email);
    await page.fill('.auth input[type=password]','DescargasLocal2026!');
    await page.locator('.auth form:has(input[type=email]) button').click();
    await page.waitForURL('**/recursos/silabas?descarga=salida');
    assert.equal(await page.locator('.aula-actions .primary').getAttribute('data-pdf'),'salida');
    const download=page.waitForEvent('download');
    await page.click('.aula-actions .primary');
    assert.match((await download).suggestedFilename(),/silabas-salida.pdf/);
    for (const [slug,free] of list) await checkDownloads(slug,free);
    console.log('PASS 192 guest and 192 free account checks, guest sample on 2 tabs, prompts, sign-up and download return');
    await page.goto('/recursos');
    await page.locator('#decenas-sueltas').click();
    assert.equal(await page.locator('#aula-paid[open] .invite-signin').count(),0);
    await page.keyboard.press('Escape');
    await page.context().clearCookies();
    await page.context().addCookies([sample]);
    await page.goto('/es');
    assert.equal((await page.request.get('/recursos/no-existe')).status(),404);
    assert.equal((await page.request.get('/recursos/decenas-sueltas?pdf[]=guia')).status(),404);
    await page.goto('/recursos/decenas-sueltas');
    assert.equal(await page.locator('.aula-locked').count(),1);
    assert.doesNotMatch(await page.content(),/Noa tiene 3 cajas|Abre una caja/);
    await page.goto('/recursos/silabas');
    await page.click('[data-pdf=guia]');
    await page.click('.invite-signin');
    await page.fill('.auth input[type=email]','admin@chalkraft.test');
    await page.fill('.auth input[type=password]','ChalkraftLocal2026!');
    await page.locator('.auth form:has(input[type=email]) button').click();
    await page.waitForURL('**/recursos/silabas?descarga=guia');
    await page.goto('/recursos/decenas-sueltas');
    assert.match(await page.content(),/Noa tiene 3 cajas/);
    for(const [slug,free] of list) if(!free) await checkDownloads(slug,true);
    console.log('PASS 102 Premium PDF downloads');
    await page.goto('/recursos');
    for(const width of [1440,1024,768,390,320]){
      await page.setViewportSize({width,height:900});
      assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'overflow '+width);
    }
    const links=await page.locator('.aula-card').evaluateAll(cards=>cards.map(card=>card.href));
    for (const link of links) {
      await page.goto(link);
      await page.locator('.aula > .aula-page img').evaluateAll(imgs=>Promise.all(imgs.map(img=>img.decode())));
      for(const width of [320,390,768,1440]){
        await page.setViewportSize({width,height:900});
        assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'overflow '+width+' '+link);
      }
      await page.click('#aula-show');
      assert.doesNotMatch(await page.locator('dialog[open]').innerText(),/Evidencia esperada/);
      assert.ok(await page.locator('dialog[open]').evaluate(el=>el.scrollWidth<=el.clientWidth+1),'projector overflow '+link);
      await page.keyboard.press('Escape');
    }
    assert.deepEqual(errors,[]);
    console.log('PASS public search, filtered return, projection, locked content, guest and Max PDF downloads, signed-in layout');
  } finally {await browser.close()}
})().catch(err=>{console.error(err);process.exitCode=1});
