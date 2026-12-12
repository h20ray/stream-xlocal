<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { FilePlus, Files, Newspaper, Settings, Tags, Users } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { settings } from '@/routes/partner/news';
import categories from '@/routes/partner/news/categories';
import posts from '@/routes/partner/news/posts';
import team from '@/routes/partner/news/team';

/**
 * "Berita" section of the partner sidebar. Shown when the user can open at
 * least one newsroom (shared `newsroomStations` prop) or is already inside
 * one (global admins). Sub-items follow WordPress "Posts" menu order.
 */
type NewsroomLink = { id: number; name: string };

const { t } = useI18n();
const page = usePage();

const stations = computed(
    () => (page.props.newsroomStations ?? []) as NewsroomLink[],
);

const viewer = computed(
    () =>
        page.props.viewer as
            | { can_manage_categories?: boolean; can_manage_team?: boolean }
            | undefined,
);

const currentStationId = computed<number | null>(() => {
    const match = page.url.match(/^\/partner\/newsroom\/(\d+)/);

    if (match) {
        return Number(match[1]);
    }

    return stations.value[0]?.id ?? null;
});

const isInNewsroom = computed(() => page.url.startsWith('/partner/newsroom/'));

const items = computed(() => {
    const id = currentStationId.value;

    if (id === null) {
        return [];
    }

    const list = [
        {
            key: 'posts',
            title: t('news_admin.nav.all_posts'),
            href: posts.index.url(id),
            icon: Files,
            active: (url: string) =>
                url.startsWith(`/partner/newsroom/${id}/posts`) &&
                !url.includes('/create'),
        },
        {
            key: 'create',
            title: t('news_admin.nav.add_new'),
            href: posts.create.url(id),
            icon: FilePlus,
            active: (url: string) => url.includes('/posts/create'),
        },
    ];

    if (isInNewsroom.value && viewer.value?.can_manage_categories) {
        list.push({
            key: 'categories',
            title: t('news_admin.nav.categories'),
            href: categories.index.url(id),
            icon: Tags,
            active: (url: string) => url.includes('/categories'),
        });
    }

    if (isInNewsroom.value && viewer.value?.can_manage_team) {
        list.push({
            key: 'team',
            title: t('news_admin.nav.team'),
            href: team.index.url(id),
            icon: Users,
            active: (url: string) => url.includes(`/newsroom/${id}/team`),
        });
    }

    list.push({
        key: 'settings',
        title: t('news_admin.nav.settings'),
        href: settings.url(id),
        icon: Settings,
        active: (url: string) => url.includes(`/newsroom/${id}/settings`),
    });

    return list;
});

const otherStations = computed(() =>
    stations.value.filter((station) => station.id !== currentStationId.value),
);
</script>

<template>
    <SidebarGroup v-if="items.length">
        <SidebarGroupLabel class="gap-2">
            <Newspaper />
            {{ $t('news_admin.nav.news') }}
        </SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in items" :key="item.key">
                <SidebarMenuButton
                    as-child
                    size="lg"
                    class="text-base"
                    :is-active="item.active(page.url)"
                    :tooltip="item.title"
                >
                    <Link :href="item.href">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
        <template v-if="otherStations.length">
            <SidebarGroupLabel class="mt-2">
                {{ $t('news_admin.nav.other_newsrooms') }}
            </SidebarGroupLabel>
            <SidebarMenu>
                <SidebarMenuItem
                    v-for="station in otherStations"
                    :key="station.id"
                >
                    <SidebarMenuButton as-child :tooltip="station.name">
                        <Link :href="posts.index.url(station.id)">
                            <span>{{ station.name }}</span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </template>
    </SidebarGroup>
</template>
