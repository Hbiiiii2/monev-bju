<script lang="ts" setup>
import { Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CheckCircle2,
    History,
    Lock,
    PencilLine,
} from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import InternshipMonthlyEvaluationController from '@/actions/App/Http/Controllers/InternshipMonthlyEvaluationController';
import SubmissionWindowBanner from '@/components/monev/SubmissionWindowBanner.vue';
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
import { Label } from '@/components/ui/label';
import type {
    InternshipCriterionItem,
    InternshipEvaluationAmendmentRow,
    InternshipEvaluationDetailRow,
} from '@/types/monev';
import type { ResourceRow } from '@/types/resource';

const props = defineProps<{
    item: ResourceRow & {
        details_list?: InternshipEvaluationDetailRow[];
        amendments_list?: InternshipEvaluationAmendmentRow[];
    };
    canManage: boolean;
    canAmend?: boolean;
    criteria: InternshipCriterionItem[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Evaluasi Magang Bulanan',
                href: InternshipMonthlyEvaluationController.index().url,
            },
            { title: 'Detail Evaluasi Bulanan' },
        ],
    },
});

const isEditable = computed(
    () =>
        props.canManage &&
        Boolean(props.item.can_edit_row ?? false) &&
        props.item.status === 'draft',
);

const initialScores: Record<number, number> = {};

for (const c of props.criteria) {
    const existing = props.item.details_list?.find(
        (d) => d.criterion_id === c.id,
    );
    initialScores[c.id] = existing ? existing.score : 85;
}

const scoreMap = reactive<Record<number, number>>(initialScores);

const updateForm = useForm({
    internship_assignment_id: props.item.internship_assignment_id as number,
    evaluation_month: props.item.evaluation_month as string,
    narrative_notes: (props.item.narrative_notes as string | null) ?? '',
    scores: {} as Record<number, number>,
    finalize_now: false,
});

const finalizeForm = useForm({});
const showAmendForm = ref(false);
const amendForm = useForm({
    reason: '',
    narrative_notes: (props.item.narrative_notes as string | null) ?? '',
    scores: {} as Record<number, number>,
});

function saveDraft(): void {
    updateForm.scores = { ...scoreMap };
    updateForm.finalize_now = false;
    updateForm.put(
        InternshipMonthlyEvaluationController.update(props.item.id).url,
        { preserveScroll: true },
    );
}

function finalizeEvaluation(): void {
    finalizeForm.post(
        InternshipMonthlyEvaluationController.finalize(props.item.id).url,
        { preserveScroll: true },
    );
}

function submitAmendment(): void {
    amendForm.scores = { ...scoreMap };
    amendForm.post(
        InternshipMonthlyEvaluationController.amend(props.item.id).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                showAmendForm.value = false;
                amendForm.reset('reason');
            },
        },
    );
}
</script>

<template>
    <div class="flex flex-col gap-6 px-4 pb-6 md:px-6">
        <SubmissionWindowBanner
            v-if="
                canManage &&
                !Boolean(item.can_edit_row ?? false) &&
                item.submission_window_notice
            "
            :message="String(item.submission_window_notice)"
        />

        <div class="flex items-center justify-between gap-3">
            <Button as-child size="sm" variant="ghost">
                <Link :href="InternshipMonthlyEvaluationController.index().url">
                    <ArrowLeft class="size-4" /> Kembali ke Evaluasi Bulanan
                </Link>
            </Button>

            <Button
                v-if="isEditable"
                :disabled="finalizeForm.processing"
                size="sm"
                @click="finalizeEvaluation"
            >
                <CheckCircle2 class="size-4" /> Finalisasi Evaluasi
            </Button>
        </div>

        <Card>
            <CardHeader>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <CardTitle class="text-xl">
                            Evaluasi Bulan {{ item.evaluation_month }}
                        </CardTitle>
                        <CardDescription class="mt-1">
                            {{ item.student_name }} ({{ item.student_nim }})
                            &middot; {{ item.partner_name }} &middot; Penilai:
                            {{ item.evaluator_name }}
                        </CardDescription>
                    </div>
                    <div class="flex items-center gap-2">
                        <Badge variant="outline" class="text-base tabular-nums">
                            Skor Total: {{ item.total_score ?? '—' }}
                        </Badge>
                        <Badge variant="secondary">{{
                            item.status_label
                        }}</Badge>
                    </div>
                </div>
            </CardHeader>

            <CardContent class="space-y-4">
                <div
                    v-if="item.status === 'finalized'"
                    class="flex items-center gap-2 rounded-lg border border-border bg-muted/30 p-3 text-sm text-muted-foreground"
                >
                    <Lock class="size-4" />
                    Evaluasi ini telah difinalisasi pada
                    {{ item.finalized_at_display }} dan tidak dapat diubah.
                </div>

                <form
                    v-if="isEditable"
                    class="space-y-4"
                    @submit.prevent="saveDraft"
                >
                    <div class="space-y-3 rounded-lg border border-border p-4">
                        <p class="text-sm font-semibold">
                            Penilaian Per Kriteria
                        </p>
                        <div
                            v-for="c in criteria"
                            :key="c.id"
                            class="grid items-center gap-2 sm:grid-cols-3"
                        >
                            <Label
                                :for="`edit-crit-${c.id}`"
                                class="sm:col-span-2"
                            >
                                {{ c.name }} (Bobot {{ c.weight }}%)
                            </Label>
                            <Input
                                :id="`edit-crit-${c.id}`"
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
                        <Label for="edit-notes">Catatan Evaluasi Naratif</Label>
                        <textarea
                            id="edit-notes"
                            v-model="updateForm.narrative_notes"
                            class="mt-1 flex min-h-24 w-full rounded-lg border border-input bg-white px-4 py-2.5 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                            rows="3"
                        />
                    </div>

                    <Button :disabled="updateForm.processing" type="submit">
                        Simpan Perubahan Draft
                    </Button>
                </form>

                <div v-else class="space-y-4">
                    <div
                        class="overflow-x-auto rounded-lg border border-border"
                    >
                        <table class="w-full text-sm">
                            <thead
                                class="bg-muted/40 text-left text-xs text-muted-foreground"
                            >
                                <tr>
                                    <th class="px-4 py-2.5 font-medium">
                                        Kriteria
                                    </th>
                                    <th
                                        class="px-4 py-2.5 text-right font-medium"
                                    >
                                        Bobot
                                    </th>
                                    <th
                                        class="px-4 py-2.5 text-right font-medium"
                                    >
                                        Skor
                                    </th>
                                    <th
                                        class="px-4 py-2.5 text-right font-medium"
                                    >
                                        Skor Terbobot
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr
                                    v-for="d in item.details_list ?? []"
                                    :key="d.id"
                                >
                                    <td class="px-4 py-2.5 font-medium">
                                        {{ d.criterion_name }}
                                    </td>
                                    <td
                                        class="px-4 py-2.5 text-right tabular-nums"
                                    >
                                        {{ d.weight_snapshot }}%
                                    </td>
                                    <td
                                        class="px-4 py-2.5 text-right tabular-nums"
                                    >
                                        {{ d.score }}
                                    </td>
                                    <td
                                        class="px-4 py-2.5 text-right font-medium tabular-nums"
                                    >
                                        {{ d.weighted_score }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div>
                        <p class="text-xs text-muted-foreground">
                            Catatan Evaluasi Naratif
                        </p>
                        <p class="mt-1 text-sm whitespace-pre-line">
                            {{ item.narrative_notes ?? '—' }}
                        </p>
                    </div>

                    <div
                        v-if="
                            canAmend &&
                            Boolean(item.can_edit_row ?? false) &&
                            item.status === 'finalized'
                        "
                        class="space-y-3 border-t border-border pt-4"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-semibold">
                                    Koreksi Resmi (Amendment)
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Evaluasi final tidak dapat ditimpa langsung;
                                    gunakan amendment agar skor sebelum &amp;
                                    sesudah tercatat.
                                </p>
                            </div>
                            <Button
                                size="sm"
                                type="button"
                                variant="outline"
                                @click="showAmendForm = !showAmendForm"
                            >
                                <PencilLine class="size-4" />
                                {{
                                    showAmendForm
                                        ? 'Tutup Form'
                                        : 'Ajukan Amendment'
                                }}
                            </Button>
                        </div>

                        <form
                            v-if="showAmendForm"
                            class="space-y-4 rounded-lg border border-border bg-muted/20 p-4"
                            @submit.prevent="submitAmendment"
                        >
                            <div
                                v-for="c in criteria"
                                :key="`amend-${c.id}`"
                                class="grid items-center gap-2 sm:grid-cols-3"
                            >
                                <Label
                                    :for="`amend-crit-${c.id}`"
                                    class="sm:col-span-2"
                                >
                                    {{ c.name }} (Bobot {{ c.weight }}%)
                                </Label>
                                <Input
                                    :id="`amend-crit-${c.id}`"
                                    v-model.number="scoreMap[c.id]"
                                    class="bg-white dark:bg-input/30"
                                    max="100"
                                    min="0"
                                    required
                                    step="0.5"
                                    type="number"
                                />
                            </div>

                            <div>
                                <Label for="amend-reason"
                                    >Alasan Koreksi Resmi *</Label
                                >
                                <textarea
                                    id="amend-reason"
                                    v-model="amendForm.reason"
                                    class="mt-1 flex min-h-20 w-full rounded-lg border border-input bg-white px-4 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                                    placeholder="Jelaskan dasar koreksi nilai setelah finalisasi..."
                                    required
                                    rows="2"
                                />
                                <p
                                    v-if="amendForm.errors.reason"
                                    class="mt-1 text-xs text-destructive"
                                >
                                    {{ amendForm.errors.reason }}
                                </p>
                            </div>

                            <Button
                                :disabled="amendForm.processing"
                                type="submit"
                            >
                                Simpan Amendment
                            </Button>
                        </form>
                    </div>
                </div>
            </CardContent>
        </Card>

        <Card v-if="(item.amendments_list ?? []).length > 0">
            <CardHeader>
                <CardTitle class="flex items-center gap-2 text-base">
                    <History class="size-4.5 text-primary" />
                    Riwayat Amendment Evaluasi
                </CardTitle>
            </CardHeader>
            <CardContent class="space-y-3 text-sm">
                <div
                    v-for="amend in item.amendments_list ?? []"
                    :key="amend.id"
                    class="rounded-lg border border-border p-3"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <span class="font-medium">
                            Skor: {{ amend.previous_total_score }} &rarr;
                            {{ amend.new_total_score }}
                        </span>
                        <span class="text-xs text-muted-foreground">
                            {{ amend.amended_by_name }} &middot;
                            {{ amend.created_at_display }}
                        </span>
                    </div>
                    <p class="mt-1 text-muted-foreground">
                        {{ amend.reason }}
                    </p>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
