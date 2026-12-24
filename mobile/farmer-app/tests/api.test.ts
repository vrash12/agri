import { afterEach, test } from 'node:test';
import assert from 'node:assert/strict';
import { z } from 'zod';
import { ApiError, apiRequest, area, normalizeApiBase, quantity } from '../src/lib/api.ts';
import { dashboardSchema, loginSchema, pageSchema, parcelSchema } from '../src/lib/contracts.ts';

const originalFetch = globalThis.fetch;
afterEach(() => { globalThis.fetch = originalFetch; });

test('server URL accepts central API only, with HTTP confined to local development', () => {
  assert.equal(normalizeApiBase('https://example.test/api/farmer-mobile/', false), 'https://example.test/api/farmer-mobile');
  assert.equal(normalizeApiBase('http://192.168.1.2:8000/api/farmer-mobile', true), 'http://192.168.1.2:8000/api/farmer-mobile');
  for (const url of ['http://example.test/api/farmer-mobile', 'https://user:password@example.test/api/farmer-mobile', 'https://example.test/api/farmer-mobile?token=private', 'https://example.test/api/farmer-mobile#test', 'https://example.test/api/user', 'file:///api/farmer-mobile']) {
    assert.equal(normalizeApiBase(url, true), null);
  }
  assert.equal(normalizeApiBase('http://127.0.0.1:8000/api/farmer-mobile', false), null);
  assert.equal(normalizeApiBase('', false), null);
});

test('credentials go in headers and POST body, with cookies and redirects disabled', async () => {
  let observed = false;
  globalThis.fetch = async (url, options) => {
    observed = true;
    assert.equal(url, 'https://example.test/api/farmer-mobile/profile');
    assert.equal(options?.credentials, 'omit'); assert.equal(options?.redirect, 'error'); assert.equal(options?.cache, 'no-store');
    assert.equal((options?.headers as Record<string, string>).Authorization, 'Bearer synthetic-token');
    return new Response(JSON.stringify({ name: 'Sample', private_field: 'discard this' }), { status: 200 });
  };
  const result = await apiRequest('https://example.test/api/farmer-mobile', '/profile', z.object({ name: z.string() }), { token: 'synthetic-token' });
  assert.deepEqual(result, { name: 'Sample' }); assert.ok(observed);
});

test('arbitrary endpoints cannot receive a bearer token', async () => {
  globalThis.fetch = async () => { throw new Error('Network must not be reached'); };
  for (const path of ['https://elsewhere.test/profile', '//elsewhere.test/profile', '/../user', '/profile?token=x', '/parcels?page=-1']) {
    await assert.rejects(apiRequest('https://example.test/api/farmer-mobile', path, z.object({}), { token: 'private' }), /unavailable/);
  }
});

test('401 remains identifiable and remote error details are never displayed', async () => {
  globalThis.fetch = async () => new Response(JSON.stringify({ message: 'Internal SQL and private data' }), { status: 401 });
  await assert.rejects(apiRequest('https://example.test/api/farmer-mobile', '/profile', z.object({})), (error: unknown) => error instanceof ApiError && error.status === 401 && !error.message.includes('SQL'));
});

test('invalid JSON or incompatible response fails without pretending data is available', async () => {
  globalThis.fetch = async () => new Response(JSON.stringify({ totals: { parcels: 'unverified' } }), { status: 200 });
  await assert.rejects(apiRequest('https://example.test/api/farmer-mobile', '/dashboard', dashboardSchema), /unsupported response/);
  assert.equal(loginSchema.safeParse({ token: 'not-a-token', expires_at: 'now', token_type: 'Bearer' }).success, false);
  assert.equal(pageSchema(parcelSchema).safeParse({ data: Array(16).fill({ id: 1, name: 'Sample', area_ha: null, crops: [] }), page: 1, next_page: null, crop_year: 2026, as_of: '2026-11-25' }).success, false);
});

test('cancelling an in-flight request aborts the transport', async () => {
  const caller = new AbortController();
  globalThis.fetch = async (_url, options) => new Promise((_resolve, reject) => {
    options!.signal!.addEventListener('abort', () => reject(new Error('Aborted')), { once: true });
    caller.abort();
  });
  await assert.rejects(apiRequest('https://example.test/api/farmer-mobile', '/profile', z.object({}), { signal: caller.signal }), /interrupted/);
});

test('unknown quantities stay distinct from zero and units are never invented', () => {
  assert.equal(area(null), 'Not recorded'); assert.equal(area(0), '0 ha');
  assert.equal(quantity(null, 'kg'), 'Quantity not recorded'); assert.equal(quantity(0, 'kg'), '0 kg');
  assert.equal(quantity(20, null), '20 (unit not recorded)'); assert.equal(quantity(2, 'bags'), '2 bags');
});
