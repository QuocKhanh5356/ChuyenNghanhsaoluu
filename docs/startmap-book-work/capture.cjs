const { chromium } = require('C:/Program Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1112-737-0_26.1112.737.0_x64__3k8sg7r9htsxt/dependencies/node/node_modules/playwright');
const fs = require('fs');
const path = require('path');
const out = __dirname;
(async () => {
  const browser = await chromium.launch({headless:true, executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe'});
  const page = await browser.newPage({viewport:{width:1440,height:960},deviceScaleFactor:1});
  const errors=[];page.on('pageerror',e=>errors.push(e.message));
  const base='http://127.0.0.1:8080';
  for(const [url,name] of [['/login','login'],['/register','register'],['/forgot-password','forgot'],['/?category=atm','explore']]) {
    await page.goto(base+url,{waitUntil:'networkidle'});await page.waitForTimeout(1200);
    await page.screenshot({path:path.join(out,name+'.png')});
    if(name==='explore') {
      await page.locator('#place-category').selectOption('atm');
      await page.locator('#place-search-form button[type=submit]').click();
      await page.waitForTimeout(1800);
      await page.screenshot({path:path.join(out,'explore-atm.png')});
    }
  }
  await page.goto(base+'/login');
  await page.locator('#email').fill(process.env.STARTMAP_REPORT_EMAIL);
  await page.locator('#password').fill(process.env.STARTMAP_REPORT_PASSWORD);
  await Promise.all([page.waitForURL(u=>!u.pathname.includes('login')),page.locator('form[data-auth-form] button[type=submit]').click()]);
  for(const [url,name] of [['/saved','saved'],['/my-proposals','contributions'],['/proposals/create','proposal-form'],['/admin','admin-dashboard'],['/admin/places','admin-places'],['/admin/categories','admin-categories'],['/admin/reviews','admin-reviews'],['/account','account']]) {
    await page.goto(base+url,{waitUntil:'networkidle'});await page.waitForTimeout(500);
    await page.screenshot({path:path.join(out,name+'.png')});
    if(name==='account') {
      await page.locator('#account-avatar').setInputFiles(path.join(out,'../..','src/public/startmap-avatar.png'));
      await page.locator('#avatar-editor').waitFor({state:'visible'});await page.waitForTimeout(500);
      await page.locator('#avatar-editor .modal-content').screenshot({path:path.join(out,'avatar-editor.png')});
      await page.locator('#avatar-editor .btn-close').click();
    }
  }
  const cats=await (await page.request.get(base+'/api/categories')).json();
  const data={categories:cats,errors,counts:{}};
  for (const c of (cats.data||cats)) {
    const result=await (await page.request.get(base+'/api/places?category='+c.slug+'&per_page=50')).json();
    data.counts[c.name]=result.meta?.total??null;
  }
  fs.writeFileSync(path.join(out,'browser-evidence.json'),JSON.stringify(data,null,2));
  await browser.close();console.log(JSON.stringify({captured:12,errors}));
})().catch(e=>{console.error(e.message);process.exitCode=1;});
