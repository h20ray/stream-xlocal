import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted } from 'vue';
import type { Ref } from 'vue';

/**
 * "Ada perubahan yang belum disimpan" warning when leaving the editor, both
 * for Inertia link visits and for closing / reloading the browser tab.
 * Non-GET visits (the editor's own saves) are never blocked.
 */
export function useUnsavedChangesGuard(
    isDirty: Ref<boolean>,
    message: () => string,
): void {
    let removeInertiaListener: (() => void) | null = null;

    function onBeforeUnload(event: BeforeUnloadEvent): void {
        if (!isDirty.value) {
            return;
        }

        event.preventDefault();
        event.returnValue = '';
    }

    onMounted(() => {
        window.addEventListener('beforeunload', onBeforeUnload);

        removeInertiaListener = router.on('before', (event) => {
            const visit = event.detail.visit;

            if (visit.method !== 'get' || !isDirty.value) {
                return;
            }

            // Partial reloads and URL replacements on the same page are not "leaving".
            if (visit.only.length > 0) {
                return;
            }

            if (!window.confirm(message())) {
                event.preventDefault();
            }
        });
    });

    onBeforeUnmount(() => {
        window.removeEventListener('beforeunload', onBeforeUnload);
        removeInertiaListener?.();
    });
}
