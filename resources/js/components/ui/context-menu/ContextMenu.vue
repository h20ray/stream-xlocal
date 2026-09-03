<script setup lang="ts">
import { ref, onMounted, onBeforeUnmount } from 'vue';
import type { Component } from 'vue';
import { cn } from '@/lib/utils';

export interface ContextMenuItem {
    icon?: Component;
    label: string;
    shortcut?: string;
    iconBg?: string;
    iconColor?: string;
    danger?: boolean;
    onClick?: () => void;
}

export interface ContextMenuProps {
    items?: ContextMenuItem[];
    className?: string;
    collisionPadding?: number;
    disabled?: boolean;
    align?: 'start' | 'center' | 'end';
    sideOffset?: number;
}

const props = withDefaults(defineProps<ContextMenuProps>(), {
    items: () => [],
    className: '',
    collisionPadding: 16,
    disabled: false,
    align: 'center',
    sideOffset: 12,
});

const emit = defineEmits<{
    (e: 'open'): void;
    (e: 'close'): void;
}>();

const isVisible = ref(false);
const position = ref({ x: 0, y: 0 });
const triggerRef = ref<HTMLElement | null>(null);
const menuRef = ref<HTMLElement | null>(null);
let openedAt = 0;

function openMenu(
    coords?: { clientX: number; clientY: number },
    target?: HTMLElement | null,
) {
    if (props.disabled) {
        return;
    }

    const menuWidth = 230;
    const menuHeight = props.items.length * 42 + 20;

    const targetElement = (
        target ||
        triggerRef.value?.querySelector?.(
            '.xpet-dock-root, .sidebar-streak-pet-wrapper, .fixed',
        ) ||
        triggerRef.value?.firstElementChild ||
        triggerRef.value
    ) as HTMLElement | null;

    const rect =
        targetElement?.getBoundingClientRect &&
        targetElement.getBoundingClientRect();

    let x: number;
    let y: number;

    if (rect && rect.width > 0 && rect.height > 0) {
        if (props.align === 'start') {
            x = rect.left;
        } else if (props.align === 'end') {
            x = rect.right - menuWidth;
        } else {
            x = rect.left + rect.width / 2 - menuWidth / 2;
        }

        y = rect.top - menuHeight - props.sideOffset;

        if (y < props.collisionPadding) {
            y = rect.bottom + props.sideOffset;
        }
    } else if (coords) {
        x = coords.clientX - menuWidth / 2;
        y = coords.clientY - menuHeight - props.sideOffset;

        if (y < props.collisionPadding) {
            y = coords.clientY + props.sideOffset;
        }
    } else {
        x = window.innerWidth / 2 - menuWidth / 2;
        y = window.innerHeight / 2 - menuHeight / 2;
    }

    // Clamp horizontally and vertically inside viewport
    const maxLeft = Math.max(
        props.collisionPadding,
        window.innerWidth - menuWidth - props.collisionPadding,
    );
    x = Math.max(props.collisionPadding, Math.min(x, maxLeft));

    const maxTop = Math.max(
        props.collisionPadding,
        window.innerHeight - menuHeight - props.collisionPadding,
    );
    y = Math.max(props.collisionPadding, Math.min(y, maxTop));

    position.value = { x, y };
    isVisible.value = true;
    openedAt = typeof window !== 'undefined' ? window.performance.now() : 0;
    emit('open');
}

function handleContextMenu(e: MouseEvent) {
    if (props.disabled) {
        return;
    }

    e.preventDefault();
    e.stopPropagation();

    const targetElement = (
        (e.target as HTMLElement)?.closest?.(
            '.xpet-dock-root, .sidebar-streak-pet-wrapper, .fixed',
        ) ||
        e.currentTarget ||
        triggerRef.value
    ) as HTMLElement | null;

    openMenu({ clientX: e.clientX, clientY: e.clientY }, targetElement);
}

function close() {
    if (isVisible.value) {
        isVisible.value = false;
        emit('close');
    }
}

function handleItemClick(item: ContextMenuItem) {
    close();
    if (typeof item.onClick === 'function') {
        item.onClick();
    }
}

function handleBackdropPointerDown() {
    if (!isVisible.value) {
        return;
    }

    if (
        typeof window !== 'undefined' &&
        window.performance.now() - openedAt < 200
    ) {
        return;
    }

    close();
}

function handleDocumentPointerDown(e: PointerEvent) {
    if (!isVisible.value) {
        return;
    }

    // Ignore pointer events fired right as or immediately after the menu opened
    // (e.g. from the same touch gesture releasing or micro-jitter)
    if (
        typeof window !== 'undefined' &&
        window.performance.now() - openedAt < 200
    ) {
        return;
    }

    const target = e.target as HTMLElement | null;
    if (menuRef.value && !menuRef.value.contains(target)) {
        close();
    }
}

function handleScroll() {
    if (!isVisible.value) {
        return;
    }

    if (
        typeof window !== 'undefined' &&
        window.performance.now() - openedAt < 200
    ) {
        return;
    }

    close();
}

function handleKeydown(e: KeyboardEvent) {
    if (e.key === 'Escape' && isVisible.value) {
        close();
    }
}

onMounted(() => {
    document.addEventListener('pointerdown', handleDocumentPointerDown, {
        passive: true,
    });
    window.addEventListener('keydown', handleKeydown);
    window.addEventListener('resize', close, { passive: true });
    window.addEventListener('scroll', handleScroll, { passive: true });
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', handleDocumentPointerDown);
    window.removeEventListener('keydown', handleKeydown);
    window.removeEventListener('resize', close);
    window.removeEventListener('scroll', handleScroll);
});

defineExpose({
    isVisible,
    position,
    openMenu,
    close,
    handleItemClick,
});
</script>

<template>
    <div ref="triggerRef" class="contents" @contextmenu="handleContextMenu">
        <slot />

        <Teleport to="body">
            <!-- Fullscreen transparent backdrop that dismisses on any outside touch/click -->
            <div
                v-if="isVisible"
                class="fixed inset-0 z-[99] bg-transparent"
                aria-hidden="true"
                @pointerdown.stop.prevent="handleBackdropPointerDown"
                @touchstart.stop.prevent="handleBackdropPointerDown"
                @click.stop.prevent="handleBackdropPointerDown"
                @contextmenu.prevent="close"
            />

            <Transition
                enter-active-class="transition-all duration-150 ease-out"
                enter-from-class="opacity-0 scale-95 -translate-y-1"
                enter-to-class="opacity-100 scale-100 translate-y-0"
                leave-active-class="transition-all duration-100 ease-in"
                leave-from-class="opacity-100 scale-100 translate-y-0"
                leave-to-class="opacity-0 scale-95 -translate-y-1"
            >
                <div
                    v-if="isVisible"
                    ref="menuRef"
                    role="menu"
                    data-slot="context-menu"
                    :class="
                        cn(
                            'fixed z-[100] w-56 min-w-[220px] max-w-[calc(100vw-1.5rem)] max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-2xl border border-border/80 bg-card/95 p-1.5 text-foreground shadow-2xl backdrop-blur-md select-none',
                            props.className,
                        )
                    "
                    :style="{
                        left: `${position.x}px`,
                        top: `${position.y}px`,
                    }"
                >
                    <template
                        v-for="(item, index) in items"
                        :key="item.label || index"
                    >
                        <div
                            v-if="item.danger"
                            class="my-1.5 h-px bg-border/70"
                        />
                        <button
                            type="button"
                            role="menuitem"
                            :class="
                                cn(
                                    'group flex w-full cursor-pointer items-center justify-between gap-2 rounded-xl px-2.5 py-2 text-left text-xs font-semibold transition-all outline-none',
                                    item.danger
                                        ? 'text-destructive hover:bg-destructive/10 focus:bg-destructive/10'
                                        : 'text-foreground hover:bg-accent/80 hover:translate-x-0.5 focus:bg-accent/80',
                                )
                            "
                            @click="handleItemClick(item)"
                        >
                            <div
                                class="flex min-w-0 flex-1 items-center gap-2.5"
                            >
                                <span
                                    :class="
                                        cn(
                                            'flex h-6 w-6 shrink-0 items-center justify-center rounded-lg transition-transform group-hover:scale-110',
                                            item.iconBg || 'bg-primary/10',
                                            item.iconColor || 'text-primary',
                                        )
                                    "
                                >
                                    <component
                                        :is="item.icon"
                                        v-if="item.icon"
                                        class="h-3.5 w-3.5"
                                    />
                                </span>
                                <span class="truncate font-medium">{{
                                    item.label
                                }}</span>
                            </div>
                            <span
                                v-if="item.shortcut"
                                class="shrink-0 rounded-md border border-border/70 bg-muted/60 px-1.5 py-0.5 font-mono text-[9px] font-semibold text-muted-foreground"
                            >
                                {{ item.shortcut }}
                            </span>
                        </button>
                    </template>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
