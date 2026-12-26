import assert from 'node:assert/strict';
const base = 'http://127.0.0.1:8787/';
async function get(url, status=200) {
  const response = await fetch(url, {redirect:'manual'});
  assert.equal(response.status, status, url);
  return response.text();
}
assert.ok((await get(base+'robots.txt')).includes('Sitemap: '+base+'sitemap.xml'));
const sitemap = await get(base+'sitemap.xml');
const urls = [...sitemap.matchAll(/<loc>([^<]+)<\/loc>/g)].map(m=>m[1]);
assert.ok(urls.includes(base) && urls.includes(base+'es') && urls.includes(base+'gallery/es'));
assert.equal(new Set(urls).size,urls.length);
const titles = new Set();
for (const url of urls) {
  assert.ok(url.startsWith(base) && /^(|en|es|generador-de-planeaciones-con-ia|ai-lesson-plan-generator|gallery\/(en|es)|tools|upgrade|example\/(en|es)\/[a-z-]+)$/.test(url.slice(base.length)),url);
  const html=await get(url);
  assert.ok(html.includes('<link rel="canonical" href="'+url+'">'),url);
  assert.ok(html.includes('name="description"') && !html.includes('noindex'),url);
  assert.equal(html.match(/<h1[ >]/g)?.length,1,url);
  const title=html.match(/<title>(.*?)<\/title>/)?.[1];
  assert.ok(title && !titles.has(title),url);
  titles.add(title);
  for(const match of html.matchAll(/hreflang="[^"]+" href="([^"]+)"/g)) assert.ok(urls.includes(match[1]),match[1]);
  if(url===base || url===base+'es' || url.includes('/example/')) {
    const schema=JSON.parse(html.match(/application\/ld\+json">(.+?)<\/script>/)[1]);
    assert.ok(['WebSite','LearningResource'].includes(schema['@type']));
  }
}
for(const path of ['signin','register','gallery/es?q=agua']) assert.match(await get(base+path),/noindex/);
await get(base+'nonexistent-page',404);
console.log('Verified '+urls.length+' sitemap entries, exclusions and 404 response.');
