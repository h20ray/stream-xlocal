import { computed, ref } from 'vue';

const installPromptEvent = ref<any>(null);
const isInstallable = ref(false);
const showIosPrompt = ref(false);

const isIos = ref(false);
const isStandalone = ref(false);

// `beforeinstallprompt` is bound to the manifest linked when it fired, but
// Inertia swaps the manifest link (global <-> premium station) without a page
// load. Track both so a stale event never installs the wrong app.
const promptManifestUrl = ref<string | null>(null);
const currentManifestUrl = ref<string | null>(null);

function resolveManifestUrl(href: string | null | undefined): string | null {
    if (!href || typeof window === 'undefined') {
        return null;
    }

    try {
        return new URL(href, window.location.href).href;
    } catch {
        return null;
    }
}

function readLinkedManifestUrl(): string | null {
    if (typeof document === 'undefined') {
        return null;
    }

    const link = document.querySelector<HTMLLinkElement>(
        'link[rel="manifest"]',
    );

    return resolveManifestUrl(link?.getAttribute('href'));
}

// Guard against duplicate listener registration when this module is
// re-evaluated (Vite HMR reloads the file without a full page reload). The
// handlers update module-level refs, so binding twice would double-fire.
let listenersBound = false;

if (typeof window !== 'undefined' && !listenersBound) {
    listenersBound = true;

    const userAgent = window.navigator.userAgent.toLowerCase();
    // iPadOS reports a desktop Mac user agent; touch support tells them apart.
    const isIpadOs =
        window.navigator.platform === 'MacIntel' &&
        window.navigator.maxTouchPoints > 1;
    // Only iOS Safari offers "Add to Home Screen": exclude other iOS browsers
    // and in-app webviews (Facebook, Instagram, LINE, WeChat, TikTok).
    isIos.value =
        (/iphone|ipad|ipod/.test(userAgent) || isIpadOs) &&
        !/crios|fxios|fban|fbav|instagram|line\/|micromessenger|musical_ly|bytedance/.test(
            userAgent,
        );
    isStandalone.value =
        window.matchMedia('(display-mode: standalone)').matches ||
        (window.navigator as any).standalone === true;
    currentManifestUrl.value = readLinkedManifestUrl();

    window.addEventListener('beforeinstallprompt', (e) => {
        // Prevent Chrome from showing the automatic bottom mini-infobar so our custom
        // install button/modal can trigger installPromptEvent.prompt() on user click.
        e.preventDefault();
        // Stash the event so it can be triggered later.
        installPromptEvent.value = e;
        promptManifestUrl.value = readLinkedManifestUrl();
        // Update UI to notify the user they can install the PWA
        isInstallable.value = true;
    });

    window.addEventListener('appinstalled', () => {
        // Clear the install prompt
        installPromptEvent.value = null;
        isInstallable.value = false;
        showIosPrompt.value = false;
    });
}

export function syncPwaHead(pwaData?: {
    manifestUrl?: string;
    themeColor?: string;
    icon?: string;
    title?: string;
}) {
    if (typeof document === 'undefined' || !pwaData) {
        return;
    }

    if (pwaData.manifestUrl) {
        let manifestEl = document.getElementById(
            'pwa-manifest-link',
        ) as HTMLLinkElement | null;

        if (!manifestEl) {
            manifestEl = document.createElement('link');
            manifestEl.id = 'pwa-manifest-link';
            manifestEl.rel = 'manifest';
            document.head.appendChild(manifestEl);
        }

        if (manifestEl.getAttribute('href') !== pwaData.manifestUrl) {
            manifestEl.setAttribute('href', pwaData.manifestUrl);
        }

        currentManifestUrl.value = resolveManifestUrl(pwaData.manifestUrl);
    }

    if (pwaData.themeColor) {
        let themeEl = document.getElementById(
            'pwa-theme-color',
        ) as HTMLMetaElement | null;

        if (!themeEl) {
            themeEl = document.createElement('meta');
            themeEl.id = 'pwa-theme-color';
            themeEl.name = 'theme-color';
            document.head.appendChild(themeEl);
        }

        themeEl.setAttribute('content', pwaData.themeColor);
    }

    if (pwaData.icon) {
        let iconEl = document.getElementById(
            'pwa-apple-touch-icon',
        ) as HTMLLinkElement | null;

        if (!iconEl) {
            iconEl = document.createElement('link');
            iconEl.id = 'pwa-apple-touch-icon';
            iconEl.rel = 'apple-touch-icon';
            document.head.appendChild(iconEl);
        }

        iconEl.setAttribute('href', pwaData.icon);
    }

    if (pwaData.title) {
        let titleEl = document.getElementById(
            'pwa-apple-title',
        ) as HTMLMetaElement | null;

        if (!titleEl) {
            titleEl = document.createElement('meta');
            titleEl.id = 'pwa-apple-title';
            titleEl.name = 'apple-mobile-web-app-title';
            document.head.appendChild(titleEl);
        }

        titleEl.setAttribute('content', pwaData.title);
    }
}

const canInstall = computed(() => {
    if (isStandalone.value) {
        return false;
    }

    if (isIos.value) {
        return true;
    }

    return (
        isInstallable.value &&
        promptManifestUrl.value === currentManifestUrl.value
    );
});

export function usePwaInstall() {
    const install = async () => {
        if (isIos.value && !isStandalone.value) {
            showIosPrompt.value = true;

            return 'ios';
        }

        if (!installPromptEvent.value || !canInstall.value) {
            return false;
        }

        try {
            // Show the prompt
            installPromptEvent.value.prompt();
            // Wait for the user to respond to the prompt
            const { outcome } = await installPromptEvent.value.userChoice;
            // Clear prompt since it can only be used once
            installPromptEvent.value = null;
            isInstallable.value = false;

            return outcome === 'accepted';
        } catch (err) {
            console.error('PWA installation prompt failed:', err);

            return false;
        }
    };

    const closeIosPrompt = () => {
        showIosPrompt.value = false;
    };

    return {
        isInstallable: canInstall,
        isIos,
        isStandalone,
        showIosPrompt,
        closeIosPrompt,
        install,
        syncPwaHead,
    };
}
