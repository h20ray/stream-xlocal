<script setup lang="ts">
import { Check, Search, Crown } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Input } from '@/components/ui/input';
import type { XPetAccessory } from '@/composables/xpet/useXPetData';

const props = defineProps<{
    accessories: XPetAccessory[];
    modelValue: string | null;
    equippedHat: string | null;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', hat: string | null): void;
}>();

const searchQuery = ref('');

const filteredAccessories = computed(() => {
    let list = props.accessories;

    if (searchQuery.value.trim()) {
        const q = searchQuery.value.toLowerCase();
        list = list.filter((a) =>
            (a.displayName || a.name).toLowerCase().includes(q),
        );
    }

    return list;
});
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
                :placeholder="$t('xpet.wardrobe.search_hats')"
                class="h-8.5 rounded-2xl pl-8.5 text-xs"
            />
        </div>

        <!-- Hats Grid -->
        <div
            class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 md:grid-cols-3 lg:grid-cols-4"
        >
            <!-- None / Remove Hat Card -->
            <button
                type="button"
                class="group relative flex flex-col items-center justify-center rounded-2xl border p-2.5 text-center transition-all"
                :class="
                    modelValue === null
                        ? 'border-primary bg-primary/10 shadow-xs ring-2 ring-primary'
                        : 'border-border/60 bg-card/40 hover:border-border hover:bg-card/80'
                "
                @click="emit('update:modelValue', null)"
            >
                <span
                    v-if="equippedHat === null"
                    class="py-0.2 absolute top-1.5 right-1.5 inline-flex items-center gap-0.5 rounded-md bg-emerald-500/20 px-1 text-[8px] font-black text-emerald-500 shadow-2xs"
                >
                    <Check class="size-2.5" />
                    {{ $t('xpet.wardrobe.equipped_badge') }}
                </span>
                <div
                    class="flex size-12 items-center justify-center rounded-xl bg-muted/40 text-muted-foreground transition-transform group-hover:scale-110"
                >
                    <Crown class="size-6 opacity-40" />
                </div>
                <span
                    class="mt-1.5 line-clamp-1 text-xs font-extrabold text-foreground"
                >
                    {{ $t('xpet.wardrobe.remove_hat') }}
                </span>
            </button>

            <!-- Accessories Cards -->
            <button
                v-for="a in filteredAccessories"
                :key="a.name"
                type="button"
                class="group relative flex flex-col items-center rounded-2xl border p-2.5 text-center transition-all"
                :class="
                    modelValue === a.name
                        ? 'border-primary bg-primary/10 shadow-xs ring-2 ring-primary'
                        : 'border-border/60 bg-card/40 hover:border-border hover:bg-card/80'
                "
                @click="emit('update:modelValue', a.name)"
            >
                <span
                    v-if="a.name === equippedHat"
                    class="py-0.2 absolute top-1.5 right-1.5 inline-flex items-center gap-0.5 rounded-md bg-emerald-500/20 px-1 text-[8px] font-black text-emerald-500 shadow-2xs"
                >
                    <Check class="size-2.5" />
                    {{ $t('xpet.wardrobe.equipped_badge') }}
                </span>

                <img
                    :src="`/images/xpet/hats/${a.name}.png`"
                    class="size-12 object-contain transition-transform group-hover:scale-105"
                    alt=""
                    loading="lazy"
                />
                <span
                    class="mt-1.5 line-clamp-1 text-xs font-extrabold text-foreground"
                >
                    {{ a.displayName || a.name }}
                </span>
            </button>
        </div>
    </div>
</template>
