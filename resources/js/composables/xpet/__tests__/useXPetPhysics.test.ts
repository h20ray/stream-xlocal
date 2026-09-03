import { beforeEach, describe, expect, it, vi } from 'vitest';
import { useXPetPhysics } from '../useXPetPhysics';

describe('useXPetPhysics', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        localStorage.clear();
        document.body.innerHTML = '';
        Object.defineProperty(window, 'innerWidth', {
            value: 1440,
            configurable: true,
        });
    });

    it('constrains drag bounds inside the player container on desktop', () => {
        // Create mock radio player element (sidebar inset at x=260 to x=1432)
        const player = document.createElement('div');
        player.setAttribute('data-slot', 'radio-player');
        player.getBoundingClientRect = () =>
            ({
                left: 260,
                right: 1432,
                top: 800,
                bottom: 856,
                width: 1172,
                height: 56,
            }) as DOMRect;
        document.body.appendChild(player);

        const { offsetX, startDrag } = useXPetPhysics();

        // Mouse pointer down on pet
        startDrag(
            new PointerEvent('pointerdown', {
                button: 0,
                clientX: 1400,
                clientY: 820,
                pointerType: 'mouse',
            }),
        );

        // Drag far to the left (e.g. over sidebar at x=100)
        window.dispatchEvent(
            new PointerEvent('pointermove', {
                clientX: 100,
                clientY: 820,
                pointerType: 'mouse',
            }),
        );

        // Expect offsetX to be clamped so pet's left edge doesn't cross player left edge (260 + 12)
        // Min bound formula: 260 + 12 - 1440 + 28 + 100 = -1040 (with elastic damping slightly below)
        expect(offsetX.value).toBeGreaterThanOrEqual(-1075);
        expect(offsetX.value).toBeLessThan(-900);

        // Drag far to the right (past screen edge)
        window.dispatchEvent(
            new PointerEvent('pointermove', {
                clientX: 2000,
                clientY: 820,
                pointerType: 'mouse',
            }),
        );

        // Max bound: 1432 - 12 - 1440 + 28 = 8 (with elastic damping slightly above)
        expect(offsetX.value).toBeLessThanOrEqual(45);
    });

    it('constrains drag bounds on mobile full width', () => {
        Object.defineProperty(window, 'innerWidth', {
            value: 390,
            configurable: true,
        });

        const player = document.createElement('div');
        player.setAttribute('data-slot', 'radio-player');
        player.getBoundingClientRect = () =>
            ({
                left: 0,
                right: 390,
                top: 700,
                bottom: 756,
                width: 390,
                height: 56,
            }) as DOMRect;
        document.body.appendChild(player);

        const { offsetX, startDrag } = useXPetPhysics();

        startDrag(
            new PointerEvent('pointerdown', {
                button: 0,
                clientX: 360,
                clientY: 720,
                pointerType: 'touch',
            }),
        );

        // Drag far to the left
        window.dispatchEvent(
            new PointerEvent('pointermove', {
                clientX: 0,
                clientY: 720,
                pointerType: 'touch',
            }),
        );

        // Min bound on mobile: 0 + 12 - 390 + 28 + 100 = -250 (with elastic damping)
        expect(offsetX.value).toBeGreaterThanOrEqual(-285);
        expect(offsetX.value).toBeLessThan(-200);
    });
});
