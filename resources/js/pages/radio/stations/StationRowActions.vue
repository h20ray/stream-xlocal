<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Copy,
    Edit,
    MoreVertical,
    PencilLine,
    RefreshCw,
    Trash2,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { edit as radioStationsEdit } from '@/routes/admin/radio/stations';
import type { Station } from './StationTable.vue';

interface Props {
    station: Station;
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
    <!-- Mobile / small screens: dropdown trigger -->
    <div class="flex items-center justify-end lg:hidden">
        <DropdownMenu>
            <DropdownMenuTrigger as-child>
                <Button variant="ghost" size="icon" class="size-8">
                    <MoreVertical class="size-4" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <DropdownMenuItem as-child>
                    <Link
                        :href="radioStationsEdit.url(props.station.id)"
                        class="flex w-full cursor-pointer items-center gap-2"
                    >
                        <Edit class="size-4 text-muted-foreground" />
                        <span>{{ $t('radio.stations.edit') }}</span>
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem
                    class="flex cursor-pointer items-center gap-2"
                    @click="emit('quickEdit', props.station)"
                >
                    <Edit class="size-4 text-muted-foreground" />
                    <span>{{ $t('radio.stations.quick_edit') }}</span>
                </DropdownMenuItem>
                <DropdownMenuItem
                    class="flex cursor-pointer items-center gap-2"
                    @click="emit('duplicate', props.station.id)"
                >
                    <Copy class="size-4 text-muted-foreground" />
                    <span>{{ $t('radio.stations.duplicate') }}</span>
                </DropdownMenuItem>
                <DropdownMenuItem
                    class="flex cursor-pointer items-center gap-2"
                    @click="emit('refreshMetadata', props.station.id)"
                >
                    <RefreshCw class="size-4 text-muted-foreground" />
                    <span>{{ $t('radio.stations.refresh_metadata') }}</span>
                </DropdownMenuItem>
                <DropdownMenuItem
                    v-if="props.canDelete"
                    class="flex cursor-pointer items-center gap-2 text-destructive focus:text-destructive"
                    @click="emit('delete', props.station.id)"
                >
                    <Trash2 class="size-4" />
                    <span>{{ $t('radio.stations.delete') }}</span>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    </div>

    <!-- Desktop: inline icon-only actions -->
    <div class="hidden items-center justify-end gap-0.5 lg:flex">
        <Tooltip>
            <TooltipTrigger as-child>
                <Button as-child variant="ghost" size="icon" class="size-8">
                    <Link
                        :href="radioStationsEdit.url(props.station.id)"
                        :aria-label="$t('radio.stations.edit')"
                    >
                        <Edit class="size-4" />
                    </Link>
                </Button>
            </TooltipTrigger>
            <TooltipContent>{{ $t('radio.stations.edit') }}</TooltipContent>
        </Tooltip>

        <Tooltip>
            <TooltipTrigger as-child>
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-8"
                    :aria-label="$t('radio.stations.quick_edit')"
                    @click="emit('quickEdit', props.station)"
                >
                    <PencilLine class="size-4" />
                </Button>
            </TooltipTrigger>
            <TooltipContent>{{
                $t('radio.stations.quick_edit')
            }}</TooltipContent>
        </Tooltip>

        <Tooltip>
            <TooltipTrigger as-child>
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-8"
                    :aria-label="$t('radio.stations.duplicate')"
                    @click="emit('duplicate', props.station.id)"
                >
                    <Copy class="size-4" />
                </Button>
            </TooltipTrigger>
            <TooltipContent>{{
                $t('radio.stations.duplicate')
            }}</TooltipContent>
        </Tooltip>

        <Tooltip>
            <TooltipTrigger as-child>
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-8"
                    :aria-label="$t('radio.stations.refresh_metadata')"
                    @click="emit('refreshMetadata', props.station.id)"
                >
                    <RefreshCw class="size-4" />
                </Button>
            </TooltipTrigger>
            <TooltipContent>{{
                $t('radio.stations.refresh_metadata')
            }}</TooltipContent>
        </Tooltip>

        <Tooltip v-if="props.canDelete">
            <TooltipTrigger as-child>
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-8 text-destructive hover:bg-destructive/10 hover:text-destructive"
                    :aria-label="$t('radio.stations.delete')"
                    @click="emit('delete', props.station.id)"
                >
                    <Trash2 class="size-4" />
                </Button>
            </TooltipTrigger>
            <TooltipContent>{{ $t('radio.stations.delete') }}</TooltipContent>
        </Tooltip>
    </div>
</template>
