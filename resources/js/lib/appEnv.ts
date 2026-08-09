/**
 * Read the backend APP_ENV shared through Inertia (page.props.appEnv) and gate
 * debug-only behaviour behind it. The rule: show debug output only when the
 * app runs in local/dev; never in production.
 */
export function getAppEnv(): string {
    if (typeof window === 'undefined') {
        return 'production';
    }

    try {
        // Inertia v3 + SSR stores the page payload in a script tag; classic
        // setups keep it in the #app data-page attribute. Read whichever exists.
        const script = document.querySelector('script[data-page]');
        const raw =
            script?.textContent ??
            document.getElementById('app')?.getAttribute('data-page');

        if (raw) {
            const parsed = JSON.parse(raw) as { props?: { appEnv?: string } };
            const env = parsed.props?.appEnv;

            if (env && env !== 'production') {
                return env;
            }
        }
    } catch {
        // Fall through to the Vite dev fallback below.
    }

    // Fallback for environments where the Inertia prop is not reachable
    // (e.g. tests): Vite dev mode is local-only by definition.
    return typeof import.meta !== 'undefined' && import.meta.env?.DEV
        ? 'dev'
        : 'production';
}

export function isAppDebugEnv(): boolean {
    const env = getAppEnv();

    return env === 'local' || env === 'dev';
}
