'use strict';

const assert = require('node:assert/strict');
const controls = require('../src/maps/controls.js');

class Element {
    children = [];
    dataset = {};
    events = {};
    attrs = {};
    scrollTop = 0;
    style = {
        setProperty(key, value) { this[key] = value; },
        removeProperty(key) { delete this[key]; }
    };
    addEventListener(name, callback) { this.events[name] = callback; }
    fire(type, data) { this.events[type]({type, preventDefault() {}, ...data}); }
    setAttribute(name, value) { this.attrs[name] = value; }
    setPointerCapture(id) { this.captured = id; }
    focus() {}
    replaceChildren() { this.children = []; }
    appendChild(child) {
        if (this.children.length) this.children.at(-1).nextElementSibling = child;
        this.children.push(child);
        child.parentElement = this;
    }
}

global.document = {documentElement: {lang: 'en'}, createElement: () => new Element()};
const observers = new Map();
global.ResizeObserver = class {
    constructor(callback) { this.callback = callback; }
    observe(target) { observers.set(target, this.callback); }
    disconnect() { observers.clear(); }
};

const selected = 'b';
const map = {
    center: [12.12345, -1.56789], zoom: 16, selected,
    getCenter() { return this.center; },
    getZoom() { return this.zoom; },
    invalidateSize(options) {
        assert.equal(options.pan, false);
        this.center = [12, -2];
        this.zoom = 3;
    },
    setView(center, zoom, options) {
        this.center = center;
        this.zoom = zoom;
        assert.equal(options.animate, false);
    }
};
const container = new Element();
const disconnect = controls.observeMap(container, () => controls.resizeMap(map));
observers.get(container)();
assert.deepEqual(map.center, [12.12345, -1.56789]);
assert.equal(map.zoom, 16);
assert.equal(map.selected, selected);
disconnect();
assert.equal(observers.has(container), false);

const values = new Map();
global.localStorage = {getItem: key => values.get(key), setItem: (key, value) => values.set(key, value)};
const layout = (storageKey, unit) => {
    const area = new Element(), handle = new Element(), panel = new Element();
    area.clientWidth = 1000;
    panel.offsetWidth = 250;
    area.appendChild(handle);
    handle.ownerDocument = handle;
    const config = unit === '%' ? {minimum: 25, initial: 31, step: 5} : {minimum: 190, initial: null, step: 16};
    controls.bindDivider(handle, panel, {...config, unit, storageKey, variable: '--width', maximum: 60, label: 'Width'});
    return {area, handle};
};
const {area, handle} = layout('tile:1', '%');
const pointer = {pointerId: 7, button: 0, clientX: 640};
handle.fire('pointerdown', pointer);
handle.fire('pointermove', {...pointer, pointerId: 8, clientX: 340});
assert.equal(area.style['--width'], '31%');
handle.fire('pointermove', {...pointer, clientX: 490});
assert.equal(handle.attrs['aria-valuenow'], '46');
handle.fire('pointercancel', pointer);
assert.equal(area.style['--width'], '31%');
assert.equal(values.size, 0);
handle.fire('pointerdown', pointer);
handle.fire('pointermove', {...pointer, clientX: 490});
handle.fire('pointerup', pointer);
assert.equal(values.get('tile:1'), '46');
handle.fire('keydown', {key: 'ArrowRight'});
assert.equal(layout('tile:1', '%').area.style['--width'], '41%');
assert.equal(layout('tile:2', '%').area.style['--width'], '31%');
assert.equal(layout('view:1', '%').area.style['--width'], '31%');
handle.fire('keydown', {key: 'End'});
assert.equal(area.style['--width'], '60%');
handle.fire('dblclick');
assert.equal(values.get('tile:1'), '31');

const pixels = layout('view:2', 'px');
pixels.handle.fire('keydown', {key: 'ArrowLeft'});
assert.equal(pixels.area.style['--width'], '266px');
pixels.handle.fire('keydown', {key: 'End'});
pixels.area.clientWidth = 800;
observers.get(pixels.area)();
assert.equal(pixels.area.style['--width'], '480px');
assert.equal(values.get('view:2'), '600');
pixels.handle.fire('dblclick');
assert.equal(pixels.area.style['--width'], undefined);
assert.equal(values.get('view:2'), '0');
global.localStorage = null;
assert.doesNotThrow(() => layout('tile:1', '%').handle.fire('keydown', {key: 'Home'}));

assert.ok(controls.matchesFilters(['a', 'a'], ['online', 'online'], ['stale', 'stale']));
assert.ok(!controls.matchesFilters(['a', 'a'], ['offline', 'online'], ['stale', 'stale']));
assert.ok(!controls.matchesFilters(['a', 'a'], ['online', 'online'], ['current', 'missing']));
assert.ok(controls.matchesFilters(['', 'any'], ['online', 'online'], ['', 'missing']));
const choices = [['', 'All'], ['one', '<b>One</b>']];
const select = new Element(), group = new Element(), changes = [];
for (const control of [select, group]) {
    controls.bindFilter(control, {choices, label: 'Group', buttons: control === group, change: value => changes.push(value)});
    assert.equal(control.children[1].textContent, '<b>One</b>');
}
const original = select.children[1];
controls.syncChoices(select, choices, 'one');
assert.equal(select.children[1], original);
select.fire('change');
group.children[1].fire('click');
assert.deepEqual(changes, ['one', 'one']);
assert.equal(group.children[0].attrs['aria-pressed'], 'false');
assert.equal(group.children[1].attrs['aria-pressed'], 'true');

const list = new Element(), panel = new Element(), toggle = new Element(), reset = new Element();
const operations = [];
const order = controls.createOrder({
    list, panel, toggle, reset,
    labels: {sort: 'Sort', done: 'Done', reset: 'Reset', handle: 'Drag', up: 'Up', down: 'Down'},
    busy: () => false, render() {},
    move: (key, before) => operations.push([key, before]),
    restore: () => operations.push('reset')
});
assert.equal(reset.hidden, true);
toggle.fire('click');
assert.equal(order.active, true);
assert.equal(reset.hidden, false);
const keys = ['a', 'b', 'c'];
const rows = keys.map((key, index) => {
    const row = new Element();
    row.getBoundingClientRect = () => ({top: index * 80, height: 80});
    list.appendChild(row);
    order.append(row, keys, index);
    return row;
});
const [grip, up, down] = rows[0].children[0].children;
assert.equal(up.disabled, true);
assert.equal(rows[2].children[0].children[2].disabled, true);
down.fire('click');
assert.deepEqual(operations.pop(), ['a', 'c']);
rows[1].children[0].children[0].fire('keydown', {key: 'ArrowUp'});
assert.deepEqual(operations.pop(), ['b', 'a']);

let frame;
global.requestAnimationFrame = callback => { frame = callback; return 0; };
global.cancelAnimationFrame = () => { frame = null; };
panel.getBoundingClientRect = () => ({top: 0, bottom: 200, left: 0, right: 700, height: 200});
global.document.elementFromPoint = () => ({closest: () => rows[2]});
grip.fire('pointerdown', {...pointer, clientY: 10, pointerType: 'touch'});
grip.fire('pointermove', {...pointer, clientY: 196});
assert.equal(order.dragging, true);
assert.equal(rows[2].dataset.orderPlacement, 'before');
frame();
assert.ok(panel.scrollTop > 0);
grip.fire('pointerup', pointer);
assert.deepEqual(operations.pop(), ['a', 'c']);
assert.equal(order.dragging, false);
assert.equal(frame, null);
grip.fire('pointerdown', {...pointer, clientY: 10});
grip.fire('pointermove', {...pointer, clientY: 160});
grip.fire('lostpointercapture', pointer);
assert.equal(operations.length, 0);
grip.fire('dragstart', {dataTransfer: {setData(type, data) { assert.equal(data, 'reorder'); }}});
rows[2].fire('drop', {...pointer, clientY: 220});
assert.deepEqual(operations.pop(), ['a', '']);
reset.fire('click');
assert.equal(operations.pop(), 'reset');
toggle.fire('click');
assert.equal(panel.dataset.sort, 'false');

console.log('Map resize, divider, filters, keyboard, touch, drag auto-scroll and reset passed.');
