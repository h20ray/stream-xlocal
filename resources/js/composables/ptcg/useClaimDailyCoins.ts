import { router, usePage } from '@inertiajs/vue3';
import confetti from 'canvas-confetti';
import { computed, getCurrentScope, onScopeDispose, ref } from 'vue';
import { translate } from '@/lib/i18n';
import { ptcgRoutes } from '@/lib/ptcg/routes';

const MESSAGE_DURATION = 3000;

function resolveOrigin(
    targetOrEvent?: MouseEvent | HTMLElement | Event | null,
): { x: number; y: number } | undefined {
    if (typeof window === 'undefined') {
        return undefined;
    }

    let el: HTMLElement | null = null;

    if (
        targetOrEvent &&
        typeof (targetOrEvent as any).getBoundingClientRect === 'function'
    ) {
        el = targetOrEvent as HTMLElement;
    } else if (
        targetOrEvent &&
        'currentTarget' in targetOrEvent &&
        targetOrEvent.currentTarget &&
        typeof (targetOrEvent.currentTarget as any).getBoundingClientRect ===
            'function'
    ) {
        el = targetOrEvent.currentTarget as HTMLElement;
    } else if (
        targetOrEvent &&
        'target' in targetOrEvent &&
        targetOrEvent.target &&
        typeof (targetOrEvent.target as any).getBoundingClientRect ===
            'function'
    ) {
        el = targetOrEvent.target as HTMLElement;
    }

    if (el && typeof el.getBoundingClientRect === 'function') {
        const rect = el.getBoundingClientRect();

        if (rect.width > 0 && rect.height > 0) {
            return {
                x: Math.max(
                    0,
                    Math.min(
                        1,
                        (rect.left + rect.width / 2) / window.innerWidth,
                    ),
                ),
                y: Math.max(
                    0,
                    Math.min(
                        1,
                        (rect.top + rect.height / 2) / window.innerHeight,
                    ),
                ),
            };
        }
    }

    if (
        targetOrEvent &&
        'clientX' in targetOrEvent &&
        typeof (targetOrEvent as MouseEvent).clientX === 'number' &&
        (targetOrEvent as MouseEvent).clientX > 0
    ) {
        return {
            x: Math.max(
                0,
                Math.min(
                    1,
                    (targetOrEvent as MouseEvent).clientX / window.innerWidth,
                ),
            ),
            y: Math.max(
                0,
                Math.min(
                    1,
                    (targetOrEvent as MouseEvent).clientY / window.innerHeight,
                ),
            ),
        };
    }

    return undefined;
}

function triggerClaimConfetti(origin?: { x: number; y: number }): void {
    try {
        if (typeof window === 'undefined') {
            return;
        }

        const x = origin?.x ?? 0.5;
        const y = origin?.y ?? 0.5;

        void confetti({
            particleCount: 75,
            spread: 65,
            startVelocity: 26,
            origin: { x, y },
            zIndex: 99999,
            colors: [
                '#F59E0B',
                '#EAB308',
                '#10B981',
                '#3B82F6',
                '#8B5CF6',
                '#EC4899',
            ],
        });
    } catch {
        // graceful fallback if canvas is restricted
    }
}

/** Interpolate a `{token}` placeholder with the given value. */
const interpolate = (
    message: string,
    token: string,
    value: string | number,
): string => message.replace(`{${token}}`, String(value));

export function useClaimDailyCoins() {
    const page = usePage();

    // Instance-scoped timer: keeping it at module scope would share a single
    // message-clear timer across every consumer (FrontHeader + PackOpenerSection).
    let timer: ReturnType<typeof setTimeout> | null = null;
    const auth = computed(() => (page.props as any).auth);
    const isClaiming = ref(false);
    const claimSuccessMessage = ref('');
    const claimSucceeded = ref(false);
    const lastClaimAward = ref(0);

    const showMessage = (message: string) => {
        claimSuccessMessage.value = message;

        if (timer !== null) {
            clearTimeout(timer);
        }

        timer = setTimeout(() => {
            claimSuccessMessage.value = '';
            timer = null;
        }, MESSAGE_DURATION);
    };

    const claimDailyCoins = async (
        triggerOrEvent?: MouseEvent | HTMLElement | Event | null,
    ) => {
        if (isClaiming.value) {
            return;
        }

        const confettiOrigin = resolveOrigin(triggerOrEvent);

        isClaiming.value = true;
        claimSucceeded.value = false;
        lastClaimAward.value = 0;

        try {
            const csrfToken =
                (
                    document.querySelector(
                        'meta[name="csrf-token"]',
                    ) as HTMLMetaElement
                )?.content || '';
            const response = await fetch(ptcgRoutes.claimDaily(), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            const data = await response.json().catch(() => null);

            if (!response.ok || !data?.success) {
                showMessage(
                    data?.message || translate('ptcg.claim_failed_try_again'),
                );

                return;
            }

            lastClaimAward.value = data?.coins_awarded ?? 500;
            showMessage(
                interpolate(
                    translate('ptcg.coins_claimed'),
                    'coins',
                    lastClaimAward.value,
                ),
            );
            claimSucceeded.value = true;
            triggerClaimConfetti(confettiOrigin);
            router.reload({ only: ['auth'] });
        } catch (e) {
            console.error(e);
            showMessage(translate('ptcg.claim_failed_try_again'));
        } finally {
            isClaiming.value = false;
        }
    };

    if (getCurrentScope()) {
        onScopeDispose(() => {
            if (timer !== null) {
                clearTimeout(timer);
                timer = null;
            }
        });
    }

    return {
        auth,
        isClaiming,
        claimSuccessMessage,
        claimSucceeded,
        lastClaimAward,
        claimDailyCoins,
    };
}
