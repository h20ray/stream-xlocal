import { ref } from 'vue';
import {
    claim as gachaClaimRoute,
    roll as gachaRollRoute,
    sell as gachaSellRoute,
} from '@/routes/api/xpet/gacha';

export interface GachaRollResult {
    skin: string;
    rarity: string;
    is_new: boolean;
    refund_coins: number;
    coins_spent: number;
}

export function useXPetGacha() {
    const isRolling = ref(false);
    const isClaiming = ref(false);
    const isSelling = ref(false);

    function getCsrfToken(): string {
        return (
            (
                document.querySelector(
                    'meta[name="csrf-token"]',
                ) as HTMLMetaElement
            )?.content ?? ''
        );
    }

    async function rollGacha(
        rarity: string,
    ): Promise<{ success: boolean; data?: GachaRollResult; message?: string }> {
        if (isRolling.value) {
            return { success: false, message: 'Adoption in progress' };
        }

        isRolling.value = true;

        try {
            const res = await fetch(gachaRollRoute.url(), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ rarity }),
            });
            const json = await res.json();

            if (res.ok && json.status && json.data) {
                return { success: true, data: json.data };
            }

            return {
                success: false,
                message: json.message || 'Adoption failed',
            };
        } catch (e: any) {
            return { success: false, message: e.message || 'Network error' };
        } finally {
            isRolling.value = false;
        }
    }

    async function claimGacha(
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
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ skin, equip_now: equipNow }),
            });
            const json = await res.json();

            if (res.ok && json.status) {
                return { success: true, message: json.message };
            }

            return { success: false, message: json.message || 'Claim failed' };
        } catch (e: any) {
            return { success: false, message: e.message || 'Network error' };
        } finally {
            isClaiming.value = false;
        }
    }

    async function sellGacha(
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
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ rarity, skin }),
            });
            const json = await res.json();

            if (res.ok && json.status) {
                return {
                    success: true,
                    refundCoins: json.data?.refund_coins,
                    message: json.message,
                };
            }

            return { success: false, message: json.message || 'Refund failed' };
        } catch (e: any) {
            return { success: false, message: e.message || 'Network error' };
        } finally {
            isSelling.value = false;
        }
    }

    return {
        isRolling,
        isClaiming,
        isSelling,
        rollGacha,
        claimGacha,
        sellGacha,
    };
}
