<script lang="ts" setup>
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import InternshipLogController from '@/actions/App/Http/Controllers/InternshipLogController';
import MultiImageUploader from '@/components/monev/MultiImageUploader.vue';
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
import {
    firstIndexedFieldError,
    notifyFormValidationErrors,
} from '@/lib/inertiaErrors';
import type {
    EvidenceAttachmentItem,
    InternshipAssignmentOption,
} from '@/types/monev';
import type { ResourceRow } from '@/types/resource';

const props = defineProps<{
    open: boolean;
    editingRow: ResourceRow | null;
    assignmentOptions: InternshipAssignmentOption[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const textareaClass =
    'flex min-h-24 w-full rounded-lg border border-input bg-white px-4 py-2.5 text-sm shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-input/30';

const page = usePage();
const serverErrors = computed(
    () => (page.props.errors ?? {}) as Record<string, string | undefined>,
);

const isEditing = computed(() => props.editingRow !== null);
const existingAttachments = ref<EvidenceAttachmentItem[]>([]);
const formElement = ref<HTMLFormElement | null>(null);

const form = useForm({
    internship_assignment_id: '',
    title: '',
    started_at: '',
    ended_at: '',
    work_description: '',
    evidence_url: '',
    attachments: [] as File[],
    removed_attachment_ids: [] as number[],
    submit_now: false,
    auto_draft: false,
});

watch(
    () => [props.open, props.editingRow] as const,
    ([isOpen, row]) => {
        if (!isOpen) {
            return;
        }

        form.clearErrors();

        if (row !== null) {
            form.internship_assignment_id = String(
                row.internship_assignment_id ?? '',
            );
            form.title = String(row.title ?? '');
            form.started_at = String(row.started_at_input ?? '');
            form.ended_at = String(row.ended_at_input ?? '');
            form.work_description = String(row.work_description ?? '');
            form.evidence_url = String(row.evidence_url ?? '');
            form.attachments = [];
            form.removed_attachment_ids = [];
            form.submit_now = false;
            form.auto_draft = false;
            existingAttachments.value = Array.isArray(row.attachments)
                ? (row.attachments as EvidenceAttachmentItem[])
                : [];
        } else {
            const firstAssignment = props.assignmentOptions[0];
            form.internship_assignment_id = firstAssignment
                ? String(firstAssignment.value)
                : '';
            form.title = '';
            form.started_at = '';
            form.ended_at = '';
            form.work_description = '';
            form.evidence_url = '';
            form.attachments = [];
            form.removed_attachment_ids = [];
            form.submit_now = false;
            form.auto_draft = false;
            existingAttachments.value = [];
        }

        form.defaults();
    },
);

function handleAssignmentChange(val: unknown): void {
    form.internship_assignment_id = String(val ?? '');
}

function hasAutoDraftableContent(): boolean {
    if (props.editingRow !== null) {
        return (
            form.isDirty ||
            form.attachments.length > 0 ||
            form.removed_attachment_ids.length > 0
        );
    }

    if (!form.internship_assignment_id) {
        return false;
    }

    return (
        [
            form.title,
            form.started_at,
            form.ended_at,
            form.work_description,
            form.evidence_url,
        ].some((val) => val.trim() !== '') || form.attachments.length > 0
    );
}

function handleOpenChange(nextOpen: boolean): void {
    if (nextOpen) {
        emit('update:open', true);

        return;
    }

    if (form.processing) {
        return;
    }

    if (hasAutoDraftableContent()) {
        submitForm(false, true);

        return;
    }

    emit('update:open', false);
}

function submitForm(submitNow: boolean, autoDraft = false): void {
    if (submitNow && formElement.value && !formElement.value.reportValidity()) {
        return;
    }

    form.submit_now = submitNow;
    form.auto_draft = !submitNow && autoDraft;

    const targetUrl =
        props.editingRow !== null
            ? InternshipLogController.update(props.editingRow.id).url
            : InternshipLogController.store().url;

    form.transform((data) => {
        const base = {
            ...data,
            internship_assignment_id: Number(data.internship_assignment_id),
            evidence_url: data.evidence_url || null,
        };

        return props.editingRow !== null ? { ...base, _method: 'put' } : base;
    }).post(targetUrl, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            emit('update:open', false);
        },
        onError: (errors) => {
            if (autoDraft) {
                emit('update:open', false);

                return;
            }

            notifyFormValidationErrors(errors);
        },
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="handleOpenChange">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>
                    {{
                        isEditing
                            ? 'Ubah Logbook Magang'
                            : 'Tambah Logbook Magang'
                    }}
                </DialogTitle>
                <DialogDescription>
                    Isi detail kegiatan magang beserta waktu pelaksanaan,
                    deskripsi, lampiran dokumentasi, dan link pendukung.
                </DialogDescription>
            </DialogHeader>

            <form
                ref="formElement"
                class="space-y-4 py-2"
                @submit.prevent="submitForm(false)"
            >
                <div>
                    <Label for="log-assignment">Penempatan Magang *</Label>
                    <Select
                        :model-value="form.internship_assignment_id"
                        @update:model-value="handleAssignmentChange"
                    >
                        <SelectTrigger
                            id="log-assignment"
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
                        v-if="form.errors.internship_assignment_id"
                        class="mt-1 text-xs text-destructive"
                    >
                        {{ form.errors.internship_assignment_id }}
                    </p>
                </div>

                <div>
                    <Label for="log-title">Nama Kegiatan / Aktivitas *</Label>
                    <Input
                        id="log-title"
                        v-model="form.title"
                        class="mt-1 bg-white dark:bg-input/30"
                        placeholder="Contoh: Penyusunan materi konten atau koordinasi acara..."
                        required
                    />
                    <p
                        v-if="form.errors.title"
                        class="mt-1 text-xs text-destructive"
                    >
                        {{ form.errors.title }}
                    </p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <Label for="log-started-at">Mulai *</Label>
                        <Input
                            id="log-started-at"
                            v-model="form.started_at"
                            class="mt-1 bg-white dark:bg-input/30"
                            required
                            type="datetime-local"
                        />
                        <p
                            v-if="form.errors.started_at"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ form.errors.started_at }}
                        </p>
                    </div>

                    <div>
                        <Label for="log-ended-at">Selesai *</Label>
                        <Input
                            id="log-ended-at"
                            v-model="form.ended_at"
                            class="mt-1 bg-white dark:bg-input/30"
                            required
                            type="datetime-local"
                        />
                        <p
                            v-if="form.errors.ended_at"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ form.errors.ended_at }}
                        </p>
                    </div>
                </div>

                <div>
                    <Label for="log-description">Deskripsi *</Label>
                    <textarea
                        id="log-description"
                        v-model="form.work_description"
                        :class="[textareaClass, 'mt-1']"
                        placeholder="Jelaskan rincian aktivitas atau pekerjaan yang dilakukan..."
                        required
                        rows="4"
                    />
                    <p
                        v-if="form.errors.work_description"
                        class="mt-1 text-xs text-destructive"
                    >
                        {{ form.errors.work_description }}
                    </p>
                </div>

                <MultiImageUploader
                    v-model="form.attachments"
                    v-model:removed-ids="form.removed_attachment_ids"
                    :error="
                        firstIndexedFieldError(
                            'attachments',
                            form.errors,
                            serverErrors,
                        )
                    "
                    :existing="existingAttachments"
                    :multiple="true"
                    input-id="log-attachments"
                    label="Lampiran Dokumentasi"
                />

                <div>
                    <Label for="log-url">Link Pendukung (Opsional)</Label>
                    <Input
                        id="log-url"
                        v-model="form.evidence_url"
                        class="mt-1 bg-white dark:bg-input/30"
                        placeholder="https://..."
                        type="url"
                    />
                    <p
                        v-if="form.errors.evidence_url"
                        class="mt-1 text-xs text-destructive"
                    >
                        {{ form.errors.evidence_url }}
                    </p>
                </div>

                <DialogFooter class="gap-2 pt-2">
                    <Button
                        :disabled="form.processing"
                        type="button"
                        variant="outline"
                        @click="handleOpenChange(false)"
                    >
                        Batal
                    </Button>
                    <Button
                        :disabled="form.processing"
                        type="submit"
                        variant="secondary"
                    >
                        Simpan Draft
                    </Button>
                    <Button
                        :disabled="form.processing"
                        type="button"
                        @click="submitForm(true)"
                    >
                        Simpan &amp; Ajukan ke PIC
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
