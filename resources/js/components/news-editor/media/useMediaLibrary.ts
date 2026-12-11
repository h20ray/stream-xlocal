import { useHttp } from '@inertiajs/vue3';
import { ref } from 'vue';
import {
    destroy as destroyMedia,
    index as mediaIndex,
    store as storeMedia,
    update as updateMedia,
} from '@/routes/partner/news/media';

export type MediaItem = {
    id: number;
    url: string;
    alt: string | null;
    name: string | null;
    width: number | null;
    height: number | null;
    uploaded_at: string | null;
};

type MediaPage = {
    data: MediaItem[];
    current_page: number;
    last_page: number;
};

/**
 * State and requests for the "Pustaka Media" dialog of one station.
 */
export function useMediaLibrary(stationId: number) {
    const items = ref<MediaItem[]>([]);
    const page = ref(0);
    const lastPage = ref(1);
    const isLoading = ref(false);
    const hasLoaded = ref(false);

    const listHttp = useHttp<Record<string, never>, MediaPage>({});
    const uploadHttp = useHttp<{ file: File | null }, { data: MediaItem }>({
        file: null,
    });
    const altHttp = useHttp<{ alt: string }, { data: MediaItem }>({ alt: '' });
    const deleteHttp = useHttp<Record<string, never>, { deleted: boolean }>({});

    async function loadMore(): Promise<void> {
        if (isLoading.value || page.value >= lastPage.value) {
            return;
        }

        isLoading.value = true;

        try {
            const response = await listHttp.get(
                mediaIndex.url(stationId, {
                    query: { page: page.value + 1 },
                }),
            );
            items.value = [...items.value, ...response.data];
            page.value = response.current_page;
            lastPage.value = response.last_page;
            hasLoaded.value = true;
        } finally {
            isLoading.value = false;
        }
    }

    async function refresh(): Promise<void> {
        items.value = [];
        page.value = 0;
        lastPage.value = 1;
        await loadMore();
    }

    /**
     * Upload one file. Resolves with the stored item, or rejects with the
     * server's validation message.
     */
    async function upload(file: File): Promise<MediaItem> {
        uploadHttp.file = file;

        try {
            const response = await uploadHttp.post(storeMedia.url(stationId));
            items.value = [response.data, ...items.value];

            return response.data;
        } catch (error) {
            const message =
                (uploadHttp.errors as Record<string, string | undefined>)
                    .file ?? (error instanceof Error ? error.message : '');

            throw new Error(message);
        }
    }

    async function saveAlt(item: MediaItem, alt: string): Promise<MediaItem> {
        altHttp.alt = alt;
        const response = await altHttp.patch(
            updateMedia.url({ newsStation: stationId, newsMedia: item.id }),
        );
        items.value = items.value.map((existing) =>
            existing.id === item.id ? response.data : existing,
        );

        return response.data;
    }

    async function remove(item: MediaItem): Promise<void> {
        await deleteHttp.delete(
            destroyMedia.url({ newsStation: stationId, newsMedia: item.id }),
        );
        items.value = items.value.filter((existing) => existing.id !== item.id);
    }

    return {
        items,
        isLoading,
        hasLoaded,
        hasMore: () => page.value < lastPage.value,
        loadMore,
        refresh,
        upload,
        saveAlt,
        remove,
    };
}
