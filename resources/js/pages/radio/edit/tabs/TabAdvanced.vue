<script setup lang="ts">
import { computed, watch } from 'vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    form: any;
    collections: any;
}>();

const isRadioJar = computed(() => {
    return (
        props.form.provider === 'radiojar' ||
        (typeof props.form.stream_url === 'string' &&
            props.form.stream_url.toLowerCase().includes('radiojar.com'))
    );
});

watch(
    isRadioJar,
    (disabled) => {
        if (disabled && props.form.settings_json) {
            props.form.settings_json.stream_proxy_enabled = false;
        }
    },
    { immediate: true },
);
</script>

<template>
    <div class="space-y-4">
        <!-- Stream Proxy Configuration -->
        <Card class="border-border bg-card">
            <CardHeader class="border-b border-border">
                <CardTitle>{{
                    $t('radio.stations.stream_proxy_config')
                }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.stream_proxy_config_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="pt-6">
                <div
                    class="flex items-start gap-3 rounded-lg border p-4 transition-colors"
                    :class="
                        isRadioJar
                            ? 'bg-muted/20 opacity-60'
                            : 'hover:bg-muted/10'
                    "
                >
                    <Checkbox
                        id="stream_proxy_enabled"
                        :checked="
                            !isRadioJar &&
                            form.settings_json.stream_proxy_enabled
                        "
                        :disabled="isRadioJar"
                        :key="
                            isRadioJar
                                ? 'disabled-radiojar'
                                : form.settings_json.stream_proxy_enabled
                                  ? 'enabled'
                                  : 'disabled'
                        "
                        @update:checked="
                            (checked: boolean | 'indeterminate') => {
                                if (!isRadioJar) {
                                    form.settings_json.stream_proxy_enabled =
                                        checked === true;
                                }
                            }
                        "
                    />
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <Label
                                for="stream_proxy_enabled"
                                class="text-sm font-semibold"
                                :class="
                                    isRadioJar
                                        ? 'cursor-not-allowed opacity-70'
                                        : 'cursor-pointer'
                                "
                            >
                                {{ $t('radio.stations.enable_stream_proxy') }}
                            </Label>
                            <span
                                v-if="isRadioJar"
                                class="rounded bg-amber-500/10 px-2 py-0.5 text-[10px] font-medium text-amber-600 dark:text-amber-400"
                            >
                                {{
                                    $t(
                                        'radio.stations.stream_proxy_disabled_radiojar',
                                    )
                                }}
                            </span>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{ $t('radio.stations.enable_stream_proxy_desc') }}
                        </p>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Collections Management -->
        <Card class="border-border bg-card">
            <CardHeader class="border-b border-border">
                <CardTitle>{{
                    $t('radio.stations.collections_mapping')
                }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.collections_mapping_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="grid grid-cols-2 gap-4">
                <div
                    v-for="col in collections?.data ?? []"
                    :key="col.id"
                    class="flex items-center gap-3 rounded-lg border p-3 hover:bg-muted/10"
                >
                    <Checkbox
                        :id="'col-' + col.id"
                        :checked="form.collections.includes(col.id)"
                        :key="
                            'col-' +
                            col.id +
                            '-' +
                            (form.collections.includes(col.id)
                                ? 'checked'
                                : 'unchecked')
                        "
                        @update:checked="
                            (checked: boolean | 'indeterminate') => {
                                if (checked === true) {
                                    form.collections.push(col.id);
                                } else {
                                    form.collections = form.collections.filter(
                                        (id: number) => id !== col.id,
                                    );
                                }
                            }
                        "
                    />
                    <div>
                        <Label
                            :for="'col-' + col.id"
                            class="cursor-pointer text-sm font-semibold"
                            >{{ col.name }}</Label
                        >
                        <p class="text-xs text-muted-foreground">
                            {{
                                col.description ||
                                $t('radio.stations.no_description')
                            }}
                        </p>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
