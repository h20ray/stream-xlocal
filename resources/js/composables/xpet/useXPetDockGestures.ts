import confetti from 'canvas-confetti';
import { onBeforeUnmount, ref, watch } from 'vue';
import type { Ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type { XPetData, XPetInteractResult } from '@/composables/xpet/useXPet';
import type { XPetPopupVariant } from '@/composables/xpet/useXPetParticles';
import { useXPetSfx } from '@/composables/xpet/useXPetSfx';

export interface DockGesturesOptions {
    isAuthenticated: () => boolean;
    isExpanded: () => boolean;
    isDragging: Ref<boolean>;
    needsHatch: () => boolean;
    petData: Ref<XPetData | null>;
    startDrag: (e: PointerEvent) => void;
    cancelDrag: () => void;
    interact: () => Promise<XPetInteractResult>;
    openContextMenu: (coords: { clientX: number; clientY: number }) => void;
    openHatch: () => void;
    spawnPopup: (text: string, variant?: XPetPopupVariant) => void;
    spawnChat: (text: string) => void;
}

export function fireDockLevelUpBurst(): void {
    if (
        typeof window !== 'undefined' &&
        window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
    ) {
        return;
    }

    confetti({
        particleCount: 55,
        spread: 65,
        origin: { x: 0.85, y: 0.82 },
        colors: ['#0D9488', '#FBBF24', '#F472B6', '#FFFFFF'],
        zIndex: 9999,
    });
}

export function useXPetDockGestures(opts: DockGesturesOptions) {
    const { t } = useI18n();
    const { playPat, playCoin, playLevelUp } = useXPetSfx();

    const isElevatorBouncing = ref(false);
    const elevatorDirection = ref<'up' | 'down'>('up');
    const elevatorKey = ref(0);
    const didLongPress = ref(false);
    const patCombo = ref(0);

    let elevatorTimer: ReturnType<typeof setTimeout> | null = null;
    let comboTimer: ReturnType<typeof setTimeout> | null = null;
    let longPressTimer: ReturnType<typeof setTimeout> | null = null;
    let expPopupTimer: ReturnType<typeof setTimeout> | null = null;
    let isUnmounted = false;
    let touchDownX = 0;
    let touchDownY = 0;

    watch(opts.isExpanded, (expanded, oldExpanded) => {
        if (oldExpanded === undefined) {
            return;
        }

        elevatorDirection.value = expanded ? 'up' : 'down';
        elevatorKey.value++;
        isElevatorBouncing.value = true;

        if (elevatorTimer) {
            clearTimeout(elevatorTimer);
        }

        elevatorTimer = setTimeout(() => {
            isElevatorBouncing.value = false;
            elevatorTimer = null;
        }, 650);
    });

    function cancelLongPress(): void {
        if (longPressTimer) {
            clearTimeout(longPressTimer);
            longPressTimer = null;
        }
    }

    function handlePointerDown(e: PointerEvent): void {
        cancelLongPress();
        didLongPress.value = false;
        opts.startDrag(e);

        if (e.pointerType !== 'mouse' && opts.isAuthenticated()) {
            touchDownX = e.clientX;
            touchDownY = e.clientY;
            longPressTimer = setTimeout(() => {
                longPressTimer = null;

                if (!opts.isDragging.value) {
                    didLongPress.value = true;
                    opts.cancelDrag();
                    opts.openContextMenu({
                        clientX: touchDownX,
                        clientY: touchDownY,
                    });
                }
            }, 400);
        }
    }

    function handlePointerMove(e: PointerEvent): void {
        if (
            longPressTimer &&
            Math.hypot(e.clientX - touchDownX, e.clientY - touchDownY) > 18
        ) {
            cancelLongPress();
        }
    }

    function handleContextMenu(e: MouseEvent): void {
        e.preventDefault();
        e.stopPropagation();
        cancelLongPress();

        if (!opts.isAuthenticated() || opts.isDragging.value) {
            return;
        }

        didLongPress.value = true;
        opts.cancelDrag();
        opts.openContextMenu({ clientX: e.clientX, clientY: e.clientY });
    }

    async function handlePetTap(): Promise<void> {
        if (didLongPress.value) {
            didLongPress.value = false;

            return;
        }

        if (opts.needsHatch()) {
            opts.openHatch();

            return;
        }

        patCombo.value = Math.min(patCombo.value + 1, 9);
        playPat(patCombo.value);

        if (typeof navigator !== 'undefined' && 'vibrate' in navigator) {
            try {
                navigator.vibrate(15);
            } catch {
                // ignore
            }
        }

        if (comboTimer) {
            clearTimeout(comboTimer);
        }

        comboTimer = setTimeout(() => {
            patCombo.value = 0;
            comboTimer = null;
        }, 1800);

        opts.spawnPopup('♥', 'heart');

        if (patCombo.value >= 5) {
            opts.spawnPopup(
                t('xpet.dock.purr_frenzy', { count: patCombo.value }),
                'combo',
            );
        } else if (patCombo.value >= 2) {
            opts.spawnPopup(
                t('xpet.dock.combo', { count: patCombo.value }),
                'combo',
            );
        }

        if (!opts.isAuthenticated()) {
            return;
        }

        const res = await opts.interact();

        if (isUnmounted || !res.success) {
            return;
        }

        if (res.coinsGained > 0) {
            playCoin();
            opts.spawnPopup(
                t('xpet.live_sync.coins_popup', { amount: res.coinsGained }),
                'coins',
            );
        }

        if (res.expGained > 0) {
            if (expPopupTimer) {
                clearTimeout(expPopupTimer);
            }

            expPopupTimer = setTimeout(() => {
                expPopupTimer = null;

                if (isUnmounted) {
                    return;
                }

                opts.spawnPopup(
                    t('xpet.live_sync.exp_popup', { amount: res.expGained }),
                    'exp',
                );
            }, 160);
        }

        if (res.leveledUp) {
            playLevelUp();
            fireDockLevelUpBurst();
            opts.spawnChat(
                t('xpet.live_sync.level_up', {
                    level: opts.petData.value?.level ?? 1,
                }),
            );
        }
    }

    onBeforeUnmount(() => {
        isUnmounted = true;
        cancelLongPress();

        if (elevatorTimer) {
            clearTimeout(elevatorTimer);
        }

        if (comboTimer) {
            clearTimeout(comboTimer);
        }

        if (expPopupTimer) {
            clearTimeout(expPopupTimer);
        }
    });

    return {
        isElevatorBouncing,
        elevatorDirection,
        elevatorKey,
        didLongPress,
        patCombo,
        cancelLongPress,
        handlePointerDown,
        handlePointerMove,
        handleContextMenu,
        handlePetTap,
    };
}
