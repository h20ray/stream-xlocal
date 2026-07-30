<script setup lang="ts">
import { Activity, Globe, Radio as RadioIcon, Server, Wifi } from '@lucide/vue';

defineProps<{
    form: any;
}>();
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
            <!-- AzuraCast -->
            <div
                class="flex cursor-pointer flex-col items-center gap-4 rounded-xl border-2 p-5 transition-all hover:border-primary/50"
                :class="
                    form.provider === 'azuracast'
                        ? 'border-primary bg-primary/5 shadow-sm'
                        : 'border-border bg-card'
                "
                @click="form.provider = 'azuracast'"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-lg bg-primary/10 text-primary"
                >
                    <RadioIcon class="size-6" />
                </div>
                <div class="text-center">
                    <h3 class="text-lg font-bold text-foreground">
                        {{ $t('radio.stations.wizard.azura_cast_name') }}
                    </h3>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ $t('radio.stations.wizard.azura_cast_desc') }}
                    </p>
                </div>
            </div>

            <!-- Icecast -->
            <div
                class="flex cursor-pointer flex-col items-center gap-4 rounded-xl border-2 p-5 transition-all hover:border-primary/50"
                :class="
                    form.provider === 'icecast'
                        ? 'border-primary bg-primary/5 shadow-sm'
                        : 'border-border bg-card'
                "
                @click="form.provider = 'icecast'"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-500"
                >
                    <Server class="size-6" />
                </div>
                <div class="text-center">
                    <h3 class="text-lg font-bold text-foreground">
                        {{ $t('radio.stations.wizard.icecast_name') }}
                    </h3>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ $t('radio.stations.wizard.icecast_desc') }}
                    </p>
                </div>
            </div>

            <!-- Shoutcast -->
            <div
                class="flex cursor-pointer flex-col items-center gap-4 rounded-xl border-2 p-5 transition-all hover:border-primary/50"
                :class="
                    form.provider === 'shoutcast'
                        ? 'border-primary bg-primary/5 shadow-sm'
                        : 'border-border bg-card'
                "
                @click="form.provider = 'shoutcast'"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-lg bg-indigo-500/10 text-indigo-500"
                >
                    <Wifi class="size-6" />
                </div>
                <div class="text-center">
                    <h3 class="text-lg font-bold text-foreground">
                        {{ $t('radio.stations.wizard.shoutcast_name') }}
                    </h3>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ $t('radio.stations.wizard.shoutcast_desc') }}
                    </p>
                </div>
            </div>

            <!-- RCS Revma -->
            <div
                class="flex cursor-pointer flex-col items-center gap-4 rounded-xl border-2 p-5 transition-all hover:border-primary/50"
                :class="
                    form.provider === 'revma'
                        ? 'border-primary bg-primary/5 shadow-sm'
                        : 'border-border bg-card'
                "
                @click="form.provider = 'revma'"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-lg bg-sky-500/10 text-sky-500"
                >
                    <Activity class="size-6" />
                </div>
                <div class="text-center">
                    <h3 class="text-lg font-bold text-foreground">
                        {{ $t('radio.stations.wizard.revma_name') }}
                    </h3>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ $t('radio.stations.wizard.revma_desc') }}
                    </p>
                </div>
            </div>

            <!-- Manual -->
            <div
                class="flex cursor-pointer flex-col items-center gap-4 rounded-xl border-2 p-5 transition-all hover:border-primary/50"
                :class="
                    form.provider === 'manual'
                        ? 'border-primary bg-primary/5 shadow-sm'
                        : 'border-border bg-card'
                "
                @click="form.provider = 'manual'"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-lg bg-amber-500/10 text-amber-500"
                >
                    <Globe class="size-6" />
                </div>
                <div class="text-center">
                    <h3 class="text-lg font-bold text-foreground">
                        {{ $t('radio.stations.wizard.manual_name') }}
                    </h3>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ $t('radio.stations.wizard.manual_desc') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
