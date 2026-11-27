const {chromium} = require(process.env.STARTMAP_PLAYWRIGHT);
const assert = require('node:assert/strict');

function payload(url, mode) {
    const query = new URL(url).searchParams;
    const from = [+query.get('from_lng'), +query.get('from_lat')];
    const to = [+query.get('to_lng'), +query.get('to_lat')];
    const middle = [(from[0] + to[0]) / 2, (from[1] + to[1]) / 2];
    const make = alternative => ({profile: 'motor_scooter', distance: alternative ? 1800 : 1300, duration: alternative ? 420 : 240,
        geometry: {type: 'LineString', coordinates: [from, [middle[0] + (alternative ? 0.003 : -0.003), middle[1]], to]},
        steps: [{type: 'depart', modifier: 'straight', distance: 100, name: alternative ? 'Hẻm số 2' : 'Đường số 1', location: from},
            {type: 'arrive', modifier: 'straight', distance: 0, name: '', location: to}]});
    const main = make(false);
    let alternatives = mode === 'single' ? [] : [mode === 'duplicate' ? structuredClone(main) : make(true)];
    if (mode === 'invalid') alternatives[0].geometry.coordinates[1] = [999, 999];
    return {data: {...main, alternatives}};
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
            let mode = 'both';
            let requests = 0;
            await page.route('**/api/map/address?**', route => route.fulfill({json: {data: {label: 'Đường Nguyễn Đáng'}}}));
            await page.route('**/api/map/route?**', route => { requests++; return route.fulfill({json: payload(route.request().url(), mode)}); });
            await page.goto('http://127.0.0.1:8080');
            await page.locator('#open-results').click();
            await page.locator('#open-services').click();
            await page.locator('[data-category="atm"]').click();
            await page.locator('.cp-result-open').first().dblclick();
            await page.locator('#detail-directions:not([disabled])').waitFor();
            assert.equal(await page.locator('#directions-panel').isVisible(), false);
            assert.equal(await page.locator('.cp-route-line').count(), 0);
            await page.locator('#detail-directions').click();
            await page.locator('#route-summary').waitFor();
            assert.equal(await page.locator('[data-route-choice]').count(), 2);
            assert.equal(await page.locator('[data-route-choice="0"]').getAttribute('aria-pressed'), 'true');
            assert.equal(await page.locator('.cp-route-line').count(), 1);
            assert.equal(await page.locator('.cp-route-alternative').count(), 1);
            assert.equal(await page.locator('.cp-route-alternative').getAttribute('stroke-dasharray'), '9 9');
            assert((await page.locator('#route-summary').textContent()).includes('4 phút'));
            await page.locator('[data-route-choice="1"]').click();
            assert((await page.locator('#route-summary').textContent()).includes('7 phút'));
            assert((await page.locator('#route-steps').textContent()).includes('Hẻm số 2'));
            assert.equal(await page.locator('[data-route-choice="1"]').getAttribute('aria-pressed'), 'true');
            await page.screenshot({path: `storage/app/route-alternatives-${width}.png`});
            const destination = await page.locator('#direction-destination').inputValue();
            const requestCount = requests;
            await page.locator('#toggle-directions-panel').click();
            assert.equal(await page.locator('#map-sidebar').isVisible(), false);
            assert.equal(await page.locator('.cp-route-line').count(), 1);
            const click = await page.locator('.cp-route-alternative').evaluate(path => {
                const point = path.getPointAtLength(path.getTotalLength() / 2);
                const screen = new DOMPoint(point.x, point.y).matrixTransform(path.getScreenCTM());
                return {x: screen.x, y: screen.y};
            });
            await page.mouse.click(click.x, click.y);
            assert.equal(await page.locator('[data-route-choice="0"]').getAttribute('aria-pressed'), 'true', 'Clicking dashed route selects it');
            assert.equal(await page.locator('#direction-destination').inputValue(), destination, 'Route click must not pick a new destination');
            assert.equal(requests, requestCount, 'Switching routes does not requery the provider');
            await page.locator('#toggle-directions-panel').click();
            assert(await page.locator('#direction-destination').isVisible());
            assert.equal(await page.locator('#direction-destination').inputValue(), destination);
            assert((await page.locator('#route-steps').textContent()).includes('Đường số 1'));
            assert.equal(await page.locator('[data-route-choice="0"]').getAttribute('aria-pressed'), 'true');
            for (mode of ['single', 'duplicate', 'invalid']) {
                await page.locator('#direction-search').click();
                await page.locator('#route-summary').waitFor();
                assert.equal(await page.locator('#route-options').isVisible(), false, mode);
                assert.equal(await page.locator('.cp-route-alternative').count(), 0, mode);
                assert.equal(await page.locator('.cp-route-line').count(), 1, mode);
            }
            await page.locator('#open-results').click();
            assert.equal(await page.locator('#map-sidebar').isVisible(), false);
            assert.equal(await page.locator('#toggle-directions-panel').isVisible(), false);
            await page.locator('#open-results').click();
            assert.equal(await page.locator('#direction-origin').inputValue(), 'Vị trí của bạn');
            assert.equal(await page.locator('#direction-destination').inputValue(), '');
            assert.equal(await page.locator('#route-panel').isVisible(), false);
            assert.equal(await page.locator('#direction-results').textContent(), '');
            assert.equal(await page.locator('.cp-position-origin:not(.cp-current-location),.cp-position-destination').count(), 0);
            assert.equal(await page.locator('.cp-route-line,.cp-route-alternative').count(), 0);
            assert.equal(await page.locator('#route-options').isVisible(), false);
            assert.deepEqual(errors, []);
            await context.close();
        }
        console.log('PASS: actual alternate selection by card/map, dashed style, matching directions, no destination changes, no extra requests, and single/duplicate/invalid fallbacks on desktop/mobile.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });


