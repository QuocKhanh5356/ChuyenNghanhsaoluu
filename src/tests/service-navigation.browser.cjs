const {chromium} = require(process.env.STARTMAP_PLAYWRIGHT);
const assert = require('node:assert/strict');
(async () => {
 const browser = await chromium.launch({headless:true, executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe'});
 try {
  for (const width of [1440,390]) {
   const page = await browser.newPage({viewport:{width,height:960}});
   const errors=[];
   page.on('pageerror', e=>errors.push(e.message));
   await page.addInitScript(()=>{navigator.geolocation.getCurrentPosition=(_,failure)=>failure({code:1});});
   await page.goto('http://127.0.0.1:8080');
   await page.locator('#open-results').click();
   await page.waitForTimeout(350);
   const directions=await page.locator('#map-sidebar').boundingBox();
   assert.equal(await page.locator('#map-sidebar .cp-results').count(),0);
   await page.locator('#open-services').click();
   await page.waitForFunction(()=>document.querySelectorAll('#category-chips button').length===9);
   const services=await page.locator('#services-panel').boundingBox();
   for(const key of ['x','y','width','height']) assert(Math.abs(services[key]-directions[key])<2,`${width}: matching ${key}`);
   assert.equal(await page.locator('#map-sidebar').isVisible(),false);
   assert.equal(await page.locator('#services-panel .cp-results').count(),1);
   assert.equal(await page.locator('#category-chips button:visible').count(),9);
   await page.locator('[data-category="khach-san"]').click();
   assert.equal(await page.locator('#category-chips button:visible').count(),1);
   assert.equal(await page.locator('[data-category="khach-san"]').getAttribute('aria-pressed'),'true');
   assert(await page.locator('[data-category="khach-san"] .cp-category-clear').isVisible());
   await page.locator('[data-category="khach-san"] .cp-category-clear').click();
   assert.equal(await page.locator('#category-chips button:visible').count(),9);
   await page.locator('[data-category="atm"]').click();
   assert.equal(await page.locator('#category-chips button:visible').count(),1);
   assert(await page.locator('[data-category="atm"]').isVisible());
   await page.locator('.cp-place-card').first().waitFor();
   assert(await page.locator('#services-panel').isVisible());
   assert.equal(await page.locator('#direction-destination').isVisible(),false);
   if(width>760) {
    const before=await page.locator('#place-list').textContent();
    const mapBox=await page.locator('#map').boundingBox();
    const x=mapBox.x+mapBox.width-190, y=mapBox.y+mapBox.height/2;
    await page.mouse.click(x,y);
    assert(await page.locator('#services-panel').isVisible(), 'Clicking map keeps Services open');
    await page.mouse.move(x,y);await page.mouse.down();await page.mouse.move(x-90,y+35,{steps:8});await page.mouse.up();
    assert(await page.locator('#services-panel').isVisible(), 'Dragging map keeps Services open');
    assert.equal(await page.locator('#place-list').textContent(),before);
    assert.equal(await page.locator('[data-category="atm"]').getAttribute('aria-pressed'),'true');
    await page.locator('#toggle-directions-panel').click();
    assert.equal(await page.locator('#services-panel').isVisible(),false);
    await page.locator('#toggle-directions-panel').click();
    assert(await page.locator('#services-panel').isVisible());
   }
   assert.equal(await page.locator('#services-panel').evaluate(e=>e.scrollWidth>e.clientWidth),false);
   await page.screenshot({path:`storage/app/service-results-${width}.png`});
   let routeRequests=0;
   page.on('request',r=>{if(r.url().includes('/api/map/route?')) routeRequests++;});
   assert.equal(await page.locator('.cp-detail-button').count(),0);
   assert.equal(await page.locator('.cp-place-card .cp-address').count(),0);
   assert.equal(await page.locator('.cp-result-thumbnail').count(),await page.locator('.cp-place-card').count());
   await page.locator('.cp-result-open').first().dblclick();
   await page.locator('#place-modal').waitFor();
   await page.locator('#detail-loading').waitFor({state:'hidden'});
   await page.waitForTimeout(300);
   assert(await page.locator('#services-panel').isVisible());
   assert.equal(await page.locator('#directions-panel').isVisible(),false);
   assert.equal(routeRequests,0);
   const listBox=await page.locator('#services-panel').boundingBox();
   const detailBox=await page.locator('#map-sidebar').boundingBox();
   if(width>760) {
    assert(Math.abs(detailBox.x-listBox.x-listBox.width)<1);
    const edge=await page.locator('#toggle-directions-panel').boundingBox();
    assert(Math.abs(edge.x-detailBox.x-detailBox.width)<1);
   } else assert.equal(detailBox.x,listBox.x);
   const detailName=await page.locator('#detail-name').textContent();
   if(width>760) {
    await page.locator('#toggle-navigation').click();
    assert(await page.locator('#services-panel').isVisible());
    assert(await page.locator('#place-modal').isVisible());
    await page.locator('#toggle-navigation').click();
   }
   await page.screenshot({path:`storage/app/services-detail-${width}.png`});
   await page.locator('#toggle-directions-panel').click();
   assert.equal(await page.locator('#services-panel').isVisible(),false);
   assert.equal(await page.locator('#map-sidebar').isVisible(),false);
   await page.locator('#toggle-directions-panel').click();
   assert(await page.locator('#services-panel').isVisible());
   assert(await page.locator('#place-modal').isVisible());
   assert.equal(await page.locator('#detail-name').textContent(),detailName);
   await page.locator('#close-sidebar').click();
   assert.equal(await page.locator('#place-modal').isVisible(),false);
   assert(await page.locator('#services-panel').isVisible());
   await page.locator('.cp-result-open').first().click();
   await page.locator('#place-modal').waitFor();
   await page.keyboard.press('Escape');
   assert.equal(await page.locator('#place-modal').isVisible(),false);
   assert(await page.locator('#services-panel').isVisible());
   await page.locator('.cp-result-open').first().click();
   await page.locator('#detail-directions:not([disabled])').waitFor();
   await page.locator('#detail-directions').click();
   assert.equal(await page.locator('#services-panel').isVisible(),false);
   assert(await page.locator('#direction-destination').isVisible());
   assert((await page.locator('#direction-destination').inputValue()).length>0);
   await page.locator('#open-services').click();
   await page.keyboard.press('Escape');
   assert.equal(await page.locator('#services-panel').isVisible(),false);
   assert.equal(await page.locator('#direction-destination').isVisible(),false);
   await page.locator('#place-query').fill('ATM');
   await page.locator('#place-query').press('Enter');
   await page.locator('#services-panel').waitFor();
   await page.locator('.cp-place-card').first().waitFor();
   await page.locator('#close-services').click();
   assert.equal(await page.evaluate(()=>document.activeElement.id),'open-services');
   await page.goto('http://127.0.0.1:8080/login');
   await page.locator('#open-services').click();
   await page.waitForURL(url=>url.pathname==='/'&&url.searchParams.get('services')==='1');
   await page.locator('#services-panel').waitFor();
   assert.deepEqual(errors,[]);
   await page.close();
  }
  console.log('PASS: Services dimensions, relocated results, category/search, details/back, destination selection, Escape and cross-page navigation on desktop/mobile.');
 } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});



