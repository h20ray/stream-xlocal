<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { X } from '@lucide/vue';
import { onBeforeUnmount, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { search as searchTags } from '@/routes/partner/news/tags';
import SidebarBox from './SidebarBox.vue';

const props = defineProps<{
    stationId: number;
}>();

const tags = defineModel<string[]>({ required: true });

const input = ref('');
const suggestions = ref<string[]>([]);
const http = useHttp<Record<string, never>, { data: string[] }>({});
let debounce: ReturnType<typeof setTimeout> | null = null;

function addFromInput(): void {
    const names = input.value
        .split(',')
        .map((name) => name.trim())
        .filter(Boolean);

    const existing = tags.value.map((tag) => tag.toLowerCase());
    const next = [...tags.value];

    for (const name of names) {
        if (!existing.includes(name.toLowerCase())) {
            next.push(name);
            existing.push(name.toLowerCase());
        }
    }

    tags.value = next.slice(0, 20);
    input.value = '';
    suggestions.value = [];
}

function remove(name: string): void {
    tags.value = tags.value.filter((tag) => tag !== name);
}

function onInput(): void {
    if (input.value.includes(',')) {
        addFromInput();

        return;
    }

    if (debounce) {
        clearTimeout(debounce);
    }

    const term = input.value.trim();

    if (term.length < 2) {
        suggestions.value = [];

        return;
    }

    debounce = setTimeout(async () => {
        try {
            const response = await http.get(
                searchTags.url(props.stationId, { query: { q: term } }),
            );
            suggestions.value = response.data;
        } catch {
            suggestions.value = [];
        }
    }, 250);
}

onBeforeUnmount(() => {
    if (debounce) {
        clearTimeout(debounce);
    }
});
</script>

<template>
    <SidebarBox :title="$t('news_admin.tags_box.title')">
        <form class="flex gap-2" @submit.prevent="addFromInput">
            <Label for="news-tag-input" class="sr-only">{{
                $t('news_admin.tags_box.title')
            }}</Label>
            <Input
                id="news-tag-input"
                v-model="input"
                type="text"
                list="news-tag-suggestions"
                autocomplete="off"
                class="h-11 min-w-0 flex-1 md:text-base"
                :placeholder="$t('news_admin.tags_box.placeholder')"
                @input="onInput"
            />
            <datalist id="news-tag-suggestions">
                <option
                    v-for="suggestion in suggestions"
                    :key="suggestion"
                    :value="suggestion"
                />
            </datalist>
            <Button type="submit" variant="outline" size="xl" class="px-3">
                {{ $t('news_admin.tags_box.add') }}
            </Button>
        </form>
        <p class="text-sm text-muted-foreground">
            {{ $t('news_admin.tags_box.hint') }}
        </p>
        <ul v-if="tags.length" class="flex flex-wrap gap-2">
            <li v-for="tag in tags" :key="tag">
                <Badge
                    variant="secondary"
                    class="gap-1 rounded-full py-1 pr-1 pl-3 text-base font-normal"
                >
                    {{ tag }}
                    <button
                        type="button"
                        class="flex size-7 items-center justify-center rounded-full outline-none hover:bg-destructive/15 hover:text-destructive focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        :aria-label="$t('news_admin.tags_box.remove', { tag })"
                        @click="remove(tag)"
                    >
                        <X class="size-4" />
                    </button>
                </Badge>
            </li>
        </ul>
    </SidebarBox>
</template>
