<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Search, X } from '@lucide/vue';
import { ref, watch } from 'vue';

const props = defineProps<{
    action: string;
    search: string;
}>();

const term = ref(props.search);

watch(
    () => props.search,
    (value) => {
        term.value = value;
    },
);

function submit(): void {
    const q = term.value.trim();

    router.get(props.action, q ? { q } : {}, { preserveScroll: false });
}

function clear(): void {
    term.value = '';
    submit();
}
</script>

<template>
    <form
        role="search"
        class="relative w-full sm:max-w-xs"
        @submit.prevent="submit"
    >
        <Search
            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
        />
        <input
            v-model="term"
            type="search"
            name="q"
            maxlength="100"
            :placeholder="$t('news_public.search_placeholder')"
            :aria-label="$t('news_public.search_placeholder')"
            class="h-10 w-full rounded-full border border-input bg-background pr-9 pl-9 text-sm outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
        />
        <button
            v-if="term"
            type="button"
            class="absolute top-1/2 right-2 inline-flex size-6 -translate-y-1/2 items-center justify-center rounded-full text-muted-foreground hover:bg-accent"
            :aria-label="$t('news_public.clear_search')"
            @click="clear"
        >
            <X class="size-3.5" />
        </button>
    </form>
</template>
