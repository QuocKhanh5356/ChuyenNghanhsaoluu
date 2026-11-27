const {chromium} = require(process.env.STARTMAP_PLAYWRIGHT);
const assert = require('node:assert/strict');
(async () => {
 const browser = await chromium.launch({headless:true, executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe'});
 try {
  const context=await browser.newContext();
  const page=await context.newPage(); const errors=[];
  page.on('pageerror', e=>errors.push(e.message));
  await page.goto('http://127.0.0.1:8080/login');
  await page.locator('#email').fill(process.env.STARTMAP_REPORT_EMAIL);
  await page.locator('#password').fill(process.env.STARTMAP_REPORT_PASSWORD);
  await Promise.all([page.waitForURL(u=>u.pathname!='/login'),page.locator('form[data-auth-form] button[type=submit]').click()]);
  for(const width of [1440,390]) {
   await page.setViewportSize({width,height:960});
   await page.goto('http://127.0.0.1:8080');
   await page.evaluate(()=>{window.mapPersistenceCheck=Date.now();});
   const marker=await page.evaluate(()=>window.mapPersistenceCheck);
   let documents=0;
   const count=request=>{if(request.isNavigationRequest()&&request.frame()===page.mainFrame()) documents++;};
   page.on('request',count);
   for(const [kind,title] of [['saved','Đã lưu'],['contributions','Đóng góp']]) {
    await page.locator(`[data-map-nav="${kind}"]`).click();
    await page.waitForFunction(()=>!document.querySelector('#community-content').hasAttribute('aria-busy'));
    assert.equal(await page.locator('#community-title').textContent(),title);
    assert(await page.locator('#community-panel').isVisible());
    assert.equal(await page.locator('#community-content .cp-saved-heading,#community-content .cp-saved-toolbar,#contribution-sort,#contribution-query,.cp-contrib-list-heading').count(),0);
    assert.equal(await page.locator('#place-search-form').isVisible(),false);
    const box=await page.locator('#community-panel').boundingBox();
    assert.equal(box.y,0);
    assert.equal(await page.locator('#community-panel').evaluate(e=>e.scrollWidth>e.clientWidth),false);
    const text=await page.locator('#community-content').textContent();
    await page.locator('#toggle-directions-panel').click();
    assert.equal(await page.locator('#community-panel').isVisible(),false);
    assert(await page.locator('#toggle-directions-panel').isVisible());
    await page.locator('#toggle-directions-panel').click();
    assert(await page.locator('#community-panel').isVisible());
    assert.equal(await page.locator('#community-content').textContent(),text);
    if(kind==='contributions') {
     await page.locator('.cp-contrib-tabs a').nth(1).click();
     await page.waitForFunction(()=>!document.querySelector('#community-content').hasAttribute('aria-busy'));
     assert((await page.locator('.cp-contrib-tabs .is-active').textContent()).includes('Chờ duyệt'));
    }
    await page.screenshot({path:`storage/app/${kind}-inline-${width}.png`});
   }
   await page.locator('#open-services').click();
   assert.equal(await page.locator('#community-panel').isVisible(),false);
   assert(await page.locator('#services-panel').isVisible());
   await page.locator('#toggle-directions-panel').click();
   assert.equal(await page.locator('#services-panel').isVisible(),false);
   await page.locator('#toggle-directions-panel').click();
   assert(await page.locator('#services-panel').isVisible());
   await page.locator('[data-map-nav="home"]').click();
   assert.equal(await page.locator('#services-panel').isVisible(),false);
   assert(await page.locator('#place-search-form').isVisible());
   assert.equal(documents,0);
   assert.equal(await page.evaluate(()=>window.mapPersistenceCheck),marker);
   page.off('request',count);
  }
  await page.goto('http://127.0.0.1:8080/saved');
  await page.locator('#community-panel').waitFor();
  assert.equal(await page.locator('#community-title').textContent(),'Đã lưu');
  await page.goto('http://127.0.0.1:8080');
  let mutations=0;
  await page.route('**/saved/*', route=>{
   if(route.request().method()!=='POST') return route.continue();
   mutations++;
   const removed=route.request().postData().includes('DELETE');
   const placeId=new URL(route.request().url()).pathname.split('/').pop();
   return route.fulfill({contentType:'text/html',body:removed
    ? '<div id="personal-panel"><p>Đã bỏ lưu</p></div>'
    : `<div id="personal-panel"><article class="cp-saved-place"><a class="cp-saved-view" href="/?place=${placeId}">Xem địa điểm thử nghiệm</a><form method="POST" action="/saved/900001"><input type="hidden" name="_method" value="DELETE"><button type="submit">Bỏ lưu thử nghiệm</button></form></article></div>`});
  });
  await page.locator('#open-services').click();
  await page.locator('[data-category="atm"]').click();
  await page.locator('.cp-result-open').first().click();
  await page.locator('#detail-save-form').waitFor();
  const url=page.url();
  await page.locator('#detail-save-form button').click();
  await page.getByRole('button',{name:'Bỏ lưu thử nghiệm'}).waitFor();
  await page.getByRole('link',{name:'Xem địa điểm thử nghiệm'}).click();
  await page.locator('#detail-loading').waitFor({state:'hidden'});
  await page.waitForTimeout(300);
  assert(await page.locator('#community-panel').isVisible());
  assert(await page.locator('#place-modal').isVisible());
  const listBox=await page.locator('#community-panel').boundingBox();
  const detailBox=await page.locator('#map-sidebar').boundingBox();
  assert(Math.abs(detailBox.x-listBox.x)<2, 'Mobile detail overlays the preserved list');
  const mobileDetailName=await page.locator('#detail-name').textContent();
  await page.locator('#toggle-directions-panel').click();
  assert.equal(await page.locator('#community-panel').isVisible(),false);
  assert.equal(await page.locator('#map-sidebar').isVisible(),false);
  await page.locator('#toggle-directions-panel').click();
  assert(await page.locator('#community-panel').isVisible());
  assert(await page.locator('#place-modal').isVisible());
  assert.equal(await page.locator('#detail-name').textContent(),mobileDetailName);
  await page.locator('#close-sidebar').click();
  assert(await page.locator('#community-panel').isVisible());
  assert.equal(await page.locator('#place-modal').isVisible(),false);
  await page.getByRole('button',{name:'Bỏ lưu thử nghiệm'}).click();
  await page.waitForFunction(()=>document.querySelector('#community-content').textContent.includes('Đã bỏ lưu'));
  assert.equal(mutations,2);
  assert.equal(page.url(),url);
  await page.setViewportSize({width:1440,height:960});
  await page.locator('#open-services').click();
  await page.locator('.cp-result-open').first().click();
  await page.locator('#detail-save-form').waitFor();
  await page.locator('#detail-save-form button').click();
  await page.getByRole('link',{name:'Xem địa điểm thử nghiệm'}).click();
  await page.locator('#detail-loading').waitFor({state:'hidden'});
  await page.waitForTimeout(300);
  const desktopList=await page.locator('#community-panel').boundingBox();
  const desktopDetail=await page.locator('#map-sidebar').boundingBox();
  assert(Math.abs(desktopDetail.x-desktopList.x-desktopList.width)<1, 'List and detail touch without a gap');
  const edge=await page.locator('#toggle-directions-panel').boundingBox();
  assert(Math.abs(edge.x-desktopDetail.x-desktopDetail.width)<1, 'Collapse button sits outside the detail panel');
  assert(await page.locator('#community-panel').isVisible());
  await page.screenshot({path:'storage/app/saved-detail-beside-list.png'});
  const desktopDetailName=await page.locator('#detail-name').textContent();
  await page.locator('#toggle-directions-panel').click();
  assert.equal(await page.locator('#community-panel').isVisible(),false);
  assert.equal(await page.locator('#map-sidebar').isVisible(),false);
  await page.locator('#toggle-directions-panel').click();
  assert(await page.locator('#community-panel').isVisible());
  assert(await page.locator('#place-modal').isVisible());
  assert.equal(await page.locator('#detail-name').textContent(),desktopDetailName);
  await page.keyboard.press('Escape');
  assert(await page.locator('#community-panel').isVisible());
  assert.equal(await page.locator('#place-modal').isVisible(),false);
  await page.getByRole('link',{name:'Xem địa điểm thử nghiệm'}).click();
  await page.locator('#place-modal').waitFor();
  await page.locator('#close-community').click();
  assert.equal(await page.locator('#community-panel').isVisible(),false);
  assert.equal(await page.locator('#map-sidebar').isVisible(),false);
  assert.deepEqual(errors,[]);
  console.log('PASS: Saved/Contributions inline, removed headings/search, filters, all three edge toggles, cached content and persistent map without document navigation on desktop/mobile.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});

