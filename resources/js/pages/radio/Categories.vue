<script setup lang="ts">
import { Head, useForm, router, usePage } from '@inertiajs/vue3';
import { Edit, Plus, Trash2, FolderOpen } from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { i18n } from '@/lib/i18n';
import { store as categoriesStore } from '@/routes/admin/radio/categories';
import { update as categoriesUpdate } from '@/routes/admin/radio/categories';
import { destroy as categoriesDestroy } from '@/routes/admin/radio/categories';

interface Category {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    created_at: string;
}

defineProps<{
    categories: {
        data: Category[];
        meta: {
            current_page: number;
            last_page: number;
            links: Array<{
                url: string | null;
                label: string;
                active: boolean;
            }>;
        };
    };
}>();

const page = usePage();
const { t } = useI18n();

const isMounted = ref(false);
onMounted(() => {
    isMounted.value = true;
});

const canDelete = computed(
    () =>
        (page.props.auth.can as { radio?: { delete?: boolean } })?.radio
            ?.delete ?? false,
);

const siteSettings = computed(
    () =>
        (page.props.siteSettings as {
            timezone?: string;
            date_format?: string;
            time_format?: string;
        }) ?? {},
);
const dateFormat = computed(() => siteSettings.value.date_format || 'j F Y');
const timeFormat = computed(() => siteSettings.value.time_format || 'H:i');
const timezone = computed(() => siteSettings.value.timezone || 'Asia/Jakarta');

const i18nLocale = computed(() =>
    i18n.global.locale.value === 'id' ? 'id-ID' : 'en-US',
);

function formatDate(iso: string): string {
    try {
        const date = new Date(iso);
        const fmt = dateFormat.value;
        const tz = timezone.value;

        const pad = (n: number) => String(n).padStart(2, '0');
        const y = date.getFullYear();
        const m = pad(date.getMonth() + 1);
        const d = pad(date.getDate());
        const monthLong = date.toLocaleString(i18nLocale.value, {
            month: 'long',
            timeZone: tz,
        });
        const monthShort = date.toLocaleString(i18nLocale.value, {
            month: 'short',
            timeZone: tz,
        });

        return fmt
            .replace('F', monthLong)
            .replace('M', monthShort)
            .replace('j', String(date.getDate()))
            .replace('d', d)
            .replace('m', m)
            .replace('Y', String(y));
    } catch {
        return iso;
    }
}

function formatTime(iso: string): string {
    try {
        const date = new Date(iso);
        const fmt = timeFormat.value;

        const pad = (n: number) => String(n).padStart(2, '0');
        const h24 = date.getHours();
        const h12 = h24 % 12 || 12;

        return fmt
            .replace('H', pad(h24))
            .replace('i', pad(date.getMinutes()))
            .replace('s', pad(date.getSeconds()))
            .replace('g', String(h12))
            .replace('h', pad(h12))
            .replace('A', h24 >= 12 ? 'PM' : 'AM')
            .replace('a', h24 >= 12 ? 'pm' : 'am');
    } catch {
        return iso;
    }
}

// Dialog states
const isCreateOpen = ref(false);
const isEditOpen = ref(false);
const currentCategory = ref<Category | null>(null);

// Forms
const createForm = useForm({
    name: '',
    description: '',
});

const editForm = useForm({
    name: '',
    description: '',
});

function submitCreate() {
    createForm.post(categoriesStore.url(), {
        onSuccess: () => {
            isCreateOpen.value = false;
            createForm.reset();
        },
    });
}

function openEdit(category: Category) {
    currentCategory.value = category;
    editForm.name = category.name;
    editForm.description = category.description || '';
    isEditOpen.value = true;
}

function submitEdit() {
    if (!currentCategory.value) {
        return;
    }

    editForm.put(categoriesUpdate.url({ id: currentCategory.value.id }), {
        onSuccess: () => {
            isEditOpen.value = false;
        },
    });
}

function deleteCategory(id: number) {
    if (confirm(t('radio.categories.confirm_delete'))) {
        router.delete(categoriesDestroy.url({ id }));
    }
}
</script>

<template>
    <Head :title="$t('radio.categories.title')" />

    <div class="space-y-6 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-foreground">
                    {{ $t('radio.categories.title') }}
                </h1>
                <p class="text-muted-foreground">
                    {{ $t('radio.categories.manage_subtitle') }}
                </p>
            </div>

            <Button
                class="flex items-center gap-2"
                @click="isCreateOpen = true"
            >
                <Plus class="size-4" />
                <span>{{ $t('radio.categories.create_title') }}</span>
            </Button>
        </div>

        <!-- Categories Table -->
        <div
            class="overflow-x-auto rounded-lg border border-border bg-card shadow-sm"
        >
            <table
                class="w-full min-w-[600px] border-collapse text-left text-sm text-foreground"
            >
                <thead
                    class="border-b border-border bg-muted/50 text-xs font-semibold text-muted-foreground uppercase"
                >
                    <tr>
                        <th class="w-12 px-6 py-3 whitespace-nowrap"></th>
                        <th class="px-6 py-3 whitespace-nowrap">
                            {{ $t('radio.categories.name') }}
                        </th>
                        <th class="px-6 py-3 whitespace-nowrap">
                            {{ $t('radio.categories.description') }}
                        </th>
                        <th class="w-36 px-6 py-3 whitespace-nowrap">
                            {{ $t('radio.categories.created') }}
                        </th>
                        <th class="w-28 px-6 py-3 text-right whitespace-nowrap">
                            {{ $t('radio.categories.actions') }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr v-if="categories.data.length === 0">
                        <td
                            colspan="5"
                            class="px-6 py-10 text-center text-muted-foreground"
                        >
                            {{ $t('radio.categories.no_categories') }}
                        </td>
                    </tr>
                    <tr
                        v-for="category in categories.data"
                        :key="category.id"
                        class="transition-colors hover:bg-muted/30"
                    >
                        <td class="px-6 py-4">
                            <FolderOpen class="size-4 text-muted-foreground" />
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-bold text-foreground">
                                {{ category.name }}
                            </div>
                            <Badge
                                variant="secondary"
                                class="mt-1 font-mono text-[10px]"
                                >{{ category.slug }}</Badge
                            >
                        </td>
                        <td
                            class="max-w-sm truncate px-6 py-4 text-muted-foreground"
                        >
                            {{ category.description || '-' }}
                        </td>
                        <td class="px-6 py-4 text-xs text-muted-foreground">
                            <div v-if="isMounted">
                                <div>{{ formatDate(category.created_at) }}</div>
                                <div
                                    class="text-[11px] text-muted-foreground/70"
                                >
                                    {{ formatTime(category.created_at) }}
                                </div>
                            </div>
                            <span v-else>...</span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex justify-end gap-2">
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8"
                                    @click="openEdit(category)"
                                >
                                    <Edit
                                        class="size-4 text-muted-foreground"
                                    />
                                </Button>
                                <Button
                                    v-if="canDelete"
                                    variant="ghost"
                                    size="icon"
                                    class="size-8 text-red-500 hover:bg-red-500/10 hover:text-red-600"
                                    @click="deleteCategory(category.id)"
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div
            v-if="categories.meta && categories.meta.last_page > 1"
            class="flex justify-center gap-2"
        >
            <Button
                v-for="link in categories.meta.links"
                :key="link.label"
                variant="outline"
                size="sm"
                :disabled="!link.url"
                :class="{
                    'bg-primary font-bold text-primary-foreground': link.active,
                }"
                @click="link.url && router.get(link.url)"
            >
                <span v-html="link.label" />
            </Button>
        </div>

        <!-- Create Dialog -->
        <Dialog v-model:open="isCreateOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{
                        $t('radio.categories.create_title')
                    }}</DialogTitle>
                    <DialogDescription>{{
                        $t('radio.categories.create_help')
                    }}</DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitCreate" class="space-y-4">
                    <div class="space-y-2">
                        <Label for="create-name">{{
                            $t('radio.categories.name')
                        }}</Label>
                        <Input
                            id="create-name"
                            v-model="createForm.name"
                            required
                        />
                        <InputError :message="createForm.errors.name" />
                    </div>

                    <div class="space-y-2">
                        <Label for="create-desc">{{
                            $t('radio.categories.description')
                        }}</Label>
                        <textarea
                            id="create-desc"
                            v-model="createForm.description"
                            rows="3"
                            class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                        ></textarea>
                        <InputError :message="createForm.errors.description" />
                    </div>

                    <DialogFooter class="pt-4">
                        <Button
                            type="button"
                            variant="outline"
                            @click="isCreateOpen = false"
                        >
                            {{ $t('radio.categories.cancel') }}
                        </Button>
                        <Button type="submit" :disabled="createForm.processing">
                            {{
                                createForm.processing
                                    ? $t('common.states.saving')
                                    : $t('radio.categories.create_title')
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit Dialog -->
        <Dialog v-model:open="isEditOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{
                        $t('radio.categories.edit_title')
                    }}</DialogTitle>
                    <DialogDescription>{{
                        $t('radio.categories.edit_help')
                    }}</DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitEdit" class="space-y-4">
                    <div class="space-y-2">
                        <Label for="edit-name">{{
                            $t('radio.categories.name')
                        }}</Label>
                        <Input
                            id="edit-name"
                            v-model="editForm.name"
                            required
                        />
                        <InputError :message="editForm.errors.name" />
                    </div>

                    <div class="space-y-2">
                        <Label for="edit-desc">{{
                            $t('radio.categories.description')
                        }}</Label>
                        <textarea
                            id="edit-desc"
                            v-model="editForm.description"
                            rows="3"
                            class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                        ></textarea>
                        <InputError :message="editForm.errors.description" />
                    </div>

                    <DialogFooter class="pt-4">
                        <Button
                            type="button"
                            variant="outline"
                            @click="isEditOpen = false"
                        >
                            {{ $t('radio.categories.cancel') }}
                        </Button>
                        <Button type="submit" :disabled="editForm.processing">
                            {{
                                editForm.processing
                                    ? $t('common.states.saving')
                                    : $t('radio.categories.save_changes')
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
