<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Newspaper } from '@lucide/vue';
import type { NewsPostCardData } from '../types';

withDefaults(
    defineProps<{
        post: NewsPostCardData;
        variant?: 'default' | 'featured' | 'compact';
    }>(),
    { variant: 'default' },
);
</script>

<template>
    <article
        class="group flex overflow-hidden rounded-2xl border border-border/60 bg-card transition-shadow hover:shadow-md"
        :class="variant === 'compact' ? 'flex-row gap-3 p-2' : 'flex-col'"
    >
        <Link
            :href="post.url"
            class="block shrink-0 overflow-hidden bg-muted"
            :class="{
                'aspect-[16/9] w-full': variant !== 'compact',
                'size-20 rounded-xl sm:size-24': variant === 'compact',
            }"
            tabindex="-1"
            aria-hidden="true"
        >
            <img
                v-if="post.image_url"
                :src="post.image_url"
                :alt="post.title"
                loading="lazy"
                class="size-full object-cover transition-transform duration-300 group-hover:scale-105"
            />
            <div
                v-else
                class="flex size-full items-center justify-center text-muted-foreground/60"
            >
                <Newspaper
                    :class="variant === 'compact' ? 'size-6' : 'size-10'"
                />
            </div>
        </Link>

        <div
            class="flex min-w-0 flex-1 flex-col gap-1.5"
            :class="variant === 'compact' ? 'py-1 pr-2' : 'p-4'"
        >
            <Link
                v-if="post.category && variant !== 'compact'"
                :href="post.category.url"
                class="news-accent-text text-xs font-semibold tracking-wide uppercase"
            >
                {{ post.category.name }}
            </Link>
            <h3
                class="leading-snug font-bold text-foreground"
                :class="{
                    'text-xl sm:text-2xl': variant === 'featured',
                    'text-base': variant === 'default',
                    'line-clamp-3 text-sm': variant === 'compact',
                }"
            >
                <Link :href="post.url" class="hover:underline">
                    {{ post.title }}
                </Link>
            </h3>
            <p
                v-if="post.excerpt && variant !== 'compact'"
                class="line-clamp-3 text-sm text-muted-foreground"
            >
                {{ post.excerpt }}
            </p>
            <time
                v-if="post.published_at_label"
                :datetime="post.published_at ?? undefined"
                class="mt-auto pt-1 text-xs text-muted-foreground"
            >
                {{ post.published_at_label }}
            </time>
        </div>
    </article>
</template>
