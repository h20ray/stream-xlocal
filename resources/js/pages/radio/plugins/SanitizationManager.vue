<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Download,
    Plus,
    Search,
    Sparkles,
    Trash2,
    Upload,
    Wand2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AdminPageHeader from '@/components/AdminPageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { plugins as radioPlugins } from '@/routes/admin/radio';
import {
    destroy as sanitizationDestroy,
    exportMethod as sanitizationExport,
    importMethod as sanitizationImport,
    store as sanitizationStore,
    test as sanitizationTest,
    update as sanitizationUpdate,
} from '@/routes/admin/radio/plugins/sanitization';

interface Rule {
    id: number;
    rule_type:
        | 'artist_variant'
        | 'track_variant'
        | 'noise_pattern'
        | 'preserve_acronym';
    pattern_from: string;
    replacement_to: string | null;
    is_active: boolean;
    notes: string | null;
}

const props = defineProps<{
    rules: Rule[];
}>();

const { t } = useI18n();

const searchQuery = ref('');
const activeTab = ref<string>('all');
const fileInputRef = ref<HTMLInputElement | null>(null);

// Modal State
const isModalOpen = ref(false);
const editingRule = ref<Rule | null>(null);

const form = useForm({
    rule_type: 'artist_variant',
    pattern_from: '',
    replacement_to: '',
    is_active: true,
    notes: '',
});

// Testing Sandbox State
const testInputTitle = ref('Tulu - Gajah (Official Audio)');
const testInputArtist = ref('Tulu');
const testLoading = ref(false);
const testResult = ref<{ title: string; artist: string } | null>(null);
const testError = ref<string | null>(null);

const filteredRules = computed(() => {
    return props.rules.filter((rule) => {
        const matchesTab =
            activeTab.value === 'all' || rule.rule_type === activeTab.value;
        const query = searchQuery.value.toLowerCase().trim();
        const matchesSearch =
            !query ||
            rule.pattern_from.toLowerCase().includes(query) ||
            (rule.replacement_to &&
                rule.replacement_to.toLowerCase().includes(query)) ||
            (rule.notes && rule.notes.toLowerCase().includes(query));

        return matchesTab && matchesSearch;
    });
});

function openCreateModal(): void {
    editingRule.value = null;
    form.reset();
    form.rule_type = 'artist_variant';
    form.is_active = true;
    isModalOpen.value = true;
}

function openEditModal(rule: Rule): void {
    editingRule.value = rule;
    form.rule_type = rule.rule_type;
    form.pattern_from = rule.pattern_from;
    form.replacement_to = rule.replacement_to || '';
    form.is_active = rule.is_active;
    form.notes = rule.notes || '';
    isModalOpen.value = true;
}

function submitForm(): void {
    if (editingRule.value) {
        form.put(sanitizationUpdate.url({ rule: editingRule.value.id }), {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
            },
        });
    } else {
        form.post(sanitizationStore.url(), {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
            },
        });
    }
}

function deleteRule(rule: Rule): void {
    if (confirm(t('radio.plugins.sanitization.confirm_delete'))) {
        router.delete(sanitizationDestroy.url({ rule: rule.id }));
    }
}

function triggerImport(): void {
    fileInputRef.value?.click();
}

function handleFileImport(event: Event): void {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];

    if (!file) {
        return;
    }

    const importForm = useForm({ file });
    importForm.post(sanitizationImport.url(), {
        onFinish: () => {
            if (target) {
                target.value = '';
            }
        },
    });
}

async function runSandboxTest(): Promise<void> {
    testLoading.value = true;

    try {
        const csrfToken =
            (
                document.querySelector(
                    'meta[name="csrf-token"]',
                ) as HTMLMetaElement
            )?.content || '';

        const res = await fetch(sanitizationTest.url(), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
            },
            body: JSON.stringify({
                raw_title: testInputTitle.value,
                raw_artist: testInputArtist.value,
            }),
        });

        if (res.ok) {
            const data = (await res.json()) as {
                output: { title: string; artist: string };
            };
            testResult.value = data.output;
        } else {
            // Surface validation errors (422) so the user knows why the test
            // produced no output instead of failing silently.
            let message: string | null = null;

            try {
                const errData = (await res.json()) as {
                    message?: string;
                };
                message = errData.message ?? null;
            } catch {
                // Non-JSON error body — fall back to the generic message.
            }

            testError.value =
                message || t('radio.plugins.sanitization.test_failed');
            testResult.value = null;
        }
    } catch (err) {
        console.error('Sandbox Test Error:', err);
        testError.value = t('radio.plugins.sanitization.test_failed');
    } finally {
        testLoading.value = false;
    }
}

function getRuleTypeBadgeClass(type: string): string {
    switch (type) {
        case 'artist_variant':
            return 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-200 dark:border-blue-800';
        case 'track_variant':
            return 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-200 dark:border-purple-800';
        case 'noise_pattern':
            return 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-200 dark:border-amber-800';
        case 'preserve_acronym':
            return 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800';
        default:
            return 'bg-secondary text-secondary-foreground';
    }
}
</script>

<template>
    <Head :title="$t('radio.plugins.sanitization.manager_title')" />

    <div class="space-y-6 p-6">
        <!-- Top Header & Actions -->
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-1 items-center gap-3">
                <Button variant="outline" size="icon" as-child>
                    <Link :href="radioPlugins.url()">
                        <ArrowLeft class="size-4" />
                        <span class="sr-only">{{
                            $t('common.actions.back')
                        }}</span>
                    </Link>
                </Button>
                <AdminPageHeader
                    class="flex-1"
                    :title="$t('radio.plugins.sanitization.manager_title')"
                    :description="$t('radio.plugins.sanitization.desc')"
                />
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    :href="sanitizationExport.url()"
                    download="sanitization.json"
                >
                    <Button
                        variant="outline"
                        size="sm"
                        class="h-8 gap-1.5 text-xs"
                    >
                        <Download class="size-3.5" />
                        {{ $t('radio.plugins.sanitization.export_json') }}
                    </Button>
                </a>

                <input
                    ref="fileInputRef"
                    type="file"
                    accept=".json"
                    class="hidden"
                    @change="handleFileImport"
                />

                <Button
                    variant="outline"
                    size="sm"
                    class="h-8 gap-1.5 text-xs"
                    @click="triggerImport"
                >
                    <Upload class="size-3.5" />
                    {{ $t('radio.plugins.sanitization.import_json') }}
                </Button>

                <Button
                    size="sm"
                    class="h-8 gap-1.5 text-xs"
                    @click="openCreateModal"
                >
                    <Plus class="size-3.5" />
                    {{ $t('radio.plugins.sanitization.add_rule') }}
                </Button>
            </div>
        </div>

        <!-- Interactive Sandbox Card -->
        <Card class="border-border bg-card shadow-xs">
            <CardHeader class="pb-3">
                <CardTitle
                    class="flex items-center gap-2 text-base font-semibold"
                >
                    <Wand2 class="size-4 text-primary" />
                    {{ $t('radio.plugins.sanitization.sandbox_title') }}
                </CardTitle>
                <CardDescription class="text-xs">
                    {{ $t('radio.plugins.sanitization.sandbox_desc') }}
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label
                            class="mb-1 block text-xs font-medium text-muted-foreground"
                        >
                            {{ $t('radio.plugins.sanitization.raw_title') }}
                        </label>
                        <input
                            v-model="testInputTitle"
                            type="text"
                            class="w-full rounded-md border border-input bg-background px-3 py-1.5 text-xs focus:ring-1 focus:ring-primary focus:outline-none"
                            placeholder="e.g. Tulu - Gajah (Official Audio)"
                        />
                    </div>
                    <div>
                        <label
                            class="mb-1 block text-xs font-medium text-muted-foreground"
                        >
                            {{ $t('radio.plugins.sanitization.raw_artist') }}
                        </label>
                        <input
                            v-model="testInputArtist"
                            type="text"
                            class="w-full rounded-md border border-input bg-background px-3 py-1.5 text-xs focus:ring-1 focus:ring-primary focus:outline-none"
                            placeholder="e.g. Tulu"
                        />
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <Button
                        size="sm"
                        variant="secondary"
                        class="h-7 gap-1.5 text-xs"
                        :disabled="testLoading"
                        @click="runSandboxTest"
                    >
                        <Sparkles class="size-3 text-amber-500" />
                        {{
                            testLoading
                                ? '...'
                                : $t('radio.plugins.sanitization.test_button')
                        }}
                    </Button>

                    <div
                        v-if="testResult"
                        class="flex items-center gap-3 rounded-lg border border-border bg-muted/30 px-3 py-1 text-xs"
                    >
                        <span class="font-medium text-muted-foreground"
                            >{{
                                $t('radio.plugins.sanitization.sandbox_result')
                            }}:</span
                        >
                        <span class="font-semibold text-primary"
                            >{{ testResult.artist }} –
                            {{ testResult.title }}</span
                        >
                    </div>
                    <p v-if="testError" class="text-xs text-destructive">
                        {{ testError }}
                    </p>
                </div>
            </CardContent>
        </Card>

        <!-- Rules Data Table Card -->
        <Card class="border-border bg-card shadow-xs">
            <CardHeader class="pb-3">
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <!-- Tabs -->
                    <div class="flex flex-wrap gap-1.5">
                        <Button
                            v-for="tab in [
                                {
                                    id: 'all',
                                    label: $t(
                                        'radio.plugins.sanitization.all_rules',
                                    ),
                                },
                                {
                                    id: 'artist_variant',
                                    label: $t(
                                        'radio.plugins.sanitization.artist_variants',
                                    ),
                                },
                                {
                                    id: 'track_variant',
                                    label: $t(
                                        'radio.plugins.sanitization.track_variants',
                                    ),
                                },
                                {
                                    id: 'noise_pattern',
                                    label: $t(
                                        'radio.plugins.sanitization.noise_patterns',
                                    ),
                                },
                                {
                                    id: 'preserve_acronym',
                                    label: $t(
                                        'radio.plugins.sanitization.acronyms',
                                    ),
                                },
                            ]"
                            :key="tab.id"
                            size="sm"
                            :variant="
                                activeTab === tab.id ? 'default' : 'ghost'
                            "
                            class="h-7 text-xs"
                            @click="activeTab = tab.id"
                        >
                            {{ tab.label }}
                        </Button>
                    </div>

                    <!-- Search Filter -->
                    <div class="relative w-full sm:w-64">
                        <Search
                            class="absolute top-2 left-2.5 size-3.5 text-muted-foreground"
                        />
                        <input
                            v-model="searchQuery"
                            type="text"
                            :placeholder="
                                $t(
                                    'radio.plugins.sanitization.search_placeholder',
                                )
                            "
                            class="w-full rounded-md border border-input bg-background py-1 pr-3 pl-8 text-xs focus:ring-1 focus:ring-primary focus:outline-none"
                        />
                    </div>
                </div>
            </CardHeader>

            <CardContent class="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead
                            class="border-y border-border bg-muted/40 text-muted-foreground"
                        >
                            <tr>
                                <th class="px-4 py-2.5 font-medium">
                                    {{
                                        $t(
                                            'radio.plugins.sanitization.rule_type',
                                        )
                                    }}
                                </th>
                                <th class="px-4 py-2.5 font-medium">
                                    {{
                                        $t(
                                            'radio.plugins.sanitization.pattern_from',
                                        )
                                    }}
                                </th>
                                <th class="px-4 py-2.5 font-medium">
                                    {{
                                        $t(
                                            'radio.plugins.sanitization.replacement_to',
                                        )
                                    }}
                                </th>
                                <th class="px-4 py-2.5 font-medium">
                                    {{ $t('radio.plugins.sanitization.notes') }}
                                </th>
                                <th class="px-4 py-2.5 text-right font-medium">
                                    {{
                                        $t('radio.plugins.sanitization.actions')
                                    }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/40">
                            <tr
                                v-for="rule in filteredRules"
                                :key="rule.id"
                                class="hover:bg-muted/20"
                            >
                                <td class="px-4 py-2.5">
                                    <Badge
                                        variant="outline"
                                        :class="
                                            getRuleTypeBadgeClass(
                                                rule.rule_type,
                                            )
                                        "
                                        class="text-[10px] capitalize"
                                    >
                                        {{ rule.rule_type.replace('_', ' ') }}
                                    </Badge>
                                </td>
                                <td
                                    class="px-4 py-2.5 font-mono font-medium text-foreground"
                                >
                                    {{ rule.pattern_from }}
                                </td>
                                <td
                                    class="px-4 py-2.5 font-mono text-muted-foreground"
                                >
                                    {{ rule.replacement_to || '—' }}
                                </td>
                                <td class="px-4 py-2.5 text-muted-foreground">
                                    {{ rule.notes || '—' }}
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <div
                                        class="flex items-center justify-end gap-1"
                                    >
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            class="h-6 px-2 text-[10px]"
                                            @click="openEditModal(rule)"
                                        >
                                            {{
                                                $t(
                                                    'radio.plugins.sanitization.edit_rule',
                                                )
                                            }}
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            class="h-6 px-1.5 text-destructive hover:bg-destructive/10"
                                            @click="deleteRule(rule)"
                                        >
                                            <Trash2 class="size-3" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="filteredRules.length === 0">
                                <td
                                    colspan="5"
                                    class="py-8 text-center text-xs text-muted-foreground"
                                >
                                    {{
                                        $t(
                                            'radio.plugins.sanitization.no_rules',
                                        )
                                    }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>

    <!-- Create / Edit Modal -->
    <Dialog v-model:open="isModalOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{
                        editingRule
                            ? $t('radio.plugins.sanitization.edit_title')
                            : $t('radio.plugins.sanitization.add_title')
                    }}
                </DialogTitle>
            </DialogHeader>
            <div class="space-y-4">
                <div class="space-y-2">
                    <Label for="sanitization-rule-type">
                        {{ $t('radio.plugins.sanitization.rule_type') }}
                    </Label>
                    <Select v-model="form.rule_type">
                        <SelectTrigger
                            id="sanitization-rule-type"
                            class="w-full"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="artist_variant">
                                {{
                                    $t(
                                        'radio.plugins.sanitization.artist_variant',
                                    )
                                }}
                                (e.g. tulu -> Tulus)
                            </SelectItem>
                            <SelectItem value="track_variant">
                                {{
                                    $t(
                                        'radio.plugins.sanitization.track_variant',
                                    )
                                }}
                                (e.g. kuta baly -> Kuta Bali)
                            </SelectItem>
                            <SelectItem value="noise_pattern">
                                {{
                                    $t(
                                        'radio.plugins.sanitization.noise_pattern',
                                    )
                                }}
                                (e.g. [Official Video])
                            </SelectItem>
                            <SelectItem value="preserve_acronym">
                                {{
                                    $t(
                                        'radio.plugins.sanitization.preserve_acronym',
                                    )
                                }}
                                (e.g. XCX, SZA, BTS)
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="space-y-2">
                    <Label for="sanitization-pattern-from">
                        {{ $t('radio.plugins.sanitization.pattern_from') }}
                    </Label>
                    <Input
                        id="sanitization-pattern-from"
                        v-model="form.pattern_from"
                        type="text"
                        required
                        :placeholder="
                            $t(
                                'radio.plugins.sanitization.pattern_from_placeholder',
                            )
                        "
                    />
                </div>

                <div
                    v-if="
                        form.rule_type === 'artist_variant' ||
                        form.rule_type === 'track_variant'
                    "
                    class="space-y-2"
                >
                    <Label for="sanitization-replacement-to">
                        {{ $t('radio.plugins.sanitization.replacement_to') }}
                    </Label>
                    <Input
                        id="sanitization-replacement-to"
                        v-model="form.replacement_to"
                        type="text"
                        :placeholder="
                            $t(
                                'radio.plugins.sanitization.replacement_to_placeholder',
                            )
                        "
                    />
                </div>

                <div class="space-y-2">
                    <Label for="sanitization-notes">
                        {{ $t('radio.plugins.sanitization.notes') }}
                    </Label>
                    <Input
                        id="sanitization-notes"
                        v-model="form.notes"
                        type="text"
                        :placeholder="
                            $t('radio.plugins.sanitization.notes_placeholder')
                        "
                    />
                </div>
            </div>
            <DialogFooter>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    @click="isModalOpen = false"
                >
                    {{ $t('radio.stations.cancel') }}
                </Button>
                <Button
                    type="button"
                    size="sm"
                    :disabled="form.processing"
                    @click="submitForm"
                >
                    {{ $t('radio.plugins.sanitization.save_rule') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
