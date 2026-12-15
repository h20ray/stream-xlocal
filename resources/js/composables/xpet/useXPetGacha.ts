import { ref } from 'vue';
import { getCsrfToken, useXPetShared } from '@/composables/xpet/useXPet';
import type { XPetData } from '@/composables/xpet/useXPet';
import {
    claim as gachaClaimRoute,
    roll as gachaRollRoute,
    sell as gachaSellRoute,
    sellAll as gachaSellAllRoute,
} from '@/routes/api/xpet/gacha';

export interface GachaSingleRollItem {
    skin: string;
    rolled_skin?: string;
    rarity: string;
    rolled_rarity?: string;
    is_new: boolean;
    is_duplicate?: boolean;
    refund_coins: number;
    coins_spent?: number;
    pity_triggered?: boolean;
    auto_sold?: boolean;
}

export interface GachaRollResult {
    skin: string;
    rolled_skin?: string;
    rarity: string;
    rolled_rarity?: string;
    is_new: boolean;
    is_duplicate?: boolean;
    refund_coins: number;
    coins_spent: number;
    results?: GachaSingleRollItem[];
    total_cost?: number;
    coins_refunded_total?: number;
    pity?: Record<string, number>;
    pity_triggered?: boolean;
    pet?: XPetData;
}

export interface GachaSellAllResult {
    success: boolean;
    sold_count?: number;
    coins_refunded?: number;
    pet?: XPetData;
    message?: string;
}

function gachaHeaders(): Record<string, string> {
    return {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
    };
}

export function useXPetGacha() {
    const isRolling = ref(false);
    const isClaiming = ref(false);
    const isSelling = ref(false);
    const { petData } = useXPetShared();

    async function roll(
        rarity: string,
        count = 1,
        autoSellDuplicates = false,
    ): Promise<{ success: boolean; data?: GachaRollResult; message?: string }> {
        if (isRolling.value) {
            return { success: false };
        }

        isRolling.value = true;

        try {
            const res = await fetch(gachaRollRoute.url(), {
                method: 'POST',
                headers: gachaHeaders(),
                body: JSON.stringify({
                    rarity,
                    count,
                    auto_sell_duplicates: autoSellDuplicates,
                }),
            });
            const json = await res.json().catch(() => null);

            if (res.ok && json?.status && json?.data) {
                const raw = json.data;

                if (raw.pet) {
                    petData.value = raw.pet;
                }

                const normalized: GachaRollResult = {
                    ...raw,
                    skin: raw.skin ?? raw.rolled_skin ?? 'Cat',
                    rarity: raw.rarity ?? raw.rolled_rarity ?? rarity,
                    is_new:
                        typeof raw.is_new === 'boolean'
                            ? raw.is_new
                            : !raw.is_duplicate,
                    refund_coins: Number(raw.refund_coins ?? 0),
                    coins_spent: Number(raw.coins_spent ?? raw.total_cost ?? 0),
                };

                return { success: true, data: normalized };
            }

            return {
                success: false,
                message: json?.message,
            };
        } catch (e: unknown) {
            return {
                success: false,
                message: e instanceof Error ? e.message : undefined,
            };
        } finally {
            isRolling.value = false;
        }
    }

    async function claim(
        skin: string,
        equipNow = true,
    ): Promise<{ success: boolean; message?: string }> {
        if (isClaiming.value) {
            return { success: false };
        }

        isClaiming.value = true;

        try {
            const res = await fetch(gachaClaimRoute.url(), {
                method: 'POST',
                headers: gachaHeaders(),
                body: JSON.stringify({ skin, equip_now: equipNow }),
            });
            const json = await res.json().catch(() => null);

            if (res.ok && json?.status) {
                if (json.data?.pet) {
                    petData.value = json.data.pet;
                }

                return { success: true, message: json.message };
            }

            return { success: false, message: json?.message };
        } catch (e: unknown) {
            return {
                success: false,
                message: e instanceof Error ? e.message : undefined,
            };
        } finally {
            isClaiming.value = false;
        }
    }

    async function sell(
        rarity: string,
        skin: string,
    ): Promise<{ success: boolean; refundCoins?: number; message?: string }> {
        if (isSelling.value) {
            return { success: false };
        }

        isSelling.value = true;

        try {
            const res = await fetch(gachaSellRoute.url(), {
                method: 'POST',
                headers: gachaHeaders(),
                body: JSON.stringify({ rarity, skin }),
            });
            const json = await res.json().catch(() => null);

            if (res.ok && json?.status) {
                if (json.data?.pet) {
                    petData.value = json.data.pet;
                }

                return {
                    success: true,
                    refundCoins: json.data?.refund_coins,
                    message: json.message,
                };
            }

            return { success: false, message: json?.message };
        } catch (e: unknown) {
            return {
                success: false,
                message: e instanceof Error ? e.message : undefined,
            };
        } finally {
            isSelling.value = false;
        }
    }

    async function sellAllDuplicates(): Promise<GachaSellAllResult> {
        if (isSelling.value) {
            return { success: false };
        }

        isSelling.value = true;

        try {
            const res = await fetch(gachaSellAllRoute.url(), {
                method: 'POST',
                headers: gachaHeaders(),
            });
            const json = await res.json().catch(() => null);

            if (res.ok && json?.status) {
                if (json.data?.pet) {
                    petData.value = json.data.pet;
                }

                return {
                    success: true,
                    sold_count: Number(json.data?.sold_count ?? 0),
                    coins_refunded: Number(json.data?.coins_refunded ?? 0),
                    pet: json.data?.pet,
                    message: json.message,
                };
            }

            return { success: false, message: json?.message };
        } catch (e: unknown) {
            return {
                success: false,
                message: e instanceof Error ? e.message : undefined,
            };
        } finally {
            isSelling.value = false;
        }
    }

    return {
        isRolling,
        isClaiming,
        isSelling,
        roll,
        claim,
        sell,
        sellAllDuplicates,
        // Backward-compatible aliases
        rollGacha: roll,
        claimGacha: claim,
        sellGacha: sell,
    };
}
