import type { z } from 'zod';

export class ApiError extends Error {
  readonly status: number;
  constructor(message: string, status = 0) { super(message); this.status = status; }
}

/** Development HTTP is limited to loopback/private LANs; shipped builds require HTTPS. */
export function normalizeApiBase(value: string | undefined, development: boolean): string | null {
  if (!value?.trim()) return null;
  try {
    const url = new URL(value.trim());
    const local = /^(localhost|127\.0\.0\.1|10\.\d+\.\d+\.\d+|192\.168\.\d+\.\d+|172\.(1[6-9]|2\d|3[01])\.\d+\.\d+)$/.test(url.hostname);
    if (url.username || url.password || url.search || url.hash ||
      (url.protocol !== 'https:' && !(development && local && url.protocol === 'http:')) ||
      url.pathname.replace(/\/$/, '') !== '/api/farmer-mobile') return null;
    return url.toString().replace(/\/$/, '');
  } catch { return null; }
}

type RequestOptions = { token?: string; body?: unknown; method?: 'GET' | 'POST'; signal?: AbortSignal };

export async function apiRequest<T>(base: string, path: string, schema: z.ZodType<T> | null, options: RequestOptions = {}): Promise<T> {
  // Never follow a response URL, caller-provided host, or redirect with a bearer token.
  // Fixed endpoints only; messages page backwards with a numeric before= cursor.
  if (!/^\/(login|logout|dashboard|profile|parcels|assistance|harvests|announcements|notifications|messages|messages\/read|announcements\/read)(\?(page=([1-9]\d{0,3}|10000)|before=[1-9]\d{0,15}))?$/.test(path)) throw new ApiError('This action is unavailable.');
  const abort = new AbortController();
  const cancel = () => abort.abort();
  options.signal?.addEventListener('abort', cancel, { once: true });
  if (options.signal?.aborted) abort.abort();
  const timer = setTimeout(cancel, 15000);
  try {
    const response = await fetch(base + path, {
      method: options.method ?? 'GET', credentials: 'omit', redirect: 'error', cache: 'no-store', signal: abort.signal,
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(options.token ? { Authorization: `Bearer ${options.token}` } : {}) },
      ...(options.body === undefined ? {} : { body: JSON.stringify(options.body) }),
    });
    if (!response.ok) {
      const messages: Record<number, string> = {
        401: 'Your session has ended. Please sign in again.', 403: 'This account cannot access these records. Contact your agriculture office.',
        404: 'Mobile access is not available on this server yet.', 422: path === '/login' ? 'Check your farmer ID and password. Your account must be activated by your office.' : 'Check your request and try again.',
        429: 'Too many attempts. Please wait a few minutes before trying again.',
      };
      throw new ApiError(messages[response.status] ?? 'The office server could not complete this request. Please try again.', response.status);
    }
    if (!schema) return undefined as T;
    const parsed = schema.safeParse(await response.json());
    if (!parsed.success) throw new ApiError('The server returned an unsupported response. Please update the app or contact your office.');
    return parsed.data;
  } catch (error) {
    if (error instanceof ApiError) throw error;
    throw new ApiError(abort.signal.aborted ? 'The request was interrupted or timed out. Please try again.' : 'Could not connect. Check your internet connection and try again.');
  } finally {
    clearTimeout(timer);
    options.signal?.removeEventListener('abort', cancel);
  }
}

export function quantity(value: number | null, unit: string | null): string {
  if (value === null) return 'Quantity not recorded';
  return `${value.toLocaleString(undefined, { maximumFractionDigits: 2 })} ${unit || '(unit not recorded)'}`;
}
export function area(value: number | null): string {
  return value === null ? 'Not recorded' : `${value.toLocaleString(undefined, { maximumFractionDigits: 2 })} ha`;
}
