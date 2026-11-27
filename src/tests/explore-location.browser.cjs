// Run after npm run build, with STARTMAP_PLAYWRIGHT pointing to the installed Playwright package.
const {chromium} = require(process.env.STARTMAP_PLAYWRIGHT);
const assert = require('node:assert/strict');

(async () => {
    const browser = await chromium.launch({headless: true, executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe'});
    try {
        for (const width of [1440, 390]) {
            const context = await browser.newContext({viewport: {width, height: 960}, permissions: ['geolocation'],
                geolocation: {latitude: 9.934, longitude: 106.345, accuracy: 20}});
            const page = await context.newPage();
            const errors = [];
            page.on('pageerror', error => errors.push(error.message));
            await page.goto('http://127.0.0.1:8080', {waitUntil: 'networkidle'});
            await page.locator('.cp-map-actions').waitFor();
            assert.equal(await page.locator('#location-status').isHidden(), true);
            const buttons = ['#locate-me', '.cp-map-rotation'];
            const rects = [];
            for (const selector of buttons) rects.push(await page.locator(selector).boundingBox());
            for (let i = 0; i < rects.length - 1; i++) {
                assert(rects[i].y + rects[i].height <= rects[i + 1].y, 'Map buttons must not overlap');
            }
            await page.locator('#locate-me').click();
            await page.locator('.cp-current-location').waitFor();
            await page.waitForFunction(() => document.getElementById('location-status').textContent.includes('Sai số khoảng 20'));
            assert.equal(await page.locator('#locate-me').isEnabled(), true);
            await page.locator('#locate-me').click();
            await page.waitForFunction(() => !document.getElementById('locate-me').disabled);
            assert.equal(await page.locator('.cp-current-location').count(), 1, 'Repeated location requests must replace the previous dot');
            await page.screenshot({path: `storage/app/location-${width}.png`, fullPage: true});
            assert.deepEqual(errors, []);
            await context.close();
        }
        for (const [code, message] of [[1, 'chưa cho phép'], [2, 'Chưa xác định'], [3, 'quá lâu']]) {
            const context = await browser.newContext();
            await context.addInitScript(code => {
                navigator.geolocation.getCurrentPosition = (_success, fail) => fail({code, message: 'Test error'});
            }, code);
            const page = await context.newPage();
            await page.goto('http://127.0.0.1:8080', {waitUntil: 'networkidle'});
            await page.locator('#locate-me').click();
            assert((await page.locator('#location-status').textContent()).includes(message));
            assert.equal(await page.locator('#locate-me').isEnabled(), true);
            assert.equal(await page.locator('.cp-current-location').count(), 0);
            await context.close();
        }
        console.log('PASS: desktop/mobile layout, simulated location, repeated requests, denied/unavailable/timeout errors.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
