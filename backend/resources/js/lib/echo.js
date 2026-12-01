// Laravel Echo over Reverb when it is configured; otherwise callers fall back to polling.
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

let echo = null;
export function useEcho(cfg) {
    if (echo || !cfg?.enabled || !cfg.key) return echo;
    window.Pusher = Pusher;
    echo = new Echo({
        broadcaster: 'reverb', key: cfg.key, wsHost: cfg.host || location.hostname, wsPort: cfg.port || 8080, wssPort: cfg.port || 443,
        forceTLS: (cfg.scheme || 'http') === 'https', enabledTransports: ['ws', 'wss'],
    });
    return echo;
}
