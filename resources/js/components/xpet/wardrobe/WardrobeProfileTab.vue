<script setup lang="ts">
import { Check } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineProps<{
    name: string;
    bubble: string;
    isSaving: boolean;
}>();

defineEmits<{
    (e: 'update:name', val: string): void;
    (e: 'update:bubble', val: string): void;
    (e: 'save'): void;
}>();
</script>

<template>
    <div class="space-y-6 pt-2">
        <!-- Form Card Container with Balanced Spacing & Rounded Border -->
        <div
            class="space-y-6 rounded-3xl border border-border/80 bg-card/50 p-5 shadow-2xs sm:p-6"
        >
            <!-- Companion Name Input Group -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <Label
                        for="xpet-profile-name"
                        class="text-xs font-black tracking-wider text-foreground uppercase"
                    >
                        {{ $t('xpet.wardrobe.name_label') }}
                    </Label>
                    <span
                        class="text-[10px] font-bold text-muted-foreground/70"
                    >
                        {{ name.length }}/24
                    </span>
                </div>
                <Input
                    id="xpet-profile-name"
                    :model-value="name"
                    type="text"
                    maxlength="24"
                    :placeholder="$t('xpet.wardrobe.name_placeholder')"
                    class="h-10 rounded-2xl bg-background/80 px-3.5 text-xs font-bold text-foreground focus-visible:ring-primary"
                    @update:model-value="
                        (val) => $emit('update:name', String(val))
                    "
                />
            </div>

            <!-- Custom Speech Bubble Input Group -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <Label
                        for="xpet-profile-bubble"
                        class="text-xs font-black tracking-wider text-foreground uppercase"
                    >
                        {{ $t('xpet.wardrobe.bubble_label') }}
                    </Label>
                    <span
                        class="text-[10px] font-bold text-muted-foreground/70"
                    >
                        {{ (bubble || '').length }}/60
                    </span>
                </div>
                <Input
                    id="xpet-profile-bubble"
                    :model-value="bubble"
                    type="text"
                    maxlength="60"
                    :placeholder="$t('xpet.wardrobe.bubble_placeholder')"
                    class="h-10 rounded-2xl bg-background/80 px-3.5 text-xs font-bold text-foreground focus-visible:ring-primary"
                    @update:model-value="
                        (val) => $emit('update:bubble', String(val))
                    "
                />
                <p
                    class="text-[11px] leading-relaxed font-medium text-muted-foreground"
                >
                    {{ $t('xpet.wardrobe.bubble_hint') }}
                </p>
            </div>

            <!-- Save Action Divider & Button -->
            <div
                class="flex items-center justify-end border-t border-border/50 pt-4"
            >
                <Button
                    type="button"
                    class="h-9 gap-1.5 rounded-xl bg-gradient-to-r from-teal-500 to-emerald-500 px-5 text-xs font-black text-white shadow-[0_0_16px_rgba(20,184,166,0.3)] hover:from-teal-400 hover:to-emerald-400"
                    :disabled="isSaving"
                    @click="$emit('save')"
                >
                    <Check class="size-3.5" />
                    <span>{{ $t('xpet.wardrobe.save_profile') }}</span>
                </Button>
            </div>
        </div>
    </div>
</template>
