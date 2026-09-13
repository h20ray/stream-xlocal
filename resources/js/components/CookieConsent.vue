<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Cookie } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';

const { t } = useI18n();

const CONSENT_COOKIE = 'cookie_consent';
const CONSENT_MAX_AGE = 60 * 60 * 24 * 365; // 1 year

const visible = ref(false);

function hasConsentCookie(): boolean {
    if (typeof document === 'undefined') {
        return true;
    }

    return document.cookie
        .split('; ')
        .some((entry) => entry.startsWith(`${CONSENT_COOKIE}=`));
}

// Only decide client-side after mount so SSR and the first client render agree.
if (typeof window !== 'undefined') {
    visible.value = !hasConsentCookie();
}

function choose(value: 'granted' | 'denied'): void {
    document.cookie = `${CONSENT_COOKIE}=${value}; path=/; max-age=${CONSENT_MAX_AGE}; samesite=lax`;
    visible.value = false;

    // Full reload so the server can inject (or skip) the analytics scripts
    // in the response head — Inertia partial reloads would not re-run them.
    window.location.reload();
}
</script>

<template>
    <div
        v-if="visible"
        class="fixed inset-x-3 bottom-3 z-40 sm:inset-x-auto sm:bottom-4 sm:left-4 sm:max-w-md"
        role="dialog"
        aria-live="polite"
        :aria-label="t('front.cookie.banner_label')"
    >
        <div
            class="rounded-xl border border-border bg-popover/95 p-4 shadow-lg backdrop-blur-md"
        >
            <div class="flex items-start gap-3">
                <div
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                >
                    <Cookie class="size-5" />
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-medium text-foreground">
                        {{ t('front.cookie.title') }}
                    </p>
                    <p
                        class="mt-1 text-xs leading-relaxed text-muted-foreground"
                    >
                        {{ t('front.cookie.body') }}
                        <Link
                            href="/privacy"
                            class="text-primary hover:underline"
                        >
                            {{ t('front.footer.privacy') }}
                        </Link>
                    </p>
                </div>
            </div>

            <div class="mt-3 flex justify-end gap-2">
                <Button variant="outline" size="sm" @click="choose('denied')">
                    {{ t('front.cookie.decline') }}
                </Button>
                <Button size="sm" @click="choose('granted')">
                    {{ t('front.cookie.accept') }}
                </Button>
            </div>
        </div>
    </div>
</template>
