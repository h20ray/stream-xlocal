<script setup lang="ts">
import { Check, Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Input } from '@/components/ui/input';
import { formatEmoteName } from '@/composables/xpet/useXPetData';
import type { XPetEmote } from '@/composables/xpet/useXPetData';

const props = defineProps<{
    emotes: XPetEmote[];
    modelValue: string | null;
    equippedEmote: string | null;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', emote: string | null): void;
}>();

const searchQuery = ref('');

const filteredEmotes = computed(() => {
    let list = props.emotes;

    if (searchQuery.value.trim()) {
        const q = searchQuery.value.toLowerCase();
        list = list.filter((e) =>
            (e.displayName || e.name).toLowerCase().includes(q),
        );
    }

    return list;
});

function getEmoteLabel(e: { name: string; displayName?: string }): string {
    return e.displayName || formatEmoteName(e.name);
}
</script>

<template>
    <div class="space-y-4">
        <!-- Search Bar -->
        <div class="relative">
            <Search
                class="absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-muted-foreground"
            />
            <Input
                v-model="searchQuery"
                type="text"
                :placeholder="$t('xpet.wardrobe.search_emotes')"
                class="h-8.5 rounded-2xl pl-8.5 text-xs"
            />
        </div>

        <!-- Emotes Grid -->
        <div
            class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 md:grid-cols-3 lg:grid-cols-4"
        >
            <button
                v-for="e in filteredEmotes"
                :key="e.name"
                type="button"
                class="group relative flex flex-col items-center rounded-2xl border p-2.5 text-center transition-all"
                :class="
                    modelValue === e.name
                        ? 'border-primary bg-primary/10 shadow-xs ring-2 ring-primary'
                        : 'border-border/60 bg-card/40 hover:border-border hover:bg-card/80'
                "
                @click="emit('update:modelValue', e.name)"
            >
                <span
                    v-if="e.name === equippedEmote"
                    class="py-0.2 absolute top-1.5 right-1.5 inline-flex items-center gap-0.5 rounded-md bg-emerald-500/20 px-1 text-[8px] font-black text-emerald-500 shadow-2xs"
                >
                    <Check class="size-2.5" />
                    {{ $t('xpet.wardrobe.equipped_badge') }}
                </span>

                <img
                    :src="`/images/xpet/emotes/${e.name}.png`"
                    class="size-12 object-contain transition-transform group-hover:scale-105"
                    alt=""
                    loading="lazy"
                />
                <span
                    class="mt-1.5 line-clamp-1 text-[11px] font-bold text-foreground"
                >
                    {{ getEmoteLabel(e) }}
                </span>
            </button>
        </div>
    </div>
</template>
