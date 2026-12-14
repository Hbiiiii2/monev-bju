<script lang="ts" setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    CheckCircle2,
    ExternalLink,
    Paperclip,
    Scale,
    XCircle,
} from '@lucide/vue';
import { ref } from 'vue';
import PerformanceSummaryController from '@/actions/App/Http/Controllers/PerformanceSummaryController';
import ScholarshipAppealController from '@/actions/App/Http/Controllers/ScholarshipAppealController';
import EvidencePreviewDialog from '@/components/monev/EvidencePreviewDialog.vue';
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
import { badgeClasses } from '@/lib/badgeColors';
import type { PreviewMediaItem, ScholarshipAppealRow } from '@/types/monev';
import type { FieldOption } from '@/types/resource';

defineProps<{
    appeals: ScholarshipAppealRow[];
    statusFilter: string;
    statusOptions: FieldOption[];
    canManageAppeals: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Keberatan (Appeal)',
                href: ScholarshipAppealController.index().url,
            },
        ],
    },
});

const selectedAppeal = ref<ScholarshipAppealRow | null>(null);
const previewOpen = ref(false);
const previewItems = ref<PreviewMediaItem[]>([]);

const decideForm = useForm({
    decision: 'upheld' as 'upheld' | 'overturned',
    resolution_notes: '',
});

function applyStatusFilter(value: unknown): void {
    const val = String(value ?? 'all');
    router.get(
        ScholarshipAppealController.index().url,
        val === 'all' ? {} : { status: val },
        { preserveState: true, preserveScroll: true },
    );
}

function submitDecision(
    appeal: ScholarshipAppealRow,
    decision: 'upheld' | 'overturned',
): void {
    selectedAppeal.value = appeal;
    decideForm.decision = decision;
    decideForm.post(ScholarshipAppealController.decide(appeal.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            decideForm.reset('resolution_notes');
            selectedAppeal.value = null;
        },
    });
}
</script>

<template>
    <div class="flex flex-col gap-6 px-4 pb-6 md:px-6">
        <div
            class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-border bg-card p-5"
        >
            <div>
                <h1 class="flex items-center gap-2 text-xl font-semibold">
                    <Scale class="size-5 text-primary" />
                    Keberatan Keputusan Beasiswa (Appeal)
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Peninjauan keberatan resmi mahasiswa atas keputusan
                    penghentian beasiswa sebelum pencabutan administratif
                    dieksekusi.
                </p>
            </div>

            <div class="w-56">
                <Select
                    :model-value="statusFilter || 'all'"
                    @update:model-value="applyStatusFilter"
                >
                    <SelectTrigger class="bg-white dark:bg-input/30">
                        <SelectValue placeholder="Filter status" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">Semua Status</SelectItem>
                        <SelectItem
                            v-for="opt in statusOptions"
                            :key="String(opt.value)"
                            :value="String(opt.value)"
                        >
                            {{ opt.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </div>

        <Card v-if="appeals.length === 0">
            <CardContent
                class="py-12 text-center text-sm text-muted-foreground"
            >
                Belum ada pengajuan keberatan beasiswa yang sesuai filter.
            </CardContent>
        </Card>

        <div v-else class="space-y-4">
            <Card v-for="appeal in appeals" :key="appeal.id">
                <CardHeader>
                    <div
                        class="flex flex-wrap items-start justify-between gap-3"
                    >
                        <div>
                            <CardTitle class="text-base">
                                {{ appeal.student_name }} ({{
                                    appeal.student_nim
                                }})
                            </CardTitle>
                            <CardDescription class="mt-1">
                                {{ appeal.scholarship_name }} &middot;
                                {{ appeal.period_name }} &middot;
                                {{ appeal.campus_name }} &middot; Berlaku
                                Efektif: {{ appeal.decision_effective_date }}
                            </CardDescription>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                :class="badgeClasses(appeal.status_color)"
                                class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
                            >
                                {{ appeal.status_label }}
                            </span>
                            <Button as-child size="sm" variant="outline">
                                <Link
                                    :href="
                                        PerformanceSummaryController.show(
                                            appeal.performance_summary_id,
                                        ).url
                                    "
                                >
                                    <ExternalLink class="size-3.5" />
                                    Lihat Evaluasi
                                </Link>
                            </Button>
                        </div>
                    </div>
                </CardHeader>

                <CardContent class="space-y-4 text-sm">
                    <div
                        class="rounded-lg border border-border bg-muted/20 p-3"
                    >
                        <p
                            class="text-xs font-medium text-muted-foreground uppercase"
                        >
                            Alasan Keberatan ({{ appeal.created_at_display }})
                        </p>
                        <p class="mt-1 whitespace-pre-line">
                            {{ appeal.reason }}
                        </p>
                    </div>

                    <div
                        v-if="appeal.attachments.length > 0"
                        class="flex flex-wrap gap-2"
                    >
                        <Button
                            v-for="att in appeal.attachments"
                            :key="att.id"
                            size="sm"
                            type="button"
                            variant="outline"
                            @click="
                                () => {
                                    previewItems = [
                                        {
                                            key: `appeal-att-${att.id}`,
                                            file_name: att.file_name,
                                            mime_type: att.mime_type,
                                            file_size: att.file_size,
                                            is_image: att.is_image,
                                            is_pdf:
                                                att.mime_type ===
                                                'application/pdf',
                                            preview_url: `${att.url}?inline=1`,
                                            download_url: att.url,
                                        },
                                    ];
                                    previewOpen = true;
                                }
                            "
                        >
                            <Paperclip class="size-3.5" />
                            {{ att.file_name }}
                        </Button>
                    </div>

                    <div
                        v-if="appeal.resolution_notes"
                        class="rounded-lg border border-border p-3"
                    >
                        <p class="text-xs font-medium text-muted-foreground">
                            Catatan Resolusi ({{
                                appeal.reviewed_by_name
                            }}
                            &middot; {{ appeal.reviewed_at_display }})
                        </p>
                        <p class="mt-1 whitespace-pre-line">
                            {{ appeal.resolution_notes }}
                        </p>
                    </div>

                    <div
                        v-if="canManageAppeals && appeal.can_decide"
                        class="space-y-3 border-t border-border pt-4"
                    >
                        <div>
                            <Label :for="`appeal-notes-${appeal.id}`">
                                Catatan Keputusan Keberatan *
                            </Label>
                            <textarea
                                :id="`appeal-notes-${appeal.id}`"
                                v-model="decideForm.resolution_notes"
                                class="mt-1 flex min-h-20 w-full rounded-lg border border-input bg-white px-4 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                                placeholder="Tuliskan pertimbangan pengabulan atau penolakan keberatan..."
                                rows="2"
                            />
                            <p
                                v-if="
                                    selectedAppeal?.id === appeal.id &&
                                    decideForm.errors.resolution_notes
                                "
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ decideForm.errors.resolution_notes }}
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <Button
                                :disabled="decideForm.processing"
                                type="button"
                                @click="submitDecision(appeal, 'overturned')"
                            >
                                <CheckCircle2 class="size-4" />
                                Kabulkan Keberatan &amp; Pulihkan Beasiswa
                            </Button>
                            <Button
                                :disabled="decideForm.processing"
                                type="button"
                                variant="destructive"
                                @click="submitDecision(appeal, 'upheld')"
                            >
                                <XCircle class="size-4" />
                                Tolak Keberatan (Pertahankan Cut)
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <EvidencePreviewDialog
            :items="previewItems"
            :open="previewOpen"
            @update:open="previewOpen = $event"
        />
    </div>
</template>
