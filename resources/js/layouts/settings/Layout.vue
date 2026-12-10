<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Palette, ShieldCheck, UserRound } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const { t } = useI18n();
const { isCurrentOrParentUrl } = useCurrentUrl();

const sidebarNavItems = computed<NavItem[]>(() => [
    {
        title: t('settings.profile.title'),
        href: editProfile(),
        icon: UserRound,
    },
    {
        title: t('settings.security.title'),
        href: editSecurity(),
        icon: ShieldCheck,
    },
    {
        title: t('settings.appearance.title'),
        href: editAppearance(),
        icon: Palette,
    },
]);
</script>

<template>
    <div class="space-y-6">
        <Heading
            :title="$t('settings.title')"
            :description="$t('settings.description')"
        />

        <div class="flex flex-col gap-6 lg:flex-row lg:gap-8">
            <aside class="w-full shrink-0 lg:w-56">
                <nav
                    class="flex flex-row gap-1 overflow-x-auto pb-2 lg:flex-col lg:pb-0"
                    :aria-label="$t('settings.title')"
                >
                    <Button
                        v-for="item in sidebarNavItems"
                        :key="toUrl(item.href)"
                        variant="ghost"
                        :class="[
                            'justify-start gap-2.5 font-medium whitespace-nowrap',
                            {
                                'bg-muted font-semibold text-foreground shadow-xs':
                                    isCurrentOrParentUrl(item.href),
                                'text-muted-foreground hover:text-foreground':
                                    !isCurrentOrParentUrl(item.href),
                            },
                        ]"
                        as-child
                    >
                        <Link :href="item.href">
                            <component
                                :is="item.icon"
                                class="size-4 shrink-0"
                            />
                            <span>{{ item.title }}</span>
                        </Link>
                    </Button>
                </nav>
            </aside>

            <Separator class="lg:hidden" />

            <div class="min-w-0 flex-1">
                <section class="max-w-3xl space-y-6">
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>
