<script lang="ts" setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    CheckCircle2,
    ExternalLink,
    History,
    Medal,
    Pencil,
    RotateCcw,
    Send,
    XCircle,
} from '@lucide/vue';
import { computed, watch } from 'vue';
import ContributionActivityController from '@/actions/App/Http/Controllers/ContributionActivityController';
import EvidenceAttachmentGallery from '@/components/monev/EvidenceAttachmentGallery.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import type {
    ContributionFormType,
    EvidenceAttachmentItem,
} from '@/types/monev';
import type { ResourceRow } from '@/types/resource';

const props = defineProps<{
    open: boolean;
    row: ResourceRow | null;
    isStudent: boolean;
    canReview: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    edit: [row: ResourceRow];
}>();

const reviewForm = useForm({
    decision: 'approved' as 'approved' | 'revision_required' | 'rejected',
    notes: '',
});

watch(
    () => [props.open, props.row?.id] as const,
    () => {
        reviewForm.clearErrors();
        reviewForm.notes = '';
    },
);

const formType = computed<ContributionFormType>(
    () =>
        (props.row?.form_type as ContributionFormType | undefined) ??
        'participant_delegate',
);

const attachments = computed<EvidenceAttachmentItem[]>(() =>
    Array.isArray(props.row?.attachments)
        ? (props.row.attachments as EvidenceAttachmentItem[])
        : [],
);

const isEditable = computed(
    () =>
        props.isStudent &&
        props.row !== null &&
        Boolean(props.row.can_edit_row ?? false) &&
        (props.row.status === 'draft' ||
            props.row.status === 'revision_required' ||
            props.row.status === 'submitted'),
);

const isSubmittable = computed(
    () =>
        isEditable.value &&
        (props.row?.status === 'draft' ||
            props.row?.status === 'revision_required'),
);

function submitToReviewer(): void {
    if (!props.row) {
        return;
    }

    router.post(
        ContributionActivityController.submit(props.row.id).url,
        {},
        { preserveScroll: true },
    );
}

function submitReview(
    decision: 'approved' | 'revision_required' | 'rejected',
): void {
    if (!props.row) {
        return;
    }

    reviewForm.decision = decision;
    reviewForm.post(ContributionActivityController.review(props.row.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            reviewForm.reset('notes');
        },
    });
}
</script>

<template>
    <Sheet :open="open" @update:open="emit('update:open', $event)">
        <SheetContent class="w-full overflow-y-auto sm:max-w-2xl">
            <template v-if="row">
                <SheetHeader class="border-b border-border pr-8 pb-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge variant="outline">
                            {{ row.form_type_label ?? row.category_name }}
                        </Badge>
                        <Badge variant="secondary">
                            {{ row.status_label }}
                        </Badge>
                    </div>
                    <SheetTitle class="mt-1 text-lg">
                        {{ row.title }}
                    </SheetTitle>
                    <SheetDescription>
                        {{ row.student_name }} ({{ row.student_nim }}) &middot;
                        {{ row.period_name }}
                    </SheetDescription>
                </SheetHeader>

                <div class="space-y-5 px-4 py-4 text-sm">
                    <div
                        class="grid gap-4 rounded-lg border border-border bg-muted/20 p-3.5 sm:grid-cols-2"
                    >
                        <div>
                            <p class="text-xs text-muted-foreground">
                                {{
                                    formType === 'organization'
                                        ? 'Masa Mulai Jabatan'
                                        : formType === 'achievement'
                                          ? 'Tanggal Perlombaan'
                                          : 'Waktu Mulai'
                                }}
                            </p>
                            <p class="font-medium">
                                {{
                                    row.started_at_display ?? row.activity_date
                                }}
                            </p>
                        </div>

                        <div v-if="row.ended_at_display">
                            <p class="text-xs text-muted-foreground">Selesai</p>
                            <p class="font-medium">
                                {{ row.ended_at_display }}
                            </p>
                        </div>

                        <div v-if="formType === 'organization'">
                            <p class="text-xs text-muted-foreground">
                                Masa Akhir Jabatan
                            </p>
                            <p class="font-medium">
                                {{
                                    row.membership_ended_at_display ??
                                    'Masih menjabat / Opsional'
                                }}
                            </p>
                        </div>

                        <div v-if="row.location">
                            <p class="text-xs text-muted-foreground">Lokasi</p>
                            <p class="font-medium">{{ row.location }}</p>
                        </div>

                        <div v-if="row.platform">
                            <p class="text-xs text-muted-foreground">
                                Platform
                            </p>
                            <p class="font-medium">{{ row.platform }}</p>
                        </div>

                        <div v-if="row.role_in_activity">
                            <p class="text-xs text-muted-foreground">
                                {{
                                    formType === 'organization'
                                        ? 'Jabatan'
                                        : 'Peran'
                                }}
                            </p>
                            <p class="font-medium">
                                {{ row.role_in_activity }}
                            </p>
                        </div>

                        <div v-if="row.organizer">
                            <p class="text-xs text-muted-foreground">
                                {{
                                    formType === 'organization'
                                        ? 'Nama Organisasi'
                                        : 'Penyelenggara'
                                }}
                            </p>
                            <p class="font-medium">{{ row.organizer }}</p>
                        </div>

                        <div v-if="row.decree_number">
                            <p class="text-xs text-muted-foreground">No. SK</p>
                            <p class="font-medium">{{ row.decree_number }}</p>
                        </div>
                    </div>

                    <div v-if="row.description">
                        <p class="text-xs font-medium text-muted-foreground">
                            Deskripsi
                        </p>
                        <p class="mt-1 whitespace-pre-line">
                            {{ row.description }}
                        </p>
                    </div>

                    <div v-if="row.output_result">
                        <p class="text-xs font-medium text-muted-foreground">
                            Output Kegiatan
                        </p>
                        <p class="mt-1 whitespace-pre-line">
                            {{ row.output_result }}
                        </p>
                    </div>

                    <div v-if="row.jobdesk">
                        <p class="text-xs font-medium text-muted-foreground">
                            {{
                                formType === 'organization'
                                    ? 'Jobdesk Jabatan'
                                    : 'Jobdesk Acara'
                            }}
                        </p>
                        <p class="mt-1 whitespace-pre-line">
                            {{ row.jobdesk }}
                        </p>
                    </div>

                    <div
                        v-if="row.is_achievement"
                        class="rounded-lg border border-border bg-muted/20 p-3.5"
                    >
                        <p class="mb-2 flex items-center gap-1.5 font-semibold">
                            <Medal class="size-4 text-primary" />
                            Detail Prestasi
                        </p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <p class="text-xs text-muted-foreground">
                                    Tingkat
                                </p>
                                <p class="font-medium">
                                    {{ row.achievement_level_name ?? '—' }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-muted-foreground">
                                    Juara
                                </p>
                                <p class="font-medium">
                                    {{
                                        row.competition_rank ??
                                        row.achievement_type_name ??
                                        '—'
                                    }}
                                </p>
                            </div>
                            <div v-if="row.field_of_achievement">
                                <p class="text-xs text-muted-foreground">
                                    Bidang
                                </p>
                                <p class="font-medium">
                                    {{ row.field_of_achievement }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <EvidenceAttachmentGallery
                        :attachments="attachments"
                        :compact="true"
                        label="Dokumentasi Terlampir"
                    />

                    <div
                        v-if="row.evidence_url"
                        class="flex flex-wrap gap-4 border-t border-border pt-3"
                    >
                        <a
                            :href="String(row.evidence_url)"
                            class="inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline"
                            rel="noopener noreferrer"
                            target="_blank"
                        >
                            <ExternalLink class="size-4" />
                            {{
                                formType === 'digital_content'
                                    ? 'Buka Link Publish'
                                    : 'Buka Link Pendukung'
                            }}
                        </a>
                    </div>

                    <div
                        v-if="row.reviewer_notes"
                        class="rounded-lg border border-border bg-muted/20 p-3"
                    >
                        <p class="text-xs font-medium text-muted-foreground">
                            Catatan Terakhir ({{
                                row.reviewer_name ?? 'Reviewer'
                            }})
                        </p>
                        <p class="mt-1 whitespace-pre-line">
                            {{ row.reviewer_notes }}
                        </p>
                    </div>

                    <div
                        v-if="canReview && row.status === 'submitted'"
                        class="space-y-3 rounded-lg border border-border bg-card p-4"
                    >
                        <p class="text-sm font-semibold">
                            Validasi Kepala Kampus
                        </p>

                        <div>
                            <Label for="preview-contrib-review-notes">
                                Catatan Reviewer
                            </Label>
                            <textarea
                                id="preview-contrib-review-notes"
                                v-model="reviewForm.notes"
                                class="mt-1 flex min-h-20 w-full rounded-lg border border-input bg-white px-3.5 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                                placeholder="Wajib diisi jika meminta revisi atau menolak laporan..."
                                rows="3"
                            />
                            <p
                                v-if="reviewForm.errors.notes"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ reviewForm.errors.notes }}
                            </p>
                            <p
                                v-if="reviewForm.errors.decision"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ reviewForm.errors.decision }}
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <Button
                                :disabled="reviewForm.processing"
                                size="sm"
                                type="button"
                                @click="submitReview('approved')"
                            >
                                <CheckCircle2 class="size-4" /> Setujui
                            </Button>
                            <Button
                                :disabled="reviewForm.processing"
                                size="sm"
                                type="button"
                                variant="outline"
                                @click="submitReview('revision_required')"
                            >
                                <RotateCcw class="size-4" /> Minta Revisi
                            </Button>
                            <Button
                                :disabled="reviewForm.processing"
                                size="sm"
                                type="button"
                                variant="destructive"
                                @click="submitReview('rejected')"
                            >
                                <XCircle class="size-4" /> Tolak
                            </Button>
                        </div>
                    </div>
                </div>

                <SheetFooter
                    class="flex-row flex-wrap items-center justify-between gap-2 border-t border-border pt-4"
                >
                    <Button as-child size="sm" variant="ghost">
                        <Link
                            :href="
                                ContributionActivityController.show(row.id).url
                            "
                        >
                            <History class="size-4" /> Lihat Histori Lengkap
                        </Link>
                    </Button>

                    <div v-if="isEditable" class="flex flex-wrap gap-2">
                        <Button
                            size="sm"
                            type="button"
                            variant="outline"
                            @click="emit('edit', row)"
                        >
                            <Pencil class="size-4" /> Ubah
                        </Button>
                        <Button
                            v-if="isSubmittable"
                            size="sm"
                            type="button"
                            @click="submitToReviewer"
                        >
                            <Send class="size-4" /> Kirim untuk Review
                        </Button>
                    </div>
                </SheetFooter>
            </template>
        </SheetContent>
    </Sheet>
</template>
