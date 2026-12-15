import { onBeforeUnmount, ref } from 'vue';

export type XPetPopupVariant =
    'exp' | 'coins' | 'heart' | 'combo' | 'note' | 'zzz' | 'info';

export interface XPetParticle {
    id: number;
    type: 'emoji' | 'chat' | 'popup';
    variant?: XPetPopupVariant;
    src?: string;
    text?: string;
    style: Record<string, string>;
}

const MAX_POOL_SIZE = 14;

export function useXPetParticles() {
    const particles = ref<XPetParticle[]>([]);
    const timeouts = new Set<ReturnType<typeof setTimeout>>();
    let idCounter = 0;

    function pushParticle(particle: XPetParticle, durationMs = 1100): void {
        particles.value.push(particle);

        if (particles.value.length > MAX_POOL_SIZE) {
            particles.value.shift();
        }

        const timeoutId = setTimeout(() => {
            particles.value = particles.value.filter(
                (item) => item.id !== particle.id,
            );
            timeouts.delete(timeoutId);
        }, durationMs);

        timeouts.add(timeoutId);
    }

    function spawnParticle(payload: {
        type: 'emoji' | 'chat';
        src?: string;
        text?: string;
    }): void {
        const id = ++idCounter;
        const isChat = payload.type === 'chat';
        const left = isChat ? '50%' : `${45 + (Math.random() - 0.5) * 18}%`;
        const rot = isChat ? '0deg' : `${(Math.random() - 0.5) * 20}deg`;
        const dx = isChat
            ? (Math.random() - 0.5) * 14
            : (Math.random() - 0.5) * 44;
        const top = isChat ? '6%' : '14%';

        pushParticle(
            {
                id,
                type: payload.type,
                src: payload.src,
                text: payload.text,
                style: {
                    '--drift-x': `${dx}px`,
                    '--rot': rot,
                    left,
                    top,
                },
            },
            isChat ? 1600 : 1100,
        );
    }

    function spawnPopup(
        text: string,
        variant: XPetPopupVariant = 'info',
    ): void {
        const id = ++idCounter;
        const isAmbient = variant === 'note' || variant === 'zzz';
        const left = isAmbient
            ? `${54 + (Math.random() - 0.5) * 28}%`
            : `${50 + (Math.random() - 0.5) * 26}%`;
        const dx =
            variant === 'zzz'
                ? 14 + Math.random() * 14
                : (Math.random() - 0.5) * 34;
        const rot =
            variant === 'combo'
                ? `${(Math.random() - 0.5) * 10}deg`
                : variant === 'note'
                  ? `${(Math.random() - 0.5) * 22}deg`
                  : '0deg';
        const top = variant === 'combo' ? '2%' : isAmbient ? '18%' : '12%';

        pushParticle(
            {
                id,
                type: 'popup',
                variant,
                text,
                style: {
                    '--drift-x': `${dx}px`,
                    '--rot': rot,
                    left,
                    top,
                },
            },
            variant === 'combo' ? 950 : isAmbient ? 1300 : 900,
        );
    }

    function clearParticles(): void {
        timeouts.forEach((timer) => clearTimeout(timer));
        timeouts.clear();
        particles.value = [];
    }

    onBeforeUnmount(() => {
        clearParticles();
    });

    return {
        particles,
        spawnParticle,
        spawnPopup,
        clearParticles,
    };
}
