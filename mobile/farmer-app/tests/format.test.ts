import { test } from 'node:test';
import assert from 'node:assert/strict';
import { areaSummary, greeting, groupByYear, initials, keepUnit, recordYear } from '../src/lib/format.ts';

test('a figure stays on one line with its unit, other text is untouched', () => {
  assert.equal(keepUnit('2.25 ha'), '2.25 ha');
  assert.equal(keepUnit('6,100 kg'), '6,100 kg');
  assert.equal(keepUnit('Not recorded'), 'Not recorded');
  assert.equal(keepUnit('2'), '2');
});

test('greeting follows the device clock', () => {
  const at = (hour: number) => greeting(new Date(2026, 11, 7, hour, 30));
  assert.equal(at(6), 'Good morning');
  assert.equal(at(11), 'Good morning');
  assert.equal(at(12), 'Good afternoon');
  assert.equal(at(17), 'Good afternoon');
  assert.equal(at(18), 'Good evening');
  assert.equal(at(2), 'Good evening');
});

test('initials use the first and last recorded names and skip suffixes', () => {
  assert.equal(initials('ROSEMARIE GABUYA ABAD'), 'RA');
  assert.equal(initials('juan dela cruz jr.'), 'JC');
  assert.equal(initials('Ñora Santos III'), 'ÑS');
  assert.equal(initials('Alex Santos · Sample farmer'), 'AS');
  assert.equal(initials('Maria'), 'M');
  assert.equal(initials('Name not recorded'), null);
  assert.equal(initials('   '), null);
  assert.equal(initials('123 456'), null);
});

test('record years come only from well-formed dates', () => {
  assert.equal(recordYear('2026-11-18'), 2026);
  assert.equal(recordYear('2025-06-01T00:00:00Z'), 2025);
  assert.equal(recordYear(null), null);
  assert.equal(recordYear('18/11/2026'), null);
});

test('year groups keep the server order and separate rows without a year', () => {
  const rows = [{ id: 1, y: 2026 }, { id: 2, y: null }, { id: 3, y: 2026 }, { id: 4, y: 2025 }];
  const groups = groupByYear(rows, row => row.y);
  assert.deepEqual(groups.map(group => [group.label, group.rows.map(row => row.id)]), [['2026', [1, 3]], ['Year not recorded', [2]], ['2025', [4]]]);
  assert.deepEqual(groupByYear([], () => 2026), []);
});

test('area totals count only recorded areas and never turn unknown into zero', () => {
  assert.deepEqual(areaSummary([1.5, 0.75, null]), { total: 2.25, known: 2 });
  assert.deepEqual(areaSummary([null, null]), { total: null, known: 0 });
  assert.deepEqual(areaSummary([0.1, 0.2]), { total: 0.3, known: 2 });
  assert.deepEqual(areaSummary([Number.NaN, 2]), { total: 2, known: 1 });
});
