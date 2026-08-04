<script setup lang="ts">
import { Activity, Globe, Radio as RadioIcon, Server, Wifi } from '@lucide/vue';
import { computed, watchEffect } from 'vue';

const props = defineProps<{
    form: any;
    availableProviders?: Record<string, boolean>;
}>();

interface ProviderOption {
    id: string;
    nameKey: string;
    descKey: string;
    icon: any;
    colorClass: string;
}

const allProviders: ProviderOption[] = [
    {
        id: 'azuracast',
        nameKey: 'radio.stations.wizard.azura_cast_name',
        descKey: 'radio.stations.wizard.azura_cast_desc',
        icon: RadioIcon,
        colorClass: 'bg-primary/10 text-primary',
    },
    {
        id: 'icecast',
        nameKey: 'radio.stations.wizard.icecast_name',
        descKey: 'radio.stations.wizard.icecast_desc',
        icon: Server,
        colorClass: 'bg-emerald-500/10 text-emerald-500',
    },
    {
        id: 'shoutcast',
        nameKey: 'radio.stations.wizard.shoutcast_name',
        descKey: 'radio.stations.wizard.shoutcast_desc',
        icon: Wifi,
        colorClass: 'bg-indigo-500/10 text-indigo-500',
    },
    {
        id: 'revma',
        nameKey: 'radio.stations.wizard.revma_name',
        descKey: 'radio.stations.wizard.revma_desc',
        icon: Activity,
        colorClass: 'bg-sky-500/10 text-sky-500',
    },
    {
        id: 'radiojar',
        nameKey: 'radio.stations.wizard.radiojar_name',
        descKey: 'radio.stations.wizard.radiojar_desc',
        icon: RadioIcon,
        colorClass: 'bg-pink-500/10 text-pink-500',
    },
    {
        id: 'manual',
        nameKey: 'radio.stations.wizard.manual_name',
        descKey: 'radio.stations.wizard.manual_desc',
        icon: Globe,
        colorClass: 'bg-amber-500/10 text-amber-500',
    },
];

const enabledProviders = computed(() => {
    if (!props.availableProviders) {
        return allProviders;
    }

    return allProviders.filter(
        (p) => props.availableProviders?.[p.id] !== false,
    );
});

// Auto-select first available provider if current selection is disabled
watchEffect(() => {
    if (enabledProviders.value.length > 0) {
        const isCurrentValid = enabledProviders.value.some(
            (p) => p.id === props.form.provider,
        );

        if (!isCurrentValid) {
            props.form.provider = enabledProviders.value[0].id;
        }
    }
});
</script>

<template>
    <div class="space-y-6">
        <div class="space-y-2 text-center">
            <h2 class="text-xl font-semibold">
                {{ $t('radio.stations.wizard.step_1') }}
            </h2>
            <p class="text-sm text-muted-foreground">
                {{ $t('radio.stations.wizard.step_1_desc') }}
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 pt-4 md:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="provider in enabledProviders"
                :key="provider.id"
                class="flex cursor-pointer flex-col items-center gap-4 rounded-xl border-2 p-5 transition-all hover:border-primary/50"
                :class="
                    form.provider === provider.id
                        ? 'border-primary bg-primary/5 shadow-xs'
                        : 'border-border bg-card'
                "
                @click="form.provider = provider.id"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-lg"
                    :class="provider.colorClass"
                >
                    <component :is="provider.icon" class="size-6" />
                </div>
                <div class="text-center">
                    <h3 class="text-lg font-bold text-foreground">
                        {{ $t(provider.nameKey) }}
                    </h3>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ $t(provider.descKey) }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
