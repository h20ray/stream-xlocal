import { getPublicStationUrl } from '@/lib/stationUrl';

export async function requestNotificationPermission(): Promise<NotificationPermission> {
    if (typeof window === 'undefined' || !('Notification' in window)) {
        return 'denied';
    }

    if (Notification.permission !== 'default') {
        return Notification.permission;
    }

    return await Notification.requestPermission();
}

export function sendDesktopNotification(
    title: string,
    body: string,
    iconUrl?: string | null,
    stationSlug?: string | null,
): void {
    if (typeof window === 'undefined' || !('Notification' in window)) {
        return;
    }

    if (Notification.permission === 'granted') {
        try {
            const n = new Notification(title, {
                body,
                icon: iconUrl ?? undefined,
            });

            n.onclick = () => {
                window.focus();
                n.close();

                if (stationSlug) {
                    window.location.href = getPublicStationUrl({
                        slug: stationSlug,
                    });
                }
            };
        } catch {
            // fail-silent
        }
    }
}
