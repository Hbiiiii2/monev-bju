<script lang="ts" setup>
import { router, useForm } from '@inertiajs/vue3';
import { ArrowLeftRight, CheckCircle2, Plus, XCircle } from '@lucide/vue';
import { ref } from 'vue';
import InternshipTransferController from '@/actions/App/Http/Controllers/InternshipTransferController';
import InputError from '@/components/InputError.vue';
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
import type { InternshipTransferRow } from '@/types/monev';
import type { FieldOption } from '@/types/resource';

interface TransferAssignmentOption {
    value: number;
    label: string;
    current_program_id: number;
    current_mentor_user_id: number | null;
}

const props = defineProps<{
    transfers: InternshipTransferRow[];
    statusFilter: string;
    statusOptions: FieldOption[];
    canManage: boolean;
    counts: {
        all: number;
        pending: number;
        approved: number;
        rejected: number;
    };
    assignmentOptions: TransferAssignmentOption[];
    programOptions: FieldOption[];
    mentorOptions: FieldOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Pemindahan Magang',
                href: InternshipTransferController.index().url,
            },
        ],
    },
});

const directDialogOpen = ref(false);
const selectedTransferId = ref<number | null>(null);

const directForm = useForm({
    internship_assignment_id: '',
    to_internship_program_id: '',
    to_mentor_user_id: '__keep__',
    effective_date: new Date().toISOString().slice(0, 10),
    reason: '',
});

const decideForm = useForm({
    decision: 'approved' as 'approved' | 'rejected',
    to_mentor_user_id: '__keep__',
    decision_notes: '',
});

function applyStatusFilter(val: unknown): void {
    const status = String(val ?? 'all');
    router.get(
        InternshipTransferController.index().url,
        status === 'all' ? {} : { status },
        { preserveState: true, preserveScroll: true },
    );
}

function handleAssignmentChange(val: unknown): void {
    const idStr = String(val ?? '');
    directForm.internship_assignment_id = idStr;
    const found = props.assignmentOptions.find(
        (opt) => String(opt.value) === idStr,
    );

    if (found) {
        directForm.to_internship_program_id = String(found.current_program_id);
        directForm.to_mentor_user_id = found.current_mentor_user_id
            ? String(found.current_mentor_user_id)
            : '__keep__';
    }
}

function openDirectDialog(): void {
    directForm.clearErrors();
    directForm.reset('reason');

    if (props.assignmentOptions[0]) {
        handleAssignmentChange(props.assignmentOptions[0].value);
    }

    directDialogOpen.value = true;
}

function submitDirectTransfer(): void {
    directForm
        .transform((data) => ({
            internship_assignment_id: Number(data.internship_assignment_id),
            to_internship_program_id: data.to_internship_program_id
                ? Number(data.to_internship_program_id)
                : null,
            to_mentor_user_id:
                data.to_mentor_user_id && data.to_mentor_user_id !== '__keep__'
                    ? Number(data.to_mentor_user_id)
                    : null,
            effective_date: data.effective_date,
            reason: data.reason,
        }))
        .post(InternshipTransferController.store().url, {
            preserveScroll: true,
            onSuccess: () => {
                directDialogOpen.value = false;
                directForm.reset('reason');
            },
        });
}

function decideTransfer(
    transfer: InternshipTransferRow,
    decision: 'approved' | 'rejected',
): void {
    selectedTransferId.value = transfer.id;
    decideForm.decision = decision;
    decideForm
        .transform((data) => ({
            decision: data.decision,
            decision_notes: data.decision_notes,
            to_mentor_user_id:
                data.to_mentor_user_id && data.to_mentor_user_id !== '__keep__'
                    ? Number(data.to_mentor_user_id)
                    : null,
        }))
        .post(InternshipTransferController.decide(transfer.id).url, {
            preserveScroll: true,
            onSuccess: () => {
                decideForm.reset('decision_notes');
                decideForm.to_mentor_user_id = '__keep__';
                selectedTransferId.value = null;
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
                    <ArrowLeftRight class="size-5 text-primary" />
                    Monitoring &amp; Pemindahan Magang
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Pantau riwayat mutasi program/mitra dan mentor magang
                    mahasiswa secara teraudit tanpa menghapus histori logbook
                    lama.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="w-56">
                    <Select
                        :model-value="statusFilter || 'all'"
                        @update:model-value="applyStatusFilter"
                    >
                        <SelectTrigger class="bg-white dark:bg-input/30">
                            <SelectValue placeholder="Filter status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">
                                Semua Status ({{ counts.all }})
                            </SelectItem>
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

                <Button
                    v-if="canManage"
                    :disabled="assignmentOptions.length === 0"
                    type="button"
                    @click="openDirectDialog"
                >
                    <Plus class="size-4" /> Pindahkan Mahasiswa
                </Button>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-4">
            <Card>
                <CardContent class="pt-5">
                    <p class="text-xs text-muted-foreground">Total Mutasi</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums">
                        {{ counts.all }}
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="pt-5">
                    <p class="text-xs text-muted-foreground">
                        Menunggu Persetujuan
                    </p>
                    <p
                        class="mt-1 text-2xl font-bold text-amber-600 tabular-nums dark:text-amber-400"
                    >
                        {{ counts.pending }}
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="pt-5">
                    <p class="text-xs text-muted-foreground">
                        Disetujui / Dipindahkan
                    </p>
                    <p
                        class="mt-1 text-2xl font-bold text-emerald-600 tabular-nums dark:text-emerald-400"
                    >
                        {{ counts.approved }}
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="pt-5">
                    <p class="text-xs text-muted-foreground">Ditolak</p>
                    <p
                        class="mt-1 text-2xl font-bold text-rose-600 tabular-nums dark:text-rose-400"
                    >
                        {{ counts.rejected }}
                    </p>
                </CardContent>
            </Card>
        </div>

        <Card v-if="transfers.length === 0">
            <CardContent
                class="py-12 text-center text-sm text-muted-foreground"
            >
                Belum ada catatan pemindahan magang yang sesuai filter.
            </CardContent>
        </Card>

        <div v-else class="space-y-4">
            <Card v-for="tr in transfers" :key="tr.id">
                <CardHeader>
                    <div
                        class="flex flex-wrap items-start justify-between gap-3"
                    >
                        <div>
                            <CardTitle class="text-base">
                                {{ tr.student_name }} ({{ tr.student_nim }})
                            </CardTitle>
                            <CardDescription class="mt-1">
                                {{ tr.campus_name }} &middot; Berlaku Efektif:
                                <strong>{{ tr.effective_date_display }}</strong>
                                &middot; Diajukan oleh
                                {{ tr.requested_by_name }} ({{
                                    tr.created_at_display
                                }})
                            </CardDescription>
                        </div>

                        <span
                            :class="badgeClasses(tr.status_color)"
                            class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
                        >
                            {{ tr.status_label }}
                        </span>
                    </div>
                </CardHeader>

                <CardContent class="space-y-4 text-sm">
                    <div class="grid gap-3 md:grid-cols-2">
                        <div class="rounded-lg border border-border p-3">
                            <p class="text-xs text-muted-foreground">
                                Perubahan Program &amp; Mitra
                            </p>
                            <p class="mt-1 text-xs">
                                {{ tr.from_program_name }} ({{
                                    tr.from_partner_name
                                }})
                                <span class="mx-1 font-bold">&rarr;</span>
                                <strong
                                    >{{ tr.to_program_name }} ({{
                                        tr.to_partner_name
                                    }})</strong
                                >
                            </p>
                        </div>

                        <div class="rounded-lg border border-border p-3">
                            <p class="text-xs text-muted-foreground">
                                Mentor Magang
                            </p>
                            <p class="mt-1 text-xs">
                                {{ tr.from_mentor_name }}
                                <span class="mx-1 font-bold">&rarr;</span>
                                <strong>{{ tr.to_mentor_name }}</strong>
                            </p>
                        </div>
                    </div>

                    <div
                        class="rounded-lg border border-border bg-muted/20 p-3"
                    >
                        <p
                            class="text-xs font-medium text-muted-foreground uppercase"
                        >
                            Alasan Pemindahan
                        </p>
                        <p class="mt-1 whitespace-pre-line">{{ tr.reason }}</p>
                    </div>

                    <div
                        v-if="tr.decision_notes"
                        class="rounded-lg border border-border p-3"
                    >
                        <p class="text-xs font-medium text-muted-foreground">
                            Catatan Keputusan ({{ tr.decided_by_name }} &middot;
                            {{ tr.decided_at_display }})
                        </p>
                        <p class="mt-1 whitespace-pre-line">
                            {{ tr.decision_notes }}
                        </p>
                    </div>

                    <div
                        v-if="canManage && tr.can_decide"
                        class="space-y-3 border-t border-border pt-4"
                    >
                        <div class="grid gap-3 md:grid-cols-2">
                            <div>
                                <Label :for="`decide-mentor-${tr.id}`">
                                    Mentor Magang Baru (Opsional)
                                </Label>
                                <Select v-model="decideForm.to_mentor_user_id">
                                    <SelectTrigger
                                        :id="`decide-mentor-${tr.id}`"
                                        class="mt-1 bg-white dark:bg-input/30"
                                    >
                                        <SelectValue
                                            placeholder="Pertahankan mentor saat ini"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="__keep__">
                                            Pertahankan mentor saat ini
                                        </SelectItem>
                                        <SelectItem
                                            v-for="m in mentorOptions"
                                            :key="String(m.value)"
                                            :value="String(m.value)"
                                        >
                                            {{ m.label }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div>
                                <Label :for="`decide-notes-${tr.id}`">
                                    Catatan Admin (Wajib jika Menolak)
                                </Label>
                                <Input
                                    :id="`decide-notes-${tr.id}`"
                                    v-model="decideForm.decision_notes"
                                    class="mt-1 bg-white dark:bg-input/30"
                                    placeholder="Catatan persetujuan / alasan penolakan..."
                                />
                                <p
                                    v-if="
                                        selectedTransferId === tr.id &&
                                        decideForm.errors.decision_notes
                                    "
                                    class="mt-1 text-xs text-destructive"
                                >
                                    {{ decideForm.errors.decision_notes }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <Button
                                :disabled="decideForm.processing"
                                type="button"
                                @click="decideTransfer(tr, 'approved')"
                            >
                                <CheckCircle2 class="size-4" /> Setujui &amp;
                                Pindahkan
                            </Button>
                            <Button
                                :disabled="decideForm.processing"
                                type="button"
                                variant="destructive"
                                @click="decideTransfer(tr, 'rejected')"
                            >
                                <XCircle class="size-4" /> Tolak Pengajuan
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Dialog v-if="canManage" v-model:open="directDialogOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <ArrowLeftRight class="size-4.5 text-primary" />
                        Pindahkan Penempatan Magang Mahasiswa
                    </DialogTitle>
                    <DialogDescription>
                        Mutasi langsung oleh Super Admin memperbarui posisi
                        penempatan aktif mahasiswa dan mencatat histori
                        perpindahan.
                    </DialogDescription>
                </DialogHeader>

                <form
                    class="min-w-0 space-y-4"
                    @submit.prevent="submitDirectTransfer"
                >
                    <div>
                        <Label for="dir-assignment">
                            Pilih Mahasiswa / Penempatan *
                        </Label>
                        <Select
                            :model-value="directForm.internship_assignment_id"
                            @update:model-value="handleAssignmentChange"
                        >
                            <SelectTrigger
                                id="dir-assignment"
                                class="mt-1 bg-white dark:bg-input/30"
                            >
                                <SelectValue
                                    placeholder="Pilih penempatan mahasiswa"
                                />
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
                        <InputError
                            :message="
                                directForm.errors.internship_assignment_id
                            "
                            class="mt-1"
                        />
                    </div>

                    <div>
                        <Label for="dir-date">Tanggal Efektif *</Label>
                        <Input
                            id="dir-date"
                            v-model="directForm.effective_date"
                            class="mt-1 bg-white dark:bg-input/30"
                            required
                            type="date"
                        />
                        <InputError
                            :message="directForm.errors.effective_date"
                            class="mt-1"
                        />
                    </div>

                    <div>
                        <Label for="dir-program"
                            >Program &amp; Mitra Tujuan</Label
                        >
                        <Select v-model="directForm.to_internship_program_id">
                            <SelectTrigger
                                id="dir-program"
                                class="mt-1 bg-white dark:bg-input/30"
                            >
                                <SelectValue placeholder="Pilih program" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="opt in programOptions"
                                    :key="String(opt.value)"
                                    :value="String(opt.value)"
                                >
                                    {{ opt.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            :message="
                                directForm.errors.to_internship_program_id
                            "
                            class="mt-1"
                        />
                    </div>

                    <div>
                        <Label for="dir-mentor">
                            Mentor Magang Tujuan (Opsional)
                        </Label>
                        <Select v-model="directForm.to_mentor_user_id">
                            <SelectTrigger
                                id="dir-mentor"
                                class="mt-1 bg-white dark:bg-input/30"
                            >
                                <SelectValue
                                    placeholder="Pertahankan mentor saat ini"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="__keep__">
                                    Pertahankan mentor saat ini
                                </SelectItem>
                                <SelectItem
                                    v-for="opt in mentorOptions"
                                    :key="String(opt.value)"
                                    :value="String(opt.value)"
                                >
                                    {{ opt.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div>
                        <Label for="dir-reason">Alasan Pemindahan *</Label>
                        <textarea
                            id="dir-reason"
                            v-model="directForm.reason"
                            class="mt-1 flex min-h-20 w-full rounded-lg border border-input bg-white px-4 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                            placeholder="Catatan resmi mutasi magang..."
                            required
                            rows="3"
                        />
                        <InputError
                            :message="directForm.errors.reason"
                            class="mt-1"
                        />
                    </div>

                    <DialogFooter class="border-t border-border pt-4">
                        <Button
                            type="button"
                            variant="outline"
                            @click="directDialogOpen = false"
                        >
                            Batal
                        </Button>
                        <Button :disabled="directForm.processing" type="submit">
                            Simpan Pemindahan
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
