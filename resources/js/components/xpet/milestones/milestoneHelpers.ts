import type { XPetDailyMilestone, XPetData } from '@/composables/xpet/useXPet';

export interface AlmostThereNudge {
    tier: string;
    minutesLeft: number;
    coins: number;
}

export function buildFallbackMilestones(
    dailyQuest: XPetData['daily_quest'] | undefined,
    listenedSeconds: number,
): XPetDailyMilestone[] {
    const superfanTarget = dailyQuest?.target_seconds ?? 1200;
    const superfanCoins = dailyQuest?.reward_coins ?? 25;
    const superfanExp = dailyQuest?.reward_exp ?? 50;
    const isClaimed = Boolean(dailyQuest?.is_claimed);
    const isAchieved = Boolean(dailyQuest?.is_achieved);

    return [
        {
            tier: 'warmup',
            target_seconds: 180,
            reward_coins: 10,
            reward_exp: 20,
            is_completed: listenedSeconds >= 180,
            is_claimed: isClaimed,
            can_claim: listenedSeconds >= 180 && !isClaimed,
        },
        {
            tier: 'groove',
            target_seconds: 600,
            reward_coins: 15,
            reward_exp: 30,
            is_completed: listenedSeconds >= 600,
            is_claimed: isClaimed,
            can_claim: listenedSeconds >= 600 && !isClaimed,
        },
        {
            tier: 'superfan',
            target_seconds: superfanTarget,
            reward_coins: superfanCoins,
            reward_exp: superfanExp,
            is_completed: isAchieved || listenedSeconds >= superfanTarget,
            is_claimed: isClaimed,
            can_claim:
                (isAchieved || listenedSeconds >= superfanTarget) && !isClaimed,
        },
    ];
}

export function calculateTrackFillPercent(
    milestones: XPetDailyMilestone[],
    listenedSeconds: number,
): number {
    if (milestones.length === 0) {
        return 0;
    }

    const segmentSize = 100 / milestones.length;
    let prevTarget = 0;

    for (let i = 0; i < milestones.length; i++) {
        const target = milestones[i].target_seconds;

        if (listenedSeconds <= target) {
            const span = Math.max(1, target - prevTarget);
            const ratio = Math.max(
                0,
                Math.min(1, (listenedSeconds - prevTarget) / span),
            );

            return Math.round((i + ratio) * segmentSize);
        }

        prevTarget = target;
    }

    return 100;
}

export function findAlmostThereNudge(
    milestones: XPetDailyMilestone[],
    listenedSeconds: number,
): AlmostThereNudge | null {
    let prevTarget = 0;

    for (const m of milestones) {
        if (!m.is_completed && !m.is_claimed) {
            const span = Math.max(1, m.target_seconds - prevTarget);
            const progressInSegment = (listenedSeconds - prevTarget) / span;

            if (progressInSegment >= 0.75) {
                const remainingSecs = Math.max(
                    1,
                    m.target_seconds - listenedSeconds,
                );

                return {
                    tier: m.tier,
                    minutesLeft: Math.max(1, Math.ceil(remainingSecs / 60)),
                    coins: m.reward_coins,
                };
            }

            return null;
        }

        prevTarget = m.target_seconds;
    }

    return null;
}

export function formatMinutes(seconds: number): number {
    return Math.max(1, Math.round(seconds / 60));
}
