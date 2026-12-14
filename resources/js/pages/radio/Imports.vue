<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Download, FileJson, FileUp, Loader2, RefreshCw } from '@lucide/vue';
import { ref } from 'vue';
import AdminPageHeader from '@/components/AdminPageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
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
    exportMethod as stationsExport,
    importMethod as stationsImport,
} from '@/routes/admin/radio/stations';

const selectedFileName = ref<string>('');

const form = useForm({
    file: null as File | null,
    policy: 'overwrite' as 'overwrite' | 'skip' | 'rename',
});

const handleFileChange = (e: Event) => {
    const target = e.target as HTMLInputElement;

    if (target.files && target.files.length > 0) {
        form.file = target.files[0];
        selectedFileName.value = target.files[0].name;
    }
};

const submitImport = () => {
    if (!form.file) {
        return;
    }

    form.post(stationsImport.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('file');
            selectedFileName.value = '';
        },
    });
};

const downloadSampleJson = () => {
    const sample = [
        {
            name: 'Prambors FM',
            slug: 'prambors-fm',
            description: 'Indonesia No.1 Hit Music Station',
            website: 'https://pramborsfm.com',
            country: 'ID',
            language: 'id',
            genre: 'Pop / Top 40',
            status: 'published',
            visibility: 'public',
            stream_url: 'https://stream.pramborsfm.com/stream',
            api_base_url: '',
            station_identifier: '',
            mount_name: '/stream',
            codec: 'mp3',
            bitrate: 128,
            supports_metadata: true,
            supports_history: true,
            supports_listeners: true,
            supports_artwork: true,
            supports_requests: false,
            category_name: 'Pop',
            tags_list: ['hits', 'pop', 'indonesia'],
        },
    ];

    const dataStr =
        'data:text/json;charset=utf-8,' +
        encodeURIComponent(JSON.stringify(sample, null, 2));
    const downloadAnchor = document.createElement('a');
    downloadAnchor.setAttribute('href', dataStr);
    downloadAnchor.setAttribute(
        'download',
        'sample_radio_stations_import.json',
    );
    document.body.appendChild(downloadAnchor);
    downloadAnchor.click();
    downloadAnchor.remove();
};
</script>

<template>
    <Head :title="$t('radio.imports.page_title')" />

    <div class="space-y-6 p-6">
        <!-- Page Header -->
        <AdminPageHeader
            :title="$t('radio.imports.page_title')"
            :description="$t('radio.imports.page_subtitle')"
        >
            <template #actions>
                <Button
                    variant="outline"
                    class="gap-2"
                    @click="downloadSampleJson"
                >
                    <FileJson class="size-4 text-primary" />
                    {{ $t('radio.imports.download_sample') }}
                </Button>
            </template>
        </AdminPageHeader>

        <div class="grid gap-6 md:grid-cols-2">
            <!-- Export Card -->
            <Card class="border-border bg-card">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Download class="size-5 text-primary" />
                        {{ $t('radio.imports.export_card_title') }}
                    </CardTitle>
                    <CardDescription>
                        {{ $t('radio.imports.export_card_desc') }}
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div
                        class="rounded-lg border border-border bg-muted/30 p-4"
                    >
                        <p class="text-xs text-muted-foreground">
                            {{ $t('radio.imports.file_hint') }}
                        </p>
                    </div>
                    <a
                        :href="stationsExport.url()"
                        target="_blank"
                        class="inline-block w-full"
                    >
                        <Button class="w-full gap-2">
                            <Download class="size-4" />
                            {{ $t('radio.imports.export_button') }}
                        </Button>
                    </a>
                </CardContent>
            </Card>

            <!-- Import Form Card -->
            <Card class="border-border bg-card">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <FileUp class="size-5 text-primary" />
                        {{ $t('radio.imports.import_card_title') }}
                    </CardTitle>
                    <CardDescription>
                        {{ $t('radio.imports.import_card_desc') }}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submitImport" class="space-y-4">
                        <!-- File Upload -->
                        <div class="space-y-2">
                            <Label for="json-file">{{
                                $t('radio.imports.file_label')
                            }}</Label>
                            <Input
                                id="json-file"
                                type="file"
                                accept=".json,application/json"
                                @change="handleFileChange"
                                required
                            />
                            <p
                                v-if="selectedFileName"
                                class="text-xs font-medium text-emerald-600 dark:text-emerald-400"
                            >
                                {{ selectedFileName }}
                            </p>
                            <p
                                v-if="form.errors.file"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.file }}
                            </p>
                        </div>

                        <!-- Policy Selection -->
                        <div class="space-y-2">
                            <Label for="policy-select">{{
                                $t('radio.imports.policy_label')
                            }}</Label>
                            <Select v-model="form.policy">
                                <SelectTrigger
                                    id="policy-select"
                                    class="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="overwrite">
                                        {{
                                            $t('radio.imports.policy_overwrite')
                                        }}
                                    </SelectItem>
                                    <SelectItem value="skip">
                                        {{ $t('radio.imports.policy_skip') }}
                                    </SelectItem>
                                    <SelectItem value="rename">
                                        {{ $t('radio.imports.policy_rename') }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <p
                                v-if="form.errors.policy"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.policy }}
                            </p>
                        </div>

                        <!-- Submit Button -->
                        <Button
                            type="submit"
                            class="w-full gap-2"
                            :disabled="form.processing || !form.file"
                        >
                            <Loader2
                                v-if="form.processing"
                                class="size-4 animate-spin"
                            />
                            <RefreshCw v-else class="size-4" />
                            {{
                                form.processing
                                    ? $t('radio.imports.uploading')
                                    : $t('radio.imports.import_button')
                            }}
                        </Button>
                    </form>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
