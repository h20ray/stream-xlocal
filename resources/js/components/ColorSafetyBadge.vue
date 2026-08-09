<script setup lang="ts">
import { ArrowRight, ShieldCheck, TriangleAlert } from '@lucide/vue';
import { computed } from 'vue';
import { analyzeColorSafety } from '@/lib/color/colorSafety';
import type { ColorSafetyReport } from '@/lib/color/colorSafety';

const props = withDefaults(
    defineProps<{
        color?: string | null;
        compact?: boolean;
    }>(),
    {
        color: null,
        compact: false,
    },
);

const report = computed<ColorSafetyReport>(() =>
    analyzeColorSafety(props.color),
);

const passesLightAA = computed(() => report.value.ratioLight >= 4.5);
const passesDarkAA = computed(() => report.value.ratioDark >= 4.5);

function ratioLabel(ratio: number): string {
    return ratio >= 7 ? 'AAA' : ratio >= 4.5 ? 'AA' : '—';
}
</script>

<template>
    <div class="mt-2 space-y-1.5 text-xs" data-testid="color-safety-badge">
        <template v-if="report.label === 'invalid'">
            <div
                class="flex items-center gap-1.5 text-amber-600 dark:text-amber-400"
            >
                <TriangleAlert class="size-3.5 shrink-0" />
                <span>{{ $t('common.color_safety.invalid') }}</span>
            </div>
        </template>

        <template v-else-if="report.label === 'adjusted'">
            <div
                class="flex items-center gap-1.5 text-amber-600 dark:text-amber-400"
            >
                <TriangleAlert class="size-3.5 shrink-0" />
                <span class="font-medium">{{
                    $t('common.color_safety.adjusted')
                }}</span>
            </div>

            <div
                class="flex items-center gap-2 rounded-md border border-border bg-muted/40 px-2 py-1.5"
            >
                <span
                    class="inline-flex shrink-0 items-center gap-1 text-[10px] font-medium text-muted-foreground"
                >
                    <ShieldCheck class="size-3" />
                    {{ $t('common.color_safety.raw') }}
                </span>
                <span
                    class="size-4 shrink-0 rounded border border-border"
                    :style="{ backgroundColor: report.raw }"
                    :title="report.raw"
                />
                <ArrowRight class="size-3 shrink-0 text-muted-foreground/50" />
                <span class="text-[10px] font-medium text-muted-foreground">
                    {{ $t('common.color_safety.safe') }}
                </span>
                <span
                    class="size-4 shrink-0 rounded border border-border"
                    :style="{ backgroundColor: report.safeLight }"
                    :title="report.safeLight"
                />
                <span
                    class="size-4 shrink-0 rounded border border-border"
                    :style="{ backgroundColor: report.safeDark }"
                    :title="report.safeDark"
                />
            </div>

            <div
                v-if="!compact"
                class="flex items-center gap-1.5 text-[10px] text-muted-foreground"
            >
                <span class="flex items-center gap-1">
                    <span
                        class="size-3 rounded-full border border-border"
                        :style="{ backgroundColor: report.raw }"
                    />
                    <span
                        :class="
                            passesLightAA
                                ? 'text-emerald-600 dark:text-emerald-400'
                                : 'text-amber-600 dark:text-amber-400'
                        "
                    >
                        {{ $t('common.color_safety.light') }}
                        {{ ratioLabel(report.ratioLight) }}
                    </span>
                </span>
                <span class="flex items-center gap-1">
                    <span
                        class="size-3 rounded-full border border-border"
                        :style="{ backgroundColor: '#09090b' }"
                    />
                    <span
                        :class="
                            passesDarkAA
                                ? 'text-emerald-600 dark:text-emerald-400'
                                : 'text-amber-600 dark:text-amber-400'
                        "
                    >
                        {{ $t('common.color_safety.dark') }}
                        {{ ratioLabel(report.ratioDark) }}
                    </span>
                </span>
            </div>
        </template>

        <template v-else>
            <div
                class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400"
            >
                <ShieldCheck class="size-3.5 shrink-0" />
                <span class="font-medium">{{
                    $t('common.color_safety.pass')
                }}</span>
                <span v-if="!compact" class="text-[10px] text-muted-foreground">
                    {{ $t('common.color_safety.light') }} AA ·
                    {{ $t('common.color_safety.dark') }} AA
                </span>
            </div>
        </template>
    </div>
</template>
