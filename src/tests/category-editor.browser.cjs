const {chromium} = require(process.env.STARTMAP_PLAYWRIGHT);
const assert = require('node:assert/strict');

(async () => {
    const browser = await chromium.launch({headless: true, executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe'});
    try {
        const page = await browser.newPage({viewport: {width: 1440, height: 1000}});
        const errors = []; page.on('pageerror', error => errors.push(error.message));
        await page.goto('http://127.0.0.1:8080/login', {waitUntil: 'domcontentloaded'});
        await page.locator('[name=email]').fill(process.env.STARTMAP_ADMIN_EMAIL);
        await page.locator('[name=password]').fill(process.env.STARTMAP_ADMIN_PASSWORD);
        await Promise.all([page.waitForURL(url => !url.pathname.includes('login')), page.locator('button[type=submit]').click()]);
        await page.goto('http://127.0.0.1:8080/admin/categories/create', {waitUntil: 'domcontentloaded'});
        await page.locator('.cp-category-editor').waitFor();
        assert.equal(await page.locator('[name=description],[name=is_active]').count(), 0);
        const png = await page.evaluate(() => {
            const canvas = document.createElement('canvas'); canvas.width = 900; canvas.height = 600;
            const context = canvas.getContext('2d');
            context.fillStyle = '#147fa7'; context.fillRect(0, 0, 450, 600);
            context.fillStyle = '#f2c84b'; context.fillRect(450, 0, 450, 600);
            return canvas.toDataURL('image/png').split(',')[1];
        });
        const file = {name: 'service-preview.png', mimeType: 'image/png', buffer: Buffer.from(png, 'base64')};
        await page.locator('[data-avatar-picker]').setInputFiles(file);
        const dialog = page.locator('[data-place-crop]'); await dialog.waitFor({state: 'visible'});
        await dialog.locator('canvas').press('ArrowRight');
        await page.locator('[data-crop-apply]').click(); await dialog.waitFor({state: 'hidden'});
        assert.equal(await page.locator('[data-avatar-file]').evaluate(el => el.files.length), 1);
        await page.locator('[data-avatar-preview] img').evaluate(el => el.decode());
        await page.screenshot({path: 'storage/app/service-editor-desktop.png', fullPage: true});
        await page.setViewportSize({width: 390, height: 844});
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
        await page.locator('[data-crop-avatar]').click(); await dialog.waitFor({state: 'visible'});
        await page.locator('[data-crop-cancel]').click(); await dialog.waitFor({state: 'hidden'});
        await page.screenshot({path: 'storage/app/service-editor-mobile.png', fullPage: true});
        await page.route('**/service-images/999*', route => route.fulfill({contentType: 'image/png', body: file.buffer}));
        await page.route('**/api/categories', async route => {
            const response = await route.fetch(); const body = await response.json();
            body.data[0].icon_url = '/service-images/999?v=browser-test';
            await route.fulfill({response, json: body});
        });
        await page.goto('http://127.0.0.1:8080/', {waitUntil: 'domcontentloaded'});
        await page.locator('#open-services').click();
        await page.locator('#category-chips .cp-category-symbol img').waitFor();
        assert.equal(await page.locator('#category-chips .cp-category-symbol img').evaluate(el => el.naturalWidth), 900);
        await page.unroute('**/api/categories');
        await page.goto('http://127.0.0.1:8080/admin/categories', {waitUntil: 'domcontentloaded'});
        await page.locator('[data-service-slug] .cp-category-symbol').first().waitFor();
        assert.deepEqual(errors, []);
        console.log('PASS: clean service form, avatar crop/apply/cancel, mobile layout, custom service image in public Services, no live service saved.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
