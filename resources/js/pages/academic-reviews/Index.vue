<script lang="ts" setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import { CheckCircle2, ExternalLink, RotateCcw, Scale } from '@lucide/vue';
import { ref } from 'vue';
import AcademicDecisionReviewController from '@/actions/App/Http/Controllers/AcademicDecisionReviewController';
import PerformanceSummaryController from '@/actions/App/Http/Controllers/PerformanceSummaryController';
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
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import type { AcademicDecisionReviewRow } from '@/types/monev';
import type { FieldOption } from '@/types/resource';

defineProps<{
    reviews: AcademicDecisionReviewRow[];
    statusFilter: string;
    canReviewAcademic: boolean;
    statusOptions: FieldOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Review Keputusan Akademik',
                href: AcademicDecisionReviewController.index().url,
            },
        ],
    },
});

const modalOpen = ref(false);
const activeItem = ref<AcademicDecisionReviewRow | null>(null);

const reviewForm = useForm({
    decision: 'approved' as 'approved' | 'returned',
    academic_review_notes: '',
});

function applyStatusFilter(status: string): void {
    router.get(
        AcademicDecisionReviewController.index().url,
        status ? { status } : {},
        { preserveState: true, preserveScroll: true },
    );
}

function openReviewModal(
    item: AcademicDecisionReviewRow,
    decision: 'approved' | 'returned',
): void {
    activeItem.value = item;
    reviewForm.clearErrors();
    reviewForm.decision = decision;
    reviewForm.academic_review_notes = '';
    modalOpen.value = true;
}

function submitDecision(): void {
    if (!activeItem.value) {
        return;
    }

    reviewForm.post(
        PerformanceSummaryController.reviewAcademic(activeItem.value.id).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
                activeItem.value = null;
            },
        },
    );
}
</script>

<template>
    <div class="flex flex-col gap-6 px-4 pb-6 md:px-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1
                    class="flex items-center gap-2 text-2xl font-bold tracking-tight"
                >
                    <Scale class="size-6 text-primary" />
                    Review Keputusan Beasiswa (Tim Akademik)
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Daftar rekomendasi kelanjutan atau penghentian (cut)
                    beasiswa yang diteruskan oleh Kepala Kampus untuk direview
                    Tim Akademik.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <Button
                    :variant="statusFilter === '' ? 'default' : 'outline'"
                    size="sm"
                    type="button"
                    @click="applyStatusFilter('')"
                >
                    Semua
                </Button>
                <Button
                    v-for="opt in statusOptions"
                    :key="String(opt.value)"
                    :variant="
                        statusFilter === String(opt.value)
                            ? 'default'
                            : 'outline'
                    "
                    size="sm"
                    type="button"
                    @click="applyStatusFilter(String(opt.value))"
                >
                    {{ opt.label }}
                </Button>
            </div>
        </div>

        <Card v-if="reviews.length === 0">
            <CardContent
                class="py-12 text-center text-sm text-muted-foreground"
            >
                Belum ada keputusan evaluasi yang diteruskan ke Tim Akademik.
            </CardContent>
        </Card>

        <div v-else class="grid gap-4">
            <Card v-for="rev in reviews" :key="rev.id">
                <CardHeader>
                    <div
                        class="flex flex-wrap items-start justify-between gap-3"
                    >
                        <div>
                            <CardTitle class="text-lg">
                                {{ rev.student_name }} ({{ rev.student_nim }})
                            </CardTitle>
                            <CardDescription class="mt-1">
                                {{ rev.scholarship_name }} &middot;
                                {{ rev.period_name }} &middot;
                                {{ rev.campus_name }}
                            </CardDescription>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <Badge variant="outline">
                                Skor: {{ rev.total_score }}
                            </Badge>
                            <Badge variant="secondary">
                                {{ rev.compliance_label }}
                            </Badge>
                            <Badge
                                :variant="
                                    rev.scholarship_decision === 'cut'
                                        ? 'destructive'
                                        : 'default'
                                "
                            >
                                {{ rev.scholarship_decision_label }}
                            </Badge>
                            <Badge
                                :variant="
                                    rev.academic_review_status === 'approved'
                                        ? 'default'
                                        : rev.academic_review_status ===
                                            'returned'
                                          ? 'destructive'
                                          : 'secondary'
                                "
                            >
                                {{ rev.academic_review_label }}
                            </Badge>
                        </div>
                    </div>
                </CardHeader>

                <CardContent class="space-y-4 text-sm">
                    <div
                        class="rounded-lg border border-border bg-muted/20 p-3"
                    >
                        <p class="text-xs font-medium text-muted-foreground">
                            Rekomendasi Kepala Kampus ({{
                                rev.decision_by_name
                            }}, {{ rev.decision_at_display }})
                        </p>
                        <p class="mt-1 whitespace-pre-line">
                            {{
                                rev.scholarship_decision_note ??
                                'Tidak ada catatan tambahan.'
                            }}
                        </p>
                    </div>

                    <div
                        v-if="rev.academic_review_notes"
                        class="rounded-lg border border-border p-3"
                    >
                        <p class="text-xs font-medium text-muted-foreground">
                            Catatan Tim Akademik ({{
                                rev.academic_reviewed_by_name
                            }}, {{ rev.academic_reviewed_at_display }})
                        </p>
                        <p class="mt-1 whitespace-pre-line">
                            {{ rev.academic_review_notes }}
                        </p>
                    </div>

                    <div
                        class="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-3"
                    >
                        <Button as-child size="sm" variant="ghost">
                            <Link
                                :href="
                                    PerformanceSummaryController.show(rev.id)
                                        .url
                                "
                            >
                                <ExternalLink class="size-4" /> Buka Rincian
                                Evaluasi
                            </Link>
                        </Button>

                        <div
                            v-if="canReviewAcademic && rev.can_decide"
                            class="flex flex-wrap gap-2"
                        >
                            <Button
                                size="sm"
                                type="button"
                                @click="openReviewModal(rev, 'approved')"
                            >
                                <CheckCircle2 class="size-4" /> Setujui Hasil
                            </Button>
                            <Button
                                size="sm"
                                type="button"
                                variant="destructive"
                                @click="openReviewModal(rev, 'returned')"
                            >
                                <RotateCcw class="size-4" /> Kembalikan ke
                                Kepala Kampus
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Dialog :open="modalOpen" @update:open="modalOpen = $event">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {{
                            reviewForm.decision === 'approved'
                                ? 'Setujui Keputusan Beasiswa'
                                : 'Kembalikan Keputusan ke Kepala Kampus'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        {{ activeItem?.student_name }} ({{
                            activeItem?.student_nim
                        }}) &mdash; Rekomendasi:
                        {{ activeItem?.scholarship_decision_label }}
                    </DialogDescription>
                </DialogHeader>

                <form
                    class="min-w-0 space-y-4 py-2"
                    @submit.prevent="submitDecision"
                >
                    <div>
                        <Label for="modal-acad-notes">
                            {{
                                reviewForm.decision === 'returned'
                                    ? 'Catatan Pengembalian *'
                                    : 'Catatan Tim Akademik (Opsional)'
                            }}
                        </Label>
                        <textarea
                            id="modal-acad-notes"
                            v-model="reviewForm.academic_review_notes"
                            :required="reviewForm.decision === 'returned'"
                            class="mt-1 flex min-h-24 w-full rounded-lg border border-input bg-white px-4 py-2.5 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                            placeholder="Tuliskan hasil review dari Tim Akademik..."
                            rows="3"
                        />
                        <p
                            v-if="reviewForm.errors.academic_review_notes"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ reviewForm.errors.academic_review_notes }}
                        </p>
                    </div>

                    <DialogFooter class="gap-2 border-t border-border pt-4">
                        <Button
                            :disabled="reviewForm.processing"
                            type="button"
                            variant="outline"
                            @click="modalOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            :disabled="reviewForm.processing"
                            :variant="
                                reviewForm.decision === 'returned'
                                    ? 'destructive'
                                    : 'default'
                            "
                            type="submit"
                        >
                            {{
                                reviewForm.decision === 'approved'
                                    ? 'Konfirmasi Setujui'
                                    : 'Konfirmasi Kembalikan'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
