<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Plus, Save, Trash2 } from '@lucide/vue';
import { watch } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

type LevelItem = {
    level: number;
    required_xp: number;
};

type LevelsProps = {
    levels: LevelItem[];
};

const props = defineProps<LevelsProps>();

const form = useForm({
    levels: props.levels.map((l) => ({ ...l })),
});

watch(
    () => props.levels,
    (newLevels) => {
        form.levels = newLevels.map((l) => ({ ...l }));
    },
    { deep: true },
);

function addLevel(): void {
    const lastLevel = form.levels[form.levels.length - 1];
    const nextLevelNum = (lastLevel?.level ?? 0) + 1;
    const nextXP = (lastLevel?.required_xp ?? 0) + 1000;

    form.levels.push({
        level: nextLevelNum,
        required_xp: nextXP,
    });
}

function removeLevel(index: number): void {
    if (form.levels.length > 1) {
        form.levels.splice(index, 1);
    }
}

function submit(): void {
    form.post('/admin/reward/levels', {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="$t('rewards.admin.levels_title')" />

    <form @submit.prevent="submit" class="space-y-6 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-foreground">
                    {{ $t('rewards.admin.levels_title') }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ $t('rewards.admin.levels_desc') }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <Button type="button" variant="outline" @click="addLevel">
                    <Plus class="mr-2 size-4" />
                    {{ $t('rewards.admin.add_level') }}
                </Button>
                <Button type="submit" :disabled="form.processing">
                    <Save class="mr-2 size-4" />
                    {{ $t('radio.settings.save_settings') }}
                </Button>
            </div>
        </div>

        <Card class="border-border bg-card shadow-xs">
            <CardHeader class="pb-4">
                <CardTitle>{{ $t('rewards.admin.level_xp_curve') }}</CardTitle>
                <CardDescription>
                    {{ $t('rewards.admin.levels_curve_desc') }}
                </CardDescription>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="w-32">{{
                                $t('rewards.admin.level_label')
                            }}</TableHead>
                            <TableHead>{{
                                $t('rewards.admin.required_xp')
                            }}</TableHead>
                            <TableHead class="w-16 text-right"></TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="(lvl, idx) in form.levels" :key="idx">
                            <TableCell class="font-semibold">
                                <Badge
                                    variant="secondary"
                                    class="px-2.5 py-1 font-mono text-xs"
                                >
                                    Level {{ lvl.level }}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <div class="max-w-xs">
                                    <Input
                                        :id="`xp_${idx}`"
                                        v-model.number="lvl.required_xp"
                                        type="number"
                                        min="0"
                                        class="h-9 font-mono"
                                    />
                                </div>
                            </TableCell>
                            <TableCell class="text-right">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="size-8 text-destructive hover:bg-destructive/10"
                                    :disabled="form.levels.length <= 1"
                                    @click="removeLevel(idx)"
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>
    </form>
</template>
