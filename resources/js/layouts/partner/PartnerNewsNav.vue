<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { FilePlus, Files, Newspaper, Settings, Tags, Users } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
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

const emit = defineEmits<{ navigate: [] }>();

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
    <div v-if="items.length" class="space-y-1">
        <p
            class="flex items-center gap-2 px-3 pt-3 pb-1 text-xs font-semibold tracking-wide text-white/40 uppercase"
        >
            <Newspaper class="size-4" />
            {{ $t('news_admin.nav.news') }}
        </p>
        <Link
            v-for="item in items"
            :key="item.key"
            :href="item.href"
            class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-base font-medium transition-colors"
            :class="
                item.active(page.url)
                    ? 'bg-purple-500/10 text-purple-300'
                    : 'text-white/70 hover:bg-white/5 hover:text-white'
            "
            @click="emit('navigate')"
        >
            <component :is="item.icon" class="size-5 shrink-0" />
            {{ item.title }}
        </Link>
        <template v-if="otherStations.length">
            <p class="px-3 pt-3 pb-1 text-xs text-white/40">
                {{ $t('news_admin.nav.other_newsrooms') }}
            </p>
            <Link
                v-for="station in otherStations"
                :key="station.id"
                :href="posts.index.url(station.id)"
                class="flex min-h-10 items-center rounded-lg px-3 text-sm text-white/60 hover:bg-white/5 hover:text-white"
                @click="emit('navigate')"
            >
                {{ station.name }}
            </Link>
        </template>
    </div>
</template>
