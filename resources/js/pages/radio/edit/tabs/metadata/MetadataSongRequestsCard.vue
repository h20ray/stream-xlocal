<script setup lang="ts">
import { Loader2, Music, RefreshCw, Search } from '@lucide/vue';
import { useId } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const requestsCheckboxId = `supports-requests-${useId()}`;

defineProps<{
    form: any;
    songsSearch?: string;
    requestError?: string | null;
    requestSuccess?: string | null;
    isLoadingSongs?: boolean;
    paginatedSongs?: any[];
    requestingSongId?: string | null;
    currentPage?: number;
    totalPages?: number;
}>();

const emit = defineEmits<{
    (e: 'update:songsSearch', val: string): void;
    (e: 'filterSongs'): void;
    (e: 'loadRequestableSongs'): void;
    (e: 'submitSongRequest', requestId: string): void;
    (e: 'update:currentPage', page: number): void;
}>();
</script>

<template>
    <Card class="border-border bg-card">
        <CardHeader class="border-b border-border py-4">
            <div class="flex items-center justify-between">
                <div class="space-y-1">
                    <Label
                        :for="requestsCheckboxId"
                        class="cursor-pointer text-base leading-none font-semibold tracking-tight text-foreground"
                    >
                        {{ $t('radio.stations.song_requests') }}
                    </Label>
                    <CardDescription>{{
                        $t('radio.stations.song_requests_desc')
                    }}</CardDescription>
                </div>
                <Checkbox
                    :id="requestsCheckboxId"
                    :key="form.supports_requests ? 'req-on' : 'req-off'"
                    :checked="form.supports_requests"
                    @update:checked="(v) => (form.supports_requests = v)"
                />
            </div>
        </CardHeader>
        <CardContent v-if="form.supports_requests" class="space-y-4 pt-4">
            <div class="flex items-center justify-between gap-4">
                <div class="relative flex-1">
                    <Search
                        class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        :model-value="songsSearch"
                        :placeholder="$t('radio.stations.search_songs')"
                        class="pl-9"
                        @update:model-value="
                            (v) => {
                                emit('update:songsSearch', v as string);
                                emit('filterSongs');
                            }
                        "
                    />
                </div>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="isLoadingSongs"
                    @click="emit('loadRequestableSongs')"
                >
                    <RefreshCw
                        class="mr-2 size-4"
                        :class="{ 'animate-spin': isLoadingSongs }"
                    />
                    {{ $t('radio.stations.reload_songs') }}
                </Button>
            </div>

            <div
                v-if="requestSuccess"
                class="rounded-md bg-emerald-500/10 p-3 text-xs text-emerald-600 dark:text-emerald-400"
            >
                {{ requestSuccess }}
            </div>
            <div
                v-if="requestError"
                class="rounded-md bg-destructive/10 p-3 text-xs text-destructive"
            >
                {{ requestError }}
            </div>

            <div class="overflow-hidden rounded-md border border-border">
                <table class="w-full text-left text-sm">
                    <thead
                        class="bg-muted/50 text-xs font-semibold text-muted-foreground"
                    >
                        <tr>
                            <th class="px-4 py-3">
                                {{ $t('radio.stations.track_info') }}
                            </th>
                            <th class="px-4 py-3 text-right">
                                {{ $t('radio.stations.actions') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-if="isLoadingSongs">
                            <td
                                colspan="2"
                                class="px-4 py-8 text-center text-muted-foreground"
                            >
                                <Loader2
                                    class="mx-auto size-6 animate-spin text-primary"
                                />
                                <span class="mt-2 block text-xs">{{
                                    $t('radio.stations.loading_songs')
                                }}</span>
                            </td>
                        </tr>
                        <tr
                            v-else-if="
                                !paginatedSongs || paginatedSongs.length === 0
                            "
                        >
                            <td
                                colspan="2"
                                class="px-4 py-8 text-center text-muted-foreground"
                            >
                                <Music
                                    class="mx-auto size-8 text-muted-foreground/50"
                                />
                                <p class="mt-2 text-sm">
                                    {{
                                        $t(
                                            'radio.stations.no_requestable_songs',
                                        )
                                    }}
                                </p>
                            </td>
                        </tr>
                        <tr
                            v-for="song in paginatedSongs"
                            :key="song.request_id || song.id"
                            class="hover:bg-muted/30"
                        >
                            <td class="px-4 py-3">
                                <p class="font-medium text-foreground">
                                    {{ song.title }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ song.artist }}
                                </p>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    :disabled="
                                        requestingSongId ===
                                        (song.request_id || song.id)
                                    "
                                    @click="
                                        emit(
                                            'submitSongRequest',
                                            song.request_id || song.id,
                                        )
                                    "
                                >
                                    <Loader2
                                        v-if="
                                            requestingSongId ===
                                            (song.request_id || song.id)
                                        "
                                        class="mr-2 size-3 animate-spin"
                                    />
                                    {{ $t('radio.stations.request_song') }}
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div
                v-if="totalPages && totalPages > 1"
                class="flex items-center justify-between text-xs text-muted-foreground"
            >
                <span>
                    {{ $t('common.page') }} {{ currentPage }}
                    {{ $t('common.of') }} {{ totalPages }}
                </span>
                <div class="flex items-center gap-1">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="currentPage === 1"
                        @click="
                            emit('update:currentPage', (currentPage || 1) - 1)
                        "
                    >
                        {{ $t('common.previous') }}
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="currentPage === totalPages"
                        @click="
                            emit('update:currentPage', (currentPage || 1) + 1)
                        "
                    >
                        {{ $t('common.next') }}
                    </Button>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
