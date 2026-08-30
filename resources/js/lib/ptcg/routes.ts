import { usePage } from '@inertiajs/vue3';

/**
 * The host shares the configured route prefix through the `ptcg` Inertia prop
 * (see XLocalPtcgServiceProvider::shareRoutePrefix). The engine builds its
 * URLs from that prefix so it matches whatever the host configured, without
 * hardcoding `/ptcg`.
 */
export function ptcgRoutePrefix(): string {
    const page = usePage();
    const shared = (page.props as Record<string, unknown>).ptcg as
        { route_prefix?: string } | undefined;

    return shared?.route_prefix || 'ptcg';
}

export function ptcgUrl(path: string): string {
    const prefix = ptcgRoutePrefix();

    return prefix === ''
        ? `/${path.replace(/^\//, '')}`
        : `/${prefix}/${path.replace(/^\//, '')}`;
}

export const ptcgRoutes = {
    binder: (): string => ptcgUrl('/binder'),
    packs: (): string => ptcgUrl('/packs'),
    packsOpen: (): string => ptcgUrl('/packs/open'),
    claimDaily: (): string => ptcgUrl('/currency/claim-daily'),
};
