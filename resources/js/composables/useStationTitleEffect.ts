import { computed } from 'vue';
import type { ComputedRef } from 'vue';
import type { PlayerStation } from './player/types';

/**
 * Resolves the premium station title text-effect from the player state's
 * station, tolerating a stringified `settings_json` (produced by the backend
 * serializer) and falling back to `null` when the station is not premium or
 * has no active effect.
 *
 * Shared by PlayerTrackInfo and DashboardFloatingPlayer so the two compact
 * title rows cannot drift apart in effect selection or seed-color handling.
 */
export function useStationTitleEffect(
    station: () => PlayerStation | null,
    isStationPremium: () => boolean,
    isPlaying: () => boolean,
): {
    titleEffect: ComputedRef<string | null>;
    titleEffectTrigger: ComputedRef<'always' | 'disabled'>;
} {
    const titleEffect = computed(() => {
        if (!isStationPremium()) {
            return null;
        }

        // settings_json is typed as an object but may arrive stringified from
        // the backend serializer, so treat it as any.
        let settings: any = station()?.settings_json;

        if (typeof settings === 'string') {
            try {
                settings = JSON.parse(settings);
            } catch {
                settings = undefined;
            }
        }

        const fx = settings?.title_effect;

        return fx && fx !== 'none' ? fx : null;
    });

    const titleEffectTrigger = computed<'always' | 'disabled'>(() => {
        return isPlaying() ? 'always' : 'disabled';
    });

    return {
        titleEffect,
        titleEffectTrigger,
    };
}
