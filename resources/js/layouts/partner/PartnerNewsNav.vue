<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Check,
    ChevronsUpDown,
    FilePlus,
    Files,
    LayoutGrid,
    LayoutDashboard,
    Settings,
    Tags,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard, home, settings } from '@/routes/partner/news';
import categories from '@/routes/partner/news/categories';
import posts from '@/routes/partner/news/posts';
import team from '@/routes/partner/news/team';

/**
 * "Berita" section of the partner sidebar. Shown when the user can open at
 * least one newsroom (shared `newsroomStations` prop) or is already inside
 * one (global admins). The group label leads to the /partner/newsroom portal:
 * a plain link with one newsroom (the portal redirects straight back to it
 * unless there are inactive stations to show), a switcher with several.
 * Categories and Team depend on the newsroom role, which is only known on
 * newsroom pages (`viewer` prop).
 */
type NewsroomLink = {
    id: number;
    name: string;
    can_manage_categories?: boolean;
    can_manage_team?: boolean;
};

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

const currentStation = computed(
    () => stations.value.find((s) => s.id === currentStationId.value) ?? null,
);

const currentStationName = computed(() => currentStation.value?.name ?? null);

function path(url: string): string {
    return url.split('?')[0];
}

const items = computed(() => {
    const id = currentStationId.value;

    if (id === null) {
        return [];
    }

    const base = `/partner/newsroom/${id}`;
    const list = [
        {
            key: 'dashboard',
            title: t('news_admin.nav.dashboard'),
            href: dashboard.url(id),
            icon: LayoutDashboard,
            active: (url: string) => path(url) === base,
        },
        {
            key: 'posts',
            title: t('news_admin.nav.all_posts'),
            href: posts.index.url(id),
            icon: Files,
            active: (url: string) =>
                url.startsWith(`${base}/posts`) &&
                !url.startsWith(`${base}/posts/create`),
        },
        {
            key: 'create',
            title: t('news_admin.nav.add_new'),
            href: posts.create.url(id),
            icon: FilePlus,
            active: (url: string) => url.startsWith(`${base}/posts/create`),
        },
    ];

    if (
        Boolean(
            viewer.value?.can_manage_categories ??
            currentStation.value?.can_manage_categories,
        )
    ) {
        list.push({
            key: 'categories',
            title: t('news_admin.nav.categories'),
            href: categories.index.url(id),
            icon: Tags,
            active: (url: string) => url.startsWith(`${base}/categories`),
        });
    }

    if (
        Boolean(
            viewer.value?.can_manage_team ??
            currentStation.value?.can_manage_team,
        )
    ) {
        list.push({
            key: 'team',
            title: t('news_admin.nav.team'),
            href: team.index.url(id),
            icon: Users,
            active: (url: string) => url.startsWith(`${base}/team`),
        });
    }

    list.push({
        key: 'settings',
        title: t('news_admin.nav.settings'),
        href: settings.url(id),
        icon: Settings,
        active: (url: string) => url.startsWith(`${base}/settings`),
    });

    return list;
});

function switchTo(stationId: number): void {
    if (stationId !== currentStationId.value) {
        router.visit(dashboard.url(stationId));
    }
}
</script>

<template>
    <SidebarGroup v-if="items.length">
        <SidebarGroupLabel
            v-if="stations.length < 2"
            as-child
            class="cursor-pointer transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground"
        >
            <Link :href="home.url()">
                {{ $t('news_admin.nav.news') }}
            </Link>
        </SidebarGroupLabel>
        <DropdownMenu v-else>
            <DropdownMenuTrigger as-child>
                <button
                    type="button"
                    class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-xs font-medium text-sidebar-foreground/70 ring-sidebar-ring outline-hidden transition-colors group-data-[collapsible=icon]:hidden hover:bg-sidebar-accent hover:text-sidebar-accent-foreground focus-visible:ring-2"
                    :aria-label="$t('news_admin.nav.switch_newsroom')"
                >
                    <span class="truncate">
                        {{ $t('news_admin.nav.news') }} ·
                        {{ currentStationName }}
                    </span>
                    <ChevronsUpDown class="ml-auto size-3.5 shrink-0" />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" class="w-60">
                <DropdownMenuLabel class="text-xs text-muted-foreground">
                    {{ $t('news_admin.nav.switch_newsroom') }}
                </DropdownMenuLabel>
                <DropdownMenuItem
                    v-for="station in stations"
                    :key="station.id"
                    @select="switchTo(station.id)"
                >
                    <span class="truncate">{{ station.name }}</span>
                    <Check
                        v-if="station.id === currentStationId"
                        class="ml-auto size-4"
                    />
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuItem @select="router.visit(home.url())">
                    <LayoutGrid />
                    {{ $t('news_admin.nav.all_newsrooms') }}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in items" :key="item.key">
                <SidebarMenuButton
                    as-child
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
    </SidebarGroup>
</template>
