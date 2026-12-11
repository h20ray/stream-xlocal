<script setup lang="ts">
import { Calendar, Eye, KeyRound, Pin } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type { EditorCan, NewsPostStatus, SaveIntent } from '../../types';
import SidebarBox from './SidebarBox.vue';

/**
 * WordPress "Terbitkan" box: Simpan Draf + Pratinjau, status / visibility /
 * date lines, the blue primary button and "Buang ke Tong Sampah".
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
            <button
                type="button"
                class="min-h-11 rounded-md border border-white/30 bg-white/5 px-4 font-semibold text-white hover:bg-white/10 disabled:opacity-50"
                :disabled="processing || !can.update"
                @click="emit('save', 'draft')"
            >
                {{ draftLabel }}
            </button>
            <button
                type="button"
                class="inline-flex min-h-11 items-center gap-2 rounded-md border border-white/30 bg-white/5 px-4 font-semibold text-white hover:bg-white/10"
                @click="emit('preview')"
            >
                <Eye class="size-4" />
                {{ $t('news_admin.publish_box.preview') }}
            </button>
        </div>
        <div v-else class="flex justify-end">
            <button
                type="button"
                class="inline-flex min-h-11 items-center gap-2 rounded-md border border-white/30 bg-white/5 px-4 font-semibold text-white hover:bg-white/10"
                @click="emit('preview')"
            >
                <Eye class="size-4" />
                {{ $t('news_admin.publish_box.preview') }}
            </button>
        </div>

        <ul class="space-y-2 border-y border-white/10 py-3 text-[15px]">
            <li class="flex items-start gap-2">
                <Pin class="mt-1 size-4 shrink-0 text-white/50" />
                <span>
                    {{ $t('news_admin.publish_box.status') }}
                    <strong>{{
                        statusLabel ?? $t('news_admin.status.draft')
                    }}</strong>
                    <button
                        v-if="isLive && can.publish"
                        type="button"
                        class="ml-1 text-blue-300 underline hover:text-blue-200"
                        @click="switchToDraft"
                    >
                        {{ $t('news_admin.publish_box.switch_to_draft') }}
                    </button>
                </span>
            </li>
            <li class="flex items-start gap-2">
                <KeyRound class="mt-1 size-4 shrink-0 text-white/50" />
                <span>
                    {{ $t('news_admin.publish_box.visibility') }}
                    <strong>{{
                        $t('news_admin.publish_box.visibility_public')
                    }}</strong>
                </span>
            </li>
            <li class="flex items-start gap-2">
                <Calendar class="mt-1 size-4 shrink-0 text-white/50" />
                <div class="flex-1">
                    <span>{{ dateLine }}</span>
                    <button
                        v-if="can.publish && !isEditingDate"
                        type="button"
                        class="ml-1 text-blue-300 underline hover:text-blue-200"
                        @click="isEditingDate = true"
                    >
                        {{ $t('news_admin.publish_box.edit_date') }}
                    </button>
                    <div v-if="isEditingDate" class="mt-2 space-y-2">
                        <label for="news-published-at" class="sr-only">{{
                            $t('news_admin.publish_box.date_label')
                        }}</label>
                        <input
                            id="news-published-at"
                            v-model="publishedAt"
                            type="datetime-local"
                            class="h-11 w-full rounded border border-white/30 bg-white px-2 text-base text-gray-900"
                        />
                        <p class="text-sm text-white/60">
                            {{ $t('news_admin.publish_box.date_hint') }}
                        </p>
                        <div class="flex gap-3">
                            <button
                                type="button"
                                class="min-h-10 rounded border border-white/30 px-3 text-sm font-semibold hover:bg-white/10"
                                @click="isEditingDate = false"
                            >
                                {{ $t('news_admin.common.ok') }}
                            </button>
                            <button
                                type="button"
                                class="text-sm text-blue-300 underline"
                                @click="
                                    publishedAt = '';
                                    isEditingDate = false;
                                "
                            >
                                {{ $t('news_admin.publish_box.clear_date') }}
                            </button>
                        </div>
                    </div>
                </div>
            </li>
        </ul>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <button
                v-if="exists && can.delete"
                type="button"
                class="text-red-300 underline hover:text-red-200"
                @click="emit('trash')"
            >
                {{ $t('news_admin.publish_box.move_to_trash') }}
            </button>
            <span v-else />
            <button
                type="button"
                class="min-h-12 rounded-md bg-blue-600 px-6 text-lg font-semibold text-white shadow hover:bg-blue-500 disabled:cursor-not-allowed disabled:opacity-50"
                :disabled="
                    processing ||
                    !can.update ||
                    (primaryIntent === 'submit' && !can.submit_for_review)
                "
                @click="emit('save', primaryIntent)"
            >
                {{ primaryLabel }}
            </button>
        </div>
    </SidebarBox>
</template>
