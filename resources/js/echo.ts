import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

declare global {
    interface Window {
        Pusher: typeof Pusher;
        Echo: Echo<any>;
    }
}

if (typeof window !== 'undefined') {
    window.Pusher = Pusher;
}

export const createEchoInstance = (): Echo<any> | null => {
    if (typeof window === 'undefined') {
        return null;
    }

    const key = import.meta.env.VITE_REVERB_APP_KEY;
    const host = import.meta.env.VITE_REVERB_HOST;

    if (!key || !host || key === 'null' || key === 'undefined' || key === '') {
        return null;
    }

    try {
        const port = Number(import.meta.env.VITE_REVERB_PORT || 8080);
        const scheme = import.meta.env.VITE_REVERB_SCHEME || 'http';

        return new Echo({
            broadcaster: 'reverb',
            key: key,
            wsHost: host,
            wsPort: port,
            wssPort: port,
            forceTLS: scheme === 'https',
            enabledTransports: ['ws', 'wss'],
            maxReconnectionAttempts: 2,
            unavailableTimeout: 3000,
        });
    } catch {
        return null;
    }
};
