<script setup lang="ts">
import { Dices, Moon, RotateCcw, Sun } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { AndoruM3WallpaperAspectRatio } from '@/lib/andoruM3/andoruM3WallpaperEngine';

defineProps<{
    isDark: boolean;
    activeAspect: AndoruM3WallpaperAspectRatio;
}>();

const emit = defineEmits<{
    (e: 'toggleDark'): void;
    (e: 'shuffleSeed'): void;
    (e: 'reset'): void;
}>();
</script>

<template>
    <div
        class="relative flex shrink-0 flex-col items-center justify-center border-b border-border/80 bg-muted/20 p-3 sm:p-6 lg:col-span-7 lg:overflow-y-auto lg:border-r lg:border-b-0"
    >
        <div
            class="absolute top-2.5 right-2.5 z-10 flex items-center gap-1.5 sm:top-4 sm:right-4 sm:gap-2"
        >
            <Button
                type="button"
                variant="secondary"
                size="sm"
                class="h-7 gap-1.5 rounded-full border border-border/80 bg-card/90 px-2 text-xs shadow-xs backdrop-blur-sm sm:h-8 sm:px-3"
                @click="emit('toggleDark')"
            >
                <Sun v-if="!isDark" class="size-3.5 text-amber-500" />
                <Moon v-else class="size-3.5 text-indigo-400" />
                <span class="hidden sm:inline">
                    {{
                        isDark
                            ? $t('radio.stations.m3_dark_mode')
                            : $t('radio.stations.m3_light_mode')
                    }}
                </span>
            </Button>

            <Button
                type="button"
                variant="secondary"
                size="sm"
                class="h-7 gap-1.5 rounded-full border border-border/80 bg-card/90 px-2 text-xs shadow-xs backdrop-blur-sm sm:h-8 sm:px-3"
                :title="$t('radio.stations.m3_shuffle_layout')"
                @click="emit('shuffleSeed')"
            >
                <Dices class="size-3.5" />
                <span class="hidden sm:inline">
                    {{ $t('radio.stations.m3_shuffle_layout') }}
                </span>
            </Button>

            <Button
                type="button"
                variant="secondary"
                size="sm"
                class="h-7 gap-1.5 rounded-full border border-border/80 bg-card/90 px-2 text-xs shadow-xs backdrop-blur-sm hover:text-foreground sm:h-8 sm:px-3"
                :title="$t('radio.stations.m3_reset_settings')"
                @click="emit('reset')"
            >
                <RotateCcw class="size-3.5" />
                <span class="hidden sm:inline">
                    {{ $t('radio.stations.m3_reset_settings') }}
                </span>
            </Button>
        </div>

        <div
            class="relative flex max-h-[220px] w-full items-center justify-center overflow-hidden rounded-2xl border border-border/80 bg-background/50 shadow-xl backdrop-blur-sm transition-all sm:max-h-[340px] lg:max-h-[460px]"
            :class="[
                activeAspect === 'banner'
                    ? 'aspect-video'
                    : activeAspect === 'logo'
                      ? 'aspect-square max-w-[220px] sm:max-w-[340px] lg:max-w-[400px]'
                      : 'aspect-[9/16] max-h-[220px] max-w-[140px] sm:max-h-[340px] sm:max-w-[200px] lg:max-h-[460px] lg:max-w-[260px]',
            ]"
        >
            <slot />
        </div>
    </div>
</template>
