const {chromium}=require(process.env.STARTMAP_PLAYWRIGHT);
const assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({headless:true,executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe'});
 try{
  const page=await browser.newPage({viewport:{width:1440,height:960}});const errors=[];
  page.on('pageerror',e=>errors.push(e.message));
  await page.goto('http://127.0.0.1:8080');
  await page.locator('#open-services').click();await page.locator('[data-category="khach-san"]').click();
  const result=page.getByRole('button',{name:'Xem Nhà nghỉ Nguyệt Quế',exact:true});
  await result.waitFor();assert((await result.textContent()).includes('4,5/5 · Sổ Tay Vàng'));
  await result.click();await page.locator('#detail-directions:not([disabled])').waitFor();
  assert((await page.locator('#detail-address').textContent()).includes('Vũ Đình Liệu'));
  assert.equal(await page.locator('#detail-phone').getAttribute('href'),'tel:0939716849');
  await page.locator('[data-detail-section="detail-prices"]').click();
  assert((await page.locator('#detail-price-content').textContent()).includes('250.000'));
  assert((await page.locator('#detail-price-content').textContent()).includes('tham khảo'));
  assert((await page.locator('#detail-price-content a').getAttribute('href')).includes('limoutrip.com'));
  await page.locator('[data-detail-section="detail-reviews"]').click();
  const review=await page.locator('#detail-review-content').textContent();
  assert(review.includes('4,5/5')&&review.includes('23 bình chọn')&&review.includes('Sổ Tay Vàng'));
  assert.equal(await page.locator('#detail-google-reviews').count(),0);
  await page.screenshot({path:'storage/app/nguyet-que-verified-details-desktop.png'});
  await page.locator('[data-detail-section="detail-photos"]').click();
  assert(await page.locator('#detail-photos-empty').isVisible());assert(await page.locator('#detail-photos-source').isVisible());
  await page.setViewportSize({width:390,height:960});
  assert.equal(await page.locator('#map-sidebar').evaluate(e=>e.scrollWidth>e.clientWidth),false);
  await page.locator('#close-sidebar').click();
  await page.getByRole('button',{name:'Xem Phuong Dong',exact:true}).click();await page.locator('#detail-directions:not([disabled])').waitFor();
  assert.equal(await page.locator('#detail-phone').isVisible(),false);
  assert.equal(await page.locator('#detail-phone-source').isVisible(),false);
  assert((await page.locator('#detail-rating').textContent()).includes('Chưa có đánh giá'));
  await page.locator('[data-detail-section="detail-prices"]').click();
  assert(!(await page.locator('#detail-price-content').textContent()).includes('250.000'));
  assert.deepEqual(errors,[]);console.log('PASS: Verified hotline, sourced price, external votes, photo-source link, no Google review link and no data leak to another place.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
