<script setup lang="ts">
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import XPetStagePedestal from '@/components/xpet/XPetStagePedestal.vue';

defineProps<{
    starterSkin: string;
    petName: string;
    errorMessage: string;
}>();

const emit = defineEmits<{
    (e: 'update:petName', value: string): void;
    (e: 'submit'): void;
}>();
</script>

<template>
    <div
        class="hatch-reveal relative z-10 flex w-full flex-col items-center gap-4"
    >
        <XPetStagePedestal
            :skin="starterSkin"
            :size="144"
            rarity="common"
            :animated="true"
            :interactive="true"
            :label="petName.trim() || $t('xpet.hatch.default_name')"
        />

        <div class="w-full space-y-2 text-left">
            <Label
                for="xpet-hatch-name"
                class="text-xs font-bold text-foreground"
            >
                {{ $t('xpet.hatch.name_label') }}
            </Label>
            <Input
                id="xpet-hatch-name"
                :model-value="petName"
                maxlength="30"
                :placeholder="$t('xpet.hatch.name_placeholder')"
                class="rounded-xl"
                @update:model-value="emit('update:petName', String($event))"
                @keyup.enter="emit('submit')"
            />
        </div>

        <p
            v-if="errorMessage"
            role="alert"
            class="text-xs font-semibold text-destructive"
        >
            {{ errorMessage }}
        </p>
    </div>
</template>

<style scoped>
.hatch-reveal {
    animation: hatchSpring 0.48s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
}

@keyframes hatchSpring {
    0% {
        opacity: 0;
        transform: scale(0.7) translateY(14px);
    }
    100% {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

@media (prefers-reduced-motion: reduce) {
    .hatch-reveal {
        animation: none;
    }
}
</style>
