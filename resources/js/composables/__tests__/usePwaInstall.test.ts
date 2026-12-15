import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const GLOBAL_MANIFEST = '/manifest.json';
const STATION_MANIFEST = '/manifest.json?station_id=101';

function linkManifest(href: string): void {
    document.head.innerHTML = '';
    const link = document.createElement('link');
    link.id = 'pwa-manifest-link';
    link.rel = 'manifest';
    link.setAttribute('href', href);
    document.head.appendChild(link);
}

function fireInstallPrompt() {
    const event = new Event('beforeinstallprompt', { cancelable: true });
    const prompt = vi.fn();
    Object.assign(event, {
        prompt,
        userChoice: Promise.resolve({ outcome: 'accepted' }),
    });
    window.dispatchEvent(event);

    return prompt;
}

async function loadComposable() {
    vi.resetModules();
    const module = await import('../usePwaInstall');

    return { ...module.usePwaInstall(), syncPwaHead: module.syncPwaHead };
}

describe('usePwaInstall manifest matching', () => {
    beforeEach(() => {
        linkManifest(GLOBAL_MANIFEST);
    });

    afterEach(() => {
        document.head.innerHTML = '';
    });

    it('is installable when the prompt belongs to the linked manifest', async () => {
        const { isInstallable, install } = await loadComposable();
        const prompt = fireInstallPrompt();

        expect(isInstallable.value).toBe(true);
        await expect(install()).resolves.toBe(true);
        expect(prompt).toHaveBeenCalledOnce();
        expect(isInstallable.value).toBe(false);
    });

    it('does not offer a stale prompt after the manifest changes', async () => {
        const { isInstallable, install, syncPwaHead } = await loadComposable();
        const prompt = fireInstallPrompt();

        syncPwaHead({ manifestUrl: STATION_MANIFEST });

        expect(isInstallable.value).toBe(false);
        await expect(install()).resolves.toBe(false);
        expect(prompt).not.toHaveBeenCalled();
    });

    it('offers the prompt again when navigating back to its manifest', async () => {
        linkManifest(STATION_MANIFEST);
        const { isInstallable, syncPwaHead } = await loadComposable();
        fireInstallPrompt();

        syncPwaHead({ manifestUrl: GLOBAL_MANIFEST });
        expect(isInstallable.value).toBe(false);

        syncPwaHead({ manifestUrl: STATION_MANIFEST });
        expect(isInstallable.value).toBe(true);
    });

    it('matches absolute and relative forms of the same manifest URL', async () => {
        linkManifest(`${window.location.origin}${STATION_MANIFEST}`);
        const { isInstallable, syncPwaHead } = await loadComposable();
        fireInstallPrompt();

        syncPwaHead({ manifestUrl: STATION_MANIFEST });

        expect(isInstallable.value).toBe(true);
    });

    it('offers the iOS add-to-home-screen flow in Safari only', async () => {
        const safari =
            'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';
        const userAgent = vi.spyOn(window.navigator, 'userAgent', 'get');

        userAgent.mockReturnValue(safari);
        expect((await loadComposable()).isInstallable.value).toBe(true);

        userAgent.mockReturnValue(`${safari} Instagram 300.0.0`);
        expect((await loadComposable()).isInstallable.value).toBe(false);

        userAgent.mockReturnValue(
            'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 [FBAN/FBIOS;FBAV/450.0]',
        );
        expect((await loadComposable()).isInstallable.value).toBe(false);

        userAgent.mockRestore();
    });

    it('accepts a refired prompt for the new manifest', async () => {
        const { isInstallable, syncPwaHead } = await loadComposable();
        fireInstallPrompt();

        syncPwaHead({ manifestUrl: STATION_MANIFEST });
        fireInstallPrompt();

        expect(isInstallable.value).toBe(true);
    });
});
