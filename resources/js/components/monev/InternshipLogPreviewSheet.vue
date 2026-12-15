<script lang="ts" setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    CheckCircle2,
    ExternalLink,
    History,
    Pencil,
    RotateCcw,
    Send,
    XCircle,
} from '@lucide/vue';
import { computed, watch } from 'vue';
import InternshipLogController from '@/actions/App/Http/Controllers/InternshipLogController';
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
import type { EvidenceAttachmentItem } from '@/types/monev';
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

function submitToPic(): void {
    if (!props.row) {
        return;
    }

    router.post(
        InternshipLogController.submit(props.row.id).url,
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
    reviewForm.post(InternshipLogController.review(props.row.id).url, {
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
                        <Badge variant="secondary">
                            {{ row.status_label }}
                        </Badge>
                    </div>
                    <SheetTitle class="mt-1 text-lg">
                        {{ row.title }}
                    </SheetTitle>
                    <SheetDescription>
                        {{ row.student_name }} ({{ row.student_nim }}) &middot;
                        {{ row.partner_name }}
                    </SheetDescription>
                </SheetHeader>

                <div class="space-y-5 px-4 py-4 text-sm">
                    <div
                        class="grid gap-4 rounded-lg border border-border bg-muted/20 p-3.5 sm:grid-cols-2"
                    >
                        <div>
                            <p class="text-xs text-muted-foreground">Mulai</p>
                            <p class="font-medium">
                                {{
                                    row.started_at_display ?? row.activity_date
                                }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-muted-foreground">Selesai</p>
                            <p class="font-medium">
                                {{ row.ended_at_display ?? '—' }}
                            </p>
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-muted-foreground">
                            Deskripsi
                        </p>
                        <p class="mt-1 whitespace-pre-line">
                            {{ row.work_description }}
                        </p>
                    </div>

                    <EvidenceAttachmentGallery
                        :attachments="attachments"
                        :compact="true"
                        label="Lampiran Dokumentasi"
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
                            Buka Link Pendukung
                        </a>
                    </div>

                    <div
                        v-if="row.reviewer_notes"
                        class="rounded-lg border border-border bg-muted/20 p-3"
                    >
                        <p class="text-xs font-medium text-muted-foreground">
                            Catatan Terakhir ({{ row.reviewer_name ?? 'PIC' }})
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
                            Validasi Mentor Magang
                        </p>
                        <div>
                            <Label for="preview-log-review-notes">
                                Catatan Mentor
                            </Label>
                            <textarea
                                id="preview-log-review-notes"
                                v-model="reviewForm.notes"
                                class="mt-1 flex min-h-20 w-full rounded-lg border border-input bg-white px-3.5 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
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
                        <Link :href="InternshipLogController.show(row.id).url">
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
                            @click="submitToPic"
                        >
                            <Send class="size-4" /> Kirim ke PIC
                        </Button>
                    </div>
                </SheetFooter>
            </template>
        </SheetContent>
    </Sheet>
</template>
