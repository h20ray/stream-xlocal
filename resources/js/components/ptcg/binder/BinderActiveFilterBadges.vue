<script setup lang="ts">
import { X } from 'lucide-vue-next';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';

defineProps<{
    currentSet: string;
    currentRarity: string;
    currentSubtype: string;
    currentOwnership: string;
    searchTerm: string;
    activeExpansionName: string;
}>();

const emit = defineEmits<{
    'clear-set': [];
    'clear-rarity': [];
    'clear-energy': [];
    'clear-ownership': [];
    'clear-search': [];
}>();

const { t } = useI18n();
</script>

<template>
    <div class="flex flex-wrap items-center gap-1.5 px-1">
        <span class="mr-1 text-[11px] font-semibold text-muted-foreground">{{
            t('ptcg.binder.active')
        }}</span>

        <Badge
            v-if="currentSet !== 'all'"
            variant="secondary"
            class="cursor-pointer gap-1 text-[11px] font-semibold hover:bg-muted"
            @click="emit('clear-set')"
        >
            {{
                t('ptcg.binder.set_filter', {
                    name: activeExpansionName,
                })
            }}
            <X class="h-3 w-3" />
        </Badge>

        <Badge
            v-if="currentRarity !== 'all'"
            variant="secondary"
            class="cursor-pointer gap-1 text-[11px] font-semibold hover:bg-muted"
            @click="emit('clear-rarity')"
        >
            {{
                t('ptcg.binder.rarity_filter', {
                    rarity: currentRarity,
                })
            }}
            <X class="h-3 w-3" />
        </Badge>

        <Badge
            v-if="currentSubtype !== 'all'"
            variant="secondary"
            class="cursor-pointer gap-1 text-[11px] font-semibold hover:bg-muted"
            @click="emit('clear-energy')"
        >
            {{
                t('ptcg.binder.type_filter', {
                    type: currentSubtype,
                })
            }}
            <X class="h-3 w-3" />
        </Badge>

        <Badge
            v-if="currentOwnership !== 'all'"
            variant="secondary"
            class="cursor-pointer gap-1 text-[11px] font-semibold hover:bg-muted"
            @click="emit('clear-ownership')"
        >
            {{
                currentOwnership === 'owned'
                    ? t('ptcg.binder.owned_only')
                    : t('ptcg.binder.missing_only')
            }}
            <X class="h-3 w-3" />
        </Badge>

        <Badge
            v-if="searchTerm"
            variant="secondary"
            class="cursor-pointer gap-1 text-[11px] font-semibold hover:bg-muted"
            @click="emit('clear-search')"
        >
            "{{ searchTerm }}"
            <X class="h-3 w-3" />
        </Badge>
    </div>
</template>
