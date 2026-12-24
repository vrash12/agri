import { useCallback, useEffect, useState } from 'react';
import { AppState } from 'react-native';
import type { z } from 'zod';
import { useSession } from './session';

/** Data lives only in this mounted screen; never persisted to a file or browser storage. */
export function useRecords<T>(path: string, schema: z.ZodType<T>, sample: T) {
  const { request, session } = useSession();
  const [response, setResponse] = useState<{ key: string; data: T | null; error: string } | null>(null);
  const [revision, setRevision] = useState(0);
  const refresh = useCallback(() => setRevision(value => value + 1), []);
  const key = `${session?.mode}:${path}:${revision}`;
  useEffect(() => {
    const listener = AppState.addEventListener('change', state => { if (state === 'active') refresh(); });
    return () => listener.remove();
  }, [refresh]);
  useEffect(() => {
    let mounted = true;
    const promise = session?.mode === 'sample' ? Promise.resolve(sample) : request(path, schema);
    promise.then(result => { if (mounted) setResponse({ key, data: result, error: '' }); })
      .catch(reason => { if (mounted) setResponse({ key, data: null, error: reason instanceof Error ? reason.message : 'Could not load your records.' }); });
    return () => { mounted = false; };
  }, [path, schema, sample, key, request, session?.mode]);
  const current = response?.key === key ? response : null;
  return { data: current?.data ?? null, busy: current === null, error: current?.error ?? '', refresh };
}
