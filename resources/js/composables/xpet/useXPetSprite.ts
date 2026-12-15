import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { SPRITE_SOURCE_SIZE } from '@/components/xpet/data/constants';
import { useXPetData } from '@/composables/xpet/useXPetData';
import { useXPetDialogue } from '@/composables/xpet/useXPetDialogue';
import type { XPetPopupVariant } from '@/composables/xpet/useXPetParticles';

const DEFAULT_EMOTES = [
    'SymbolSparkleEmoji',
    'FaceHeartSmileEmoji',
    'FaceLoveEmoji',
    'HeartSparklingEmoji',
    'FaceCelebrateEmoji',
    'PawThumbsUpEmoji',
    'PawWaveEmoji',
];

export interface UseXPetSpriteProps {
    skin: string;
    frames: Record<string, number[]>;
    hat: string | null;
    hatFrame: number[] | null;
    emote: string | null;
    size: number;
    interactive: boolean;
    showReactions: boolean;
    assetBasePath: string;
    hitDuration: number;
    ambientMode: 'none' | 'grooving' | 'sleeping';
}

export interface UseXPetSpriteCallbacks {
    spawnParticle: (payload: {
        type: 'emoji' | 'chat';
        src?: string;
        text?: string;
    }) => void;
    spawnPopup: (text: string, variant?: XPetPopupVariant) => void;
    onTap: (event?: PointerEvent | KeyboardEvent) => void;
    onPunch: (payload: { side: 'left' | 'right' }) => void;
}

export function cleanSkinName(name?: string): string {
    return (name || 'Cat').replace(/\.+$/, '');
}

export function useXPetSprite(
    props: UseXPetSpriteProps,
    callbacks: UseXPetSpriteCallbacks,
) {
    const { findSkin, findAccessory } = useXPetData();
    const { getRandomDialogue } = useXPetDialogue();

    const farHit = ref(false);
    const nearHit = ref(false);
    const wasLeft = ref(false);
    const isPatted = ref(false);

    let leftTimer: ReturnType<typeof setTimeout> | null = null;
    let rightTimer: ReturnType<typeof setTimeout> | null = null;
    let patTimer: ReturnType<typeof setTimeout> | null = null;
    let patRafId: number | null = null;
    let ambientInterval: ReturnType<typeof setInterval> | null = null;

    let tapCountSinceSpeech = 0;
    let nextSpeechThreshold = Math.floor(Math.random() * 4) + 3;
    let downX = 0;
    let downY = 0;
    let downTime = 0;
    let isPointerMoved = false;

    function assetUrl(folder: string, file: string): string {
        return `${props.assetBasePath.replace(/\/$/, '')}/${folder}/${file}`;
    }

    function getFrameCoords(frame?: number[]): number[] {
        return Array.isArray(frame) && frame.length >= 4
            ? frame
            : [0, 0, 256, 256];
    }

    const resolvedFrames = computed(() => {
        if (props.frames && Object.keys(props.frames).length > 0) {
            return props.frames;
        }

        return findSkin(props.skin || 'Cat')?.frames || {};
    });

    const resolvedHatFrame = computed(() => {
        if (props.hatFrame) {
            return props.hatFrame;
        }

        return props.hat ? findAccessory(props.hat)?.frame || null : null;
    });

    function computeFrameStyle(
        frame: number[],
        isHat = false,
    ): Record<string, string> {
        if (!Array.isArray(frame) || frame.length < 4) {
            return {};
        }

        const [x, y, w, h] = frame;
        const dx = x + w / 2 - SPRITE_SOURCE_SIZE / 2;
        const dy = y + h / 2 - SPRITE_SOURCE_SIZE / 2;
        const offsetX = isHat ? ((10.0 - -6.3) / 128) * 100 : 0;
        const offsetY = isHat ? ((45.0 - 9.8) / 128) * 100 : 0;

        return {
            width: `${(w / SPRITE_SOURCE_SIZE) * 100}%`,
            height: `${(h / SPRITE_SOURCE_SIZE) * 100}%`,
            left: `${50 + (dx / SPRITE_SOURCE_SIZE) * 100 + offsetX}%`,
            top: `${50 - (dy / SPRITE_SOURCE_SIZE) * 100 - offsetY}%`,
            transform: 'translate(-50%, -50%)',
        };
    }

    const bodyIdleStyle = computed(() =>
        computeFrameStyle(getFrameCoords(resolvedFrames.value?.left)),
    );
    const bodyPunchStyle = computed(() =>
        computeFrameStyle(getFrameCoords(resolvedFrames.value?.left_punch)),
    );
    const frontIdleStyle = computed(() =>
        computeFrameStyle(getFrameCoords(resolvedFrames.value?.right)),
    );
    const frontPunchStyle = computed(() =>
        computeFrameStyle(getFrameCoords(resolvedFrames.value?.right_punch)),
    );
    const hatStyle = computed(() =>
        resolvedHatFrame.value
            ? computeFrameStyle(resolvedHatFrame.value, true)
            : null,
    );
    const containerStyle = computed(() => ({
        '--xpet-size': `${props.size}px`,
    }));

    function spawnRandomReaction(): void {
        if (!props.showReactions) {
            return;
        }

        tapCountSinceSpeech++;

        if (tapCountSinceSpeech >= nextSpeechThreshold) {
            callbacks.spawnParticle({
                type: 'chat',
                text: getRandomDialogue(),
            });
            tapCountSinceSpeech = 0;
            nextSpeechThreshold = Math.floor(Math.random() * 4) + 3;
        } else {
            const chosen =
                props.emote ||
                DEFAULT_EMOTES[
                    Math.floor(Math.random() * DEFAULT_EMOTES.length)
                ];
            callbacks.spawnParticle({
                type: 'emoji',
                src: assetUrl('emotes', `${chosen}.png`),
            });
        }
    }

    function triggerTap(
        side: 'left' | 'right' | null = null,
        withReaction = false,
    ): void {
        const isLeft =
            side === 'left' ? true : side === 'right' ? false : !wasLeft.value;

        if (!isLeft) {
            farHit.value = false;

            if (leftTimer) {
                clearTimeout(leftTimer);
                leftTimer = null;
            }

            nearHit.value = true;

            if (rightTimer) {
                clearTimeout(rightTimer);
            }

            rightTimer = setTimeout(() => {
                nearHit.value = false;
                rightTimer = null;
            }, props.hitDuration);
        } else {
            nearHit.value = false;

            if (rightTimer) {
                clearTimeout(rightTimer);
                rightTimer = null;
            }

            farHit.value = true;

            if (leftTimer) {
                clearTimeout(leftTimer);
            }

            leftTimer = setTimeout(() => {
                farHit.value = false;
                leftTimer = null;
            }, props.hitDuration);
        }

        wasLeft.value = isLeft;

        if (withReaction) {
            spawnRandomReaction();
        }
    }

    function triggerPat(): void {
        isPatted.value = false;

        if (patRafId !== null) {
            cancelAnimationFrame(patRafId);
            patRafId = null;
        }

        if (patTimer) {
            clearTimeout(patTimer);
            patTimer = null;
        }

        patRafId = requestAnimationFrame(() => {
            patRafId = null;

            if (patTimer) {
                clearTimeout(patTimer);
                patTimer = null;
            }

            isPatted.value = true;
            patTimer = setTimeout(() => {
                isPatted.value = false;
                patTimer = null;
            }, 320);
        });
    }

    function stopAmbientLoop(): void {
        if (ambientInterval) {
            clearInterval(ambientInterval);
            ambientInterval = null;
        }
    }

    watch(
        () => props.ambientMode,
        (mode) => {
            stopAmbientLoop();

            if (mode === 'grooving') {
                const notes = ['♪', '♫'];
                ambientInterval = setInterval(() => {
                    const note =
                        notes[Math.floor(Math.random() * notes.length)];
                    callbacks.spawnPopup(note, 'note');
                }, 2600);
            } else if (mode === 'sleeping') {
                ambientInterval = setInterval(() => {
                    callbacks.spawnPopup('Zzz', 'zzz');
                }, 3400);
            }
        },
        { immediate: true },
    );

    function handlePointerDown(e: PointerEvent): void {
        if (
            !props.interactive ||
            (e.button !== 0 && e.pointerType === 'mouse')
        ) {
            return;
        }

        downX = e.clientX;
        downY = e.clientY;
        downTime = window.performance.now();
        isPointerMoved = false;

        triggerPat();
        triggerTap(null, false);
        callbacks.onPunch({ side: farHit.value ? 'left' : 'right' });
    }

    function handlePointerMove(e: PointerEvent): void {
        if (!props.interactive || isPointerMoved) {
            return;
        }

        if (Math.hypot(e.clientX - downX, e.clientY - downY) >= 10) {
            isPointerMoved = true;
        }
    }

    function handlePointerUp(e: PointerEvent): void {
        if (
            !props.interactive ||
            (e.button !== 0 && e.pointerType === 'mouse')
        ) {
            return;
        }

        const dist = Math.hypot(e.clientX - downX, e.clientY - downY);

        if (
            !isPointerMoved &&
            dist < 10 &&
            window.performance.now() - downTime < 450
        ) {
            spawnRandomReaction();
            callbacks.onTap(e);
        }
    }

    function handlePointerCancel(): void {
        isPointerMoved = true;
    }

    function handleKeyActivate(e: KeyboardEvent): void {
        if (!props.interactive) {
            return;
        }

        triggerPat();
        triggerTap(null, true);
        callbacks.onPunch({ side: farHit.value ? 'left' : 'right' });
        callbacks.onTap(e);
    }

    onBeforeUnmount(() => {
        stopAmbientLoop();

        if (patRafId !== null) {
            cancelAnimationFrame(patRafId);
            patRafId = null;
        }

        if (leftTimer) {
            clearTimeout(leftTimer);
        }

        if (rightTimer) {
            clearTimeout(rightTimer);
        }

        if (patTimer) {
            clearTimeout(patTimer);
        }
    });

    return {
        farHit,
        nearHit,
        isPatted,
        assetUrl,
        bodyIdleStyle,
        bodyPunchStyle,
        frontIdleStyle,
        frontPunchStyle,
        hatStyle,
        containerStyle,
        triggerTap,
        triggerPat,
        handlePointerDown,
        handlePointerMove,
        handlePointerUp,
        handlePointerCancel,
        handleKeyActivate,
    };
}
