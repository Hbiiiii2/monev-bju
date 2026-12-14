<script lang="ts" setup>
import { router } from '@inertiajs/vue3';
import { Target } from '@lucide/vue';
import ContributionProgressController from '@/actions/App/Http/Controllers/ContributionProgressController';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { ContributionScholarshipSummary } from '@/types/monev';
import type { FieldOption } from '@/types/resource';

defineProps<{
    selectedPeriodId: number | null;
    periodOptions: FieldOption[];
    scholarshipSummary: ContributionScholarshipSummary | null;
    isStudent: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Target & Progress Kontribusi',
                href: ContributionProgressController().url,
            },
        ],
    },
});

function changePeriod(value: unknown): void {
    if (!value) {
        return;
    }

    router.get(
        ContributionProgressController().url,
        { evaluation_period_id: String(value) },
        { preserveState: true },
    );
}
</script>

<template>
    <div class="flex flex-col gap-6 px-4 pb-6 md:px-6">
        <Card>
            <CardHeader
                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <CardTitle class="flex items-center gap-2">
                        <Target class="size-5 text-primary" />
                        Progress Target Kontribusi Kampus
                    </CardTitle>
                    <CardDescription>
                        Hanya laporan kontribusi berstatus Disetujui yang
                        dihitung ke pencapaian target.
                    </CardDescription>
                </div>
                <div class="w-full sm:w-auto sm:min-w-72">
                    <div
                        v-if="isStudent && periodOptions.length === 1"
                        class="flex items-center justify-between gap-2 rounded-lg border border-input bg-muted/50 px-3.5 py-2 text-sm font-medium text-foreground"
                    >
                        <span>{{ periodOptions[0].label }}</span>
                        <Badge variant="secondary">Otomatis</Badge>
                    </div>
                    <Select
                        v-else
                        :model-value="
                            selectedPeriodId ? String(selectedPeriodId) : ''
                        "
                        @update:model-value="changePeriod"
                    >
                        <SelectTrigger class="bg-white dark:bg-input/30">
                            <SelectValue placeholder="Pilih periode evaluasi" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="opt in periodOptions"
                                :key="opt.value"
                                :value="String(opt.value)"
                            >
                                {{ opt.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </CardHeader>
            <CardContent>
                <div
                    v-if="
                        scholarshipSummary &&
                        scholarshipSummary.items.length > 0
                    "
                    class="rounded-xl border border-primary/20 bg-primary/5 p-4"
                >
                    <div
                        class="mb-3 flex flex-wrap items-center justify-between gap-2"
                    >
                        <div>
                            <p class="text-sm font-semibold text-foreground">
                                Ringkasan Syarat Program Beasiswa
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Tersinkron otomatis dengan ketentuan
                                {{ scholarshipSummary.scholarship_name }}.
                            </p>
                        </div>
                        <Badge variant="outline">Tersinkron</Badge>
                    </div>
                    <div
                        class="grid gap-3"
                        :class="{
                            'md:grid-cols-2':
                                scholarshipSummary.items.length === 2,
                            'md:grid-cols-3':
                                scholarshipSummary.items.length >= 3,
                        }"
                    >
                        <div
                            v-for="item in scholarshipSummary.items"
                            :key="item.key"
                            class="rounded-lg border border-border bg-background/80 p-3.5"
                        >
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <p class="text-sm font-semibold">
                                    {{ item.label }}
                                </p>
                                <Badge variant="secondary">Syarat</Badge>
                            </div>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Disetujui: {{ item.approved_count }} /
                                {{ item.expected_total }}
                                {{ item.unit }} (Menunggu review:
                                {{ item.pending_count }})
                            </p>
                            <div
                                class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-muted"
                            >
                                <div
                                    :style="{
                                        width: `${item.progress_percent}%`,
                                    }"
                                    class="h-full rounded-full bg-primary transition-all"
                                />
                            </div>
                            <p
                                class="mt-1 text-right text-xs font-medium tabular-nums"
                            >
                                {{ item.progress_percent }}%
                            </p>
                        </div>
                    </div>
                </div>
                <p
                    v-else
                    class="py-8 text-center text-sm text-muted-foreground"
                >
                    Belum ada syarat kontribusi program beasiswa untuk periode
                    yang dipilih.
                </p>
            </CardContent>
        </Card>
    </div>
</template>
