<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';

interface ActivityItem {
    id: string;
    initials: string;
    user_name: string;
    time_ago: string;
    badge: string;
    type: string;
}

const props = defineProps<{
    streamOne: ActivityItem[];
    streamTwo: ActivityItem[];
}>();

const { t } = useI18n();

// Duplicate items to ensure smooth continuous marquee loops
const duplicatedStreamOne = computed(() => {
    return [...props.streamOne, ...props.streamOne];
});

const duplicatedStreamTwo = computed(() => {
    return [...props.streamTwo, ...props.streamTwo];
});
</script>

<template>
    <Card class="flex flex-col justify-between border-border bg-card shadow-sm">
        <CardContent class="flex flex-col gap-3 overflow-hidden p-6">
            <!-- First Marquee Row (Scrolls Left) -->
            <div
                class="relative w-full overflow-hidden [mask-image:linear-gradient(to_right,transparent,black_10%,black_90%,transparent)]"
            >
                <div class="animate-marquee-left flex gap-3">
                    <div
                        v-for="(item, idx) in duplicatedStreamOne"
                        :key="`row1-${item.id}-${idx}`"
                        class="flex w-52 shrink-0 items-center gap-2.5 rounded-xl border border-border/80 bg-background/80 px-3 py-2 shadow-xs transition-shadow duration-200 hover:shadow-md"
                    >
                        <Avatar
                            class="size-8 shrink-0 rounded-lg bg-primary/10 text-primary"
                        >
                            <AvatarFallback
                                class="bg-primary/10 text-xs font-medium text-primary"
                            >
                                {{ item.initials }}
                            </AvatarFallback>
                        </Avatar>
                        <div class="flex min-w-0 flex-1 flex-col">
                            <span
                                class="truncate text-xs font-semibold text-foreground"
                            >
                                {{ item.user_name }}
                            </span>
                            <span class="text-[10px] text-muted-foreground">
                                {{ item.time_ago }}
                            </span>
                        </div>
                        <Badge
                            variant="outline"
                            class="shrink-0 border-primary/20 bg-primary/10 text-[10px] font-semibold text-primary"
                        >
                            {{ item.badge }}
                        </Badge>
                    </div>
                </div>
            </div>

            <!-- Second Marquee Row (Scrolls Right) -->
            <div
                class="relative w-full overflow-hidden [mask-image:linear-gradient(to_right,transparent,black_10%,black_90%,transparent)]"
            >
                <div class="animate-marquee-right flex gap-3">
                    <div
                        v-for="(item, idx) in duplicatedStreamTwo"
                        :key="`row2-${item.id}-${idx}`"
                        class="flex w-52 shrink-0 items-center gap-2.5 rounded-xl border border-border/80 bg-background/80 px-3 py-2 shadow-xs transition-shadow duration-200 hover:shadow-md"
                    >
                        <Avatar
                            class="size-8 shrink-0 rounded-lg bg-primary/10 text-primary"
                        >
                            <AvatarFallback
                                class="bg-primary/10 text-xs font-medium text-primary"
                            >
                                {{ item.initials }}
                            </AvatarFallback>
                        </Avatar>
                        <div class="flex min-w-0 flex-1 flex-col">
                            <span
                                class="truncate text-xs font-semibold text-foreground"
                            >
                                {{ item.user_name }}
                            </span>
                            <span class="text-[10px] text-muted-foreground">
                                {{ item.time_ago }}
                            </span>
                        </div>
                        <Badge
                            variant="outline"
                            class="shrink-0 border-primary/20 bg-primary/10 text-[10px] font-semibold text-primary"
                        >
                            {{ item.badge }}
                        </Badge>
                    </div>
                </div>
            </div>
        </CardContent>

        <CardContent
            class="flex flex-col gap-1.5 border-t border-border/60 p-6 pt-4"
        >
            <h3 class="text-lg font-semibold tracking-tight text-foreground">
                {{ t('dashboard.activity_ledger_title') }}
            </h3>
            <p class="text-sm text-muted-foreground">
                {{ t('dashboard.activity_ledger_desc') }}
            </p>
        </CardContent>
    </Card>
</template>

<style scoped>
@keyframes marquee-left {
    0% {
        transform: translateX(0%);
    }
    100% {
        transform: translateX(-50%);
    }
}

@keyframes marquee-right {
    0% {
        transform: translateX(-50%);
    }
    100% {
        transform: translateX(0%);
    }
}

.animate-marquee-left {
    display: flex;
    width: max-content;
    animation: marquee-left 32s linear infinite;
}

.animate-marquee-right {
    display: flex;
    width: max-content;
    animation: marquee-right 32s linear infinite;
}

.animate-marquee-left:hover,
.animate-marquee-right:hover {
    animation-play-state: paused;
}

@media (prefers-reduced-motion: reduce) {
    .animate-marquee-left,
    .animate-marquee-right {
        animation: none;
    }
}
</style>
