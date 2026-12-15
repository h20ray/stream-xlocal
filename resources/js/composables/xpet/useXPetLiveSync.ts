import { onBeforeUnmount, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import { useXPetShared } from '@/composables/xpet/useXPet';
import type {
    XPetData,
    XPetPendingEvolution,
} from '@/composables/xpet/useXPet';
import type { XPetPopupVariant } from '@/composables/xpet/useXPetParticles';
import { useXPetSfx } from '@/composables/xpet/useXPetSfx';

export interface RewardsAwardedDetail {
    points_awarded?: number;
    xp_awarded?: number;
    coins_awarded?: number;
    rewarded_chunks?: number;
    new_level?: number;
    leveled_up?: boolean;
    xpet?: {
        evolved?: boolean;
        from_stage?: string;
        to_stage?: string;
        unlocked_skin?: string;
        bonus_exp?: number;
        bonus_coins?: number;
        evolved_at?: string;
        pending_evolution?: XPetPendingEvolution | null;
        pet?: XPetData | null;
    } | null;
}

export interface UseXPetLiveSyncOptions {
    isEnabled: () => boolean;
    onPopup?: (text: string, variant: XPetPopupVariant) => void;
    onSpeech?: (text: string) => void;
    onLevelUp?: (newLevel: number) => void;
    onEvolution?: (evolution: XPetPendingEvolution) => void;
}

export function useXPetLiveSync(options: UseXPetLiveSyncOptions) {
    const { t } = useI18n();
    const { petData, fetchPetData } = useXPetShared();
    const { playCoin, playLevelUp } = useXPetSfx();

    const activeTimers = new Set<ReturnType<typeof setTimeout>>();
    let isUnmounted = false;
    let isProcessing = false;
    let pendingDetail: RewardsAwardedDetail | null = null;

    function scheduleTimeout(fn: () => void, ms: number): void {
        const id = setTimeout(() => {
            activeTimers.delete(id);

            if (!isUnmounted) {
                fn();
            }
        }, ms);
        activeTimers.add(id);
    }

    function mergeDetail(
        prev: RewardsAwardedDetail | null,
        next: RewardsAwardedDetail,
    ): RewardsAwardedDetail {
        if (!prev) {
            return { ...next };
        }

        return {
            ...prev,
            ...next,
            coins_awarded:
                Number(prev.coins_awarded ?? 0) +
                Number(next.coins_awarded ?? 0),
            xp_awarded:
                Number(prev.xp_awarded ?? 0) + Number(next.xp_awarded ?? 0),
            leveled_up: Boolean(prev.leveled_up || next.leveled_up),
            new_level: next.new_level ?? prev.new_level,
            xpet: next.xpet ?? prev.xpet,
        };
    }

    async function processRewards(detail: RewardsAwardedDetail): Promise<void> {
        const previousLevel = petData.value?.level ?? 1;
        const coinsAwarded = Number(detail.coins_awarded ?? 0);
        const xpAwarded = Number(detail.xp_awarded ?? 0);

        // Refresh pet data so coins, XP, daily quest milestones, and pending_evolution stay live
        const { data: freshPet } = await fetchPetData();

        if (isUnmounted) {
            return;
        }

        const fallbackPet = detail.xpet?.pet ?? null;

        if (!freshPet && fallbackPet) {
            petData.value = fallbackPet;
        }

        const resolvedPet = freshPet ?? fallbackPet;
        const currentLevel =
            resolvedPet?.level ?? detail.new_level ?? previousLevel;
        const didLevelUp =
            Boolean(detail.leveled_up) || currentLevel > previousLevel;

        if (coinsAwarded > 0) {
            options.onPopup?.(
                t('xpet.live_sync.coins_popup', { amount: coinsAwarded }),
                'coins',
            );
        }

        if (xpAwarded > 0) {
            scheduleTimeout(() => {
                options.onPopup?.(
                    t('xpet.live_sync.exp_popup', { amount: xpAwarded }),
                    'exp',
                );
            }, 180);
        }

        if (didLevelUp) {
            playLevelUp();
            options.onLevelUp?.(currentLevel);
            scheduleTimeout(() => {
                options.onSpeech?.(
                    t('xpet.live_sync.level_up', { level: currentLevel }),
                );
            }, 260);
        } else if (coinsAwarded > 0 || xpAwarded > 0) {
            playCoin();
            scheduleTimeout(() => {
                options.onSpeech?.(t('xpet.live_sync.rewards_earned'));
            }, 320);
        }

        // Check for evolution celebration
        const pendingEvo =
            resolvedPet?.pending_evolution ??
            detail.xpet?.pending_evolution ??
            (detail.xpet?.evolved && detail.xpet.unlocked_skin
                ? {
                      from_stage:
                          detail.xpet.from_stage ??
                          resolvedPet?.stage ??
                          'common',
                      to_stage:
                          detail.xpet.to_stage ??
                          resolvedPet?.stage ??
                          'uncommon',
                      unlocked_skin: detail.xpet.unlocked_skin,
                      bonus_exp: Number(detail.xpet.bonus_exp ?? 100),
                      bonus_coins: Number(detail.xpet.bonus_coins ?? 50),
                      evolved_at:
                          detail.xpet.evolved_at ?? new Date().toISOString(),
                  }
                : null);

        if (pendingEvo) {
            options.onEvolution?.(pendingEvo);
        }
    }

    async function handleRewardsAwarded(event: Event): Promise<void> {
        if (!options.isEnabled() || isUnmounted) {
            return;
        }

        const customEvent = event as CustomEvent<RewardsAwardedDetail>;
        const detail = customEvent.detail ?? {};

        if (isProcessing) {
            pendingDetail = mergeDetail(pendingDetail, detail);

            return;
        }

        isProcessing = true;

        try {
            let current: RewardsAwardedDetail | null = detail;

            while (current && !isUnmounted) {
                await processRewards(current);
                current = pendingDetail;
                pendingDetail = null;
            }
        } finally {
            isProcessing = false;
        }
    }

    onMounted(() => {
        if (typeof window !== 'undefined') {
            window.addEventListener(
                'xlocal:rewards-awarded',
                handleRewardsAwarded,
            );
        }
    });

    onBeforeUnmount(() => {
        isUnmounted = true;

        if (typeof window !== 'undefined') {
            window.removeEventListener(
                'xlocal:rewards-awarded',
                handleRewardsAwarded,
            );
        }

        activeTimers.forEach((timer) => clearTimeout(timer));
        activeTimers.clear();
    });
}
