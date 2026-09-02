import { ref, onMounted, onBeforeUnmount } from 'vue';

export function useXPetPhysics() {
    const offsetX = ref(0);
    const isDragging = ref(false);
    let startX = 0;
    let initialOffset = 0;

    const STORAGE_KEY = 'xpet_dock_offset_x';

    onMounted(() => {
        const saved = localStorage.getItem(STORAGE_KEY);

        if (saved !== null && !isNaN(parseFloat(saved))) {
            offsetX.value = parseFloat(saved);
        }
    });

    function onDrag(e: PointerEvent) {
        if (!isDragging.value) {
            return;
        }

        const delta = e.clientX - startX;
        // Bound offset within reasonable range (-250px to 250px relative to default dock position)
        offsetX.value = Math.max(-280, Math.min(280, initialOffset + delta));
    }

    function endDrag() {
        if (!isDragging.value) {
            return;
        }

        isDragging.value = false;
        window.removeEventListener('pointermove', onDrag);
        window.removeEventListener('pointerup', endDrag);

        localStorage.setItem(STORAGE_KEY, offsetX.value.toString());
    }

    function startDrag(e: PointerEvent) {
        isDragging.value = true;
        startX = e.clientX;
        initialOffset = offsetX.value;

        window.addEventListener('pointermove', onDrag);
        window.addEventListener('pointerup', endDrag);
    }

    function resetPosition() {
        offsetX.value = 0;
        localStorage.removeItem(STORAGE_KEY);
    }

    onBeforeUnmount(() => {
        if (isDragging.value) {
            isDragging.value = false;
            window.removeEventListener('pointermove', onDrag);
            window.removeEventListener('pointerup', endDrag);
        }
    });

    return {
        offsetX,
        isDragging,
        startDrag,
        resetPosition,
    };
}
