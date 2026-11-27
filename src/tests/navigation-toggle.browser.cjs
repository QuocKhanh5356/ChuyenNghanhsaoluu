const {chromium} = require(process.env.STARTMAP_PLAYWRIGHT);
const assert = require('node:assert/strict');

(async () => {
    const browser = await chromium.launch({headless: true, executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe'});
    try {
        for (const width of [1440, 390]) {
            const page = await browser.newPage({viewport: {width, height: 960}});
            const errors = [];
            page.on('pageerror', error => errors.push(error.message));
            await page.goto('http://127.0.0.1:8080');
            await page.locator('.cp-map-rotation').waitFor();
            assert.equal(await page.locator('#startmap-menu, #rail-toggle').count(), 0);
            const mapBefore = await page.locator('#main-content').boundingBox();
            await page.locator('#toggle-navigation').click();
            assert.equal(await page.locator('#toggle-navigation').getAttribute('aria-expanded'), 'false');
            assert.equal(await page.locator('#startmap-navigation').isVisible(), false);
            assert.equal(await page.locator('#startmap-navigation').evaluate(e => e.inert), true);
            assert.equal(await page.locator('.offcanvas-backdrop, .modal-backdrop').count(), 0);
            assert(await page.locator('#toggle-navigation').isVisible());
            const mapAfter = await page.locator('#main-content').boundingBox();
            if (width > 760) {
                assert.equal(mapAfter.x, 0);
                assert.equal(mapAfter.width - mapBefore.width, 84);
            } else {
                assert.equal(mapAfter.height - mapBefore.height, 64);
            }
            const button = await page.locator('#toggle-navigation').boundingBox();
            const search = await page.locator('.cp-floating-search').boundingBox();
            assert(button.x + button.width <= search.x, 'Restore button does not cover search');
            await page.screenshot({path: `storage/app/navigation-collapsed-${width}.png`});
            await page.locator('#open-results').click();
            await page.locator('#map-sidebar').evaluate(e => Promise.all(e.getAnimations().map(a => a.finished)));
            if (width > 760) {
                const panel = await page.locator('#map-sidebar').boundingBox();
                const restore = await page.locator('#toggle-navigation').boundingBox();
                assert(restore.x + restore.width <= panel.x, 'Restore button remains usable beside the expanded panel');
            }
            await page.locator('#open-results').click();
            await page.locator('#toggle-navigation').click();
            assert.equal(await page.locator('#toggle-navigation').getAttribute('aria-expanded'), 'true');
            assert(await page.locator('#startmap-navigation').isVisible());
            assert.equal(await page.locator('#startmap-navigation').evaluate(e => e.inert), false);
            await page.locator('#toggle-navigation').focus();
            await page.keyboard.press('Space');
            assert.equal(await page.locator('#toggle-navigation').getAttribute('aria-expanded'), 'false');
            await page.keyboard.press('Space');
            assert.equal(await page.locator('#toggle-navigation').getAttribute('aria-expanded'), 'true');
            await page.goto('http://127.0.0.1:8080/login');
            await page.locator('#toggle-navigation').click();
            assert.equal(await page.locator('#startmap-navigation').isVisible(), false);
            await page.locator('#toggle-navigation').click();
            assert(await page.locator('#startmap-navigation').isVisible());
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
            assert.deepEqual(errors, []);
            await page.close();
        }
        console.log('PASS: expanded menu removed; direct rail hide/restore, map resizing, keyboard control and login layout on desktop/mobile.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
