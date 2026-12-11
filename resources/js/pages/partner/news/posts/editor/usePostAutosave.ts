import { router, useHttp } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import type { Ref } from 'vue';
import { edit as editPost } from '@/routes/partner/news/posts';
import {
    store as autosaveStore,
    update as autosaveUpdate,
} from '@/routes/partner/news/posts/autosave';
import type { EditorFormData } from '../../types';

/**
 * Autosave interval. WordPress saves drafts every 60 s; reporters on
 * flaky mobile data get a shorter window.
 */
const INTERVAL_MS = 20_000;

type AutosaveResponse = {
    id: number;
    slug: string;
    status: string;
    saved_at: string | null;
};

type Options = {
    stationId: number;
    postId: Ref<number | null>;
    /** Only drafts and pending posts are ever autosaved. */
    enabled: () => boolean;
    isDirty: () => boolean;
    /** Manual save in progress: autosave waits. */
    isBusy: () => boolean;
    payload: () => EditorFormData & { slug: string };
    /** Called with the exact data that was stored. */
    onSaved: (saved: EditorFormData, response: AutosaveResponse) => void;
};

/**
 * Background draft autosave every ~20 s and on blur. Sends content only
 * (never status or publish date), so it can never publish anything.
 * The first save of a new post creates the draft and moves the URL to its
 * edit screen without reloading the page.
 */
export function usePostAutosave(options: Options) {
    const state = ref<'idle' | 'saving' | 'saved' | 'failed'>('idle');
    const savedAt = ref<Date | null>(null);
    const http = useHttp<EditorFormData, AutosaveResponse>(options.payload());
    let timer: ReturnType<typeof setInterval> | null = null;
    let inFlight: Promise<void> | null = null;

    function hasContent(data: EditorFormData): boolean {
        return data.title.trim() !== '' || data.body.trim() !== '';
    }

    async function run(): Promise<void> {
        const data = options.payload();

        if (
            !options.enabled() ||
            !options.isDirty() ||
            options.isBusy() ||
            !hasContent(data)
        ) {
            return;
        }

        state.value = 'saving';
        Object.assign(http, data);

        try {
            const postId = options.postId.value;
            const response = postId
                ? await http.put(
                      autosaveUpdate.url({
                          newsStation: options.stationId,
                          newsPost: postId,
                      }),
                  )
                : await http.post(autosaveStore.url(options.stationId));

            if (!postId) {
                options.postId.value = response.id;
                router.replace({
                    url: editPost.url({
                        newsStation: options.stationId,
                        newsPost: response.id,
                    }),
                    preserveState: true,
                    preserveScroll: true,
                });
            }

            savedAt.value = new Date();
            state.value = 'saved';
            options.onSaved(data, response);
        } catch {
            state.value = 'failed';
        }
    }

    /**
     * Save now (blur, before preview). Concurrent calls share one request.
     */
    function saveNow(): Promise<void> {
        if (!inFlight) {
            inFlight = run().finally(() => {
                inFlight = null;
            });
        }

        return inFlight;
    }

    onMounted(() => {
        timer = setInterval(() => void saveNow(), INTERVAL_MS);
    });

    onBeforeUnmount(() => {
        if (timer) {
            clearInterval(timer);
        }
    });

    return { state, savedAt, saveNow };
}
