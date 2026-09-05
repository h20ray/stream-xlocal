/**
 * Gate debug-only behaviour behind the dev environment. Debug output is only
 * produced while the app runs through the Vite dev server (local-only by
 * definition); never in production builds.
 */
export function isAppDebugEnv(): boolean {
    return typeof import.meta !== 'undefined' && import.meta.env?.DEV;
}
