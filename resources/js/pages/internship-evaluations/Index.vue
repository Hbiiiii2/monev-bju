<script lang="ts" setup>
import { useForm } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import InternshipMonthlyEvaluationController from '@/actions/App/Http/Controllers/InternshipMonthlyEvaluationController';
import SubmissionWindowBanner from '@/components/monev/SubmissionWindowBanner.vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { InternshipCriterionItem } from '@/types/monev';
import type {
    ColumnConfig,
    FieldOption,
    Paginator,
    ResourceRow,
} from '@/types/resource';

const props = defineProps<{
    items: Paginator<ResourceRow>;
    filters: { search: string };
    canManage: boolean;
    canCreate?: boolean;
    submissionWindowNotice?: string | null;
    assignmentOptions: FieldOption[];
    criteria: InternshipCriterionItem[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Evaluasi Magang Bulanan',
                href: InternshipMonthlyEvaluationController.index().url,
            },
        ],
    },
});

const columns: ColumnConfig[] = [
    { key: 'evaluation_month', label: 'Bulan', sortable: true },
    { key: 'student_nim', label: 'NIM' },
    { key: 'student_name', label: 'Mahasiswa', width: 'grow' },
    { key: 'partner_name', label: 'Mitra', showFrom: 'lg' },
    {
        key: 'total_score',
        label: 'Skor Total',
        align: 'right',
        sortable: true,
    },
    {
        key: 'status_label',
        label: 'Status',
        type: 'badge',
        colorKey: 'status_color',
    },
];

const createOpen = ref(false);
const scoreMap = reactive<Record<number, number>>(
    Object.fromEntries(props.criteria.map((c) => [c.id, 85])),
);

const createForm = useForm({
    internship_assignment_id: props.assignmentOptions[0]
        ? String(props.assignmentOptions[0].value)
        : '',
    evaluation_month: new Date().toISOString().slice(0, 7),
    narrative_notes: '',
    scores: {} as Record<number, number>,
    finalize_now: false,
});

const livePreviewScore = computed(() => {
    const totalWeight = props.criteria.reduce((sum, c) => sum + c.weight, 0);

    if (totalWeight <= 0) {
        return 0;
    }

    const weighted = props.criteria.reduce(
        (sum, c) => sum + (Number(scoreMap[c.id] ?? 0) * c.weight) / 100,
        0,
    );

    return ((weighted / totalWeight) * 100).toFixed(2);
});

function submitCreate(): void {
    createForm.scores = { ...scoreMap };
    createForm.post(InternshipMonthlyEvaluationController.store().url, {
        onSuccess: () => {
            createOpen.value = false;
        },
    });
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <SubmissionWindowBanner
            v-if="canManage && !canCreate && submissionWindowNotice"
            :message="submissionWindowNotice"
        />

        <ResourceIndex
            :columns="columns"
            :detail-route="
                (row) => InternshipMonthlyEvaluationController.show(row.id).url
            "
            :endpoint="InternshipMonthlyEvaluationController.index().url"
            :fields="[]"
            :filters="filters"
            :rows="items"
            readonly
            singular="Evaluasi Bulanan"
            title=""
        >
            <template v-if="canManage && canCreate" #toolbarActions>
                <Button size="sm" @click="createOpen = true">
                    <Plus class="size-4" /> Isi Evaluasi Bulanan
                </Button>
            </template>
        </ResourceIndex>

        <Dialog v-if="canManage && canCreate" v-model:open="createOpen">
            <DialogContent
                class="flex max-h-[90dvh] flex-col gap-0 overflow-hidden p-0 sm:max-w-xl"
            >
                <DialogHeader
                    class="shrink-0 border-b border-border px-5 py-4 pr-12 sm:px-6"
                >
                    <DialogTitle>Buat Evaluasi Magang Bulanan</DialogTitle>
                    <DialogDescription>
                        Satu penempatan hanya dapat memiliki satu evaluasi per
                        bulan. Estimasi skor terbobot:
                        <strong>{{ livePreviewScore }}</strong>
                    </DialogDescription>
                </DialogHeader>

                <form
                    id="internship-eval-form"
                    class="min-w-0 flex-1 space-y-4 overflow-x-hidden overflow-y-auto px-5 py-4 sm:px-6"
                    @submit.prevent="submitCreate"
                >
                    <div>
                        <Label for="eval-assignment"
                            >Penempatan Mahasiswa</Label
                        >
                        <Select v-model="createForm.internship_assignment_id">
                            <SelectTrigger
                                id="eval-assignment"
                                class="mt-1 bg-white dark:bg-input/30"
                            >
                                <SelectValue placeholder="Pilih penempatan" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="opt in assignmentOptions"
                                    :key="opt.value"
                                    :value="String(opt.value)"
                                >
                                    {{ opt.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p
                            v-if="createForm.errors.internship_assignment_id"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ createForm.errors.internship_assignment_id }}
                        </p>
                    </div>

                    <div>
                        <Label for="eval-month">Bulan Evaluasi (YYYY-MM)</Label>
                        <Input
                            id="eval-month"
                            v-model="createForm.evaluation_month"
                            class="mt-1 bg-white dark:bg-input/30"
                            type="month"
                            required
                        />
                        <p
                            v-if="createForm.errors.evaluation_month"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ createForm.errors.evaluation_month }}
                        </p>
                    </div>

                    <div class="space-y-3 rounded-lg border border-border p-3">
                        <p class="text-sm font-semibold">
                            Skor Per Kriteria (0–100)
                        </p>
                        <div
                            v-for="c in criteria"
                            :key="c.id"
                            class="grid items-center gap-2 sm:grid-cols-3 [&>*]:min-w-0"
                        >
                            <Label :for="`crit-${c.id}`" class="sm:col-span-2">
                                {{ c.name }} (Bobot {{ c.weight }}%)
                            </Label>
                            <Input
                                :id="`crit-${c.id}`"
                                v-model.number="scoreMap[c.id]"
                                class="bg-white dark:bg-input/30"
                                max="100"
                                min="0"
                                required
                                step="0.5"
                                type="number"
                            />
                        </div>
                    </div>

                    <div>
                        <Label for="eval-notes">Catatan Evaluasi Naratif</Label>
                        <textarea
                            id="eval-notes"
                            v-model="createForm.narrative_notes"
                            class="mt-1 flex min-h-24 w-full rounded-lg border border-input bg-white px-4 py-2.5 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                            rows="3"
                        />
                    </div>

                    <label class="flex items-center gap-2 text-sm">
                        <input
                            v-model="createForm.finalize_now"
                            class="size-4 rounded border-border"
                            type="checkbox"
                        />
                        Langsung finalisasi evaluasi bulan ini (tidak dapat
                        diubah setelah final)
                    </label>
                </form>

                <DialogFooter
                    class="shrink-0 border-t border-border bg-muted/20 px-5 py-3.5 sm:px-6"
                >
                    <Button
                        type="button"
                        variant="outline"
                        @click="createOpen = false"
                    >
                        Batal
                    </Button>
                    <Button
                        :disabled="createForm.processing"
                        form="internship-eval-form"
                        type="submit"
                    >
                        Simpan Evaluasi
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
