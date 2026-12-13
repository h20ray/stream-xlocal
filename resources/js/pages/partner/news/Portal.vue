<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Newspaper, Power } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import AdminPageHeader from '@/components/AdminPageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { edit as editStation } from '@/routes/admin/radio/stations';
import NewsroomCard from './portal/NewsroomCard.vue';
import StationAvatar from './portal/StationAvatar.vue';
import type { NewsStation, PortalNewsroom } from './types';

/**
 * /partner/newsroom for users with several newsrooms. Global admins also see
 * premium stations whose newsroom is still off, linked to the Premium tab of
 * the station edit form where it is turned on.
 */
defineProps<{
    newsrooms: PortalNewsroom[];
    inactive: NewsStation[];
}>();

const { t } = useI18n();
</script>

<template>
    <Head :title="t('news_admin.portal.title')" />

    <div class="space-y-8">
        <AdminPageHeader
            :title="t('news_admin.portal.title')"
            :description="t('news_admin.portal.subtitle')"
        />

        <div
            v-if="newsrooms.length"
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
        >
            <NewsroomCard
                v-for="newsroom in newsrooms"
                :key="newsroom.id"
                :newsroom="newsroom"
            />
        </div>
        <Card v-else>
            <CardContent
                class="flex items-center gap-3 text-sm text-muted-foreground"
            >
                <Newspaper class="size-5" />
                {{ t('news_admin.portal.empty') }}
            </CardContent>
        </Card>

        <section v-if="inactive.length" class="space-y-3">
            <div>
                <h2 class="text-sm font-semibold">
                    {{ t('news_admin.portal.inactive_title') }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{ t('news_admin.portal.inactive_description') }}
                </p>
            </div>
            <Card class="gap-0 py-0">
                <ul class="divide-y">
                    <li
                        v-for="station in inactive"
                        :key="station.id"
                        class="flex items-center gap-3 px-5 py-3"
                    >
                        <StationAvatar :station="station" />
                        <span class="min-w-0 flex-1 truncate font-medium">
                            {{ station.name }}
                        </span>
                        <Button size="sm" variant="outline" as-child>
                            <Link
                                :href="
                                    editStation.url(station.id, {
                                        query: { tab: 'premium' },
                                    })
                                "
                            >
                                <Power />
                                {{ t('news_admin.portal.enable') }}
                            </Link>
                        </Button>
                    </li>
                </ul>
            </Card>
        </section>
    </div>
</template>
