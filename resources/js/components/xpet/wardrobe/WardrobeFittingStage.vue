<script setup lang="ts">
import { Check, Loader2, Shuffle } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import XPetStagePedestal from '@/components/xpet/XPetStagePedestal.vue';

withDefaults(
    defineProps<{
        skin?: string;
        hat?: string | null;
        emote?: string | null;
        name?: string;
        honorTitle?: string | null;
        customBubble?: string | null;
        rarity?: string;
        rarityColor?: string;
        saveState?: 'idle' | 'saving' | 'saved';
        bouncing?: boolean;
        canRandomize?: boolean;
    }>(),
    {
        skin: 'Cat',
        hat: null,
        emote: null,
        name: 'xPet',
        honorTitle: null,
        customBubble: null,
        rarity: 'common',
        rarityColor: '#0D9488',
        saveState: 'idle',
        bouncing: false,
        canRandomize: true,
    },
);

const emit = defineEmits<{
    (e: 'randomize'): void;
}>();
</script>

<template>
    <div
        class="sticky top-0 z-20 flex flex-col gap-3 overflow-hidden rounded-3xl border border-white/12 bg-gradient-to-b from-slate-950/90 via-card/90 to-slate-950/85 p-3 shadow-[0_12px_36px_rgba(0,0,0,0.35)] backdrop-blur-md md:col-span-5 md:self-start md:p-5"
    >
        <!-- Ambient Night Stage Stars -->
        <div
            class="pointer-events-none absolute inset-0 opacity-35"
            :style="{
                background: `radial-gradient(circle at 50% 42%, color-mix(in srgb, ${rarityColor} 22%, transparent) 0%, transparent 65%)`,
            }"
        />
        <div class="flex w-full items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span
                    class="text-[10px] font-black tracking-wider text-muted-foreground uppercase"
                >
                    {{ $t('xpet.wardrobe.current_companion') }}
                </span>

                <span
                    v-if="saveState === 'saving'"
                    role="status"
                    aria-live="polite"
                    class="inline-flex items-center gap-1 rounded-full bg-muted px-2 py-0.5 text-[9px] font-bold text-muted-foreground"
                >
                    <Loader2 class="size-2.5 animate-spin" />
                    {{ $t('xpet.wardrobe.saving_status') }}
                </span>
                <span
                    v-else-if="saveState === 'saved'"
                    role="status"
                    aria-live="polite"
                    class="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 px-2 py-0.5 text-[9px] font-bold text-emerald-600 dark:text-emerald-400"
                >
                    <Check class="size-2.5" />
                    {{ $t('xpet.wardrobe.saved_status') }}
                </span>
            </div>

            <span
                class="rounded-full border px-2.5 py-0.5 text-[10px] font-black tracking-wider uppercase"
                :style="{
                    color: rarityColor,
                    borderColor: `${rarityColor}40`,
                    backgroundColor: `${rarityColor}15`,
                }"
            >
                {{ $t(`xpet.dex.rarity_${rarity}`) }}
            </span>
        </div>

        <!-- Mobile Sticky Compact Preview (<md) -->
        <div class="flex items-center justify-between gap-3 md:hidden">
            <div
                class="flex items-center gap-3 transition-transform duration-300"
                :class="bouncing ? 'scale-105' : 'scale-100'"
            >
                <XPetStagePedestal
                    :skin="skin"
                    :hat="hat"
                    :emote="emote"
                    :size="72"
                    :rarity="rarity"
                    :rarity-color="rarityColor"
                    :animated="true"
                />
                <div class="min-w-0">
                    <h4
                        class="truncate text-sm font-black tracking-tight"
                        :style="{ color: rarityColor }"
                    >
                        {{ name }}
                    </h4>
                    <p
                        v-if="honorTitle"
                        class="truncate text-[11px] font-bold text-muted-foreground"
                    >
                        {{ honorTitle }}
                    </p>
                </div>
            </div>

            <Button
                v-if="canRandomize"
                type="button"
                size="sm"
                variant="secondary"
                class="h-8 shrink-0 gap-1.5 rounded-xl px-3 text-[11px] font-extrabold"
                @click="emit('randomize')"
            >
                <Shuffle class="size-3.5" />
                <span>{{ $t('xpet.wardrobe.surprise_me') }}</span>
            </Button>
        </div>

        <!-- Desktop Full Fitting Stage (>=md) -->
        <div
            class="relative my-2 hidden w-full flex-col items-center justify-center md:flex"
        >
            <!-- Live Speech Bubble Preview -->
            <div
                v-if="customBubble && customBubble.trim().length > 0"
                class="relative z-30 mb-1 max-w-[220px] rounded-2xl border border-white/15 bg-zinc-900/90 px-3 py-1.5 text-center text-[11px] font-bold text-zinc-100 shadow-lg backdrop-blur-md"
            >
                <span class="line-clamp-2">{{ customBubble }}</span>
                <span
                    class="absolute -bottom-1.5 left-1/2 size-2.5 -translate-x-1/2 rotate-45 border-r border-b border-white/15 bg-zinc-900/90"
                />
            </div>

            <div
                class="relative z-10 flex flex-col items-center transition-transform duration-300"
                :class="bouncing ? 'scale-105' : 'scale-100'"
            >
                <XPetStagePedestal
                    :skin="skin"
                    :hat="hat"
                    :emote="emote"
                    :size="140"
                    :rarity="rarity"
                    :rarity-color="rarityColor"
                    :label="name"
                    :sublabel="honorTitle"
                    :animated="true"
                />
            </div>

            <Button
                v-if="canRandomize"
                type="button"
                size="sm"
                variant="secondary"
                class="mt-4 h-9 w-full max-w-[220px] gap-1.5 rounded-2xl border border-teal-400/30 bg-teal-500/15 text-xs font-extrabold text-teal-200 shadow-sm transition-all hover:border-teal-400/50 hover:bg-teal-500/25 active:scale-95"
                @click="emit('randomize')"
            >
                <Shuffle class="size-3.5 text-teal-300" />
                <span>{{ $t('xpet.wardrobe.surprise_me') }}</span>
            </Button>
        </div>
    </div>
</template>
