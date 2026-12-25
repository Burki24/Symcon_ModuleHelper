'use strict';

const assert = require('node:assert/strict');
const {markerLayout, labelPosition, applyMarkerColor} = require('../src/maps/markers.js');

const size = {x: 480, y: 320};
const point = (id, x, y) => ({id, point: {x, y}});
const stack = (count, x = 170, y = 110) => Array.from({length: count}, (_, i) => point(String(i), x, y));
const excludes = (a, b) => a.right <= b.left || a.left >= b.right || a.bottom <= b.top || a.top >= b.bottom;
const checkLayout = (layout, viewport, count, diameter, controls = []) => {
    const occupied = [...controls];
    assert.equal(layout.displaced.size, count);
    assert.equal(layout.badges.length, 0);
    for (const {x, y} of layout.displaced.values()) {
        const half = diameter / 2;
        const rect = {left: x - half, top: y - half, right: x + half, bottom: y + half};
        assert.ok(rect.left >= 0 && rect.top >= 0 && rect.right <= viewport.x && rect.bottom <= viewport.y);
        assert.ok(occupied.every(other => excludes(rect, other)));
        occupied.push(rect);
    }
};

const single = markerLayout(stack(1), size, 22);
assert.equal(single.displaced.size, 0);
assert.deepEqual(single.badges, []);
const identical = stack(6);
const before = structuredClone(identical);
const fan = markerLayout(identical, size, 24);
checkLayout(fan, size, 6, 24);
assert.deepEqual(identical, before);
const radii = Array.from(fan.displaced.values(), p => Math.hypot(p.x - 170, p.y - 110));
assert.ok(Math.max(...radii) - Math.min(...radii) < 1, 'Round layout is preferred before the grid fallback');

const tiny = {x: 60, y: 80};
const grouped = markerLayout(identical, tiny, 24);
assert.equal(grouped.badges.length, 0, 'Distant offscreen groups must stay outside the map');
const compact = stack(200, 30, 40);
const badge = markerLayout(compact, tiny, 24);
assert.deepEqual(badge.badges[0].members, compact);
assert.equal(badge.displaced.size, 0);
assert.equal(markerLayout(compact, {x: 0, y: 0}, 24).badges.length, 0);
checkLayout(markerLayout(compact, {x: 1024, y: 600}, 24), {x: 1024, y: 600}, 200, 24);

const controls = [
    {left: 430, right: 475, top: 5, bottom: 86},
    {left: 100, right: 480, top: 290, bottom: 320}
];
for (const [x, y] of [[0, 0], [479, 1], [1, 319], [480, 320]]) {
    checkLayout(markerLayout(stack(4, x, y), size, 36, controls), size, 4, 36, controls);
}
const dense = markerLayout(stack(300, 450, 300), size, 60, controls);
const center = dense.badges[0].center;
assert.ok(center.y + 15 <= 290, 'The badge clears the credit line');

// Zoom and motion affect projected coordinates independently of identity or order.
const project = scale => [point('a', 100, 120), point('b', 100 + 18 * scale, 120), point('c', 100 + 36 * scale, 120)];
checkLayout(markerLayout(project(1), size, 22), size, 3, 22);
assert.equal(markerLayout(project(2), size, 22).displaced.size, 0);
const moved = project(1);
moved[1].point.y += 120;
assert.equal(markerLayout(moved, size, 22).displaced.size, 0);
assert.equal(markerLayout(project(1), size, 22).displaced.size, 3);

const obstacles = [...fan.obstacles];
const first = labelPosition(identical[0].point, size, 88, 22, obstacles);
const second = labelPosition(identical[0].point, size, 88, 22, obstacles);
assert.ok(first && second);
assert.equal(obstacles.length, 3);
assert.ok(obstacles.every((a, i) => obstacles.slice(i + 1).every(b => excludes(a, b))));
assert.equal(labelPosition({x: 30, y: 40}, tiny, 120, 25, []), null);
assert.equal(labelPosition({x: -50, y: 40}, size, 80, 22, []), null);

const style = new Map();
const node = {classList: {toggle(name, on) { node.custom = on; }},
    style: {setProperty: style.set.bind(style), removeProperty: style.delete.bind(style)}};
for (const [value, expected] of [[0, '#000000'], [0xffffff, '#ffffff'], ['#112233', '#112233'], [-1], ['url(test)']]) {
    applyMarkerColor(node, value);
    assert.equal(style.get('--object-marker-color'), expected);
    assert.equal(node.custom, Boolean(expected));
}
console.log('Map marker groups, controls, edge placement, zoom, movement, colors and zone collisions passed.');
