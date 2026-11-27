const {chromium} = require(process.env.STARTMAP_PLAYWRIGHT);
const assert = require('node:assert/strict');

(async () => {
    const browser = await chromium.launch({headless: true, executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe'});
    try {
        for (const width of [1440, 390]) {
            const context = await browser.newContext({viewport: {width, height: 960}, isMobile: width === 390,
                hasTouch: width === 390, permissions: ['geolocation'], geolocation: {latitude: 9.934, longitude: 106.345, accuracy: 20}});
            await context.addInitScript(() => {
                let leaflet;
                Object.defineProperty(window, 'L', {configurable: true, get: () => leaflet, set(value) {
                    leaflet = value;
                    const create = value.map;
                    value.map = (...args) => { const map = create(...args); window.__rotationTestMap = map; return map; };
                }});
            });
            const page = await context.newPage();
            const errors = [];
            page.on('pageerror', error => errors.push(error.message));
            let addressQuery;
            await page.route('**/api/map/address?**', route => {
                addressQuery = new URL(route.request().url()).searchParams;
                return route.fulfill({json: {data: {label: 'Đường Nguyễn Đáng'}}});
            });
            await page.route('**/api/map/route?**', route => {
                const query = new URL(route.request().url()).searchParams;
                const from = [+query.get('from_lng'), +query.get('from_lat')];
                const to = [+query.get('to_lng'), +query.get('to_lat')];
                return route.fulfill({json: {data: {profile: 'motor_scooter', distance: 1400, duration: 250,
                    geometry: {type: 'LineString', coordinates: [from, to]}, steps: []}}});
            });
            await page.goto('http://127.0.0.1:8080');
            await page.locator('#map-rotate-left').waitFor();
            assert.equal(await page.locator('.leaflet-control-zoom, .leaflet-control-rotate').count(), 0);
            await page.locator('#map-rotate-right').click();
            await page.waitForFunction(() => Math.abs(window.__rotationTestMap.getBearing() - 30) < 0.01);
            assert.equal(await page.locator('#map-bearing, #map-north').count(), 0);
            await page.evaluate(() => { for (let i = 0; i < 5; i++) document.getElementById('map-rotate-right').click(); });
            await page.waitForFunction(() => Math.abs(window.__rotationTestMap.getBearing() - 180) < 0.01);
            const beforeZoom = await page.evaluate(() => window.__rotationTestMap.getZoom());
            if (width === 1440) {
                await page.mouse.move(900, 350);
                await page.mouse.wheel(0, -400);
            } else {
                const cdp = await context.newCDPSession(page);
                await cdp.send('Input.dispatchTouchEvent', {type: 'touchStart', touchPoints: [{x: 145, y: 300}, {x: 245, y: 300}]});
                for (let step = 1; step <= 6; step++) {
                    await cdp.send('Input.dispatchTouchEvent', {type: 'touchMove', touchPoints: [{x: 145 - step * 10, y: 300}, {x: 245 + step * 10, y: 300}]});
                    await page.waitForTimeout(30);
                }
                await cdp.send('Input.dispatchTouchEvent', {type: 'touchEnd', touchPoints: []});
            }
            await page.waitForFunction(zoom => window.__rotationTestMap.getZoom() !== zoom, beforeZoom);
            assert(Math.abs(await page.evaluate(() => window.__rotationTestMap.getBearing()) - 180) < 1);
            await page.evaluate(() => { for (let i = 0; i < 6; i++) document.getElementById('map-rotate-left').click(); });
            await page.waitForFunction(() => Math.abs(window.__rotationTestMap.getBearing()) < 0.01);
            await page.emulateMedia({reducedMotion: 'reduce'});
            await page.locator('#map-rotate-right').click();
            await page.locator('#map-rotate-right').click();
            assert(Math.abs(await page.evaluate(() => window.__rotationTestMap.getBearing()) - 60) < 0.01);
            const locate = await page.locator('#locate-me').boundingBox();
            const compass = await page.locator('.cp-map-rotation').boundingBox();
            assert(locate.y + locate.height <= compass.y, 'Location and compass do not overlap');
            await page.screenshot({path: `storage/app/map-rotation-${width}.png`});
            await page.locator('#open-results').click();
            await page.locator('#open-services').click();
            await page.locator('[data-category="atm"]').click();
            await page.locator('.cp-place-name').first().click();
            await page.locator('#route-summary').waitFor();
            assert(Math.abs(await page.evaluate(() => window.__rotationTestMap.getBearing()) - 60) < 0.01, 'Geolocation and route fitting preserve rotation');
            const roundTrip = await page.evaluate(() => {
                const map = window.__rotationTestMap;
                const point = L.latLng(9.934, 106.345);
                const result = map.containerPointToLatLng(map.latLngToContainerPoint(point));
                return Math.abs(result.lat - point.lat) + Math.abs(result.lng - point.lng);
            });
            assert(roundTrip < 0.00002, 'Projection is correct when rotated');
            if (width === 1440) {
                const expected = await page.evaluate(() => {
                    const point = window.__rotationTestMap.containerPointToLatLng([1050, 280]);
                    return {lat: point.lat, lng: point.lng};
                });
                addressQuery = null;
                await page.locator('#map').click({position: {x: 1050, y: 280}});
                await page.waitForFunction(() => document.getElementById('direction-destination').value === 'Đường Nguyễn Đáng');
                assert(addressQuery);
                assert(Math.abs(+addressQuery.get('lat') - expected.lat) < 0.00002);
                assert(Math.abs(+addressQuery.get('lng') - expected.lng) < 0.00002);
            }
            await page.locator('#route-summary').waitFor();
            await page.locator('#open-results').click();
            assert.equal(await page.locator('.cp-route-line').count(), 1);
            await page.locator('#map-north').click();
            assert.equal(await page.evaluate(() => window.__rotationTestMap.getBearing()), 0);
            assert.deepEqual(errors, []);
            await context.close();
        }
        console.log('PASS: rotation/reset/rapid clicks, wheel and pinch zoom, controls, route/geolocation and picking accurate coordinates at 60 degrees on desktop/mobile.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
