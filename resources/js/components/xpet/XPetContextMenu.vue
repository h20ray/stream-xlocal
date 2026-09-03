<script setup lang="ts">
import { Box, RotateCcw, Shirt, ShoppingBag, Trophy, Users } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { ContextMenu } from '@/components/ui/context-menu';
import type { ContextMenuItem } from '@/components/ui/context-menu';

const props = withDefaults(
    defineProps<{
        disabled?: boolean;
        hasCustomOffset?: boolean;
    }>(),
    {
        disabled: false,
        hasCustomOffset: false,
    },
);

const emit = defineEmits<{
    (
        e: 'open-tab',
        tab: 'wardrobe' | 'gacha' | 'shop' | 'dex' | 'garden',
    ): void;
    (e: 'reset-position'): void;
    (e: 'open'): void;
    (e: 'close'): void;
}>();

const { t } = useI18n();
const menuRef = ref<InstanceType<typeof ContextMenu> | null>(null);

function openMenu(
    coords?: { clientX: number; clientY: number },
    target?: HTMLElement | null,
) {
    menuRef.value?.openMenu(coords, target);
}

function close() {
    menuRef.value?.close();
}

defineExpose({
    openMenu,
    close,
});

const menuItems = computed<ContextMenuItem[]>(() => {
    const items: ContextMenuItem[] = [
        {
            icon: Shirt,
            label: t('xpet.context_menu.sanctuary'),
            iconBg: 'bg-purple-500/10 dark:bg-purple-500/20',
            iconColor: 'text-purple-500',
            onClick: () => emit('open-tab', 'wardrobe'),
        },
        {
            icon: Box,
            label: t('xpet.context_menu.adopt'),
            iconBg: 'bg-blue-500/10 dark:bg-blue-500/20',
            iconColor: 'text-blue-500',
            onClick: () => emit('open-tab', 'gacha'),
        },
        {
            icon: ShoppingBag,
            label: t('xpet.context_menu.shop'),
            iconBg: 'bg-amber-500/10 dark:bg-amber-500/20',
            iconColor: 'text-amber-500',
            onClick: () => emit('open-tab', 'shop'),
        },
        {
            icon: Trophy,
            label: t('xpet.context_menu.collection'),
            iconBg: 'bg-yellow-500/10 dark:bg-yellow-500/20',
            iconColor: 'text-yellow-500',
            onClick: () => emit('open-tab', 'dex'),
        },
        {
            icon: Users,
            label: t('xpet.context_menu.garden'),
            iconBg: 'bg-emerald-500/10 dark:bg-emerald-500/20',
            iconColor: 'text-emerald-500',
            onClick: () => emit('open-tab', 'garden'),
        },
    ];

    if (props.hasCustomOffset) {
        items.push({
            icon: RotateCcw,
            label: t('xpet.context_menu.reset_position'),
            iconBg: 'bg-muted/80',
            iconColor: 'text-muted-foreground',
            onClick: () => emit('reset-position'),
        });
    }

    return items;
});
</script>

<template>
    <ContextMenu
        ref="menuRef"
        :items="menuItems"
        :disabled="disabled"
        align="center"
        :side-offset="14"
        :collision-padding="16"
        @open="emit('open')"
        @close="emit('close')"
    >
        <slot />
    </ContextMenu>
</template>
