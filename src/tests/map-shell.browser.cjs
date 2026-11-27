const {chromium} = require(process.env.STARTMAP_PLAYWRIGHT);
const assert = require('node:assert/strict');
const base = 'http://127.0.0.1:8080';
(async () => {
    const browser = await chromium.launch({headless: true, executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe'});
    try {
        for (const width of [1440, 1024, 768, 390]) {
            const context = await browser.newContext({viewport: {width, height: 960}, permissions: ['geolocation'], geolocation: {latitude: 9.934, longitude: 106.345, accuracy: 20}});
            const page = await context.newPage(); const errors = [];
            page.on('pageerror', e => errors.push(e.message));
            const response = await page.goto(base, {waitUntil: 'domcontentloaded'});
            assert.equal(response.status(), 200);
            await page.locator('[data-category="atm"]').waitFor({state: 'attached'});
            assert((await page.locator('#map').boundingBox()).height >= 890, 'Map fills the available screen');
            assert.equal(await page.locator('.cp-place-card').count(), 0);
            assert.equal(await page.locator('#map-sidebar').isVisible(), false);
            assert.equal(await page.locator('#category-chips').evaluate(e => Boolean(e.closest('#map-sidebar'))), true);
            await page.locator('#open-results').click();
            await page.locator('#directions-panel').waitFor();
            assert.equal(await page.locator('#place-search-form').isVisible(), false);
            assert.equal(await page.locator('#open-results').getAttribute('aria-label'), 'Đóng bảng chỉ đường');
            const panelBox = await page.locator('#map-sidebar').boundingBox();
            assert(panelBox.y <= 17, 'Directions covers the search area');
            assert.equal(await page.locator('#sidebar-title .cp-directions-logo').isVisible(), true);
            assert.equal(await page.locator('#direction-location, #close-directions, #reopen-sidebar, .cp-direction-actions').count(), 0);
            assert.equal(await page.locator('#search-panel').isVisible(), false);
            await page.locator('#direction-destination').fill('ATM');
            await page.locator('#direction-search').click();
            await page.locator('#direction-results button').first().click();
            assert.equal(await page.locator('#direction-link, #fit-city').count(), 0);
            assert.equal(await page.locator('.cp-origin-dot svg, .cp-destination-dot svg').count(), 2);
            const destination = await page.locator('#direction-destination').inputValue();
            await page.locator('#direction-origin').press('Enter');
            await page.waitForFunction(() => document.getElementById('direction-status').textContent.includes('Đã chọn điểm đi'));
            await page.locator('#swap-directions').click();
            assert.equal(await page.locator('#direction-origin').inputValue(), destination);
            await page.screenshot({path: `storage/app/map-directions-${width}.png`});
            await page.locator('#open-results').click();
            assert.equal(await page.locator('#map-sidebar').isVisible(), false);
            await page.locator('#open-results').click();
            await page.locator('#open-results').click();
            assert.equal(await page.locator('#directions-panel').isVisible(), false);
            assert.equal(await page.locator('#place-search-form').isVisible(), true);
            await page.waitForTimeout(600);
            await page.screenshot({path: `storage/app/map-shell-${width}.png`});
            await page.locator('#place-query').press('Enter');
            await page.locator('[data-category="atm"]').click();
            await page.locator('.cp-place-card').first().waitFor();
            assert.equal(await page.locator('[data-category="atm"]').getAttribute('aria-pressed'), 'true');
            assert.equal(await page.locator('#map-sidebar').isVisible(), true);
            const controls = ['#locate-me', '.leaflet-control-zoom-in', '.leaflet-control-zoom-out'];
            for (let i = 0; i < controls.length - 1; i++) {
                const a = await page.locator(controls[i]).boundingBox();
                const b = await page.locator(controls[i + 1]).boundingBox();
                assert(a.y + a.height <= b.y, 'Map controls must not overlap with the results open');
            }
            await page.locator('.cp-detail-button').first().click();
            await page.waitForFunction(() => !document.getElementById('detail-show-map').disabled);
            assert.equal(await page.locator('#place-modal').isVisible(), true);
            assert.equal(await page.locator('.modal-backdrop').count(), 0);
            assert.equal(await page.locator('#search-panel').isVisible(), false);
            await page.screenshot({path: `storage/app/map-detail-${width}.png`});
            await page.locator('[data-close-detail]').first().click();
            assert.equal(await page.locator('#search-panel').isVisible(), true);
            if (width <= 760) {
                await page.locator('#sheet-size').click();
                assert.equal(await page.locator('#sheet-size').getAttribute('aria-expanded'), 'true');
                await page.locator('#sheet-size').click();
            }
            await page.locator('#close-sidebar').click();
            assert.equal(await page.locator('#map-sidebar').isVisible(), false);
            await page.locator('#place-query').press('Enter');
            assert.equal(await page.locator('#map-sidebar').isVisible(), true);
            assert.equal(await page.locator('#place-query').evaluate(e => getComputedStyle(e).outlineStyle), 'none');
            await page.locator('#clear-filters').click();
            assert.equal(await page.locator('.cp-place-card').count(), 0);
            await page.locator('#close-sidebar').click();
            await page.locator('#locate-me').click();
            await page.locator('.cp-current-location').waitFor();
            assert.equal(await page.locator('#fit-map, .cp-header .cp-brand, .cp-map-legend, #map-layers').count(), 0);
            assert.equal(await page.locator('.cp-ward-boundary, .cp-ward-label').count(), 0);
            assert.equal(await page.locator('.cp-area-boundary').count(), 1);
            assert.equal(await page.locator('.cp-area-boundary').getAttribute('stroke'), '#29965c');
            assert.equal(await page.locator('.cp-area-boundary').getAttribute('fill'), 'none');
            await page.locator('.cp-menu-button').click();
            await page.locator('#startmap-menu.show').waitFor();
            if (width > 760) {
                await page.locator('#rail-toggle').uncheck();
                assert.equal(await page.locator('body').evaluate(e => e.classList.contains('is-rail-hidden')), true);
                await page.locator('#rail-toggle').check();
            }
            await page.locator('[data-open-help]').click();
            await page.locator('#help-modal.show').waitFor();
            await page.locator('#help-modal .btn-close').click();
            await page.waitForFunction(() => !document.getElementById('help-modal').classList.contains('show'));
            await page.waitForFunction(() => !document.getElementById('startmap-menu').classList.contains('show'));
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, 'No horizontal overflow');
            assert.deepEqual(errors, []);
            await context.close();
        }
        if (process.env.STARTMAP_REPORT_EMAIL && process.env.STARTMAP_REPORT_PASSWORD) {
            const context = await browser.newContext({viewport: {width: 1440, height: 960}});
            const page = await context.newPage(); const errors = [];
            page.on('pageerror', e => errors.push(e.message));
            await page.goto(base + '/login');
            await page.locator('#email').fill(process.env.STARTMAP_REPORT_EMAIL);
            await page.locator('#password').fill(process.env.STARTMAP_REPORT_PASSWORD);
            await Promise.all([page.waitForURL(u => u.pathname !== '/login'), page.locator('form[data-auth-form] button[type=submit]').click()]);
            for (const [url, name] of [['/saved','saved'], ['/my-proposals','contributions']]) {
                const response = await page.goto(base + url);
                assert.equal(response.status(), 200);
                await page.locator('[data-category="atm"]').waitFor();
                assert.equal(await page.locator('#personal-panel').isVisible(), true);
                assert.equal(await page.locator('#map').isVisible(), true);
                await page.screenshot({path: `storage/app/map-${name}.png`});
            }
            await page.locator('.cp-personal-locate').first().click();
            await page.locator('.leaflet-popup').waitFor();
            await page.goto(base);
            await page.locator('[data-category="atm"]').click();
            await page.locator('.cp-detail-button').first().click();
            await page.waitForFunction(() => !document.getElementById('detail-show-map').disabled);
            assert.equal(await page.locator('#detail-admin-actions').count(), 0);
            assert.match(await page.locator('#detail-save-form').getAttribute('action'), /\/saved\/\d+$/);
            let submitted = false;
            await page.route('**/saved/*', async route => {
                if (route.request().method() === 'POST') { submitted = true; await route.fulfill({status: 302, headers: {location: '/saved'}}); }
                else await route.continue();
            });
            await Promise.all([page.waitForURL('**/saved'), page.locator('#detail-save-form button').click()]);
            assert(submitted, 'Save button submits the authenticated form with CSRF');
            // Exercise an existing saved item without adding anything to the user's database.
            const item = (await (await page.request.get(base + '/api/places?category=atm')).json()).data[0];
            const escape = value => String(value).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
            await page.route('**/saved', async route => {
                const response = await route.fetch();
                const html = await response.text();
                const fixture = `<article data-map-place="${item.id}" data-lat="${item.latitude}" data-lng="${item.longitude}" data-name="${escape(item.name)}" class="cp-saved-place"><span data-saved-category="atm" data-category-name="ATM"></span><a href="/?place=${item.id}">${escape(item.name)}</a></article>`;
                await route.fulfill({response, body: html.replace('<div id="personal-panel">', '<div id="personal-panel">' + fixture)});
            });
            await page.goto(base + '/saved');
            await page.locator('[data-map-place] a').first().click();
            await page.waitForFunction(() => !document.getElementById('detail-show-map').disabled);
            assert.equal(await page.locator('#place-modal').isVisible(), true);
            await page.locator('[data-close-detail]').first().click();
            assert.equal(await page.locator('#personal-panel').isVisible(), true);
            await page.locator('[data-category="atm"]').click();
            assert.equal(await page.locator('[data-map-nav="home"]').getAttribute('aria-current'), 'page');
            await page.unroute('**/saved');
            await page.setViewportSize({width: 390, height: 844});
            await page.goto(base + '/my-proposals');
            await page.locator('[data-category="atm"]').waitFor();
            await page.screenshot({path: 'storage/app/map-contributions-mobile.png'});
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
            for (const url of ['/account', '/proposals/create', '/admin']) {
                const response = await page.goto(base + url);
                assert.equal(response.status(), 200);
                assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, url + ' stays within the mobile screen');
            }
            assert.deepEqual(errors, []);
            await context.close();
        }
        console.log('PASS: fullscreen shell at four sizes; search/chips/details/panel/menu/layers/geolocation; authenticated saved/contributions and save-form submission.');
    } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exitCode = 1; });
