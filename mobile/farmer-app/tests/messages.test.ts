import { afterEach, test } from 'node:test';
import assert from 'node:assert/strict';
import { apiRequest } from '../src/lib/api.ts';
import { announcementPageSchema, notificationSchema, sentSchema, threadSchema } from '../src/lib/contracts.ts';
import { sampleAnnouncements, sampleNotifications, sampleThread } from '../src/lib/sample.ts';

const base = 'https://example.test/api/farmer-mobile';
const originalFetch = globalThis.fetch;
afterEach(() => { globalThis.fetch = originalFetch; });

test('messaging endpoints use fixed paths and numeric cursors only', async () => {
  const seen: string[] = [];
  globalThis.fetch = async (url, options) => {
    seen.push(`${options?.method} ${url} ${options?.body ?? ''}`.trim());
    return new Response(options?.method === 'POST' ? null : '{}', { status: options?.method === 'POST' ? 204 : 200 });
  };
  await apiRequest(base, '/messages?before=42', null, { token: 'synthetic' });
  await apiRequest(base, '/messages/read', null, { token: 'synthetic', method: 'POST', body: { up_to: 3 } });
  await apiRequest(base, '/notifications', null, { token: 'synthetic' });
  await apiRequest(base, '/announcements?page=2', null, { token: 'synthetic' });
  assert.deepEqual(seen, [
    `GET ${base}/messages?before=42`,
    `POST ${base}/messages/read {"up_to":3}`,
    `GET ${base}/notifications`,
    `GET ${base}/announcements?page=2`,
  ]);
  for (const path of ['/messages?before=0', '/messages?after=1', '/messages?before=1&x=2', '/messages/1', '/messages/read?up_to=1', '/announcements/read/../logout', '/messages?before=1e3']) {
    await assert.rejects(apiRequest(base, path, null, { token: 'synthetic' }), /unavailable/, path);
  }
  assert.equal(seen.length, 4, 'rejected paths never reach the network');
});

test('thread, sent message and notification contracts reject unexpected shapes', () => {
  const message = { id: 7, from: 'office', mine: false, author: 'Town agriculture office', body: 'Hello', sent_at: null, sent_label: 'Today, 9:00 AM' };
  assert.ok(threadSchema.safeParse({ data: [message], older: null, office: 'Town agriculture office', unread: 1, as_of: '2026-12-07T00:00:00Z' }).success);
  assert.ok(sentSchema.safeParse({ message: { ...message, from: 'farmer', mine: true } }).success);
  for (const bad of [{ ...message, from: 'staff' }, { ...message, id: 0 }, { ...message, body: 'x'.repeat(2001) }]) {
    assert.equal(threadSchema.safeParse({ data: [bad], older: null, office: 'Office', unread: 0, as_of: 'now' }).success, false);
  }
  assert.equal(threadSchema.safeParse({ data: Array.from({ length: 31 }, (_, index) => ({ ...message, id: index + 1 })), older: null, office: 'Office', unread: 0, as_of: 'now' }).success, false);
  assert.equal(notificationSchema.safeParse({ messages: -1, announcements: 0, as_of: 'now' }).success, false);
});

test('the fictional sample data satisfies the same contracts as live responses', () => {
  assert.ok(threadSchema.safeParse(sampleThread).success);
  assert.ok(notificationSchema.safeParse(sampleNotifications).success);
  assert.ok(announcementPageSchema.safeParse({ data: sampleAnnouncements, page: 1, next_page: null, as_of: 'now' }).success);
});
