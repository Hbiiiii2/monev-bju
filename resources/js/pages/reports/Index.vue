<script lang="ts" setup>
import { router } from '@inertiajs/vue3';
import { Download, FileBarChart2, Printer } from '@lucide/vue';
import { computed, reactive, watch } from 'vue';
import ReportController from '@/actions/App/Http/Controllers/ReportController';
import SearchInput from '@/components/SearchInput.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useServerSearch } from '@/composables/useSearchHandler';
import type { FieldOption } from '@/types/resource';

const props = defineProps<{
    filters: {
        tab: string;
        evaluation_period_id: number | null;
        campus_id: number | null;
        study_program: string;
        compliance_status: string;
    };
    isCampusHead: boolean;
    canFilterCampus?: boolean;
    allowedTabs?: Array<{ id: string; label: string }>;
    periodOptions: FieldOption[];
    campusOptions: FieldOption[];
    complianceOptions: FieldOption[];
    rows: Array<Record<string, unknown>>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Laporan & Ekspor', href: ReportController.index().url },
        ],
    },
});

const tabs = computed(
    () =>
        props.allowedTabs ??
        (props.isCampusHead
            ? [
                  { id: 'evaluations', label: 'Evaluasi Semester' },
                  { id: 'awardees', label: 'Awardee Aktif' },
                  { id: 'academic', label: 'Akademik' },
                  { id: 'contributions', label: 'Kontribusi' },
                  { id: 'internships', label: 'Magang' },
              ]
            : [{ id: 'internships', label: 'Laporan Magang' }]),
);

const localFilters = reactive({
    tab: props.filters.tab,
    evaluation_period_id: props.filters.evaluation_period_id
        ? String(props.filters.evaluation_period_id)
        : '',
    campus_id: props.filters.campus_id ? String(props.filters.campus_id) : '',
    study_program: props.filters.study_program,
    compliance_status: props.filters.compliance_status,
});

const {
    query: studyProgramSearch,
    isSearching: isSearchingStudyProgram,
    flush: flushStudyProgramSearch,
    clear: clearStudyProgramSearch,
    syncFromServer: syncStudyProgramFromServer,
} = useServerSearch({
    initialValue: props.filters.study_program,
    onSearch: (normalizedQuery, hooks) => {
        localFilters.study_program = normalizedQuery;
        router.get(
            ReportController.index().url,
            {
                tab: localFilters.tab,
                evaluation_period_id:
                    localFilters.evaluation_period_id || undefined,
                campus_id: localFilters.campus_id || undefined,
                study_program: normalizedQuery || undefined,
                compliance_status: localFilters.compliance_status || undefined,
            },
            {
                only: ['rows', 'filters'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
                ...hooks,
            },
        );
    },
});

watch(studyProgramSearch, (val) => {
    localFilters.study_program = val;
});

watch(
    () => props.filters.study_program,
    (val) => {
        localFilters.study_program = val;
        syncStudyProgramFromServer(val);
    },
);

function applyFilters(nextTab?: string): void {
    if (nextTab) {
        localFilters.tab = nextTab;
    }

    router.get(
        ReportController.index().url,
        {
            tab: localFilters.tab,
            evaluation_period_id:
                localFilters.evaluation_period_id || undefined,
            campus_id: localFilters.campus_id || undefined,
            study_program: localFilters.study_program || undefined,
            compliance_status: localFilters.compliance_status || undefined,
        },
        { preserveState: true },
    );
}

const exportUrl = computed(
    () =>
        ReportController.export({
            query: {
                tab: localFilters.tab,
                evaluation_period_id:
                    localFilters.evaluation_period_id || undefined,
                campus_id: localFilters.campus_id || undefined,
                study_program: localFilters.study_program || undefined,
                compliance_status: localFilters.compliance_status || undefined,
            },
        }).url,
);

const columnKeys = computed(() => {
    if (props.rows.length === 0) {
        return [];
    }

    return Object.keys(props.rows[0]).filter((k) => k !== 'id');
});

function printReport(): void {
    window.print();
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
                        <FileBarChart2 class="size-5 text-primary" />
                        Laporan & Ekspor MONEV Scholarship
                    </CardTitle>
                    <CardDescription>
                        Filter data berdasarkan periode, kampus, prodi, dan
                        status kepatuhan.
                    </CardDescription>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button as-child size="sm">
                        <a :href="exportUrl">
                            <Download class="size-4" /> Ekspor CSV (Excel)
                        </a>
                    </Button>
                    <Button
                        size="sm"
                        type="button"
                        variant="outline"
                        @click="printReport"
                    >
                        <Printer class="size-4" /> Cetak / PDF
                    </Button>
                </div>
            </CardHeader>

            <CardContent class="space-y-5">
                <div class="flex flex-wrap gap-2 border-b border-border pb-3">
                    <Button
                        v-for="tab in tabs"
                        :key="tab.id"
                        :variant="
                            localFilters.tab === tab.id ? 'default' : 'outline'
                        "
                        size="sm"
                        type="button"
                        @click="applyFilters(tab.id)"
                    >
                        {{ tab.label }}
                    </Button>
                </div>

                <div
                    class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 [&>*]:min-w-0"
                >
                    <div>
                        <Label>Periode Evaluasi</Label>
                        <Select
                            v-model="localFilters.evaluation_period_id"
                            @update:model-value="() => applyFilters()"
                        >
                            <SelectTrigger
                                class="mt-1 bg-white dark:bg-input/30"
                            >
                                <SelectValue placeholder="Semua periode" />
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

                    <div v-if="canFilterCampus ?? isCampusHead">
                        <Label>Kampus</Label>
                        <Select
                            v-model="localFilters.campus_id"
                            @update:model-value="() => applyFilters()"
                        >
                            <SelectTrigger
                                class="mt-1 bg-white dark:bg-input/30"
                            >
                                <SelectValue placeholder="Semua kampus" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="opt in campusOptions"
                                    :key="opt.value"
                                    :value="String(opt.value)"
                                >
                                    {{ opt.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div>
                        <Label>Program Studi</Label>
                        <SearchInput
                            v-model="studyProgramSearch"
                            :loading="isSearchingStudyProgram"
                            class="mt-1"
                            clear-label="Hapus pencarian prodi"
                            placeholder="Cari prodi..."
                            @clear="clearStudyProgramSearch"
                            @submit="flushStudyProgramSearch"
                        />
                    </div>

                    <div v-if="localFilters.tab === 'evaluations'">
                        <Label>Status Kepatuhan</Label>
                        <Select
                            v-model="localFilters.compliance_status"
                            @update:model-value="() => applyFilters()"
                        >
                            <SelectTrigger
                                class="mt-1 bg-white dark:bg-input/30"
                            >
                                <SelectValue placeholder="Semua status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="opt in complianceOptions"
                                    :key="opt.value"
                                    :value="String(opt.value)"
                                >
                                    {{ opt.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-lg border border-border">
                    <table class="w-full text-sm">
                        <thead
                            class="bg-muted/40 text-left text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th
                                    v-for="col in columnKeys"
                                    :key="col"
                                    class="px-4 py-2.5 font-medium"
                                >
                                    {{ col.replaceAll('_', ' ') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr v-if="rows.length === 0">
                                <td
                                    :colspan="Math.max(1, columnKeys.length)"
                                    class="px-4 py-8 text-center text-muted-foreground"
                                >
                                    Tidak ada data untuk filter ini.
                                </td>
                            </tr>
                            <tr v-for="row in rows" :key="String(row.id)">
                                <td
                                    v-for="col in columnKeys"
                                    :key="col"
                                    class="px-4 py-2.5 whitespace-nowrap"
                                >
                                    {{ row[col] ?? '—' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
