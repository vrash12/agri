import React, { createContext, useCallback, useContext, useEffect, useRef, useState } from 'react';
import { Platform } from 'react-native';
import * as SecureStore from 'expo-secure-store';
import type { z } from 'zod';
import { ApiError, apiRequest, normalizeApiBase } from './api';
import { dashboardSchema, loginSchema } from './contracts';

const key = 'agrilgu.farmer.session.v1';
export const apiBase = normalizeApiBase(process.env.EXPO_PUBLIC_API_URL, __DEV__);
type Session = { mode: 'live'; token: string } | { mode: 'sample' };
/** Writes are limited to the fixed messaging endpoints allowed by apiRequest. */
type RequestOptions = { method?: 'GET' | 'POST'; body?: unknown };
type Context = {
  session: Session | null; ready: boolean; notice: string;
  signIn: (id: string, password: string) => Promise<void>; preview: () => void; signOut: () => Promise<void>;
  request: <T>(path: string, schema: z.ZodType<T> | null, options?: RequestOptions) => Promise<T>;
};
const SessionContext = createContext<Context | null>(null);
// Serialize keychain writes so a slow sign-in cannot restore a token after sign-out.
let storage = Promise.resolve();
function saveToken(token: string | null) {
  const operation = storage.catch(() => {}).then(async () => {
    if (Platform.OS === 'web') return;
    if (token) await SecureStore.setItemAsync(key, token, { keychainAccessible: SecureStore.WHEN_UNLOCKED_THIS_DEVICE_ONLY });
    else await SecureStore.deleteItemAsync(key);
  });
  storage = operation;
  return operation;
}

export function SessionProvider({ children }: { children: React.ReactNode }) {
  const [session, setSession] = useState<Session | null>(null);
  const [ready, setReady] = useState(false);
  const [notice, setNotice] = useState('');
  const epoch = useRef(0);
  const active = useRef<Session | null>(null);
  const pending = useRef(new Set<AbortController>());
  const change = useCallback((next: Session | null) => {
    epoch.current++;
    pending.current.forEach(controller => controller.abort());
    pending.current.clear();
    active.current = next;
    setSession(next);
  }, []);

  useEffect(() => {
    let mounted = true;
    const controller = new AbortController();
    (async () => {
      try {
        const token = Platform.OS === 'web' ? null : await SecureStore.getItemAsync(key);
        if (token && apiBase) {
          await apiRequest(apiBase, '/dashboard', dashboardSchema, { token, signal: controller.signal });
          if (mounted) change({ mode: 'live', token });
        }
      } catch {
        await saveToken(null).catch(() => {});
        if (mounted) setNotice('Please sign in again to load your current records.');
      } finally { if (mounted) setReady(true); }
    })();
    return () => { mounted = false; controller.abort(); };
  }, [change]);

  const signIn = useCallback(async (id: string, password: string) => {
    if (!apiBase) throw new ApiError('The app has not been connected to an office server. You can explore the sample preview.');
    const version = epoch.current;
    const result = await apiRequest(apiBase, '/login', loginSchema, { method: 'POST', body: { login_id: id.trim(), password } });
    try {
      await apiRequest(apiBase, '/dashboard', dashboardSchema, { token: result.token });
      if (epoch.current !== version) throw new ApiError('Sign-in was cancelled.');
      await saveToken(result.token);
      if (epoch.current !== version) { await saveToken(null); throw new ApiError('Sign-in was cancelled.'); }
      setNotice('');
      change({ mode: 'live', token: result.token });
    } catch (error) {
      await apiRequest(apiBase, '/logout', null, { token: result.token, method: 'POST' }).catch(() => {});
      throw error;
    }
  }, [change]);

  const signOut = useCallback(async () => {
    const previous = active.current;
    change(null);
    setNotice('');
    try { await saveToken(null); }
    catch { setNotice('Signed out here, but this device could not clear its secure session. Close the app and ask your office to reset access before sharing this device.'); }
    if (previous?.mode === 'live' && apiBase) {
      try { await apiRequest(apiBase, '/logout', null, { token: previous.token, method: 'POST' }); }
      catch { setNotice('Signed out on this device. The server could not be reached; its session will expire automatically.'); }
    }
  }, [change]);

  const request = useCallback(async <T,>(path: string, schema: z.ZodType<T> | null, options: RequestOptions = {}): Promise<T> => {
    const current = active.current;
    if (current?.mode !== 'live' || !apiBase) throw new ApiError('Please sign in again.', 401);
    const version = epoch.current;
    const controller = new AbortController();
    pending.current.add(controller);
    try {
      const result = await apiRequest(apiBase, path, schema, { token: current.token, signal: controller.signal, method: options.method, body: options.body });
      if (version !== epoch.current) throw new ApiError('Session changed.', 401);
      return result;
    } catch (error) {
      if (version === epoch.current && error instanceof ApiError && [401, 403].includes(error.status)) {
        change(null);
        setNotice(error.message);
        await saveToken(null).catch(() => {});
      }
      throw error;
    } finally { pending.current.delete(controller); }
  }, [change]);

  const preview = useCallback(() => { setNotice(''); change({ mode: 'sample' }); }, [change]);
  return <SessionContext.Provider value={{ session, ready, notice, signIn, signOut, preview, request }}>{children}</SessionContext.Provider>;
}
export function useSession() {
  const value = useContext(SessionContext);
  if (!value) throw new Error('Session provider is missing.');
  return value;
}
