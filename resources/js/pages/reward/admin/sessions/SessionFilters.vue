<script setup lang="ts">
import { Search } from '@lucide/vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

defineProps<{
    search: string;
    status: string;
}>();

const emit = defineEmits<{
    'update:search': [value: string];
    'update:status': [value: string];
    apply: [];
}>();

function onSearchInput(value: string | number) {
    emit('update:search', String(value));
}

function onStatusChange(value: unknown) {
    emit('update:status', String(value));
    emit('apply');
}
</script>

<template>
    <div class="flex flex-wrap items-center gap-3">
        <div class="relative w-full sm:w-64">
            <Label for="reward-session-search" class="sr-only">{{
                $t('rewards.admin.search_label')
            }}</Label>
            <Search
                class="absolute top-2.5 left-2.5 size-4 text-muted-foreground"
            />
            <Input
                id="reward-session-search"
                :model-value="search"
                type="text"
                :placeholder="$t('rewards.admin.search_users_placeholder')"
                class="pl-9 text-xs"
                @update:model-value="onSearchInput"
                @keyup.enter="emit('apply')"
            />
        </div>

        <div>
            <Label for="reward-session-status" class="sr-only">{{
                $t('rewards.admin.status_filter_label')
            }}</Label>
            <Select :model-value="status" @update:model-value="onStatusChange">
                <SelectTrigger
                    id="reward-session-status"
                    class="w-[140px] text-xs"
                >
                    <SelectValue
                        :placeholder="$t('rewards.admin.filter_status_all')"
                    />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">
                        {{ $t('rewards.admin.filter_status_all') }}
                    </SelectItem>
                    <SelectItem value="active">
                        {{ $t('rewards.admin.status_active') }}
                    </SelectItem>
                    <SelectItem value="completed">
                        {{ $t('rewards.admin.status_completed') }}
                    </SelectItem>
                    <SelectItem value="expired">
                        {{ $t('rewards.admin.status_expired') }}
                    </SelectItem>
                    <SelectItem value="invalid">
                        {{ $t('rewards.admin.status_invalid') }}
                    </SelectItem>
                    <SelectItem value="paused">
                        {{ $t('rewards.admin.status_paused') }}
                    </SelectItem>
                </SelectContent>
            </Select>
        </div>
    </div>
</template>
