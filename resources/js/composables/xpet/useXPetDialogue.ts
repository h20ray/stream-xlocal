import { useI18n } from 'vue-i18n';
import { useXLocalPlayer } from '@/composables/useXLocalPlayer';
import { useXPetShared } from '@/composables/xpet/useXPet';

export function useXPetDialogue() {
    const { t } = useI18n();

    function getRandomDialogue(): string {
        const { state: playerState } = useXLocalPlayer();
        const { petData } = useXPetShared();
        const pool: string[] = [];

        // 1. If user has custom bubble set, prioritize it
        if (petData.value?.custom_bubble) {
            pool.push(petData.value.custom_bubble);
            pool.push(petData.value.custom_bubble); // Weighted
        }

        // 2. Radio Station / Track context
        if (playerState.isPlaying && playerState.station) {
            const stationName = playerState.station.name;
            const trackTitle = playerState.metadata?.title;

            if (trackTitle) {
                pool.push(
                    t('xpet.dialogue.vibing_to_track', { track: trackTitle }),
                );
                pool.push(
                    t('xpet.dialogue.loving_song_on_station', {
                        station: stationName,
                    }),
                );
            } else {
                pool.push(
                    t('xpet.dialogue.listening_live_to_station', {
                        station: stationName,
                    }),
                );
                pool.push(
                    t('xpet.dialogue.fan_of_station', {
                        station: stationName,
                    }),
                );
            }

            pool.push(t('xpet.dialogue.grooving_to_rhythm'));
            pool.push(t('xpet.dialogue.turn_up_volume'));
        } else if (playerState.station) {
            pool.push(t('xpet.dialogue.station_paused'));
            pool.push(t('xpet.dialogue.dont_lose_streak'));
        } else {
            pool.push(t('xpet.dialogue.tune_in'));
            pool.push(t('xpet.dialogue.pick_station'));
        }

        // 3. Streak & Level context
        if (petData.value && petData.value.current_streak > 0) {
            pool.push(
                t('xpet.dialogue.streak_days', {
                    days: petData.value.current_streak,
                }),
            );
        }

        if (petData.value && petData.value.level > 1) {
            pool.push(
                t('xpet.dialogue.level_title', {
                    level: petData.value.level,
                    title: petData.value.honor_title,
                }),
            );
        }

        const randomIndex = Math.floor(Math.random() * pool.length);

        return pool[randomIndex] || t('xpet.dialogue.fallback');
    }

    return {
        getRandomDialogue,
    };
}
