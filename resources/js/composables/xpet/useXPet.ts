import { ref } from 'vue';
import type { Ref } from 'vue';
import type {
    FetchPetDataResult,
    XPetData,
    XPetHatchResult,
    XPetInteractResult,
    XPetOutfit,
    XPetQuestClaimResult,
} from '@/composables/xpet/types';
import {
    customBubble as xpetCustomBubbleRoute,
    hatch as xpetHatchRoute,
    interact as xpetInteractRoute,
    me as xpetMeRoute,
    outfit as xpetOutfitRoute,
    purchase as xpetPurchaseRoute,
    rename as xpetRenameRoute,
} from '@/routes/api/xpet';
import { ack as xpetEvolutionAckRoute } from '@/routes/api/xpet/evolution';
import { claim as xpetQuestClaimRoute } from '@/routes/api/xpet/quest';

export type * from '@/composables/xpet/types';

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

export function getCsrfToken(): string {
    if (typeof document === 'undefined') {
        return '';
    }

    return (
        (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)
            ?.content ?? ''
    );
}

function jsonHeaders(): Record<string, string> {
    return {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
    };
}

 
async function postJson(
    url: string,
    body?: Record<string, unknown>,
): Promise<{ ok: boolean; json: any }> {
    const res = await fetch(url, {
        method: 'POST',
        headers: jsonHeaders(),
        body: body !== undefined ? JSON.stringify(body) : undefined,
    });
    const json = await res.json().catch(() => null);

    return { ok: res.ok, json };
}

function useXPetWithState(state: XPetState) {
    const { petData, isLoading, isInteracting } = state;
    let fetchController: AbortController | null = null;
    let fetchRequestId = 0;
    let outfitRequestId = 0;

    async function fetchPetData(): Promise<FetchPetDataResult> {
        fetchController?.abort();
        const controller = new AbortController();
        fetchController = controller;
        const requestId = ++fetchRequestId;
        isLoading.value = true;

        try {
            const res = await fetch(xpetMeRoute.url(), {
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                signal: controller.signal,
            });
            const json = await res.json().catch(() => null);

            if (requestId !== fetchRequestId || controller.signal.aborted) {
                return { data: null, error: null };
            }

            if (!res.ok) {
                return {
                    data: null,
                    error:
                        json?.message ||
                        `Fetch failed with status ${res.status}`,
                };
            }

            if (json?.status && json?.data) {
                petData.value = json.data;

                return { data: json.data, error: null };
            }

            return {
                data: null,
                error: json?.message || 'Invalid response format',
            };
        } catch (e: unknown) {
            if (e instanceof DOMException && e.name === 'AbortError') {
                return { data: null, error: null };
            }

            return {
                data: null,
                error: e instanceof Error ? e.message : 'Network error',
            };
        } finally {
            if (requestId === fetchRequestId) {
                isLoading.value = false;
            }
        }
    }

    async function interact(): Promise<XPetInteractResult> {
        const emptyResult: XPetInteractResult = {
            success: false,
            expGained: 0,
            exp_gained: 0,
            coinsGained: 0,
            coins_gained: 0,
            leveledUp: false,
            leveled_up: false,
            mood: petData.value?.mood ?? 80,
            interaction_count_today:
                petData.value?.interaction_count_today ?? 0,
            max_rewarded_pats: petData.value?.max_rewarded_pats ?? 3,
            quote: '',
        };

        if (isInteracting.value) {
            return emptyResult;
        }

        isInteracting.value = true;

        try {
            const { ok, json } = await postJson(xpetInteractRoute.url());

            if (ok && json?.status && json?.data) {
                if (json.data.pet) {
                    petData.value = json.data.pet;
                }

                const expGained = Number(json.data.exp_gained ?? 0);
                const coinsGained = Number(json.data.coins_gained ?? 0);
                const leveledUp = Boolean(json.data.leveled_up ?? false);

                return {
                    success: true,
                    expGained,
                    exp_gained: expGained,
                    coinsGained,
                    coins_gained: coinsGained,
                    leveledUp,
                    leveled_up: leveledUp,
                    mood: Number(json.data.mood ?? petData.value?.mood ?? 80),
                    interaction_count_today: Number(
                        json.data.interaction_count_today ??
                            petData.value?.interaction_count_today ??
                            0,
                    ),
                    max_rewarded_pats: Number(
                        json.data.max_rewarded_pats ??
                            petData.value?.max_rewarded_pats ??
                            3,
                    ),
                    quote: json.data.quote ?? '',
                };
            }
        } catch {
            // ignore transient interaction errors
        } finally {
            isInteracting.value = false;
        }

        return emptyResult;
    }

    async function hatchPet(petName?: string): Promise<XPetHatchResult> {
        try {
            const trimmed = petName?.trim();
            const { ok, json } = await postJson(
                xpetHatchRoute.url(),
                trimmed ? { pet_name: trimmed } : {},
            );

            if (ok && json?.status && json?.data) {
                if (json.data.pet) {
                    petData.value = json.data.pet;
                }

                return {
                    success: true,
                    welcome_coins: Number(json.data.welcome_coins ?? 0),
                    already_hatched: Boolean(
                        json.data.already_hatched ?? false,
                    ),
                    message: json.message,
                };
            }

            return {
                success: false,
                welcome_coins: 0,
                already_hatched: false,
                message: json?.message,
            };
        } catch (e: unknown) {
            return {
                success: false,
                welcome_coins: 0,
                already_hatched: false,
                message: e instanceof Error ? e.message : undefined,
            };
        }
    }

    async function acknowledgeEvolution(): Promise<boolean> {
        try {
            const { ok, json } = await postJson(xpetEvolutionAckRoute.url());

            if (ok && json?.status && json?.data?.pet) {
                petData.value = json.data.pet;

                return true;
            }
        } catch {
            // ignore transient error; clear local state so dialog does not loop
        }

        if (petData.value) {
            petData.value = {
                ...petData.value,
                pending_evolution: null,
            };
        }

        return false;
    }

    async function postPetMutation(
        url: string,
        body: Record<string, unknown>,
    ): Promise<boolean> {
        try {
            const { ok, json } = await postJson(url, body);

            if (ok && json?.status && json?.data) {
                petData.value = json.data;

                return true;
            }
        } catch {
            // ignore
        }

        return false;
    }

    function rename(name: string): Promise<boolean> {
        return postPetMutation(xpetRenameRoute.url(), { name });
    }

    function updateCustomBubble(bubble: string | null): Promise<boolean> {
        return postPetMutation(xpetCustomBubbleRoute.url(), { bubble });
    }

    async function updateOutfit(outfit: XPetOutfit): Promise<boolean> {
        const requestId = ++outfitRequestId;

        try {
            const { ok, json } = await postJson(xpetOutfitRoute.url(), {
                outfit,
            });

            if (requestId !== outfitRequestId) {
                return false;
            }

            if (ok && json?.status && json?.data) {
                petData.value = json.data;

                return true;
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
            const { ok, json } = await postJson(xpetPurchaseRoute.url(), {
                type,
                item_key: itemKey,
            });

            if (ok && json?.status) {
                if (json.data?.pet) {
                    petData.value = json.data.pet;
                }

                return { success: true, message: json.data?.message };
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
        }
    }

    async function claimDailyQuest(
        tier?: string,
    ): Promise<XPetQuestClaimResult> {
        try {
            const { ok, json } = await postJson(
                xpetQuestClaimRoute.url(),
                tier ? { tier } : {},
            );

            if (ok && json?.status) {
                if (json.data?.pet) {
                    petData.value = json.data.pet;
                } else {
                    await fetchPetData();
                }

                return {
                    success: true,
                    message: json.data?.message ?? json.message,
                    tier: json.data?.tier ?? tier,
                    coins_gained: Number(json.data?.coins_gained ?? 0),
                    exp_gained: Number(json.data?.exp_gained ?? 0),
                    leveled_up: Boolean(json.data?.leveled_up ?? false),
                };
            }

            return { success: false, message: json?.message };
        } catch (e: unknown) {
            return {
                success: false,
                message: e instanceof Error ? e.message : undefined,
            };
        }
    }

    return {
        petData,
        isLoading,
        isInteracting,
        fetchPetData,
        interact,
        hatchPet,
        acknowledgeEvolution,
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
