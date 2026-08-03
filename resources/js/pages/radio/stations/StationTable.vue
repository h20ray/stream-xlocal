<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Activity,
    Copy,
    Edit,
    ExternalLink,
    MoreVertical,
    RefreshCw,
    Trash2,
} from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { edit as radioStationsEdit } from '@/routes/admin/radio/stations';

export interface Category {
    id: number;
    name: string;
    slug: string;
}

export interface Station {
    id: number;
    name: string;
    slug: string;
    provider: string;
    website: string | null;
    genre: string | null;
    category_id: number | null;
    category: Category | null;
    status: 'draft' | 'published';
    visibility: 'public' | 'private';
    logo_url: string | null;
    health_status: 'healthy' | 'warning' | 'offline';
    listeners: number;
    metadata: {
        title: string;
        artist: string;
        listeners: number;
    };
    updated_at: string;
}

export interface PaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}

interface Props {
    stations: Station[];
    meta?: PaginationMeta;
    canDelete: boolean;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'quickEdit', station: Station): void;
    (e: 'duplicate', id: number): void;
    (e: 'refreshMetadata', id: number): void;
    (e: 'delete', id: number): void;
}>();
</script>

<template>
    <div
        class="overflow-x-auto rounded-lg border border-border bg-card shadow-sm"
    >
        <table
            class="w-full min-w-full border-collapse text-left text-sm text-foreground"
        >
            <thead
                class="border-b border-border bg-muted/50 text-xs font-semibold text-muted-foreground uppercase"
            >
                <tr>
                    <th class="w-12 px-4 py-3 whitespace-nowrap">
                        {{ $t('radio.stations.logo') }}
                    </th>
                    <th class="px-4 py-3 whitespace-nowrap">
                        {{ $t('radio.stations.name') }}
                    </th>
                    <th
                        class="hidden px-4 py-3 whitespace-nowrap md:table-cell"
                    >
                        {{ $t('radio.stations.category') }}
                    </th>
                    <th class="w-24 px-4 py-3 whitespace-nowrap">
                        {{ $t('radio.stations.status') }}
                    </th>
                    <th class="w-24 px-4 py-3 whitespace-nowrap">
                        {{ $t('radio.stations.health') }}
                    </th>
                    <th
                        class="hidden w-20 px-4 py-3 text-right whitespace-nowrap sm:table-cell"
                    >
                        {{ $t('radio.stations.listeners') }}
                    </th>
                    <th
                        class="hidden max-w-[200px] px-4 py-3 whitespace-nowrap lg:table-cell"
                    >
                        {{ $t('radio.stations.current_song') }}
                    </th>
                    <th
                        class="w-10 px-4 py-3 text-right whitespace-nowrap"
                    ></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                <tr v-if="props.stations.length === 0">
                    <td
                        colspan="8"
                        class="px-4 py-10 text-center text-muted-foreground"
                    >
                        {{ $t('radio.stations.no_stations') }}
                    </td>
                </tr>
                <tr
                    v-for="station in props.stations"
                    :key="station.id"
                    class="transition-colors hover:bg-muted/30"
                >
                    <td class="px-4 py-3">
                        <div
                            class="flex size-9 items-center justify-center overflow-hidden rounded border border-border bg-muted shadow-inner"
                        >
                            <img
                                v-if="station.logo_url"
                                :src="station.logo_url"
                                class="size-full object-cover"
                                :alt="$t('radio.stations.logo')"
                            />
                            <Activity
                                v-else
                                class="size-4 text-muted-foreground"
                            />
                        </div>
                    </td>
                    <td class="px-4 py-3 font-medium">
                        <div class="flex flex-col">
                            <span
                                class="text-sm font-semibold text-foreground"
                                >{{ station.name }}</span
                            >
                            <span class="text-xs text-muted-foreground">{{
                                station.genre || '-'
                            }}</span>
                            <a
                                v-if="station.website"
                                :href="station.website"
                                target="_blank"
                                class="mt-0.5 flex items-center gap-1 text-xs text-primary hover:underline"
                            >
                                <span>{{ $t('radio.stations.website') }}</span>
                                <ExternalLink class="size-3" />
                            </a>
                        </div>
                    </td>
                    <td class="hidden px-4 py-3 md:table-cell">
                        <Badge
                            variant="secondary"
                            class="bg-muted text-foreground hover:bg-muted"
                        >
                            {{ station.category ? station.category.name : '-' }}
                        </Badge>
                    </td>
                    <td class="px-4 py-3">
                        <Badge
                            :variant="
                                station.status === 'published'
                                    ? 'default'
                                    : 'secondary'
                            "
                            class="text-xs capitalize"
                        >
                            {{ station.status }}
                        </Badge>
                    </td>
                    <td class="px-4 py-3">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium"
                            :class="{
                                'bg-green-500/10 text-green-500':
                                    station.health_status === 'healthy',
                                'bg-yellow-500/10 text-yellow-500':
                                    station.health_status === 'warning',
                                'bg-red-500/10 text-red-500':
                                    station.health_status === 'offline',
                            }"
                        >
                            <span
                                class="size-1.5 rounded-full"
                                :class="{
                                    'bg-green-500':
                                        station.health_status === 'healthy',
                                    'bg-yellow-500':
                                        station.health_status === 'warning',
                                    'bg-red-500':
                                        station.health_status === 'offline',
                                }"
                            ></span>
                            {{ station.health_status }}
                        </span>
                    </td>
                    <td
                        class="hidden px-4 py-3 text-right font-mono text-sm font-semibold sm:table-cell"
                    >
                        {{ station.metadata?.listeners ?? 0 }}
                    </td>
                    <td class="hidden max-w-[200px] px-4 py-3 lg:table-cell">
                        <div
                            v-if="station.metadata?.title"
                            class="flex max-w-full flex-col overflow-hidden"
                            :title="
                                station.metadata.artist
                                    ? `${station.metadata.title} — ${station.metadata.artist}`
                                    : station.metadata.title
                            "
                        >
                            <span
                                class="truncate text-xs font-medium text-foreground"
                                >{{ station.metadata.title }}</span
                            >
                            <span
                                class="truncate text-[11px] text-muted-foreground"
                                >{{
                                    station.metadata.artist || 'Unknown Artist'
                                }}</span
                            >
                        </div>
                        <span
                            v-else
                            class="text-xs text-muted-foreground italic"
                        >
                            {{ $t('radio.stations.offline') }}
                        </span>
                    </td>
                    <td class="w-10 px-4 py-3 text-right whitespace-nowrap">
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8"
                                >
                                    <MoreVertical class="size-4" />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                <DropdownMenuItem as-child>
                                    <Link
                                        :href="
                                            radioStationsEdit.url(station.id)
                                        "
                                        class="flex w-full cursor-pointer items-center gap-2"
                                    >
                                        <Edit
                                            class="size-4 text-muted-foreground"
                                        />
                                        <span>{{
                                            $t('radio.stations.edit')
                                        }}</span>
                                    </Link>
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    class="flex cursor-pointer items-center gap-2"
                                    @click="emit('quickEdit', station)"
                                >
                                    <Edit
                                        class="size-4 text-muted-foreground"
                                    />
                                    <span>{{
                                        $t('radio.stations.quick_edit')
                                    }}</span>
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    class="flex cursor-pointer items-center gap-2"
                                    @click="emit('duplicate', station.id)"
                                >
                                    <Copy
                                        class="size-4 text-muted-foreground"
                                    />
                                    <span>{{
                                        $t('radio.stations.duplicate')
                                    }}</span>
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    class="flex cursor-pointer items-center gap-2"
                                    @click="emit('refreshMetadata', station.id)"
                                >
                                    <RefreshCw
                                        class="size-4 text-muted-foreground"
                                    />
                                    <span>{{
                                        $t('radio.stations.refresh_metadata')
                                    }}</span>
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    v-if="props.canDelete"
                                    class="flex cursor-pointer items-center gap-2 text-destructive focus:text-destructive"
                                    @click="emit('delete', station.id)"
                                >
                                    <Trash2 class="size-4" />
                                    <span>{{
                                        $t('radio.stations.delete')
                                    }}</span>
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Pagination Controls Footer -->
        <div
            v-if="props.meta && props.meta.last_page > 1"
            class="flex flex-col items-center justify-between gap-4 border-t border-border px-4 py-3 text-xs sm:flex-row"
        >
            <div class="text-muted-foreground">
                Showing page {{ props.meta.current_page }} of
                {{ props.meta.last_page }} ({{ props.meta.total }} total
                stations)
            </div>
            <div class="flex items-center gap-1">
                <Component
                    :is="link.url ? Link : 'span'"
                    v-for="(link, idx) in props.meta.links"
                    :key="idx"
                    :href="link.url || '#'"
                    class="flex h-8 min-w-[2rem] items-center justify-center rounded-md border px-2.5 font-medium transition-colors select-none"
                    :class="{
                        'border-primary bg-primary text-primary-foreground':
                            link.active,
                        'border-border bg-card text-foreground hover:bg-muted':
                            !link.active && link.url,
                        'cursor-not-allowed bg-card text-muted-foreground/30 opacity-50':
                            !link.url,
                    }"
                    ><span v-html="link.label"
                /></Component>
            </div>
        </div>
    </div>
</template>
