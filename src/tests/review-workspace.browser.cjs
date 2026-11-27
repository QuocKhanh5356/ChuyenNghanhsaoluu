const {chromium} = require(process.env.STARTMAP_PLAYWRIGHT);
const fs = require('node:fs');
const assert = require('node:assert/strict');

(async () => {
    const browser = await chromium.launch({headless: true, executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe'});
    try {
        const page = await browser.newPage({viewport: {width: 1600, height: 1100}});
        page.setDefaultTimeout(15000);
        const errors = []; page.on('pageerror', error => errors.push(error.message));
        await page.goto('http://127.0.0.1:8080/login', {waitUntil: 'domcontentloaded'});
        await page.locator('[name=email]').fill(process.env.STARTMAP_ADMIN_EMAIL);
        await page.locator('[name=password]').fill(process.env.STARTMAP_ADMIN_PASSWORD);
        await Promise.all([page.waitForURL(url => !url.pathname.includes('login')), page.locator('button[type=submit]').click()]);
        await page.goto('http://127.0.0.1:8080/admin/reviews', {waitUntil: 'domcontentloaded'});
        await page.locator('.cp-review-workspace').waitFor();
        await page.screenshot({path: 'storage/app/reviews-live-desktop.png', fullPage: true});
        const fixture = fs.readFileSync('storage/framework/testing/review-workspace.html', 'utf8');
        await page.route('**/admin/reviews?preview=1', route => route.fulfill({contentType: 'text/html; charset=utf-8', body: fixture}));
        await page.route('**/place-images/*', route => route.fulfill({contentType: 'image/png', body: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l9sAAAAASUVORK5CYII=', 'base64')}));
        let submitted;
        await page.route('**/admin/reviews/*', route => {
            if (route.request().method() !== 'POST') return route.continue();
            submitted = new URLSearchParams(route.request().postData());
            return route.fulfill({contentType: 'text/html', body: '<p>Captured test decision; no live data modified.</p>'});
        });
        const openFixture = async () => {
            await page.goto('http://127.0.0.1:8080/admin/reviews?preview=1', {waitUntil: 'domcontentloaded'});
            await page.locator('#review-form').waitFor();
            await page.locator('#review-location-map.leaflet-container').waitFor();
        };
        await openFixture();
        await page.locator('[data-review-photo]').first().click();
        await page.locator('[data-review-photo-dialog]').waitFor({state: 'visible'});
        await page.locator('[data-review-photo-close]').click();
        await page.locator('[data-review-reject]').click();
        const dialog = page.locator('[data-review-reject-dialog]');
        await dialog.waitFor({state: 'visible'});
        assert.equal(await page.locator('#review-reason').evaluate(el => el.required), true);
        await page.locator('[data-review-reject-cancel]').click();
        await dialog.waitFor({state: 'hidden'});
        assert.equal(await page.locator('#review-reason').evaluate(el => el.required), false);
        await page.screenshot({path: 'storage/app/reviews-populated-desktop.png', fullPage: true});
        await page.locator('[data-review-reject]').click();
        await page.locator('#review-reason').fill('Cần bổ sung địa chỉ chính xác.');
        await Promise.all([page.waitForURL('**/admin/reviews/*'), dialog.getByRole('button', {name: 'Xác nhận từ chối'}).click()]);
        assert.equal(submitted.get('decision'), 'reject');
        assert.equal(submitted.get('reason'), 'Cần bổ sung địa chỉ chính xác.');
        assert.equal(submitted.get('workspace'), '1');
        await openFixture();
        await Promise.all([page.waitForURL('**/admin/reviews/*'), page.getByRole('button', {name: 'Duyệt đóng góp', exact: true}).click()]);
        assert.equal(submitted.get('decision'), 'approve');
        assert.equal(submitted.getAll('is_public').at(-1), '1');
        await openFixture();
        for (const width of [390, 320]) {
            await page.setViewportSize({width, height: 844});
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
        }
        await page.setViewportSize({width: 390, height: 844});
        await page.screenshot({path: 'storage/app/reviews-populated-mobile.png', fullPage: true});
        assert.deepEqual(errors, []);
        console.log('PASS: live page, pending fixture, map, photo viewer, rejection reason/cancel, approval payload, responsive 390/320px. All decisions intercepted; no live contribution modified.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
