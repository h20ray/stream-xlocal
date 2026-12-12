<script setup lang="ts">
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { MediaItem } from './useMediaLibrary';

const props = defineProps<{
    item: MediaItem;
    saveAlt: (item: MediaItem, alt: string) => Promise<MediaItem>;
    remove: (item: MediaItem) => Promise<void>;
}>();

const emit = defineEmits<{
    removed: [];
    altSaved: [item: MediaItem];
}>();

const alt = ref(props.item.alt ?? '');
const isSaving = ref(false);
const savedMessage = ref(false);

watch(
    () => props.item.id,
    () => {
        alt.value = props.item.alt ?? '';
        savedMessage.value = false;
    },
);

async function submitAlt(): Promise<void> {
    isSaving.value = true;

    try {
        const updated = await props.saveAlt(props.item, alt.value);
        savedMessage.value = true;
        emit('altSaved', updated);
    } finally {
        isSaving.value = false;
    }
}

async function removeItem(message: string): Promise<void> {
    if (!window.confirm(message)) {
        return;
    }

    await props.remove(props.item);
    emit('removed');
}
</script>

<template>
    <div class="space-y-3">
        <h3 class="text-base font-semibold">
            {{ $t('news_admin.media.details') }}
        </h3>
        <img
            :src="item.url"
            :alt="item.alt ?? ''"
            class="max-h-48 w-full rounded-md border bg-muted object-contain"
        />
        <p class="text-sm break-all text-muted-foreground">
            {{ item.name }}
            <span v-if="item.width && item.height">
                · {{ item.width }} × {{ item.height }}
            </span>
        </p>
        <form class="space-y-2" @submit.prevent="submitAlt">
            <Label for="news-media-alt" class="text-sm font-semibold">
                {{ $t('news_admin.media.alt') }}
            </Label>
            <Input
                id="news-media-alt"
                v-model="alt"
                type="text"
                maxlength="255"
                class="h-11 md:text-base"
                @input="savedMessage = false"
            />
            <p class="text-xs text-muted-foreground">
                {{ $t('news_admin.media.alt_hint') }}
            </p>
            <div class="flex items-center gap-3">
                <Button
                    type="submit"
                    variant="outline"
                    class="h-10 font-semibold"
                    :disabled="isSaving"
                >
                    {{ $t('news_admin.media.save_alt') }}
                </Button>
                <span
                    v-if="savedMessage"
                    class="text-sm text-emerald-600 dark:text-emerald-400"
                    aria-live="polite"
                >
                    {{ $t('news_admin.media.alt_saved') }}
                </span>
            </div>
        </form>
        <Button
            type="button"
            variant="link"
            class="h-auto p-0 text-sm text-destructive underline"
            @click="removeItem($t('news_admin.media.confirm_delete'))"
        >
            {{ $t('news_admin.media.delete') }}
        </Button>
    </div>
</template>
