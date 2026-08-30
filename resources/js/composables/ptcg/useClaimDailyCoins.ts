import { router, usePage } from '@inertiajs/vue3';
import { computed, onScopeDispose, ref } from 'vue';
import { translate } from '@/lib/i18n';
import { ptcgRoutes } from '@/lib/ptcg/routes';

const MESSAGE_DURATION = 3000;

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

    const claimDailyCoins = async () => {
        if (isClaiming.value) {
            return;
        }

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
            router.reload({ only: ['auth'] });
        } catch (e) {
            console.error(e);
            showMessage(translate('ptcg.claim_failed_try_again'));
        } finally {
            isClaiming.value = false;
        }
    };

    onScopeDispose(() => {
        if (timer !== null) {
            clearTimeout(timer);
            timer = null;
        }
    });

    return {
        auth,
        isClaiming,
        claimSuccessMessage,
        claimSucceeded,
        lastClaimAward,
        claimDailyCoins,
    };
}
