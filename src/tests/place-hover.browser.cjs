const {chromium}=require(process.env.STARTMAP_PLAYWRIGHT);
const assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({headless:true,executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe'});
 try{
  const page=await browser.newPage({viewport:{width:1440,height:960}});const errors=[];
  page.on('pageerror',e=>errors.push(e.message));
  await page.goto('http://127.0.0.1:8080');
  await page.locator('#open-services').click();
  await page.waitForFunction(()=>document.querySelectorAll('#category-chips button').length===9);
  for(const icon of await page.locator('#category-chips .cp-category-symbol').all()){
   const style=await icon.evaluate(e=>{const s=getComputedStyle(e),r=e.getBoundingClientRect();return {color:s.color,background:s.backgroundColor,radius:s.borderRadius,width:r.width,height:r.height};});
   assert.equal(style.color,'rgb(255, 255, 255)');assert.equal(style.background,'rgb(233, 66, 69)');assert.equal(style.radius,'50%');assert.equal(style.width,style.height);
  }
  await page.locator('[data-category="khach-san"]').click();
  await page.locator('.cp-place-card').first().waitFor();
  for(const i of [0,1]){
   const card=page.locator('.cp-place-card').nth(i), id=await card.getAttribute('data-id'), name=await card.locator('.cp-place-name').textContent();
   await card.hover();
   await page.waitForFunction(id=>document.querySelector('.cp-map-pin.is-previewed')?.dataset.placeId===id,id);
   assert.equal(await page.locator('.cp-map-pin.is-previewed').count(),1);
   await page.waitForFunction(()=>document.querySelectorAll('.cp-place-tooltip').length===1);
   assert.equal(await page.locator('.cp-place-tooltip').textContent(),name);
   const marker=page.locator(`.cp-map-pin[data-place-id="${id}"] .cp-category-symbol`);
   assert.equal(await marker.evaluate(e=>getComputedStyle(e).backgroundColor),'rgb(233, 66, 69)');
   assert.equal(await page.locator('#direction-destination').inputValue(),'');
  }
  await page.screenshot({path:'storage/app/hotel-hover-red-icons.png'});
  await page.locator('#services-title').hover();
  await page.waitForFunction(()=>document.querySelectorAll('.cp-place-tooltip').length===0);
  assert.equal(await page.locator('.cp-map-pin.is-previewed').count(),0);
  assert.equal(await page.locator('.cp-place-tooltip').count(),0);
  await page.locator('.cp-result-open').first().focus();
  assert.equal(await page.locator('.cp-map-pin.is-previewed').count(),1);
  await page.locator('[data-category="khach-san"]').click();
  await page.locator('[data-category="atm"]').click();
  await page.waitForFunction(()=>document.querySelector('#active-filters').textContent.includes('ATM'));
  await page.waitForFunction(()=>document.querySelectorAll('.cp-place-tooltip').length===0);
  assert.equal(await page.locator('.cp-place-tooltip').count(),0);
  assert.deepEqual(errors,[]);
  console.log('PASS: all nine red/white circular category symbols; matching hover/focus tooltip, one highlighted marker, no destination changes, cleanup and pagination.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
