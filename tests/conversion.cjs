// Run only against the isolated, local fixture from scripts/dev.mjs.
const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const baseURL='http://127.0.0.1:'+(Number(process.env.PLANEA_FIXTURE_PORT)||8787);
(async()=>{
  const browser=await chromium.launch({channel:'chrome',headless:true});
  try {
    const flow=async()=>{
      const context=await browser.newContext({baseURL,viewport:{width:390,height:844}});
      await context.route('**/*',route=>new URL(route.request().url()).origin===baseURL?route.continue():route.abort());
      const page=await context.newPage();
      page.setDefaultTimeout(5000);
      await page.goto('/es');
      assert.match(await page.locator('main').innerText(),/Pruebas locales/);
      return page;
    };
    async function signup(page){
      const auth=page.locator('.auth');
      await auth.locator('input[type=email]').fill('alta-'+Date.now()+'@chalkraft.test');
      await auth.locator('input[type=password]').fill('PlanLocal2026!');
      await auth.locator('form:has(input[type=email]) button').click();
      await page.locator('.profile').waitFor();
    }
    const page=await flow();
    const slug='recursos/tiras-de-fracciones';
    await page.goto('/'+slug);
    assert.match(await page.innerText('.aula-unlock'),/29 actividades/);
    for(const width of [320,390,1440]){
      await page.setViewportSize({width,height:844});
      assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'overflow '+width);
      if(process.env.PLANEA_PREVIEW)await page.screenshot({path:'.dev/preview-'+width+'.png'});
    }
    await page.setViewportSize({width:390,height:844});
    const pdf=page.waitForEvent('download');
    await page.click('[data-pdf=guia]');
    assert.match((await pdf).suggestedFilename(),/guia.pdf/);
    await page.click('.aula-unlock a');
    assert.equal(new URL(page.url()).searchParams.get('next'),slug);
    assert.match(await page.innerText('.auth'),/Quién comió más chocolate/);
    const google=page.locator('.auth form[action*="auth/google"]');
    if(await google.count())assert.equal(new URL(await google.getAttribute('action')).searchParams.get('next'),slug);
    if(process.env.PLANEA_PREVIEW)await page.screenshot({path:'.dev/preview-auth.png'});
    await signup(page);
    await page.waitForURL('**/'+slug);
    await page.click('.aula-join-link');
    await page.waitForURL('**/recursos?access=free');
    await page.waitForSelector('.aula-card');
    assert.equal(await page.locator('.aula-card').count(),30);
    console.log('PASS sample, 29-activity offer, sign-up, selected activity return and free catalog');
    const planner=await flow();
    await planner.fill('#topic','Prueba de fracciones');
    await planner.click('[data-keep-draft]');
    await signup(planner);
    assert.equal(await planner.inputValue('#topic'),'Prueba de fracciones');
    const phrase=await flow();
    await phrase.goto('/generador-de-planeaciones-con-ia');
    const sentence='Fracciones para cuarto grado de primaria, 25 minutos';
    await phrase.fill('#phrase',sentence);
    await phrase.click('[data-keep-draft]');
    await signup(phrase);
    assert.equal(await phrase.inputValue('#topic'),sentence);
    assert.equal(await phrase.inputValue('[name=duration]'),'25');
    assert.equal(await phrase.innerText('[name=subject] option:checked'),'Matemáticas');
    assert.match(await phrase.inputValue('[name=gradeText]'),/4.º de Primaria/);
    console.log('PASS both planner links preserve draft, grade, duration and subject');
  } finally {await browser.close()}
})().catch(error=>{console.error(error);process.exitCode=1});
