<script setup lang="ts">
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    COUNTRIES,
    INDONESIA_TOP_CITIES,
    LANGUAGES,
} from '@/constants/locationData';

const props = defineProps<{
    form: {
        country?: string;
        city?: string;
        language?: string;
        errors?: Record<string, string>;
    };
}>();

const isCustomCity = ref(false);

const availableCities = computed(() => {
    if (
        props.form.city &&
        !INDONESIA_TOP_CITIES.includes(props.form.city) &&
        !isCustomCity.value
    ) {
        return [props.form.city, ...INDONESIA_TOP_CITIES];
    }

    return INDONESIA_TOP_CITIES;
});

function handleCitySelect(value: any) {
    if (!value || typeof value !== 'string') {
        return;
    }

    if (value === '__custom__') {
        isCustomCity.value = true;
        props.form.city = '';
    } else {
        isCustomCity.value = false;
        props.form.city = value;
    }
}
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <!-- Country Select -->
        <div class="space-y-2">
            <Label for="country">{{ $t('radio.stations.country') }}</Label>
            <Select v-model="props.form.country">
                <SelectTrigger id="country" class="w-full">
                    <SelectValue
                        :placeholder="$t('radio.stations.select_country')"
                    />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="c in COUNTRIES"
                        :key="c.code"
                        :value="c.code"
                    >
                        {{ c.name }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <InputError :message="props.form.errors?.country" />
        </div>

        <!-- City Select / Write-in -->
        <div class="space-y-2">
            <div class="flex items-center justify-between">
                <Label for="city">{{ $t('radio.stations.city') }}</Label>
                <button
                    v-if="props.form.country === 'Indonesia' && !isCustomCity"
                    type="button"
                    class="text-[11px] font-medium text-primary hover:underline"
                    @click="
                        isCustomCity = true;
                        props.form.city = '';
                    "
                >
                    + {{ $t('radio.stations.custom_city') }}
                </button>
                <button
                    v-else-if="
                        props.form.country === 'Indonesia' && isCustomCity
                    "
                    type="button"
                    class="text-[11px] font-medium text-primary hover:underline"
                    @click="isCustomCity = false"
                >
                    {{ $t('radio.stations.select_from_list') }}
                </button>
            </div>

            <Select
                v-if="props.form.country === 'Indonesia' && !isCustomCity"
                :model-value="props.form.city"
                @update:model-value="handleCitySelect"
            >
                <SelectTrigger id="city" class="w-full">
                    <SelectValue
                        :placeholder="$t('radio.stations.select_city')"
                    />
                </SelectTrigger>
                <SelectContent class="max-h-60">
                    <SelectItem
                        v-for="city in availableCities"
                        :key="city"
                        :value="city"
                    >
                        {{ city }}
                    </SelectItem>
                    <SelectItem
                        value="__custom__"
                        class="font-medium text-primary"
                    >
                        + {{ $t('radio.stations.other_custom_city') }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Input
                v-else
                id="city"
                v-model="props.form.city"
                :placeholder="$t('radio.stations.city_placeholder')"
            />
            <InputError :message="props.form.errors?.city" />
        </div>

        <!-- Language Select -->
        <div class="space-y-2">
            <Label for="language">{{ $t('radio.stations.language') }}</Label>
            <Select v-model="props.form.language">
                <SelectTrigger id="language" class="w-full">
                    <SelectValue
                        :placeholder="$t('radio.stations.select_language')"
                    />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="lang in LANGUAGES"
                        :key="lang.code"
                        :value="lang.code"
                    >
                        {{ lang.name }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <InputError :message="props.form.errors?.language" />
        </div>
    </div>
</template>
