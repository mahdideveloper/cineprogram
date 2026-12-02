// Small API client for the Cineprogram backend (Sanctum token + X-Tenant header).
import Constants from 'expo-constants';
import * as SecureStore from 'expo-secure-store';

const DEFAULT_URL = (Constants.expoConfig?.extra as { apiUrl?: string } | undefined)?.apiUrl ?? 'https://cineprogram.ir/api/v1';

const KEYS = { token: 'cp_token', tenant: 'cp_tenant', api: 'cp_api' } as const;

export type Session = { token: string | null; tenant: string | null; apiUrl: string };

let cache: Session | null = null;

export async function session(): Promise<Session> {
  if (cache) return cache;
  const [token, tenant, api] = await Promise.all([
    SecureStore.getItemAsync(KEYS.token),
    SecureStore.getItemAsync(KEYS.tenant),
    SecureStore.getItemAsync(KEYS.api),
  ]);
  cache = { token, tenant, apiUrl: api || DEFAULT_URL };
  return cache;
}

export async function saveSession(patch: Partial<Session>): Promise<void> {
  const s = await session();
  cache = { ...s, ...patch };
  await Promise.all([
    patch.token !== undefined && (patch.token ? SecureStore.setItemAsync(KEYS.token, patch.token) : SecureStore.deleteItemAsync(KEYS.token)),
    patch.tenant !== undefined && (patch.tenant ? SecureStore.setItemAsync(KEYS.tenant, patch.tenant) : SecureStore.deleteItemAsync(KEYS.tenant)),
    patch.apiUrl !== undefined && SecureStore.setItemAsync(KEYS.api, patch.apiUrl),
  ]);
}

export class ApiError extends Error {
  constructor(message: string, public status: number, public data: unknown) {
    super(message);
  }
}

export async function api<T = any>(path: string, opts: { method?: string; body?: unknown } = {}): Promise<T> {
  const s = await session();
  const res = await fetch(s.apiUrl.replace(/\/$/, '') + path, {
    method: opts.method ?? (opts.body ? 'POST' : 'GET'),
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...(s.token ? { Authorization: `Bearer ${s.token}` } : {}),
      ...(s.tenant ? { 'X-Tenant': s.tenant } : {}),
    },
    body: opts.body ? JSON.stringify(opts.body) : undefined,
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) {
    const first = data?.errors ? (Object.values(data.errors)[0] as string[])[0] : null;
    throw new ApiError(first || data?.message || 'خطا در ارتباط با سرور', res.status, data);
  }
  return data as T;
}

// ---- Types shared by the screens ----
export type Member = { member_id: number; name: string; avatar_url: string | null; title: string; unit: string | null };
export type CallTime = {
  id: number; call_at: string; status: string; confirmed_at: string | null; problem: string | null; arrived_at: string | null;
  eta_minutes: number | null; last_distance_m: number | null; note: string | null; day_number: number; tracking: boolean;
  window: { from: string; to: string }; geofence_m: number;
  project: { id: number; title: string } | null; member: Member;
  location: { id: number; title: string; lat: number | null; lng: number | null; address: string | null } | null;
};
export type Me = { id: number; name: string; phone: string; avatar_url: string | null; tenants: { id: number; name: string; slug: string; role: string }[] };
