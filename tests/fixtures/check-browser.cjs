'use strict';
const assert=require('node:assert/strict');
const {chromium}=require('playwright');
const progress=require('../../public/assets/js/lab-progress.js');

if(process.env.M17_CI_FIXTURE!=='1'||process.argv.length!==2||!process.env.CHROME_BIN)throw new Error('Disposable local CI browser only.');
const origin='http://127.0.0.1:8080';
async function main(){
 const browser=await chromium.launch({executablePath:process.env.CHROME_BIN,headless:true,args:['--disable-background-networking','--disable-sync']});
 try{
  const context=await browser.newContext({viewport:{width:1440,height:900},serviceWorkers:'block'});
  await context.route('**/*',route=>new URL(route.request().url()).origin===origin?route.continue():route.abort());
  const page=await context.newPage(),errors=[];
  page.on('pageerror',error=>errors.push(error.message));
  await page.goto(origin+'/');await page.getByRole('heading',{name:/Commerce.*Security.*One platform/s}).waitFor();
  await page.getByRole('link',{name:'Training dashboard',exact:true}).click();
  await page.waitForURL(origin+'/lab.html');
  await page.waitForFunction(()=>document.getElementById('live-status').textContent==='Alive'&&document.getElementById('ready-status').textContent==='Ready');
  assert.equal(await page.locator('#progress-count').textContent(),'0 / 8');
  await page.locator('[data-objective="identity"] input').check();
  await page.locator('[data-objective="commerce"] input').check();
  assert.equal(await page.locator('#progress-count').textContent(),'2 / 8');
  assert.deepEqual(await page.evaluate(key=>JSON.parse(localStorage.getItem(key)),progress.KEY),['identity','commerce']);
  await page.reload();await page.locator('[data-objective="identity"] input').waitFor();
  await page.waitForFunction(()=>document.getElementById('progress-count').textContent==='2 / 8');
  assert.equal(await page.locator('[data-objective="commerce"] input').isChecked(),true);
  page.once('dialog',dialog=>dialog.dismiss());await page.locator('#reset-progress').click();
  assert.equal(await page.locator('#progress-count').textContent(),'2 / 8');
  page.once('dialog',dialog=>dialog.accept());await page.locator('#reset-progress').click();
  assert.equal(await page.locator('#progress-count').textContent(),'0 / 8');
  assert.equal(await page.evaluate(key=>localStorage.getItem(key),progress.KEY),null);
  await page.setViewportSize({width:390,height:844});
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
  await page.locator('[data-objective="catalogue"] a').click();await page.waitForURL(origin+'/catalogue.html');
  await page.locator('#products .product').first().waitFor();
  assert.equal(await page.locator('#products .product').count(),3);
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
  await page.locator('#products .product').first().click();await page.waitForURL(/\/product\.html\?id=/);
  await page.locator('#detail').waitFor({state:'visible'});assert.ok((await page.locator('#title').textContent()).trim().length>0);
  await page.getByRole('link',{name:'Training',exact:true}).click();await page.waitForURL(origin+'/lab.html');
  await page.getByRole('link',{name:'Live verification exercises',exact:true}).click();
  await page.waitForURL(origin+'/verification.html');
  await page.locator('#run-verification').click();
  await page.waitForFunction(()=>document.getElementById('verification-status').textContent.startsWith('Finished:'));
  assert.equal(await page.locator('#verification-passed').textContent(),'6 / 6');
  assert.equal(await page.locator('#verification-failed').textContent(),'0');
  assert.equal(await page.locator('[data-result][data-state="ok"]').count(),6);
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
  console.log('Live verification exercises passed: six real local contract checks.');
  await page.getByRole('link',{name:'Training dashboard',exact:true}).click();
  await page.getByRole('link',{name:'OWASP curriculum',exact:true}).click();
  await page.waitForURL(origin+'/curriculum.html');
  assert.equal(await page.locator('[data-topic]').count(),25);
  await page.locator('#curriculum-filter').selectOption('Web');
  assert.equal(await page.locator('[data-topic] details').count(),10);
  for(const card of await page.locator('[data-topic]').all()){
   await card.locator('summary').click();
   assert.match(await card.locator('details').innerText(),/Fixture:/);
   assert.match(await card.locator('details').innerText(),/Coverage limit:/);
   assert.ok(await card.locator('details li').count());
   await card.locator('summary').click();
  }
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
  console.log('Web curriculum acceptance: ten fixture and regression evidence panels.');
  await page.locator('#curriculum-filter').selectOption('API');
  assert.equal(await page.locator('[data-topic]').count(),10);
  assert.equal(await page.locator('[data-topic] details').count(),10);
  for(const card of await page.locator('[data-topic]').all()){
   await card.locator('summary').click();
   assert.match(await card.locator('details').innerText(),/Fixture:/);
   assert.match(await card.locator('details').innerText(),/Coverage limit:/);
   assert.ok(await card.locator('details li').count());
   await card.locator('summary').click();
  }
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
  console.log('API curriculum acceptance: ten fixture and regression evidence panels.');
  await page.locator('[data-topic="A01"] input').check();
  assert.equal(await page.locator('#curriculum-count').textContent(),'1 / 25');
  await page.reload();
  await page.waitForFunction(()=>document.getElementById('curriculum-count').textContent==='1 / 25');
  assert.equal(await page.locator('[data-topic="A01"] input').isChecked(),true);
  await page.locator('#curriculum-filter').selectOption('Focus');
  assert.equal(await page.locator('[data-topic]').count(),5);
  const exercises=page.locator('[data-topic="F01"] [data-exercise]');
  assert.equal(await exercises.count(),6);
  for(const panel of await exercises.all()){
   await panel.locator('summary').click();
   assert.match(await panel.innerText(),/Fixture:/);
   assert.match(await panel.innerText(),/Expected observation:/);
   assert.match(await panel.innerText(),/Coverage limit:/);
   assert.ok(await panel.locator('li').count());
   assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
   await panel.locator('summary').click();
  }
  console.log('OIDC curriculum acceptance: six identity fixture and regression evidence panels.');
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
  page.once('dialog',dialog=>dialog.accept());await page.locator('#curriculum-reset').click();
  assert.equal(await page.locator('#curriculum-count').textContent(),'0 / 25');
  console.log('Security curriculum browser checks passed: 25 topics, filtering, persistence, reset, mobile layout.');
  assert.deepEqual(errors,[]);
  for(const path of ['/account.html','/cart.html','/checkout.html','/seller.html','/management.html','/management.html?mode=admin','/documents.html','/oidc-callback.html']){
   const response=await page.goto(origin+path);assert.equal(response.status(),200,path);
   await page.getByRole('link',{name:'Training',exact:true}).waitFor();
   assert.ok(await page.locator('h1').count(),path);
  }
  assert.deepEqual(errors,[]);
  console.log('M17 browser acceptance passed: local health, objective persistence, cancel/reset, mobile layout, real seeded catalogue/product, and module navigation.');
  await context.close();
 }finally{await browser.close();}
}
main().catch(error=>{console.error(error);process.exitCode=1;});
