const {chromium} = require(process.env.STARTMAP_PLAYWRIGHT);
const assert = require('node:assert/strict');
const base = 'http://127.0.0.1:8080';

function routeData(url) {
    const query = new URL(url).searchParams;
    const from = [+query.get('from_lng'), +query.get('from_lat')];
    const to = [+query.get('to_lng'), +query.get('to_lat')];
    return {data: {
        profile: 'motor_scooter', distance: 1350, duration: 280,
        geometry: {type: 'LineString', coordinates: [from, to]},
        steps: [
            {type: 'depart', modifier: 'straight', name: 'Đường Nguyễn Đáng', distance: 600, location: from},
            {type: 'turn', modifier: 'right', name: 'Hẻm 12', distance: 750, location: to},
            {type: 'arrive', modifier: 'right', name: '', distance: 0, location: to},
        ],
    }};
}

(async () => {
    const browser = await chromium.launch({headless: true, executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe'});
    try {
        for (const width of [1440, 390]) {
            const context = await browser.newContext({viewport: {width, height: 960}, permissions: ['geolocation'],
                geolocation: {latitude: 9.934, longitude: 106.345, accuracy: 20}});
            const page = await context.newPage();
            const errors = [];
            page.on('pageerror', error => errors.push(error.message));
            let mode = 'ok';
            let routeCalls = 0;
            let latestRoute;
            await page.route('**/api/map/address?**', route => route.fulfill({json: {data: {label: 'Đường Nguyễn Đáng'}}}));
            await page.route('**/api/map/route?**', route => {
                routeCalls++;
                latestRoute = new URL(route.request().url()).searchParams;
                if (mode === 'error') return route.fulfill({status: 404, json: {message: 'No route'}});
                if (mode === 'invalid') return route.fulfill({json: {data: {...routeData(route.request().url()).data, geometry: {type: 'LineString', coordinates: [[999, 999], [999, 999]]}}}});
                return route.fulfill({json: routeData(route.request().url())});
            });
            await page.goto(base);
            await page.locator('#open-results').click();
            await page.locator('#open-services').click();
            await page.locator('[data-category="atm"]').click();
            const first = page.locator('.cp-place-name').first();
            await first.waitFor();
            const name = await first.textContent();
            await first.click();
            await page.locator('#route-summary').waitFor();
            assert.equal(await page.locator('.cp-route-heading > span').textContent(), 'Xe máy');
            assert((await page.locator('#route-panel > small').textContent()).includes('Valhalla'));
            assert.equal(await page.locator('.cp-position-destination .cp-destination-map-pin').count(), 1);
            assert.equal(await page.locator('.cp-position-origin:not(.cp-current-location) .cp-origin-map-core').count(), 1);
            assert.equal(await page.locator('.cp-current-location .cp-origin-map-core').count(), 1);
            assert.equal(await page.locator('.cp-position-destination').evaluate(e => e.style.marginTop), '-45px');
            await page.waitForFunction(() => document.getElementById('direction-origin').value.includes('Đường Nguyễn Đáng'));
            assert.equal(await page.locator('#direction-destination').inputValue(), name);
            assert((await page.locator('#route-summary').textContent()).includes('5 phút'));
            assert((await page.locator('#route-steps').textContent()).includes('Rẽ phải vào Hẻm 12'));
            assert.equal(await page.locator('.cp-route-line').count(), 1);
            const oldOrigin = latestRoute.get('from_lat');
            const oldDestination = latestRoute.get('to_lat');
            const callsBeforeSwap = routeCalls;
            await page.locator('#swap-directions').click();
            await page.waitForFunction(() => !document.getElementById('route-summary').hidden);
            assert(routeCalls > callsBeforeSwap);
            assert.equal(latestRoute.get('from_lat'), oldDestination);
            assert.equal(latestRoute.get('to_lat'), oldOrigin);
            await page.screenshot({path: `storage/app/directions-navigation-${width}.png`});
            await page.locator('#open-results').click();
            assert.equal(await page.locator('#map-sidebar').isVisible(), false);
            assert.equal(await page.locator('.cp-route-line').count(), 1, 'Viewing the map keeps the route');
            assert.equal(await page.locator('.cp-position-destination .cp-destination-map-pin').count(), 1, 'Destination pin stays on the route map');
            await page.locator('#open-results').click();
            await page.locator('#direction-destination').fill('Điểm mới');
            assert.equal(await page.locator('.cp-route-line').count(), 0, 'Editing removes the old route');
            mode = 'error';
            await first.click();
            await page.locator('#route-retry').waitFor();
            assert.equal(await page.locator('.cp-route-line').count(), 0, 'No straight line is invented on NoRoute');
            mode = 'invalid';
            await page.locator('#route-retry').click();
            await page.locator('#route-retry').waitFor();
            assert.equal(await page.locator('.cp-route-line').count(), 0, 'Invalid geometry is rejected');
            mode = 'ok';
            await page.locator('#route-retry').click();
            await page.locator('#route-summary').waitFor();
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
            assert.deepEqual(errors, []);
            await context.close();
        }
        const context = await browser.newContext({viewport: {width: 1440, height: 960}});
        await context.addInitScript(() => {
            navigator.geolocation.getCurrentPosition = (_success, failure) => failure({code: 1, message: 'Denied'});
        });
        const page = await context.newPage();
        let addressCalls = 0;
        await page.route('**/api/map/address?**', async route => {
            const call = ++addressCalls;
            await new Promise(resolve => setTimeout(resolve, call === 1 ? 650 : 20));
            await route.fulfill({json: {data: {label: call === 1 ? 'Đường cũ' : 'Hẻm mới'}}}).catch(() => {});
        });
        await page.goto(base);
        await page.locator('#open-results').click();
        await page.locator('#map-sidebar').evaluate(e => Promise.all(e.getAnimations().map(a => a.finished)));
        await page.locator('#map').click({position: {x: 1000, y: 300}});
        await page.locator('#map').click({position: {x: 1040, y: 330}});
        await page.waitForFunction(() => document.getElementById('direction-destination').value === 'Hẻm mới');
        await page.waitForTimeout(750);
        assert.equal(await page.locator('#direction-destination').inputValue(), 'Hẻm mới', 'Old address response cannot overwrite latest choice');
        assert.equal(await page.locator('.cp-route-line').count(), 0, 'Denied location does not invent an origin');
        await page.route('**/api/map/address?**', route => route.fulfill({status: 503, json: {message: 'Unavailable'}}));
        await page.locator('#map').click({position: {x: 1060, y: 350}});
        await page.waitForFunction(() => document.getElementById('direction-destination').value.includes('chưa có tên đường'));
        assert(!/^\d+\.\d+,/.test(await page.locator('#direction-destination').inputValue()));
        await context.close();
        console.log('PASS: road labels, route geometry, Vietnamese maneuvers, swap, map view, retries, invalid geometry, stale addresses and denied location on desktop/mobile.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
