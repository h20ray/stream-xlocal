<script setup lang="ts">
import { AlertCircle, CheckCircle2 } from '@lucide/vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';

interface Props {
    locationState: 'idle' | 'prompt' | 'loading' | 'ready' | 'failed';
    locationError: string | null;
    userDistance: number | null;
    allowedRadius: number | null;
    isOutsideRadius: boolean;
}

const props = defineProps<Props>();
const emit = defineEmits<{
    (e: 'shareLocation'): void;
}>();
</script>

<template>
    <div>
        <!-- Geofence prompt alert -->
        <Alert
            v-if="props.locationState === 'prompt'"
            class="border-amber-500/30 bg-amber-500/10 text-amber-900 dark:text-amber-200"
        >
            <AlertCircle class="size-4 text-amber-500" />
            <AlertTitle>{{
                $t('front.station.location_required_title')
            }}</AlertTitle>
            <AlertDescription
                class="mt-1 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
            >
                <span>{{ $t('front.station.location_required_desc') }}</span>
                <Button
                    size="sm"
                    variant="outline"
                    class="border-amber-500/40 bg-amber-500/20 text-amber-900 hover:bg-amber-500/30 dark:text-amber-100"
                    @click="emit('shareLocation')"
                >
                    {{ $t('front.station.share_location_btn') }}
                </Button>
            </AlertDescription>
        </Alert>

        <!-- Location loading state -->
        <Alert
            v-else-if="props.locationState === 'loading'"
            class="border-blue-500/30 bg-blue-500/10 text-blue-900 dark:text-blue-200"
        >
            <AlertCircle class="size-4 animate-spin text-blue-500" />
            <AlertTitle>{{ $t('front.station.checking_location') }}</AlertTitle>
            <AlertDescription>{{
                $t('front.station.checking_location_desc')
            }}</AlertDescription>
        </Alert>

        <!-- Location verified / ready state -->
        <Alert
            v-else-if="
                props.locationState === 'ready' && !props.isOutsideRadius
            "
            class="border-emerald-500/30 bg-emerald-500/10 text-emerald-900 dark:text-emerald-200"
        >
            <CheckCircle2 class="size-4 text-emerald-500" />
            <AlertTitle>{{ $t('front.station.location_verified') }}</AlertTitle>
            <AlertDescription>
                {{ $t('front.station.location_verified_desc') }}
                <span v-if="props.userDistance !== null" class="font-medium">
                    ({{ props.userDistance }}m
                    {{ $t('front.station.from_station') }})
                </span>
            </AlertDescription>
        </Alert>

        <!-- Location failed / outside radius error -->
        <Alert
            v-else-if="
                props.locationState === 'failed' || props.isOutsideRadius
            "
            variant="destructive"
        >
            <AlertCircle class="size-4" />
            <AlertTitle>{{
                $t('front.station.location_error_title')
            }}</AlertTitle>
            <AlertDescription
                class="mt-1 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
            >
                <span>{{
                    $t(props.locationError ?? 'front.station.outside_radius')
                }}</span>
                <Button
                    size="sm"
                    variant="outline"
                    class="shrink-0"
                    @click="emit('shareLocation')"
                >
                    {{ $t('front.station.retry_location_btn') }}
                </Button>
            </AlertDescription>
        </Alert>
    </div>
</template>
