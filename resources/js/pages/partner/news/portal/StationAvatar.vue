<script setup lang="ts">
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { getInitials } from '@/composables/useInitials';
import type { NewsStation } from '../types';

defineProps<{ station: NewsStation }>();
</script>

<template>
    <Avatar class="size-10 shrink-0 rounded-lg">
        <AvatarImage
            v-if="station.logo_url"
            :src="station.logo_url"
            :alt="station.name"
        />
        <AvatarFallback class="rounded-lg text-xs font-semibold">
            {{ getInitials(station.name) }}
        </AvatarFallback>
    </Avatar>
</template>
