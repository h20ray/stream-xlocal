<script setup lang="ts">
import {
    BarChart3,
    CheckCircle2,
    ChevronDown,
    ChevronUp,
    Clock,
    Edit2,
    ExternalLink,
    Globe,
    Link,
    Timer,
    Trash2,
    XCircle,
} from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

export interface Banner {
    id: number;
    title: string;
    image_url: string;
    alt_text: string | null;
    link_url: string | null;
    link_target: string;
    placement: string[];
    sort_order: number;
    is_active: boolean;
    starts_at: string | null;
    ends_at: string | null;
    click_count: number;
    is_live: boolean;
    is_expired: boolean;
}

const props = defineProps<{
    banner: Banner;
    index: number;
    total: number;
    isReordering: boolean;
}>();

const emit = defineEmits<{
    (e: 'moveUp'): void;
    (e: 'moveDown'): void;
    (e: 'toggleActive'): void;
    (e: 'edit'): void;
    (e: 'delete'): void;
}>();

const { t } = useI18n();

function statusBadge(): {
    variant: 'default' | 'secondary' | 'destructive' | 'outline';
    label: string;
} {
    if (props.banner.is_expired) {
        return { variant: 'destructive', label: t('banner.banners.expired') };
    }

    if (!props.banner.is_active) {
        return { variant: 'secondary', label: t('banner.banners.inactive') };
    }

    if (props.banner.is_live) {
        return { variant: 'default', label: t('banner.banners.live') };
    }

    return { variant: 'outline', label: t('banner.banners.scheduled') };
}

function daysUntilExpiry(): number | null {
    if (!props.banner.ends_at) {
        return null;
    }

    const diff = new Date(props.banner.ends_at).getTime() - Date.now();

    return Math.ceil(diff / (1000 * 60 * 60 * 24));
}
</script>

<template>
    <div
        class="group flex items-center gap-4 px-6 py-4 transition-colors hover:bg-muted/30"
    >
        <!-- Sort controls -->
        <div class="flex flex-col gap-0.5">
            <button
                type="button"
                :disabled="index === 0 || isReordering"
                class="rounded p-0.5 text-muted-foreground transition-colors hover:text-foreground disabled:opacity-30"
                @click="emit('moveUp')"
            >
                <ChevronUp class="size-3.5" />
            </button>
            <button
                type="button"
                :disabled="index === total - 1 || isReordering"
                class="rounded p-0.5 text-muted-foreground transition-colors hover:text-foreground disabled:opacity-30"
                @click="emit('moveDown')"
            >
                <ChevronDown class="size-3.5" />
            </button>
        </div>

        <!-- Preview Thumbnail -->
        <div
            class="relative h-14 w-[198px] shrink-0 overflow-hidden rounded-md border bg-muted"
        >
            <img
                :src="banner.image_url"
                :alt="banner.alt_text ?? banner.title"
                class="size-full object-cover"
            />
        </div>

        <!-- Info -->
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2">
                <p class="truncate font-medium text-foreground">
                    {{ banner.title }}
                </p>
                <Badge :variant="statusBadge().variant">
                    {{ statusBadge().label }}
                </Badge>
            </div>

            <div
                class="mt-1 flex flex-wrap items-center gap-3 text-xs text-muted-foreground"
            >
                <!-- Placement -->
                <span class="flex items-center gap-1">
                    <Globe class="size-3" />
                    {{
                        banner.placement
                            .map((p) => $t(`banner.banners.placement_${p}`))
                            .join(', ')
                    }}
                </span>

                <!-- Link -->
                <span
                    v-if="banner.link_url"
                    class="flex items-center gap-1 truncate"
                >
                    <Link class="size-3 shrink-0" />
                    <span class="max-w-[200px] truncate">{{
                        banner.link_url
                    }}</span>
                    <ExternalLink
                        v-if="banner.link_target === '_blank'"
                        class="size-3 shrink-0"
                    />
                </span>

                <!-- Expiry -->
                <span
                    v-if="banner.ends_at"
                    class="flex items-center gap-1"
                    :class="{
                        'text-red-500': banner.is_expired,
                        'text-amber-500':
                            !banner.is_expired &&
                            (daysUntilExpiry() ?? 999) <= 3,
                    }"
                >
                    <Timer class="size-3" />
                    <span v-if="banner.is_expired">{{
                        $t('banner.banners.expired')
                    }}</span>
                    <span v-else>{{
                        $t('banner.banners.expires_in', {
                            days: daysUntilExpiry(),
                        })
                    }}</span>
                </span>

                <!-- Scheduled -->
                <span
                    v-if="
                        banner.starts_at &&
                        !banner.is_live &&
                        !banner.is_expired
                    "
                    class="flex items-center gap-1 text-blue-500"
                >
                    <Clock class="size-3" />
                    {{ $t('banner.banners.scheduled') }}
                </span>

                <!-- Click count -->
                <span class="flex items-center gap-1">
                    <BarChart3 class="size-3" />
                    {{ banner.click_count }}
                    {{ $t('banner.banners.click_count') }}
                </span>
            </div>
        </div>

        <!-- Actions -->
        <div
            class="flex shrink-0 items-center gap-2 opacity-0 transition-opacity group-hover:opacity-100"
        >
            <!-- Active toggle -->
            <button
                type="button"
                :title="
                    banner.is_active
                        ? $t('banner.banners.deactivated')
                        : $t('banner.banners.activated')
                "
                class="rounded p-1.5 text-muted-foreground transition-colors hover:text-foreground"
                @click="emit('toggleActive')"
            >
                <CheckCircle2
                    v-if="banner.is_active"
                    class="size-4 text-emerald-500"
                />
                <XCircle v-else class="size-4" />
            </button>

            <Button variant="ghost" size="sm" @click="emit('edit')">
                <Edit2 class="size-3.5" />
            </Button>

            <Button
                variant="ghost"
                size="sm"
                class="text-destructive hover:text-destructive"
                @click="emit('delete')"
            >
                <Trash2 class="size-3.5" />
            </Button>
        </div>
    </div>
</template>
