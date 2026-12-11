<script setup lang="ts">
import SidebarBox from './SidebarBox.vue';

defineProps<{
    imageUrl: string;
}>();

const emit = defineEmits<{
    choose: [];
    remove: [];
}>();
</script>

<template>
    <SidebarBox :title="$t('news_admin.featured_box.title')">
        <template v-if="imageUrl">
            <button
                type="button"
                class="block w-full overflow-hidden rounded border border-white/15"
                :aria-label="$t('news_admin.featured_box.replace')"
                @click="emit('choose')"
            >
                <img
                    :src="imageUrl"
                    :alt="$t('news_admin.featured_box.title')"
                    class="w-full object-cover"
                />
            </button>
            <div class="flex flex-wrap gap-x-4 gap-y-2">
                <button
                    type="button"
                    class="text-blue-300 underline hover:text-blue-200"
                    @click="emit('choose')"
                >
                    {{ $t('news_admin.featured_box.replace') }}
                </button>
                <button
                    type="button"
                    class="text-red-300 underline hover:text-red-200"
                    @click="emit('remove')"
                >
                    {{ $t('news_admin.featured_box.remove') }}
                </button>
            </div>
        </template>
        <button
            v-else
            type="button"
            class="text-blue-300 underline hover:text-blue-200"
            @click="emit('choose')"
        >
            {{ $t('news_admin.featured_box.set') }}
        </button>
    </SidebarBox>
</template>
