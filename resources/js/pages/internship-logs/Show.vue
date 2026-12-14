<script lang="ts" setup>
import { Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CheckCircle2,
    ExternalLink,
    History,
    RotateCcw,
    Send,
    XCircle,
} from '@lucide/vue';
import InternshipLogController from '@/actions/App/Http/Controllers/InternshipLogController';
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
import type { EvidenceAttachmentItem, ReviewHistoryEntry } from '@/types/monev';
import type { ResourceRow } from '@/types/resource';

const props = defineProps<{
    item: ResourceRow;
    isStudent: boolean;
    canReview: boolean;
    started_at_display: string;
    ended_at_display: string | null;
    attachments: EvidenceAttachmentItem[];
    reviews: ReviewHistoryEntry[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Logbook Magang',
                href: InternshipLogController.index().url,
            },
            { title: 'Detail Logbook' },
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
    reviewForm.post(InternshipLogController.review(props.item.id).url, {
        preserveScroll: true,
        onSuccess: () => reviewForm.reset('notes'),
    });
}

function submitToPic(): void {
    submitForm.post(InternshipLogController.submit(props.item.id).url, {
        preserveScroll: true,
    });
}
</script>

<template>
    <div class="flex flex-col gap-6 px-4 pb-6 md:px-6">
        <div class="flex items-center justify-between gap-3">
            <Button as-child size="sm" variant="ghost">
                <Link :href="InternshipLogController.index().url">
                    <ArrowLeft class="size-4" /> Kembali ke Logbook
                </Link>
            </Button>

            <Button
                v-if="
                    isStudent &&
                    Boolean(item.can_edit_row ?? false) &&
                    (item.status === 'draft' ||
                        item.status === 'revision_required')
                "
                :disabled="submitForm.processing"
                size="sm"
                @click="submitToPic"
            >
                <Send class="size-4" /> Kirim ke Mentor Magang
            </Button>
        </div>

        <Card>
            <CardHeader>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <CardTitle class="text-xl">{{ item.title }}</CardTitle>
                        <CardDescription class="mt-1">
                            {{ item.student_name }} ({{ item.student_nim }})
                            &middot; {{ item.partner_name }}
                        </CardDescription>
                    </div>
                    <div class="flex items-center gap-2">
                        <Badge variant="secondary">{{
                            item.status_label
                        }}</Badge>
                    </div>
                </div>
            </CardHeader>
            <CardContent class="space-y-4 text-sm">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <p class="text-xs text-muted-foreground">Mulai</p>
                        <p class="font-medium">{{ started_at_display }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-muted-foreground">Selesai</p>
                        <p class="font-medium">
                            {{ ended_at_display ?? '—' }}
                        </p>
                    </div>
                </div>

                <div>
                    <p class="text-xs text-muted-foreground">Deskripsi</p>
                    <p class="mt-1 whitespace-pre-line">
                        {{ item.work_description }}
                    </p>
                </div>

                <EvidenceAttachmentGallery
                    :attachments="attachments"
                    class="pt-2"
                    label="Lampiran Dokumentasi"
                />

                <div v-if="item.evidence_url" class="flex flex-wrap gap-3 pt-2">
                    <a
                        :href="String(item.evidence_url)"
                        class="inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline"
                        rel="noopener noreferrer"
                        target="_blank"
                    >
                        <ExternalLink class="size-4" />
                        Buka Link Pendukung
                    </a>
                </div>
            </CardContent>
        </Card>

        <Card v-if="canReview && item.status === 'submitted'">
            <CardHeader>
                <CardTitle class="text-base">Validasi Mentor Magang</CardTitle>
                <CardDescription>
                    Hanya mentor pembimbing penempatan ini yang dapat
                    memvalidasi logbook.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div>
                    <Label for="log-review-notes">Catatan Mentor</Label>
                    <textarea
                        id="log-review-notes"
                        v-model="reviewForm.notes"
                        class="mt-1 flex min-h-24 w-full rounded-lg border border-input bg-white px-4 py-2.5 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                        placeholder="Wajib diisi jika meminta revisi atau menolak..."
                        rows="3"
                    />
                    <p
                        v-if="reviewForm.errors.notes"
                        class="mt-1 text-xs text-destructive"
                    >
                        {{ reviewForm.errors.notes }}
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
                    Histori Review Logbook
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
