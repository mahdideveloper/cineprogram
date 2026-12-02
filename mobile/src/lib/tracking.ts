// Background location for call times (آفیش).
// Runs ONLY inside the call-time window, ONLY after the user's consent, and stops as soon as
// the server reports arrival (geofence) or the window closes.
import * as Location from 'expo-location';
import * as SecureStore from 'expo-secure-store';
import * as TaskManager from 'expo-task-manager';
import { api, CallTime } from './api';

export const TRACKING_TASK = 'cineprogram-call-time-tracking';
const ACTIVE = 'cp_tracking';

type Active = { id: number; until: string };

async function active(): Promise<Active | null> {
  const v = await SecureStore.getItemAsync(ACTIVE);
  return v ? (JSON.parse(v) as Active) : null;
}

// Must be defined at module scope (imported from the root layout).
TaskManager.defineTask<{ locations: Location.LocationObject[] }>(TRACKING_TASK, async ({ data, error }) => {
  if (error || !data?.locations?.length) return;
  const a = await active();
  if (!a || Date.now() > new Date(a.until).getTime()) {
    await stopTracking();
    return;
  }
  const loc = data.locations[data.locations.length - 1];
  try {
    const r = await api<{ call: CallTime; keep_tracking: boolean }>(`/call-times/${a.id}/ping`, {
      body: { lat: loc.coords.latitude, lng: loc.coords.longitude, accuracy: Math.round(loc.coords.accuracy ?? 0), speed: loc.coords.speed },
    });
    if (!r.keep_tracking) await stopTracking();
  } catch {
    // Offline: the next location update retries.
  }
});

export async function requestPermissions(): Promise<boolean> {
  const fg = await Location.requestForegroundPermissionsAsync();
  if (fg.status !== 'granted') return false;
  const bg = await Location.requestBackgroundPermissionsAsync();
  return bg.status === 'granted';
}

export async function startTracking(call: CallTime): Promise<void> {
  if (!(await requestPermissions())) throw new Error('اجازه‌ی دسترسی به موقعیت «همیشه» لازم است.');
  await SecureStore.setItemAsync(ACTIVE, JSON.stringify({ id: call.id, until: call.window.to } satisfies Active));
  if (await Location.hasStartedLocationUpdatesAsync(TRACKING_TASK)) return;
  await Location.startLocationUpdatesAsync(TRACKING_TASK, {
    accuracy: Location.Accuracy.Balanced,
    timeInterval: 60_000,
    distanceInterval: 100,
    showsBackgroundLocationIndicator: true,
    pausesUpdatesAutomatically: false,
    foregroundService: {
      notificationTitle: 'سینه‌پروگرام — در مسیر لوکیشن',
      notificationBody: 'موقعیت شما فقط تا رسیدن به لوکیشن برای سرپرست ارسال می‌شود.',
      notificationColor: '#ffb547',
    },
  });
}

export async function stopTracking(): Promise<void> {
  await SecureStore.deleteItemAsync(ACTIVE);
  if (await Location.hasStartedLocationUpdatesAsync(TRACKING_TASK).catch(() => false)) {
    await Location.stopLocationUpdatesAsync(TRACKING_TASK);
  }
}

export async function isTracking(): Promise<boolean> {
  return Location.hasStartedLocationUpdatesAsync(TRACKING_TASK).catch(() => false);
}

/** Start/stop automatically depending on the next call's window and consent. */
export async function syncTracking(calls: CallTime[], consent: boolean): Promise<CallTime | null> {
  const now = Date.now();
  const current = calls.find((c) => !c.arrived_at && now >= new Date(c.window.from).getTime() && now <= new Date(c.window.to).getTime());
  if (!consent || !current) {
    await stopTracking();
    return null;
  }
  try {
    await startTracking(current);
  } catch {
    return null;
  }
  return current;
}
