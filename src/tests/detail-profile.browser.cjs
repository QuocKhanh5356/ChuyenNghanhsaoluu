const {chromium}=require(process.env.STARTMAP_PLAYWRIGHT);
const assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({headless:true,executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe'});
 try{
  const page=await browser.newPage({viewport:{width:1440,height:960}});const errors=[];
  page.on('pageerror',e=>errors.push(e.message));
  await page.addInitScript(()=>Object.defineProperty(navigator,'clipboard',{value:{writeText:async text=>{window.sharedPlace=text;}}}));
  await page.goto('http://127.0.0.1:8080');
  const categories=(await (await page.request.get('http://127.0.0.1:8080/api/categories')).json()).data;
  let category=categories[0], photos=false, phone=true;
  await page.route('**/api/places/*',async route=>{
   const original=await route.fetch();const payload=await original.json();
   payload.data.name='Địa điểm kiểm thử '+category.name;
   payload.data.category=category;
   payload.data.description=phone?'Điện thoại theo danh bạ: 0294 3862615.':'Mô tả không có số điện thoại.';
   payload.data.images=photos?[{id:900001,url:'/place-images/900001'}]:[];
   await route.fulfill({json:payload});
  });
  await page.route('**/place-images/900001',route=>route.fulfill({status:200,contentType:'image/png',body:Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l9sAAAAASUVORK5CYII=','base64')}));
  await page.locator('#open-services').click();
  await page.locator('[data-category="khach-san"]').click();
  for(category of categories){
   await page.locator('.cp-result-open').first().click();
   await page.locator('#detail-directions:not([disabled])').waitFor();
   assert.equal(await page.locator('#detail-category').textContent(),category.name);
   assert.equal(await page.locator('#detail-show-map').count(),0);
   assert.equal(await page.locator('.cp-detail-quick-actions .cp-detail-action').count(),3);
   assert.deepEqual(await page.locator('[data-detail-section]').allTextContents(),['Hotline','Ảnh','Giá','Đánh giá']);
   assert.equal(await page.locator('#detail-description,#detail-source,.cp-detail-about').count(),0);
   assert.equal(await page.locator('[role="tabpanel"]:visible').count(),1);
   assert(await page.locator('#detail-hotline').isVisible());
   assert(await page.locator('#detail-cover .cp-detail-cover-empty').isVisible());
   assert.equal(await page.locator('#detail-phone').getAttribute('href'),'tel:02943862615');
   await page.locator('[data-detail-section="detail-photos"]').click();
   assert.equal(await page.locator('[data-detail-section="detail-photos"]').getAttribute('aria-pressed'),'true');
   assert(await page.locator('#detail-photos-empty').isVisible());
   assert.equal(await page.locator('#detail-hotline').isVisible(),false);
   assert.equal(await page.locator('#detail-prices').isVisible(),false);
   assert.equal(await page.locator('#detail-reviews').isVisible(),false);
   await page.locator('[data-detail-section="detail-prices"]').click();
   assert.equal(await page.locator('[data-detail-section="detail-prices"]').getAttribute('aria-pressed'),'true');
   assert((await page.locator('#detail-prices').textContent()).includes('Chưa có thông tin giá được xác minh'));
   assert.equal(await page.locator('[role="tabpanel"]:visible').count(),1);
   assert(await page.locator('#detail-prices').isVisible());
   await page.locator('[data-detail-section="detail-reviews"]').click();
   assert((await page.locator('#detail-reviews').textContent()).includes('Chưa có dữ liệu đánh giá'));
   assert.equal(await page.locator('[role="tabpanel"]:visible').count(),1);
   await page.locator('[data-detail-section="detail-reviews"]').focus();
   await page.keyboard.press('Home');
   assert(await page.locator('#detail-hotline').isVisible());
   await page.locator('#close-sidebar').click();
  }
  photos=true;phone=false;
  await page.setViewportSize({width:390,height:960});
  await page.locator('.cp-result-open').first().click();
  await page.locator('#detail-directions:not([disabled])').waitFor();
  assert(await page.locator('#detail-cover img').isVisible());
  assert.equal(await page.locator('#detail-photo-count').textContent(),'1 ảnh');
  assert.equal(await page.locator('#detail-phone').isVisible(),false);
  assert(await page.locator('#detail-phone-empty').isVisible());
  assert.equal(await page.locator('#map-sidebar').evaluate(e=>e.scrollWidth>e.clientWidth),false);
  await page.locator('#detail-share').click();
  assert((await page.evaluate(()=>window.sharedPlace)).includes('?place='));
  assert.deepEqual(errors,[]);
  console.log('PASS: shared detail structure for nine categories, tabs, phone/reset, honest empty photos/reviews, actual-image rendering, share and mobile width.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});


