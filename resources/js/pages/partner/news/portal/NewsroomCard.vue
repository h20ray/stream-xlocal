<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Clock, ExternalLink } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardFooter } from '@/components/ui/card';
import { useDateFormatter } from '@/composables/useDateFormatter';
import { dashboard } from '@/routes/partner/news';
import type { PortalNewsroom } from '../types';
import StationAvatar from './StationAvatar.vue';

defineProps<{ newsroom: PortalNewsroom }>();

const { formatDate } = useDateFormatter();
</script>

<template>
    <Card class="gap-4 py-5">
        <CardContent class="space-y-4 px-5">
            <div class="flex items-center gap-3">
                <StationAvatar :station="newsroom" />
                <div class="min-w-0">
                    <p class="truncate font-semibold">{{ newsroom.name }}</p>
                    <p
                        v-if="newsroom.role_label"
                        class="text-xs text-muted-foreground"
                    >
                        {{ newsroom.role_label }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <Badge
                    v-if="newsroom.pending_count"
                    class="bg-amber-500/15 text-amber-700 hover:bg-amber-500/15 dark:text-amber-400"
                >
                    {{
                        $t('news_admin.portal.pending', {
                            count: newsroom.pending_count,
                        })
                    }}
                </Badge>
                <span class="text-muted-foreground">
                    {{
                        $t('news_admin.portal.published', {
                            count: newsroom.published_count,
                        })
                    }}
                </span>
            </div>

            <p class="flex items-center gap-1.5 text-xs text-muted-foreground">
                <Clock class="size-3.5" />
                <template v-if="newsroom.last_published_at">
                    {{
                        $t('news_admin.portal.last_published', {
                            date: formatDate(newsroom.last_published_at),
                        })
                    }}
                </template>
                <template v-else>
                    {{ $t('news_admin.portal.never_published') }}
                </template>
            </p>
        </CardContent>

        <CardFooter class="gap-2 px-5">
            <Button size="sm" as-child>
                <Link :href="dashboard.url(newsroom.id)">
                    {{ $t('news_admin.portal.open') }}
                    <ArrowRight />
                </Link>
            </Button>
            <Button
                v-if="newsroom.public_url"
                size="sm"
                variant="ghost"
                as-child
            >
                <a :href="newsroom.public_url" target="_blank" rel="noopener">
                    <ExternalLink />
                    {{ $t('news_admin.portal.view_site') }}
                </a>
            </Button>
        </CardFooter>
    </Card>
</template>
