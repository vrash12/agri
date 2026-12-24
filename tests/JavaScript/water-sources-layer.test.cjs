const test = require('node:test');
const assert = require('node:assert/strict');
const layer = require('../../public/js/water-sources-layer.js');
const form = require('../../public/js/water-source-form.js');

const source = {id: 1, name: '<img src=x onerror=alert(1)> Dam', type: 'small_diversion_dam', type_label: 'Small diversion dam',
  status: 'not_functional', status_label: 'Not functional', serving: false, barangay: 'Centro', municipality: 'Town A',
  lat: 15, lng: 120.5, service_area_ha: 460.1234, service_area: [[[[14.99, 120.49], [14.99, 120.51], [15.01, 120.51]]]]};
const ok = (sources = [source]) => ({ok: true, json: async () => ({sources, total: sources.length, truncated: false, areas_truncated: false})});

function fakeDocument() {
  const make = tag => ({tag, children: [], attributes: {}, textContent: '', className: '',
    appendChild(child) { this.children.push(child); return child; }, setAttribute(k, v) { this.attributes[k] = String(v); },
    addEventListener() {}, set innerHTML(_) { throw new Error('innerHTML must not be used'); }});
  return {createElement: make, createElementNS: (_, tag) => make(tag)};
}
const texts = node => [node.textContent, ...node.children.flatMap(texts)].filter(Boolean);

test('nothing is requested until switched on, then one bounded request is reused', async () => {
  let calls = 0;
  const model = layer.create({url: '/water-sources/map', fetch: async () => { calls++; return ok(); }, onChange: () => {}});
  assert.equal(model.state.status, 'off');
  assert.equal(calls, 0);
  await model.load(true);
  await model.load(true);
  assert.equal(calls, 1);
  assert.equal(model.state.status, 'ready');
  assert.deepEqual(model.state.sources[0].areas[0][0][0], {lat: 14.99, lng: 120.49});
});

test('switching off while a request is pending ignores the late response', async () => {
  let release;
  const model = layer.create({url: '/m', fetch: () => new Promise(resolve => { release = resolve; }), onChange: () => {}});
  const pending = model.load(true);
  await model.load(false);
  release(ok());
  await pending;
  assert.equal(model.state.status, 'off');
  assert.deepEqual(model.state.sources, []);
});

test('invalid coordinates, duplicates and oversized responses fail closed', async () => {
  const bad = [[{...source, lat: 45}], [source, source], Array.from({length: 501}, (_, i) => ({...source, id: i + 1}))];
  for (const sources of bad) {
    const model = layer.create({url: '/m', fetch: async () => ok(sources), onChange: () => {}});
    await model.load(true);
    assert.equal(model.state.status, 'error');
    assert.deepEqual(model.state.sources, []);
  }
  const denied = layer.create({url: '/m', fetch: async () => ({ok: false, status: 429}), onChange: () => {}});
  await denied.load(true);
  assert.match(denied.state.error, /Too many/);
});

test('information card text is set as plain text only', () => {
  const [normalized] = layer.validate({sources: [source]});
  const card = layer.renderCard(fakeDocument(), normalized, () => {});
  const all = texts(card);
  assert.ok(all.includes('<img src=x onerror=alert(1)> Dam'));
  assert.ok(all.includes('460.12 ha'));
  assert.ok(all.some(text => text.includes('not currently serving')));
  assert.match(layer.statusText({status: 'ready', sources: [normalized], total: 600, truncated: true}), /first 1 of 600/);
});

test('form helpers detect crossing outlines and build closed GeoJSON rings', () => {
  const square = [{lat: 15, lng: 120}, {lat: 15, lng: 120.01}, {lat: 15.01, lng: 120.01}, {lat: 15.01, lng: 120}];
  const bowtie = [{lat: 15, lng: 120}, {lat: 15.01, lng: 120.01}, {lat: 15, lng: 120.01}, {lat: 15.01, lng: 120}];
  assert.equal(form.ringSelfIntersects(square), false);
  assert.equal(form.ringSelfIntersects(bowtie), true);
  const geometry = form.toGeoJson(square);
  assert.equal(geometry.type, 'Polygon');
  assert.deepEqual(geometry.coordinates[0][0], geometry.coordinates[0][4]);
  assert.ok(form.areaHectares(square) > 100 && form.areaHectares(square) < 130);
  assert.equal(form.parseServiceArea(JSON.stringify(geometry))[0].length, 4);
  assert.deepEqual(form.parseServiceArea('{not json'), []);
  assert.equal(form.withinBounds(35, 139, {min_lat: 4, max_lat: 21.5, min_lng: 116, max_lng: 127}), false);
});
