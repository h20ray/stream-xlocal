<script setup lang="ts">
import { Calendar, Eye, KeyRound, Pin } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { EditorCan, NewsPostStatus, SaveIntent } from '../../types';
import SidebarBox from './SidebarBox.vue';

/**
 * WordPress "Terbitkan" box: Simpan Draf + Pratinjau, status / visibility /
 * date lines, the primary button and "Buang ke Tong Sampah".
 */
const props = defineProps<{
    status: NewsPostStatus | null;
    statusLabel: string | null;
    can: EditorCan;
    processing: boolean;
    exists: boolean;
}>();

const publishedAt = defineModel<string>('publishedAt', { required: true });

const emit = defineEmits<{
    save: [intent: SaveIntent];
    preview: [];
    trash: [];
}>();

const { t } = useI18n();
const isEditingDate = ref(false);

const isLive = computed(
    () => props.status === 'published' || props.status === 'scheduled',
);

const isFutureDate = computed(() => {
    if (!publishedAt.value) {
        return false;
    }

    return new Date(publishedAt.value).getTime() > Date.now();
});

const primaryIntent = computed<SaveIntent>(() =>
    props.can.publish ? 'publish' : 'submit',
);

const primaryLabel = computed(() => {
    if (!props.can.publish) {
        return t('news_admin.publish_box.submit');
    }

    if (isLive.value) {
        return t('news_admin.publish_box.update');
    }

    return isFutureDate.value
        ? t('news_admin.publish_box.schedule')
        : t('news_admin.publish_box.publish');
});

const draftLabel = computed(() =>
    props.status === 'pending'
        ? t('news_admin.publish_box.save_pending')
        : t('news_admin.publish_box.save_draft'),
);

const dateLine = computed(() => {
    if (!publishedAt.value) {
        return t('news_admin.publish_box.publish_immediately');
    }

    const formatted = new Date(publishedAt.value).toLocaleString(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

    if (props.status === 'published') {
        return t('news_admin.publish_box.published_on', { date: formatted });
    }

    return isFutureDate.value
        ? t('news_admin.publish_box.scheduled_for', { date: formatted })
        : t('news_admin.publish_box.publish_on', { date: formatted });
});

function switchToDraft(): void {
    if (window.confirm(t('news_admin.publish_box.switch_to_draft_confirm'))) {
        emit('save', 'draft');
    }
}
</script>

<template>
    <SidebarBox :title="$t('news_admin.publish_box.title')">
        <div v-if="!isLive" class="flex flex-wrap justify-between gap-2">
            <Button
                type="button"
                variant="outline"
                size="xl"
                :disabled="processing || !can.update"
                @click="emit('save', 'draft')"
            >
                {{ draftLabel }}
            </Button>
            <Button
                type="button"
                variant="outline"
                size="xl"
                @click="emit('preview')"
            >
                <Eye />
                {{ $t('news_admin.publish_box.preview') }}
            </Button>
        </div>
        <div v-else class="flex justify-end">
            <Button
                type="button"
                variant="outline"
                size="xl"
                @click="emit('preview')"
            >
                <Eye />
                {{ $t('news_admin.publish_box.preview') }}
            </Button>
        </div>

        <ul class="space-y-2 border-y py-3 text-[15px]">
            <li class="flex items-start gap-2">
                <Pin class="mt-1 size-4 shrink-0 text-muted-foreground" />
                <span>
                    {{ $t('news_admin.publish_box.status') }}
                    <strong>{{
                        statusLabel ?? $t('news_admin.status.draft')
                    }}</strong>
                    <Button
                        v-if="isLive && can.publish"
                        type="button"
                        variant="link"
                        class="ml-1 h-auto p-0 text-[15px] underline"
                        @click="switchToDraft"
                    >
                        {{ $t('news_admin.publish_box.switch_to_draft') }}
                    </Button>
                </span>
            </li>
            <li class="flex items-start gap-2">
                <KeyRound class="mt-1 size-4 shrink-0 text-muted-foreground" />
                <span>
                    {{ $t('news_admin.publish_box.visibility') }}
                    <strong>{{
                        $t('news_admin.publish_box.visibility_public')
                    }}</strong>
                </span>
            </li>
            <li class="flex items-start gap-2">
                <Calendar class="mt-1 size-4 shrink-0 text-muted-foreground" />
                <div class="flex-1">
                    <span>{{ dateLine }}</span>
                    <Button
                        v-if="can.publish && !isEditingDate"
                        type="button"
                        variant="link"
                        class="ml-1 h-auto p-0 text-[15px] underline"
                        @click="isEditingDate = true"
                    >
                        {{ $t('news_admin.publish_box.edit_date') }}
                    </Button>
                    <div v-if="isEditingDate" class="mt-2 space-y-2">
                        <Label for="news-published-at" class="sr-only">{{
                            $t('news_admin.publish_box.date_label')
                        }}</Label>
                        <Input
                            id="news-published-at"
                            v-model="publishedAt"
                            type="datetime-local"
                            class="h-11 md:text-base"
                        />
                        <p class="text-sm text-muted-foreground">
                            {{ $t('news_admin.publish_box.date_hint') }}
                        </p>
                        <div class="flex items-center gap-3">
                            <Button
                                type="button"
                                variant="outline"
                                class="h-10"
                                @click="isEditingDate = false"
                            >
                                {{ $t('news_admin.common.ok') }}
                            </Button>
                            <Button
                                type="button"
                                variant="link"
                                class="h-auto p-0 underline"
                                @click="
                                    publishedAt = '';
                                    isEditingDate = false;
                                "
                            >
                                {{ $t('news_admin.publish_box.clear_date') }}
                            </Button>
                        </div>
                    </div>
                </div>
            </li>
        </ul>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <Button
                v-if="exists && can.delete"
                type="button"
                variant="link"
                class="h-auto p-0 text-base text-destructive underline"
                @click="emit('trash')"
            >
                {{ $t('news_admin.publish_box.move_to_trash') }}
            </Button>
            <span v-else />
            <Button
                type="button"
                size="xl"
                class="h-12 text-lg"
                :disabled="
                    processing ||
                    !can.update ||
                    (primaryIntent === 'submit' && !can.submit_for_review)
                "
                @click="emit('save', primaryIntent)"
            >
                {{ primaryLabel }}
            </Button>
        </div>
    </SidebarBox>
</template>
