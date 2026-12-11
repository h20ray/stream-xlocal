<script setup lang="ts">
import { Check, Link2, MessageCircle } from '@lucide/vue';
import { computed, ref } from 'vue';

const props = defineProps<{
    url: string;
    title: string;
}>();

const copied = ref(false);

const shareLinks = computed(() => {
    const url = encodeURIComponent(props.url);
    const text = encodeURIComponent(props.title);

    return {
        whatsapp: `https://wa.me/?text=${encodeURIComponent(`${props.title} ${props.url}`)}`,
        facebook: `https://www.facebook.com/sharer/sharer.php?u=${url}`,
        x: `https://x.com/intent/post?url=${url}&text=${text}`,
    };
});

async function copyLink(): Promise<void> {
    try {
        await navigator.clipboard.writeText(props.url);
        copied.value = true;
        setTimeout(() => {
            copied.value = false;
        }, 2000);
    } catch {
        copied.value = false;
    }
}
</script>

<template>
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-sm font-medium text-muted-foreground">
            {{ $t('news_public.share') }}
        </span>
        <a
            :href="shareLinks.whatsapp"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex h-9 items-center gap-1.5 rounded-full bg-[#25D366] px-3 text-sm font-medium text-white hover:opacity-90"
        >
            <MessageCircle class="size-4" />
            {{ $t('news_public.share_whatsapp') }}
        </a>
        <a
            :href="shareLinks.facebook"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex size-9 items-center justify-center rounded-full bg-[#1877F2] text-white hover:opacity-90"
            :aria-label="$t('news_public.share_facebook')"
            :title="$t('news_public.share_facebook')"
        >
            <svg viewBox="0 0 24 24" fill="currentColor" class="size-4">
                <path
                    d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"
                />
            </svg>
        </a>
        <a
            :href="shareLinks.x"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex size-9 items-center justify-center rounded-full bg-foreground text-background hover:opacity-90"
            :aria-label="$t('news_public.share_x')"
            :title="$t('news_public.share_x')"
        >
            <svg viewBox="0 0 24 24" fill="currentColor" class="size-4">
                <path
                    d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"
                />
            </svg>
        </a>
        <button
            type="button"
            class="inline-flex h-9 items-center gap-1.5 rounded-full border border-border px-3 text-sm font-medium hover:bg-accent"
            @click="copyLink"
        >
            <component :is="copied ? Check : Link2" class="size-4" />
            {{
                copied
                    ? $t('news_public.link_copied')
                    : $t('news_public.copy_link')
            }}
        </button>
    </div>
</template>
