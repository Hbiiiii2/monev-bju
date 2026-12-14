<script lang="ts" setup>
import { useForm } from '@inertiajs/vue3';
import { Calculator } from '@lucide/vue';
import { ref } from 'vue';
import PerformanceSummaryController from '@/actions/App/Http/Controllers/PerformanceSummaryController';
import ResourceIndex from '@/components/resource/ResourceIndex.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type {
    ColumnConfig,
    FieldOption,
    Paginator,
    ResourceRow,
} from '@/types/resource';

const props = defineProps<{
    items: Paginator<ResourceRow>;
    filters: { search: string };
    canPrepareEvaluations?: boolean;
    canManageEvaluations: boolean;
    periodOptions: FieldOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Evaluasi Semester',
                href: PerformanceSummaryController.index().url,
            },
        ],
    },
});

const columns: ColumnConfig[] = [
    { key: 'student_nim', label: 'NIM', sortable: true },
    { key: 'student_name', label: 'Mahasiswa', width: 'grow' },
    { key: 'period_name', label: 'Periode Evaluasi', showFrom: 'lg' },
    {
        key: 'academic_score',
        label: 'Akademik',
        align: 'right',
        showFrom: 'md',
    },
    {
        key: 'contribution_score',
        label: 'Kontribusi',
        align: 'right',
        showFrom: 'md',
    },
    {
        key: 'internship_score',
        label: 'Magang',
        align: 'right',
        showFrom: 'md',
    },
    { key: 'total_score_display', label: 'Total Skor', align: 'right' },
    {
        key: 'compliance_label',
        label: 'Kepatuhan',
        type: 'badge',
        colorKey: 'compliance_color',
    },
    {
        key: 'readiness_label',
        label: 'Kesiapan',
        type: 'badge',
        colorKey: 'readiness_color',
        showFrom: 'lg',
    },
    {
        key: 'scholarship_decision_label',
        label: 'Keputusan',
        type: 'badge',
        colorKey: 'scholarship_decision_color',
    },
    {
        key: 'academic_review_label',
        label: 'Review Akademik',
        type: 'badge',
        colorKey: 'academic_review_color',
        showFrom: 'lg',
    },
    {
        key: 'finalized_label',
        label: 'Finalisasi',
        type: 'badge',
        colorKey: 'finalized_color',
        showFrom: 'xl',
    },
];

const recalcOpen = ref(false);
const recalcForm = useForm({
    evaluation_period_id: props.periodOptions[0]
        ? String(props.periodOptions[0].value)
        : '',
});

function submitRecalculate(): void {
    recalcForm.post(PerformanceSummaryController.recalculate().url, {
        onSuccess: () => {
            recalcOpen.value = false;
        },
    });
}
</script>

<template>
    <div>
        <ResourceIndex
            :columns="columns"
            :detail-route="
                (row) => PerformanceSummaryController.show(row.id).url
            "
            :endpoint="PerformanceSummaryController.index().url"
            :fields="[]"
            :filters="filters"
            :rows="items"
            readonly
            singular="Evaluasi Semester"
            title=""
        >
            <template
                v-if="canPrepareEvaluations || canManageEvaluations"
                #toolbarActions
            >
                <Button size="sm" @click="recalcOpen = true">
                    <Calculator class="size-4" /> Hitung Ulang Evaluasi
                </Button>
            </template>
        </ResourceIndex>

        <Dialog v-model:open="recalcOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Hitung Ulang Evaluasi Periode</DialogTitle>
                    <DialogDescription>
                        Menghitung ulang skor domain, skor gabungan, dan status
                        kepatuhan untuk evaluasi yang belum difinalisasi.
                    </DialogDescription>
                </DialogHeader>
                <form
                    class="min-w-0 space-y-4"
                    @submit.prevent="submitRecalculate"
                >
                    <div>
                        <Label for="recalc-period">Periode Evaluasi</Label>
                        <Select v-model="recalcForm.evaluation_period_id">
                            <SelectTrigger
                                id="recalc-period"
                                class="mt-1 bg-white dark:bg-input/30"
                            >
                                <SelectValue placeholder="Pilih periode" />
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
                    <DialogFooter class="border-t border-border pt-4">
                        <Button
                            type="button"
                            variant="outline"
                            @click="recalcOpen = false"
                        >
                            Batal
                        </Button>
                        <Button :disabled="recalcForm.processing" type="submit">
                            Jalankan Perhitungan
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
