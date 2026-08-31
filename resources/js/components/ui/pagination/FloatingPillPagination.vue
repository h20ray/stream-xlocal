<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed } from 'vue';
import { cn } from '@/lib/utils';

export interface PaginationLinkItem {
    url: string | null;
    label: string;
    active: boolean;
}

export interface PaginationMeta {
    current_page: number;
    last_page: number;
    from?: number;
    to?: number;
    total?: number;
    links?: PaginationLinkItem[];
    prev_page_url?: string | null;
    next_page_url?: string | null;
}

const props = withDefaults(
    defineProps<{
        meta: PaginationMeta;
        class?: string;
        autoScroll?: boolean;
        scrollTarget?: string;
    }>(),
    {
        autoScroll: true,
        scrollTarget: '#discover-header, [data-pagination-top]',
    },
);

const currentPage = computed(() => props.meta.current_page);

const lastPage = computed(() => props.meta.last_page);

const prevUrl = computed(() => props.meta.prev_page_url ?? null);

const nextUrl = computed(() => props.meta.next_page_url ?? null);

// Calculate visible page range with ellipsis for clean floating pill
const visiblePages = computed(() => {
    const total = lastPage.value;
    const current = currentPage.value;

    if (total <= 5) {
        return Array.from({ length: total }, (_, i) => ({
            page: i + 1,
            isEllipsis: false,
        }));
    }

    const pages: { page: number; isEllipsis: boolean }[] = [];

    // Always include page 1
    pages.push({ page: 1, isEllipsis: false });

    if (current > 3) {
        pages.push({ page: -1, isEllipsis: true });
    }

    // Middle pages
    const start = Math.max(2, current - 1);
    const end = Math.min(total - 1, current + 1);

    for (let p = start; p <= end; p++) {
        pages.push({ page: p, isEllipsis: false });
    }

    if (current < total - 2) {
        pages.push({ page: -2, isEllipsis: true });
    }

    // Always include last page
    pages.push({ page: total, isEllipsis: false });

    return pages;
});

function getPageUrl(pageNum: number): string | null {
    const match = props.meta.links?.find(
        (l) => l.label === String(pageNum) || l.label === `${pageNum}`,
    );

    return match?.url ?? null;
}

function doScrollToTop(): void {
    if (!props.autoScroll) {
        return;
    }

    if (props.scrollTarget) {
        const target = document.querySelector(props.scrollTarget);
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });

            return;
        }
    }

    window.scrollTo({ top: 0, behavior: 'smooth' });
    const scrollContainers = document.querySelectorAll(
        '.overflow-y-auto, [data-scroll-container]',
    );
    scrollContainers.forEach((el) => {
        el.scrollTo({ top: 0, behavior: 'smooth' });
    });
}
</script>

<template>
    <nav
        v-if="lastPage > 1"
        :aria-label="$t('front.discovery.pagination_label')"
        :class="cn('mx-auto flex w-full justify-center', props.class)"
    >
        <div
            class="inline-flex items-center rounded-full bg-background/90 p-1.5 shadow-lg ring-1 ring-black/5 backdrop-blur-xl transition-all dark:bg-card/90 dark:shadow-[0_10px_35px_rgba(0,0,0,0.65)] dark:ring-white/12"
        >
            <!-- Previous Button -->
            <Link
                v-if="prevUrl"
                :href="prevUrl"
                class="flex size-9 items-center justify-center rounded-full text-muted-foreground transition-all hover:bg-muted hover:text-foreground active:scale-95"
                :aria-label="$t('front.discovery.prev')"
                @click="doScrollToTop"
            >
                <ChevronLeft class="size-4" />
            </Link>
            <div
                v-else
                class="flex size-9 items-center justify-center rounded-full text-muted-foreground/30"
            >
                <ChevronLeft class="size-4" />
            </div>

            <!-- Numbered Pages Container -->
            <div class="relative mx-1 flex items-center gap-1">
                <template
                    v-for="item in visiblePages"
                    :key="item.isEllipsis ? item.page : `page-${item.page}`"
                >
                    <!-- Ellipsis -->
                    <div
                        v-if="item.isEllipsis"
                        class="flex size-9 items-center justify-center text-xs font-bold text-muted-foreground/50"
                    >
                        ...
                    </div>

                    <!-- Inertia Link Page -->
                    <Link
                        v-else-if="getPageUrl(item.page)"
                        :href="getPageUrl(item.page)!"
                        class="relative z-10 flex size-9 items-center justify-center rounded-full text-xs font-bold transition-all"
                        :class="
                            item.page === currentPage
                                ? 'bg-primary text-primary-foreground shadow-md dark:shadow-primary/30'
                                : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                        "
                        @click="doScrollToTop"
                    >
                        {{ item.page }}
                    </Link>

                    <!-- Current (non-link) page -->
                    <div
                        v-else
                        class="relative z-10 flex size-9 items-center justify-center rounded-full text-xs font-bold bg-primary text-primary-foreground shadow-md dark:shadow-primary/30"
                    >
                        {{ item.page }}
                    </div>
                </template>
            </div>

            <!-- Next Button -->
            <Link
                v-if="nextUrl"
                :href="nextUrl"
                class="flex size-9 items-center justify-center rounded-full text-muted-foreground transition-all hover:bg-muted hover:text-foreground active:scale-95"
                :aria-label="$t('front.discovery.next')"
                @click="doScrollToTop"
            >
                <ChevronRight class="size-4" />
            </Link>
            <div
                v-else
                class="flex size-9 items-center justify-center rounded-full text-muted-foreground/30"
            >
                <ChevronRight class="size-4" />
            </div>
        </div>
    </nav>
</template>
