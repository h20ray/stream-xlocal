import { ref } from 'vue';
import type { Ref } from 'vue';
import {
    customBubble as xpetCustomBubbleRoute,
    interact as xpetInteractRoute,
    me as xpetMeRoute,
    outfit as xpetOutfitRoute,
    purchase as xpetPurchaseRoute,
    rename as xpetRenameRoute,
} from '@/routes/api/xpet';
import { claim as xpetQuestClaimRoute } from '@/routes/api/xpet/quest';

export interface XPetOutfit {
    skin: string;
    hat: string | null;
    emote: string | null;
    emotes?: string[];
}

export interface XPetDailyQuest {
    target_seconds: number;
    listened_today_seconds: number;
    progress_percentage: number;
    is_achieved: boolean;
    is_claimed: boolean;
    reward_coins: number;
    reward_exp: number;
}

export interface XPetData {
    id: number;
    is_enabled: boolean;
    pet_name: string;
    custom_bubble: string | null;
    special_title: string | null;
    honor_title: string;
    current_streak: number;
    longest_streak: number;
    total_exp: number;
    coins: number;
    level: number;
    stage: string;
    flame_tier: number;
    exp_current_level: number;
    exp_next_level: number;
    level_progress_percentage: number;
    can_interact_today: boolean;
    outfits: XPetOutfit;
    unlocked_skins: string[];
    unlocked_accessories: string[];
    unlocked_emotes: string[];
    gacha_duplicates: Record<string, number>;
    item_stocks: Record<string, number>;
    item_prices: Record<string, number>;
    item_min_streaks?: Record<string, number>;
    gacha_config: {
        prices: Record<string, number>;
        refunds: Record<string, number>;
    };
    daily_quest: XPetDailyQuest;
}

export interface FetchPetDataResult {
    data: XPetData | null;
    error: string | null;
}

interface XPetState {
    petData: Ref<XPetData | null>;
    isLoading: Ref<boolean>;
    isInteracting: Ref<boolean>;
}

function createXPetState(): XPetState {
    return {
        petData: ref<XPetData | null>(null),
        isLoading: ref(false),
        isInteracting: ref(false),
    };
}

function getCsrfToken(): string {
    return (
        (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)
            ?.content ?? ''
    );
}

function useXPetWithState(state: XPetState) {
    const { petData, isLoading, isInteracting } = state;

    async function fetchPetData(): Promise<FetchPetDataResult> {
        isLoading.value = true;

        try {
            const res = await fetch(xpetMeRoute.url(), {
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });

            if (!res.ok) {
                return {
                    data: null,
                    error: `Fetch failed with status ${res.status}`,
                };
            }

            const json = await res.json();

            if (json.status && json.data) {
                petData.value = json.data;

                return { data: json.data, error: null };
            }

            return {
                data: null,
                error: json.message || 'Invalid response format',
            };
        } catch (e: any) {
            return {
                data: null,
                error: e.message || 'Network error',
            };
        } finally {
            isLoading.value = false;
        }
    }

    async function interact(): Promise<{
        success: boolean;
        expGained: number;
        quote: string;
    }> {
        if (isInteracting.value) {
            return { success: false, expGained: 0, quote: '' };
        }

        isInteracting.value = true;

        try {
            const res = await fetch(xpetInteractRoute.url(), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });

            if (res.ok) {
                const json = await res.json();

                if (json.status && json.data) {
                    petData.value = json.data.pet;

                    return {
                        success: true,
                        expGained: json.data.exp_gained ?? 0,
                        quote: json.data.quote ?? '',
                    };
                }
            }
        } catch {
            // ignore
        } finally {
            isInteracting.value = false;
        }

        return { success: false, expGained: 0, quote: '' };
    }

    async function rename(name: string): Promise<boolean> {
        try {
            const res = await fetch(xpetRenameRoute.url(), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ name }),
            });

            if (res.ok) {
                const json = await res.json();

                if (json.status && json.data) {
                    petData.value = json.data;

                    return true;
                }
            }
        } catch {
            // ignore
        }

        return false;
    }

    async function updateCustomBubble(bubble: string | null): Promise<boolean> {
        try {
            const res = await fetch(xpetCustomBubbleRoute.url(), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ bubble }),
            });

            if (res.ok) {
                const json = await res.json();

                if (json.status && json.data) {
                    petData.value = json.data;

                    return true;
                }
            }
        } catch {
            // ignore
        }

        return false;
    }

    async function updateOutfit(outfit: XPetOutfit): Promise<boolean> {
        try {
            const res = await fetch(xpetOutfitRoute.url(), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ outfit }),
            });

            if (res.ok) {
                const json = await res.json();

                if (json.status && json.data) {
                    petData.value = json.data;

                    return true;
                }
            }
        } catch {
            // ignore
        }

        return false;
    }

    async function purchaseItem(
        type: string,
        itemKey: string,
    ): Promise<{ success: boolean; message?: string }> {
        try {
            const res = await fetch(xpetPurchaseRoute.url(), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ type, item_key: itemKey }),
            });
            const json = await res.json();

            if (res.ok && json.status) {
                if (json.data?.pet) {
                    petData.value = json.data.pet;
                }

                return { success: true, message: json.data?.message };
            }

            return {
                success: false,
                message: json.message || 'Purchase failed',
            };
        } catch (e: any) {
            return { success: false, message: e.message || 'Purchase failed' };
        }
    }

    async function claimDailyQuest(): Promise<{
        success: boolean;
        message?: string;
    }> {
        try {
            const res = await fetch(xpetQuestClaimRoute.url(), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });
            const json = await res.json();

            if (res.ok && json.status) {
                await fetchPetData();

                return { success: true, message: json.data?.message };
            }

            return { success: false, message: json.message || 'Claim failed' };
        } catch (e: any) {
            return { success: false, message: e.message || 'Claim failed' };
        }
    }

    return {
        petData,
        isLoading,
        isInteracting,
        fetchPetData,
        interact,
        rename,
        updateCustomBubble,
        updateOutfit,
        purchaseItem,
        claimDailyQuest,
    };
}

export function useXPet() {
    return useXPetWithState(createXPetState());
}

const sharedXPetState = createXPetState();

export function useXPetShared() {
    return useXPetWithState(sharedXPetState);
}
