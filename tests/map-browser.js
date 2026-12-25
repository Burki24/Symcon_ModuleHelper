'use strict';

// Shared optional test driver. Run each consumer's tests/map-browser.js with
// Playwright on NODE_PATH. All requests are fulfilled in memory or rejected.
const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const origin = 'https://maps.test';
const sizes = [[360, 640], [600, 400], [800, 480], [1024, 600], [1280, 800], [1920, 1080]];

function move(items, id, before, key = item => item) {
    const moved = items.find(item => key(item) === id);
    const remaining = items.filter(item => item !== moved);
    const target = before ? remaining.findIndex(item => key(item) === before) : remaining.length;
    assert.ok(moved && target >= 0, 'Unknown move in the order request');
    remaining.splice(target, 0, moved);
    return remaining;
}

async function setup(page, adapter, fixture, mode, scheme, errors) {
    const {options, frame} = fixture;
    const endpoint = options.page.slice(0, -'/page'.length);
    const renderer = fs.readFileSync(path.join(adapter.root, 'libs/helper/maps/vendor/maplibre-gl.js'));
    const tile = mode === 'tile';
    const raw = tile ? /window\.SymconVisualization = (.+);<\/script>/.exec(fixture.tile)[1] : fixture.state;
    const initial = JSON.parse(raw);
    const state = adapter.prepare ? adapter.prepare(tile ? initial.state : initial) : initial;
    const html = tile && adapter.prepare
        ? fixture.tile.replace(raw, () => JSON.stringify(initial).replaceAll('<', '\\u003c'))
        : tile ? fixture.tile : fixture.page;
    // Observe real Leaflet events without replacing its zoom or projection methods.
    const document = html.replace(/^(?=\s*(?:const )?map = (?:global\.)?L\.map\('map',)/m,
        'L.Map.addInitHook(function () { window.probeMap = this; });\n');
    assert.notEqual(document.length, html.length, 'Leaflet map registration missing');
    const host = '<!doctype html><style>body{margin:0}iframe{display:block;width:100vw;height:100vh;border:0}</style><iframe src="/output"></iframe>';
    const style = {version: 8, sources: {}, layers: [{id: 'background', type: 'background',
        paint: {'background-color': scheme === 'dark' ? '#223545' : '#e0ebe7'}}]};
    await page.route('**/*', route => {
        const request = route.request();
        const url = new URL(request.url());
        if (url.origin === 'https://tiles.openfreemap.org' && url.pathname.startsWith('/styles/')) {
            return route.fulfill({json: style, headers: {'Access-Control-Allow-Origin': '*'}});
        }
        if (url.origin === origin) {
            const html = body => route.fulfill({contentType: 'text/html; charset=utf-8', body});
            if (url.pathname === '/') return html(host);
            if (url.pathname === '/output') return html(tile ? document : frame);
            if (url.pathname === options.page) return html(document);
            if (url.pathname === endpoint + '/assets/maplibre-gl.js') return route.fulfill({contentType: 'application/javascript', body: renderer});
            if (!tile && request.headers()[adapter.tokenHeader] === options.token) {
                if (url.pathname === endpoint + adapter.stateSuffix) return route.fulfill({json: state});
                if (url.pathname === endpoint + '/order' && request.method() === 'POST') {
                    return route.fulfill({json: adapter.order(state, request.postDataJSON(), move)});
                }
            }
        }
        errors.push('Rejected unexpected request to ' + url.origin);
        return route.abort();
    });
    if (tile) {
        await page.exposeFunction('saveOrder', operation => {
            adapter.order(state, operation, move);
            return state;
        });
    }
    await page.addInitScript(action => {
        if (action) window.requestAction = async (id, value) => {
            if (id === action) window.handleMessage(await window.saveOrder(JSON.parse(value)));
        };
        window.wheelCounts = {map: 0, list: 0};
        addEventListener('wheel', event => {
            if (!event.isTrusted) return;
            if (event.target.closest('aside')) wheelCounts.list++;
            if (event.target.closest('#map')) wheelCounts.map++;
        }, {capture: true, passive: true});
    }, tile ? adapter.orderAction : null);
    await page.goto(origin);
    const matches = frame => frame.url().startsWith(origin + (tile ? '/output' : options.page));
    const inner = page.frames().find(matches) || await page.waitForEvent('framenavigated', {predicate: matches});
    assert.ok(inner, 'Map document missing');
    await inner.locator('#map[data-map-theme] canvas').first().waitFor();
    assert.equal(await inner.locator('#map').getAttribute('data-map-theme'), scheme);
    await inner.locator(adapter.row).first().waitFor();
    return {inner, state};
}

async function geometry(frame, width, height, mode) {
    await frame.waitForFunction(([w, h]) => {
        const map = document.querySelector('#map');
        const size = probeMap.getSize();
        return innerWidth === w && innerHeight === h && map.clientWidth === size.x && map.clientHeight === size.y;
    }, [width, height]);
    await frame.locator('#fit').click();
    await frame.evaluate(async () => { await document.fonts.ready; });
    await frame.waitForFunction(() => !document.querySelector('.leaflet-zoom-anim'));
    const result = await frame.evaluate(() => {
        const map = document.querySelector('#map').getBoundingClientRect();
        const list = document.querySelector('aside').getBoundingClientRect();
        return {
            visible: [map, list].every(box => box.width >= 70 && box.height >= 65 && box.left >= 0 && box.top >= 0
                && box.right <= innerWidth + 1 && box.bottom <= innerHeight + 1),
            separated: list.left >= map.right || list.top >= map.bottom,
            width: document.documentElement.scrollWidth,
            map: [map.width, map.height], list: [list.width, list.height]
        };
    });
    assert.ok(result.visible && result.separated && result.width <= width, JSON.stringify(result));
    const overlays = await frame.evaluate(() => {
        const rects = selector => [...document.querySelectorAll(selector)]
            .filter(node => node.checkVisibility({visibilityProperty: true}))
            .map(node => node.getBoundingClientRect());
        const icons = rects('.location-marker:not([hidden]), .location-marker-group');
        const labels = rects('.location-zone-label');
        const links = rects('.location-marker-link');
        const map = document.querySelector('#map').getBoundingClientRect();
        const occupied = rects('.leaflet-control');
        for (const rect of [...icons, ...labels]) {
            if (rect.left < map.left || rect.top < map.top || rect.right > map.right || rect.bottom > map.bottom) {
                throw Error('Map overlay clipped');
            }
            if (occupied.some(other => other.left < rect.right && other.right > rect.left
                && other.top < rect.bottom && other.bottom > rect.top)) throw Error('Map overlay collision');
            if (labels.includes(rect) && links.some(line => line.left < rect.right && line.right > rect.left
                && line.top < rect.bottom && line.bottom > rect.top)) throw Error('Label intersects a marker link');
            occupied.push(rect);
        }
        return {icons: icons.length, labels: labels.length, links: links.length, size: icons[0]?.width};
    });
    assert.ok(overlays.icons > 0);
    if (width >= 1280) {
        assert.ok(overlays.links >= 3 && overlays.labels === 2, 'Expected a fan with two unobstructed zone labels');
        assert.equal(overlays.size, mode === 'tile' ? 34 : 26, 'Unexpected marker diameter');
    }
}

async function wheels(page, frame) {
    const zoom = () => frame.evaluate(() => probeMap.getZoom());
    const before = await zoom();
    const counts = await frame.evaluate(() => ({...wheelCounts}));
    const scroll = () => frame.locator('aside').evaluate(node => node.scrollTop);
    await frame.locator('aside').evaluate(node => { node.scrollTop = 0; });
    for (const [region, delta, expected] of [['aside', 120, 1], ['aside', -120, 0], ['#map', -120, 1], ['#map', 120, 0]]) {
        const box = await frame.locator(region).boundingBox();
        await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
        await page.mouse.wheel(0, delta);
        if (region === 'aside') {
            await frame.waitForFunction(moved => (document.querySelector('aside').scrollTop > 0) === moved, Boolean(expected));
            assert.equal(await zoom(), before);
        } else {
            await frame.waitForFunction(increased => (probeMap.getZoom() > increased.zoom) === increased.expected
                && !document.querySelector('.leaflet-zoom-anim'), {zoom: before, expected: Boolean(expected)});
            assert.equal(await scroll(), 0);
        }
    }
    const after = await frame.evaluate(() => wheelCounts);
    assert.ok(after.list >= counts.list + 2 && after.map >= counts.map + 2, 'Missing trusted wheel events');
}

async function divider(page, frame) {
    const handle = frame.locator('[role="separator"]');
    const width = () => frame.locator('aside').evaluate(node => node.offsetWidth);
    const before = await width();
    await handle.press('ArrowLeft');
    assert.ok(await width() > before);
    const box = await handle.boundingBox();
    await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
    await page.mouse.down();
    await page.mouse.move(box.x - 55, box.y + box.height / 2, {steps: 6});
    await page.mouse.up();
    assert.ok(await width() > before + 40);
    await handle.dblclick();
    assert.equal(await width(), before);
    await touchDrag(page, handle, (x, y) => [x - 55, y], async () => {
        await frame.waitForFunction(old => document.querySelector('aside').offsetWidth > old + 25, before);
    });
    await handle.dblclick();
    assert.equal(await width(), before);
}

async function touchDrag(page, handle, destination, check, cancel = false) {
    const cdp = await page.context().newCDPSession(page);
    try {
        const box = await handle.boundingBox();
        const x = box.x + box.width / 2, y = box.y + box.height / 2;
        const [endX, endY] = destination(x, y);
        const dispatch = (type, touchPoints) => cdp.send('Input.dispatchTouchEvent', {type, touchPoints});
        await dispatch('touchStart', [{x, y}]);
        await dispatch('touchMove', [{x: endX, y: endY}]);
        await check();
        await dispatch(cancel ? 'touchCancel' : 'touchEnd', []);
    } finally { await cdp.detach(); }
}

async function reorder(page, frame, adapter) {
    const ids = () => frame.locator(adapter.row).evaluateAll(rows => rows.map(row => row.dataset.id));
    const first = id => frame.waitForFunction(([row, expected]) => document.querySelector(row)?.dataset.id === expected, [adapter.row, id]);
    const original = await ids();
    await frame.locator(adapter.sort).click();
    const control = key => frame.locator('[data-order-control="' + key + '"]');
    await control('down').first().click();
    await first(original[1]);
    await control('handle').first().press('ArrowDown');
    await first(original[0]);
    await control('handle').first().dragTo(frame.locator(adapter.row).nth(2));
    await first(original[1]);
    await frame.locator('#reset-order').click();
    await first(original[0]);
    assert.deepEqual(await ids(), original, 'Reset must restore the original ordering');
    const panel = await frame.locator('aside').boundingBox();
    await frame.locator('aside').evaluate(node => { node.scrollTop = 0; });
    await touchDrag(page, control('handle').first(), () => [panel.x + panel.width / 2, panel.y + panel.height - 18],
        () => frame.waitForFunction(() => document.querySelector('aside').scrollTop > 40), true);
    assert.deepEqual(await ids(), original, 'Cancelling touch auto-scroll must leave the order intact');
    await frame.locator(adapter.sort).click();
}

async function group(frame, adapter) {
    // Force a compact map independently of the test host's toolbar and fonts.
    const map = frame.locator('#map');
    await map.evaluate(node => { node.style.width = '200px'; node.style.height = '160px'; });
    await frame.waitForFunction(() => probeMap.getSize().x <= 200);
    await frame.locator('#fit').click();
    const badge = frame.locator('.location-marker-group').first();
    await badge.click();
    const choice = frame.locator('.marker-group-list button').first();
    const name = await choice.innerText();
    await choice.click();
    const selected = frame.locator(adapter.row + '[aria-pressed=true]');
    assert.ok((await selected.innerText()).includes(name));
    await map.evaluate(node => { node.style.width = ''; node.style.height = ''; });
    await frame.waitForFunction(() => probeMap.getSize().x > 500);
    await frame.locator('#fit').click();
    assert.ok((await selected.innerText()).includes(name));
}

async function update(frame, adapter, mode, state) {
    await frame.locator(adapter.row).filter({hasText: 'Test 00'}).click();
    const view = () => frame.evaluate(() => [probeMap.getCenter().lat, probeMap.getCenter().lng, probeMap.getZoom(),
        document.querySelector('aside button[data-id][aria-pressed=true]')?.dataset.id]);
    const before = await view();
    const item = adapter.items(state).find(item => item.id === before[3]);
    assert.ok(item, 'Device selection missing');
    item.location.latitude += 0.003;
    item.name = 'Moved device';
    const zones = (state.state || state).zones;
    assert.equal(zones.length, 2);
    zones[0].hidden = true;
    zones[1].name = 'Renamed zone';
    if (mode === 'tile') await frame.evaluate(snapshot => window.handleMessage(snapshot), state);
    else await frame.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));
    await frame.locator(adapter.row).filter({hasText: item.name}).waitFor();
    // Leaflet removes fading tooltip nodes after the transition.
    await frame.waitForFunction(() => document.querySelectorAll('.location-zone-label').length === 1);
    assert.deepEqual(await frame.locator('.location-zone-label').allTextContents(), ['Renamed zone']);
    assert.equal(await frame.locator('.location-zone').count(), 1);
    assert.deepEqual(await view(), before, 'Updating a selected object must preserve the camera and selection');
}

async function exercise(browser, adapter, fixture, mode, scheme, visit) {
    const page = await browser.newPage({colorScheme: scheme, serviceWorkers: 'block', hasTouch: true});
    page.setDefaultTimeout(7500);
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    try {
        const {inner, state} = await setup(page, adapter, fixture, mode, scheme, errors);
        for (const [width, height] of sizes) {
            await page.setViewportSize({width, height});
            await geometry(inner, width, height, mode);
            if (visit) await visit(page, {mode, scheme, width, height});
            await wheels(page, inner);
            if (width === 1024) await divider(page, inner);
            console.log(mode, scheme, width, height, 'geometry + wheel passed');
        }
        await adapter.filter(inner, mode, state);
        await reorder(page, inner, adapter);
        await group(inner, adapter);
        await update(inner, adapter, mode, state);
        console.log(mode, scheme, 'filters + sorting + update passed');
    } finally {
        await page.close();
        assert.deepEqual(errors, [], 'Browser errors or unexpected network requests');
    }
}

module.exports = async function run(adapter, visit) {
    const browser = await chromium.launch({args: ['--enable-unsafe-swiftshader']});
    try {
        console.log('Offline map regression in Chromium', browser.version());
        for (const scheme of ['light', 'dark']) {
            const args = scheme === 'dark' ? [...adapter.php, '--dark-fixture'] : adapter.php;
            const fixture = JSON.parse(execFileSync('php', args, {cwd: adapter.root, maxBuffer: 8 * 1024 * 1024}));
            for (const mode of ['tile', 'ipsview']) await exercise(browser, adapter, fixture, mode, scheme, visit);
        }
    } finally {
        await browser.close();
    }
};
