<script lang="ts" setup>
import { useForm } from '@inertiajs/vue3';
import {
    CheckCircle2,
    ExternalLink,
    History,
    Medal,
    RotateCcw,
    Send,
    XCircle,
} from '@lucide/vue';
import ContributionActivityController from '@/actions/App/Http/Controllers/ContributionActivityController';
import EvidenceAttachmentGallery from '@/components/monev/EvidenceAttachmentGallery.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import type {
    ContributionFormType,
    EvidenceAttachmentItem,
    ReviewHistoryEntry,
} from '@/types/monev';
import type { ResourceRow } from '@/types/resource';

const props = defineProps<{
    item: ResourceRow;
    isStudent: boolean;
    canReview: boolean;
    form_type: ContributionFormType;
    form_type_label: string;
    started_at_display: string;
    ended_at_display: string | null;
    membership_ended_at_display: string | null;
    attachments: EvidenceAttachmentItem[];
    reviews: ReviewHistoryEntry[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Kontribusi Kampus',
                href: ContributionActivityController.index().url,
            },
            { title: 'Detail Kontribusi' },
        ],
    },
});

const reviewForm = useForm({
    decision: 'approved',
    notes: '',
});

const submitForm = useForm({});

function submitReview(
    decision: 'approved' | 'revision_required' | 'rejected',
): void {
    reviewForm.decision = decision;
    reviewForm.post(ContributionActivityController.review(props.item.id).url, {
        preserveScroll: true,
        onSuccess: () => reviewForm.reset('notes'),
    });
}

function submitToReviewer(): void {
    submitForm.post(ContributionActivityController.submit(props.item.id).url, {
        preserveScroll: true,
    });
}
</script>

<template>
    <div class="flex flex-col gap-6 px-4 pb-6 md:px-6">
        <div
            v-if="
                isStudent &&
                Boolean(item.can_edit_row ?? false) &&
                (item.status === 'draft' || item.status === 'revision_required')
            "
            class="flex items-center justify-end gap-3"
        >
            <Button
                :disabled="submitForm.processing"
                size="sm"
                @click="submitToReviewer"
            >
                <Send class="size-4" /> Kirim untuk Review
            </Button>
        </div>

        <Card>
            <CardHeader>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <CardTitle class="text-xl">{{ item.title }}</CardTitle>
                        <CardDescription class="mt-1">
                            {{ item.student_name }} ({{ item.student_nim }})
                            &middot; {{ form_type_label }} &middot;
                            {{ item.period_name }}
                        </CardDescription>
                    </div>
                    <Badge variant="secondary">{{ item.status_label }}</Badge>
                </div>
            </CardHeader>
            <CardContent class="space-y-4 text-sm">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <p class="text-xs text-muted-foreground">
                            {{
                                form_type === 'organization'
                                    ? 'Masa Mulai Jabatan'
                                    : form_type === 'achievement'
                                      ? 'Tanggal Perlombaan'
                                      : 'Waktu Mulai'
                            }}
                        </p>
                        <p class="font-medium">{{ started_at_display }}</p>
                    </div>

                    <div v-if="ended_at_display">
                        <p class="text-xs text-muted-foreground">Selesai</p>
                        <p class="font-medium">{{ ended_at_display }}</p>
                    </div>

                    <div v-if="form_type === 'organization'">
                        <p class="text-xs text-muted-foreground">
                            Masa Akhir Jabatan
                        </p>
                        <p class="font-medium">
                            {{
                                membership_ended_at_display ??
                                'Masih menjabat / Opsional'
                            }}
                        </p>
                    </div>

                    <div v-if="item.location">
                        <p class="text-xs text-muted-foreground">Lokasi</p>
                        <p class="font-medium">{{ item.location }}</p>
                    </div>

                    <div v-if="item.platform">
                        <p class="text-xs text-muted-foreground">Platform</p>
                        <p class="font-medium">{{ item.platform }}</p>
                    </div>

                    <div v-if="item.role_in_activity">
                        <p class="text-xs text-muted-foreground">
                            {{
                                form_type === 'organization'
                                    ? 'Jabatan'
                                    : 'Peran'
                            }}
                        </p>
                        <p class="font-medium">{{ item.role_in_activity }}</p>
                    </div>

                    <div v-if="item.organizer">
                        <p class="text-xs text-muted-foreground">
                            {{
                                form_type === 'organization'
                                    ? 'Nama Organisasi'
                                    : 'Penyelenggara'
                            }}
                        </p>
                        <p class="font-medium">{{ item.organizer }}</p>
                    </div>

                    <div v-if="item.decree_number">
                        <p class="text-xs text-muted-foreground">No. SK</p>
                        <p class="font-medium">{{ item.decree_number }}</p>
                    </div>
                </div>

                <div v-if="item.description">
                    <p class="text-xs text-muted-foreground">Deskripsi</p>
                    <p class="mt-1 whitespace-pre-line">
                        {{ item.description }}
                    </p>
                </div>

                <div v-if="item.output_result">
                    <p class="text-xs text-muted-foreground">Output Kegiatan</p>
                    <p class="mt-1 whitespace-pre-line">
                        {{ item.output_result }}
                    </p>
                </div>

                <div v-if="item.jobdesk">
                    <p class="text-xs text-muted-foreground">
                        {{
                            form_type === 'organization'
                                ? 'Jobdesk Jabatan'
                                : 'Jobdesk Acara'
                        }}
                    </p>
                    <p class="mt-1 whitespace-pre-line">{{ item.jobdesk }}</p>
                </div>

                <div
                    v-if="item.is_achievement"
                    class="rounded-lg border border-border bg-muted/20 p-4"
                >
                    <p class="mb-2 flex items-center gap-1.5 font-semibold">
                        <Medal class="size-4 text-primary" />
                        Detail Prestasi
                    </p>
                    <div class="grid gap-3 sm:grid-cols-4">
                        <div>
                            <p class="text-xs text-muted-foreground">Tingkat</p>
                            <p class="font-medium">
                                {{ item.achievement_level_name ?? '—' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">Juara</p>
                            <p class="font-medium">
                                {{
                                    item.competition_rank ??
                                    item.achievement_type_name ??
                                    '—'
                                }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">Bidang</p>
                            <p class="font-medium">
                                {{ item.field_of_achievement ?? '—' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">
                                Tanggal Prestasi
                            </p>
                            <p class="font-medium">
                                {{ item.award_date ?? '—' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- General Multiple Attachments -->
                <EvidenceAttachmentGallery
                    :attachments="attachments"
                    class="pt-2"
                    label="Dokumentasi Terlampir"
                />

                <div v-if="item.evidence_url" class="flex flex-wrap gap-3 pt-2">
                    <a
                        :href="String(item.evidence_url)"
                        class="inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline"
                        rel="noopener noreferrer"
                        target="_blank"
                    >
                        <ExternalLink class="size-4" />
                        {{
                            form_type === 'digital_content'
                                ? 'Buka Link Publish'
                                : 'Buka Tautan Bukti'
                        }}
                    </a>
                </div>
            </CardContent>
        </Card>

        <Card v-if="canReview && item.status === 'submitted'">
            <CardHeader>
                <CardTitle class="text-base">
                    Validasi Kepala Kampus
                </CardTitle>
                <CardDescription>
                    Keputusan akan dicatat dalam histori review dan mengirim
                    notifikasi kepada mahasiswa.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div>
                    <Label for="review-notes">Catatan Reviewer</Label>
                    <textarea
                        id="review-notes"
                        v-model="reviewForm.notes"
                        class="mt-1 flex min-h-24 w-full rounded-lg border border-input bg-white px-4 py-2.5 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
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
                        type="button"
                        @click="submitReview('approved')"
                    >
                        <CheckCircle2 class="size-4" /> Setujui
                    </Button>
                    <Button
                        :disabled="reviewForm.processing"
                        type="button"
                        variant="outline"
                        @click="submitReview('revision_required')"
                    >
                        <RotateCcw class="size-4" /> Minta Revisi
                    </Button>
                    <Button
                        :disabled="reviewForm.processing"
                        type="button"
                        variant="destructive"
                        @click="submitReview('rejected')"
                    >
                        <XCircle class="size-4" /> Tolak
                    </Button>
                </div>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle class="flex items-center gap-2 text-base">
                    <History class="size-4.5 text-muted-foreground" />
                    Histori Review &amp; Perubahan Status
                </CardTitle>
            </CardHeader>
            <CardContent>
                <p
                    v-if="reviews.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    Belum ada histori review.
                </p>
                <div v-else class="space-y-3">
                    <div
                        v-for="rev in reviews"
                        :key="rev.id"
                        class="rounded-lg border border-border p-3 text-sm"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <span class="font-medium">{{ rev.reviewer }}</span>
                            <span class="text-xs text-muted-foreground">{{
                                rev.created_at
                            }}</span>
                        </div>
                        <p class="mt-1 text-xs text-muted-foreground">
                            {{ rev.from_status }} &rarr;
                            <span class="font-semibold text-foreground">{{
                                rev.to_status
                            }}</span>
                        </p>
                        <p v-if="rev.notes" class="mt-1.5">{{ rev.notes }}</p>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
