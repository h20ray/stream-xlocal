<script setup lang="ts">
import { GitMerge, Layers, Check } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

export interface MergeItem {
    title: string;
    artist: string;
    play_count: number;
}

const props = defineProps<{
    isOpen: boolean;
    selectedItems: MergeItem[];
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'merged'): void;
}>();

const { t } = useI18n();

const primaryIndex = ref(0);
const loading = ref(false);
const errorMessage = ref('');

async function submitMerge(): Promise<void> {
    if (props.selectedItems.length < 2) {
        return;
    }

    loading.value = true;
    errorMessage.value = '';

    const primary = props.selectedItems[primaryIndex.value];
    const secondaries = props.selectedItems.filter(
        (_, idx) => idx !== primaryIndex.value,
    );

    try {
        const csrfToken =
            (
                document.querySelector(
                    'meta[name="csrf-token"]',
                ) as HTMLMetaElement
            )?.content || '';

        const res = await fetch('/admin/radio/analytics/merge-tracks', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
            },
            body: JSON.stringify({
                primary_title: primary.title,
                primary_artist: primary.artist,
                secondary_items: secondaries.map((s) => ({
                    title: s.title,
                    artist: s.artist,
                })),
            }),
        });

        if (res.ok) {
            emit('merged');
            emit('close');
        } else {
            const errData = await res.json();
            errorMessage.value =
                errData.message || t('radio.analytics.merge.merge_failed');
        }
    } catch (err) {
        console.error('Merge Tracks Error:', err);
        errorMessage.value = t('radio.analytics.merge.merge_error');
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div
        v-if="isOpen"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
    >
        <Card class="w-full max-w-lg border-border bg-card shadow-xl">
            <CardHeader class="pb-3">
                <CardTitle
                    class="flex items-center gap-2 text-base font-semibold"
                >
                    <GitMerge class="size-4 text-primary" />
                    {{ $t('radio.analytics.merge.modal_title') }}
                </CardTitle>
                <CardDescription class="text-xs">
                    {{ $t('radio.analytics.merge.modal_desc') }}
                </CardDescription>
            </CardHeader>

            <CardContent class="space-y-4">
                <div>
                    <label
                        class="mb-2 block text-xs font-medium text-muted-foreground"
                    >
                        {{ $t('radio.analytics.merge.select_primary') }}
                    </label>

                    <div class="max-h-60 space-y-2 overflow-y-auto pr-1">
                        <div
                            v-for="(item, idx) in selectedItems"
                            :key="idx"
                            class="flex cursor-pointer items-center justify-between rounded-lg border p-2.5 transition-colors"
                            :class="
                                primaryIndex === idx
                                    ? 'border-primary/60 bg-primary/5'
                                    : 'border-border/60 hover:bg-muted/30'
                            "
                            @click="primaryIndex = idx"
                        >
                            <div class="flex items-center gap-2.5">
                                <div
                                    class="flex size-5 items-center justify-center rounded-full border text-[10px]"
                                    :class="
                                        primaryIndex === idx
                                            ? 'border-primary bg-primary text-primary-foreground'
                                            : 'border-muted-foreground/40'
                                    "
                                >
                                    <Check
                                        v-if="primaryIndex === idx"
                                        class="size-3"
                                    />
                                </div>

                                <div>
                                    <p
                                        class="text-xs font-semibold text-foreground"
                                    >
                                        {{ item.title }}
                                    </p>
                                    <p
                                        class="text-[11px] text-muted-foreground"
                                    >
                                        {{ item.artist }}
                                    </p>
                                </div>
                            </div>

                            <span
                                class="rounded bg-muted px-2 py-0.5 font-mono text-[10px] font-medium text-muted-foreground"
                            >
                                {{ item.play_count }}
                                {{ $t('radio.analytics.plays') }}
                            </span>
                        </div>
                    </div>
                </div>

                <div
                    v-if="errorMessage"
                    class="rounded bg-destructive/10 p-2.5 text-xs text-destructive"
                >
                    {{ errorMessage }}
                </div>

                <div
                    class="flex items-center justify-between rounded-lg border border-border/40 bg-muted/20 p-2.5 text-xs text-muted-foreground"
                >
                    <span class="flex items-center gap-1.5">
                        <Layers class="size-3.5" />
                        {{
                            $t('radio.analytics.merge.secondary_count', {
                                count: selectedItems.length - 1,
                            })
                        }}
                    </span>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="h-8 text-xs"
                        @click="emit('close')"
                    >
                        {{ $t('radio.analytics.merge.cancel') }}
                    </Button>

                    <Button
                        type="button"
                        size="sm"
                        class="h-8 gap-1.5 text-xs"
                        :disabled="loading"
                        @click="submitMerge"
                    >
                        <GitMerge class="size-3.5" />
                        {{
                            loading
                                ? $t('radio.analytics.merge.merging')
                                : $t('radio.analytics.merge.confirm_button')
                        }}
                    </Button>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
