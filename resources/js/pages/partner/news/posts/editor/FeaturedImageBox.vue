<script setup lang="ts">
import { Button } from '@/components/ui/button';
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
                class="block w-full overflow-hidden rounded-md border outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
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
                <Button
                    type="button"
                    variant="link"
                    class="h-auto p-0 text-base underline"
                    @click="emit('choose')"
                >
                    {{ $t('news_admin.featured_box.replace') }}
                </Button>
                <Button
                    type="button"
                    variant="link"
                    class="h-auto p-0 text-base text-destructive underline"
                    @click="emit('remove')"
                >
                    {{ $t('news_admin.featured_box.remove') }}
                </Button>
            </div>
        </template>
        <Button
            v-else
            type="button"
            variant="link"
            class="h-auto p-0 text-base underline"
            @click="emit('choose')"
        >
            {{ $t('news_admin.featured_box.set') }}
        </Button>
    </SidebarBox>
</template>
