<script lang="ts" setup>
import { router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeftRight,
    Building2,
    Calendar,
    Clock,
    Pencil,
    Plus,
    Send,
    UserCheck,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import InternshipLogController from '@/actions/App/Http/Controllers/InternshipLogController';
import InternshipTransferController from '@/actions/App/Http/Controllers/InternshipTransferController';
import AppTooltip from '@/components/AppTooltip.vue';
import InputError from '@/components/InputError.vue';
import InternshipLogFormDialog from '@/components/monev/InternshipLogFormDialog.vue';
import InternshipLogPreviewSheet from '@/components/monev/InternshipLogPreviewSheet.vue';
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
import { badgeClasses } from '@/lib/badgeColors';
import type {
    InternshipAssignmentOption,
    StudentActivePlacementCard,
} from '@/types/monev';
import type {
    ColumnConfig,
    FieldOption,
    Paginator,
    ResourceRow,
} from '@/types/resource';

const props = defineProps<{
    items: Paginator<ResourceRow>;
    filters: { search: string };
    isStudent: boolean;
    canCreate?: boolean;
    submissionWindowNotice?: string | null;
    canReview: boolean;
    assignmentOptions: InternshipAssignmentOption[];
    activePlacements?: StudentActivePlacementCard[];
    programOptions?: FieldOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Logbook Magang',
                href: InternshipLogController.index().url,
            },
        ],
    },
});

const columns: ColumnConfig[] = [
    { key: 'started_at_display', label: 'Waktu', sortable: true },
    {
        key: 'title',
        label: 'Nama Kegiatan / Aktivitas',
        sortable: true,
        width: 'grow',
    },
    { key: 'student_name', label: 'Mahasiswa', showFrom: 'lg' },
    { key: 'partner_name', label: 'Mitra', showFrom: 'xl' },
    {
        key: 'status_label',
        label: 'Status',
        type: 'badge',
        colorKey: 'status_color',
    },
];

const formDialogOpen = ref(false);
const editingRow = ref<ResourceRow | null>(null);
const previewOpen = ref(false);
const previewRowId = ref<number | null>(null);

const transferDialogOpen = ref(false);
const selectedPlacement = ref<StudentActivePlacementCard | null>(null);
const transferForm = useForm({
    internship_assignment_id: 0,
    to_internship_program_id: '',
    effective_date: new Date().toISOString().slice(0, 10),
    reason: '',
});

const previewRow = computed<ResourceRow | null>(() => {
    if (previewRowId.value === null) {
        return null;
    }

    return (
        props.items.data.find((row) => row.id === previewRowId.value) ?? null
    );
});

function openCreateDialog(): void {
    editingRow.value = null;
    formDialogOpen.value = true;
}

function openEditDialog(row: ResourceRow): void {
    previewOpen.value = false;
    editingRow.value = row;
    formDialogOpen.value = true;
}

function openPreviewSheet(row: ResourceRow): void {
    previewRowId.value = row.id;
    previewOpen.value = true;
}

function submitLog(id: number): void {
    router.post(InternshipLogController.submit(id).url);
}

function openTransferDialog(placement: StudentActivePlacementCard): void {
    selectedPlacement.value = placement;
    transferForm.clearErrors();
    transferForm.internship_assignment_id = placement.id;
    transferForm.to_internship_program_id = String(placement.program_id);
    transferForm.effective_date = new Date().toISOString().slice(0, 10);
    transferForm.reason = '';
    transferDialogOpen.value = true;
}

function submitTransferRequest(): void {
    transferForm
        .transform((data) => ({
            ...data,
            to_internship_program_id: data.to_internship_program_id
                ? Number(data.to_internship_program_id)
                : null,
        }))
        .post(InternshipTransferController.store().url, {
            preserveScroll: true,
            onSuccess: () => {
                transferDialogOpen.value = false;
                transferForm.reset('reason');
            },
        });
}
</script>

<template>
    <div class="flex flex-col gap-5">
        <SubmissionWindowBanner
            v-if="isStudent && !canCreate && submissionWindowNotice"
            :message="submissionWindowNotice"
        />

        <div
            v-if="isStudent && (activePlacements ?? []).length > 0"
            class="grid gap-4 px-4 md:grid-cols-2 md:px-6"
        >
            <div
                v-for="placement in activePlacements ?? []"
                :key="placement.id"
                class="flex flex-col justify-between gap-4 rounded-2xl border border-border bg-card p-5 shadow-card"
            >
                <div class="space-y-3">
                    <div
                        class="flex flex-wrap items-start justify-between gap-2"
                    >
                        <div class="min-w-0 space-y-1">
                            <p
                                class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                Posisi Magang / Empowering Anda
                            </p>
                            <h3
                                class="flex items-center gap-2 text-base font-semibold text-foreground"
                            >
                                <Building2
                                    class="size-4 shrink-0 text-primary"
                                />
                                {{ placement.partner_name }}
                            </h3>
                            <p class="text-xs text-muted-foreground">
                                {{ placement.program_name }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                :class="badgeClasses(placement.status_color)"
                                class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                            >
                                {{ placement.status_label }}
                            </span>
                        </div>
                    </div>

                    <div
                        class="grid gap-2 rounded-xl border border-border bg-muted/30 p-3 text-xs sm:grid-cols-2"
                    >
                        <div class="flex items-center gap-1.5">
                            <UserCheck
                                class="size-3.5 shrink-0 text-muted-foreground"
                            />
                            <span class="truncate">
                                <strong>Mentor Magang:</strong>
                                {{ placement.mentor_name }}
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <Calendar
                                class="size-3.5 shrink-0 text-muted-foreground"
                            />
                            <span class="truncate">
                                {{ placement.starts_at_display }} –
                                {{ placement.ends_at_display }}
                            </span>
                        </div>
                    </div>

                    <div
                        v-if="placement.pending_transfer"
                        class="flex items-start gap-2 rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 text-xs"
                    >
                        <Clock
                            class="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400"
                        />
                        <div class="space-y-0.5">
                            <p class="font-semibold text-foreground">
                                Pengajuan Pindah Menunggu Persetujuan Admin
                            </p>
                            <p class="text-muted-foreground">
                                Tujuan:
                                <strong>{{
                                    placement.pending_transfer.to_program_name
                                }}</strong>
                                (efektif
                                {{
                                    placement.pending_transfer
                                        .effective_date_display
                                }})
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="placement.recent_transfers.length > 0"
                        class="space-y-1.5 pt-1 text-xs"
                    >
                        <p class="font-medium text-muted-foreground">
                            Riwayat Perpindahan Terakhir
                        </p>
                        <div
                            v-for="tr in placement.recent_transfers.slice(0, 2)"
                            :key="tr.id"
                            class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border px-2.5 py-1.5"
                        >
                            <span>
                                {{ tr.from_program_name }} &rarr;
                                <strong>{{ tr.to_program_name }}</strong>
                                ({{ tr.effective_date_display }})
                            </span>
                            <span
                                :class="badgeClasses(tr.status_color)"
                                class="rounded px-1.5 py-0.5 text-[10px] font-medium ring-1 ring-inset"
                            >
                                {{ tr.status_label }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2">
                    <Button
                        v-if="canCreate"
                        :disabled="placement.pending_transfer !== null"
                        size="sm"
                        type="button"
                        variant="outline"
                        @click="openTransferDialog(placement)"
                    >
                        <ArrowLeftRight class="size-3.5" />
                        {{
                            placement.pending_transfer !== null
                                ? 'Pengajuan Pindah Diproses'
                                : 'Ajukan Pindah Magang'
                        }}
                    </Button>
                </div>
            </div>
        </div>

        <ResourceIndex
            :columns="columns"
            :detail-route="(row) => InternshipLogController.show(row.id).url"
            :endpoint="InternshipLogController.index().url"
            :fields="[]"
            :filters="filters"
            :on-preview="openPreviewSheet"
            :readonly="!isStudent || !canCreate"
            :rows="items"
            :show-copy="false"
            :show-create="false"
            :show-edit="false"
            singular="Logbook"
            title=""
        >
            <template #toolbarActions>
                <Button
                    v-if="isStudent && canCreate"
                    class="h-10"
                    type="button"
                    @click="openCreateDialog"
                >
                    <Plus class="size-4" />
                    Tambah Logbook
                </Button>
            </template>

            <template #rowActions="{ row }">
                <template
                    v-if="
                        isStudent &&
                        Boolean(row.can_edit_row) &&
                        (row.status === 'draft' ||
                            row.status === 'revision_required' ||
                            row.status === 'submitted')
                    "
                >
                    <AppTooltip text="Ubah Logbook">
                        <Button
                            aria-label="Ubah Logbook"
                            size="icon-sm"
                            type="button"
                            variant="ghost"
                            @click="openEditDialog(row)"
                        >
                            <Pencil class="size-4" />
                        </Button>
                    </AppTooltip>
                    <AppTooltip
                        v-if="
                            row.status === 'draft' ||
                            row.status === 'revision_required'
                        "
                        text="Kirim ke Pembimbing"
                    >
                        <Button
                            aria-label="Kirim ke Pembimbing"
                            size="icon-sm"
                            type="button"
                            variant="ghost"
                            @click="submitLog(row.id)"
                        >
                            <Send class="size-4 text-primary" />
                        </Button>
                    </AppTooltip>
                </template>
            </template>
        </ResourceIndex>

        <InternshipLogFormDialog
            v-if="isStudent"
            v-model:open="formDialogOpen"
            :assignment-options="assignmentOptions"
            :editing-row="editingRow"
        />

        <InternshipLogPreviewSheet
            v-model:open="previewOpen"
            :can-review="canReview"
            :is-student="isStudent"
            :row="previewRow"
            @edit="openEditDialog"
        />

        <Dialog v-if="isStudent" v-model:open="transferDialogOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <ArrowLeftRight class="size-4.5 text-primary" />
                        Ajukan Pemindahan Magang
                    </DialogTitle>
                    <DialogDescription v-if="selectedPlacement">
                        Posisi saat ini:
                        <strong>{{ selectedPlacement.partner_name }}</strong>
                        ({{ selectedPlacement.program_name }}). Permohonan akan
                        ditinjau oleh Super Admin.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitTransferRequest">
                    <div>
                        <Label for="req-to-program">
                            Program / Mitra Tujuan *
                        </Label>
                        <Select v-model="transferForm.to_internship_program_id">
                            <SelectTrigger
                                id="req-to-program"
                                class="mt-1 bg-white dark:bg-input/30"
                            >
                                <SelectValue
                                    placeholder="Pilih program / mitra tujuan"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="opt in programOptions ?? []"
                                    :key="String(opt.value)"
                                    :value="String(opt.value)"
                                >
                                    {{ opt.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            :message="
                                transferForm.errors.to_internship_program_id
                            "
                            class="mt-1"
                        />
                    </div>

                    <div>
                        <Label for="req-effective-date">
                            Tanggal Efektif Diinginkan *
                        </Label>
                        <Input
                            id="req-effective-date"
                            v-model="transferForm.effective_date"
                            class="mt-1 bg-white dark:bg-input/30"
                            required
                            type="date"
                        />
                        <InputError
                            :message="transferForm.errors.effective_date"
                            class="mt-1"
                        />
                    </div>

                    <div>
                        <Label for="req-reason">Alasan Perpindahan *</Label>
                        <textarea
                            id="req-reason"
                            v-model="transferForm.reason"
                            class="mt-1 flex min-h-24 w-full rounded-lg border border-input bg-white px-4 py-2.5 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                            placeholder="Jelaskan alasan pengajuan perpindahan program/mitra..."
                            required
                            rows="3"
                        />
                        <InputError
                            :message="transferForm.errors.reason"
                            class="mt-1"
                        />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="transferDialogOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            :disabled="transferForm.processing"
                            type="submit"
                        >
                            <Send class="size-4" /> Kirim Pengajuan
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
