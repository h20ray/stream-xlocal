<script setup lang="ts">
import { computed } from 'vue';
import { energyMap } from '@/lib/ptcg/energy-map';

const props = defineProps<{
    text?: string | null;
}>();

interface Token {
    isIcon: boolean;
    text: string;
    iconSrc?: string;
    alt?: string;
}

const tokens = computed<Token[]>(() => {
    if (!props.text) {
        return [];
    }

    // Split text by bracketed tokens, e.g. [G], [R], [W], [C], etc.
    const parts = props.text.split(/(\[[a-zA-Z]+\])/g);
    const result: Token[] = [];

    for (const part of parts) {
        if (!part) {
            continue;
        }

        const match = part.match(/^\[([a-zA-Z]+)\]$/);

        if (match) {
            const key = match[1].toLowerCase();
            const energyType = energyMap[key];

            if (energyType) {
                result.push({
                    isIcon: true,
                    text: part,
                    iconSrc: `/icons/pokemon-types/${energyType}.png`,
                    alt:
                        energyType.charAt(0).toUpperCase() +
                        energyType.slice(1),
                });
                continue;
            }
        }

        result.push({
            isIcon: false,
            text: part,
        });
    }

    return result;
});
</script>

<template>
    <span>
        <template v-for="(token, index) in tokens" :key="index">
            <span
                v-if="token.isIcon"
                class="mx-0.5 inline-block h-3.5 w-3.5 -translate-y-[1px] bg-current align-middle transition-transform select-none hover:scale-110"
                :style="{
                    maskImage: `url('${token.iconSrc}')`,
                    WebkitMaskImage: `url('${token.iconSrc}')`,
                    maskSize: 'contain',
                    WebkitMaskSize: 'contain',
                    maskRepeat: 'no-repeat',
                    WebkitMaskRepeat: 'no-repeat',
                    maskPosition: 'center',
                    WebkitMaskPosition: 'center',
                }"
                :title="token.alt"
                :aria-label="token.alt"
            />
            <template v-else>{{ token.text }}</template>
        </template>
    </span>
</template>
