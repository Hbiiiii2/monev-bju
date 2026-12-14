<script lang="ts" setup>
import { useForm } from '@inertiajs/vue3';
import { ArrowLeftRight } from '@lucide/vue';
import { computed, ref } from 'vue';
import InternshipAssignmentController from '@/actions/App/Http/Controllers/InternshipAssignmentController';
import InternshipTransferController from '@/actions/App/Http/Controllers/InternshipTransferController';
import AppTooltip from '@/components/AppTooltip.vue';
import InputError from '@/components/InputError.vue';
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
import type {
    ColumnConfig,
    FieldConfig,
    FieldOption,
    Paginator,
    ResourceRow,
} from '@/types/resource';

const props = defineProps<{
    items: Paginator<ResourceRow>;
    filters: { search: string };
    canManage: boolean;
    studentOptions: FieldOption[];
    programOptions: FieldOption[];
    periodOptions: FieldOption[];
    mentorOptions: FieldOption[];
    statusOptions: FieldOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Penempatan Magang',
                href: InternshipAssignmentController.index().url,
            },
        ],
    },
});

const columns: ColumnConfig[] = [
    { key: 'student_nim', label: 'NIM', sortable: true },
    { key: 'student_name', label: 'Mahasiswa', width: 'grow' },
    { key: 'partner_name', label: 'Mitra' },
    { key: 'program_name', label: 'Program', showFrom: 'lg' },
    { key: 'mentor_name', label: 'Mentor Magang', showFrom: 'md' },
    { key: 'pic_name', label: 'Ditetapkan Oleh', showFrom: 'lg' },
    {
        key: 'status_label',
        label: 'Status',
        type: 'badge',
        colorKey: 'status_color',
    },
];

const fields = computed<FieldConfig[]>(() => [
    {
        name: 'student_id',
        label: 'Mahasiswa / Awardee',
        type: 'select',
        required: true,
        options: props.studentOptions,
        colSpan: 2,
    },
    {
        name: 'internship_program_id',
        label: 'Program & Mitra Magang',
        type: 'select',
        required: true,
        options: props.programOptions,
        colSpan: 2,
    },
    {
        name: 'evaluation_period_id',
        label: 'Periode Evaluasi',
        type: 'select',
        required: false,
        options: props.periodOptions,
        placeholder: 'Otomatis sesuai beasiswa mahasiswa',
    },
    {
        name: 'mentor_user_id',
        label: 'Mentor Magang (Penilai)',
        type: 'select',
        options: props.mentorOptions,
        placeholder: 'Otomatis mengikuti Mentor Unit / Mitra',
    },
    {
        name: 'status',
        label: 'Status Penempatan',
        type: 'select',
        required: true,
        options: props.statusOptions,
    },
    { name: 'starts_at', label: 'Tanggal Mulai', type: 'date', required: true },
    { name: 'ends_at', label: 'Tanggal Selesai', type: 'date', required: true },
    { name: 'notes', label: 'Catatan', type: 'textarea', colSpan: 2 },
]);

const transferOpen = ref(false);
const targetRow = ref<ResourceRow | null>(null);
const transferForm = useForm({
    internship_assignment_id: 0,
    to_internship_program_id: '',
    to_mentor_user_id: '__keep__',
    effective_date: new Date().toISOString().slice(0, 10),
    reason: '',
});

function openTransferDialog(row: ResourceRow): void {
    targetRow.value = row;
    transferForm.clearErrors();
    transferForm.internship_assignment_id = row.id;
    transferForm.to_internship_program_id = String(
        row.internship_program_id ?? '',
    );
    transferForm.to_mentor_user_id = row.mentor_user_id
        ? String(row.mentor_user_id)
        : '__keep__';
    transferForm.effective_date = new Date().toISOString().slice(0, 10);
    transferForm.reason = '';
    transferOpen.value = true;
}

function submitQuickTransfer(): void {
    transferForm
        .transform((data) => ({
            internship_assignment_id: data.internship_assignment_id,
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
                transferOpen.value = false;
                transferForm.reset('reason');
            },
        });
}
</script>

<template>
    <div>
        <ResourceIndex
            :columns="columns"
            :endpoint="InternshipAssignmentController.index().url"
            :fields="fields"
            :filters="filters"
            :readonly="!canManage"
            :rows="items"
            singular="Penempatan Magang"
            title="Penempatan Magang Mahasiswa"
        >
            <template #rowActions="{ row }">
                <AppTooltip v-if="canManage" text="Pindahkan Magang">
                    <Button
                        aria-label="Pindahkan Magang"
                        size="icon-sm"
                        type="button"
                        variant="ghost"
                        @click="openTransferDialog(row)"
                    >
                        <ArrowLeftRight class="size-4 text-primary" />
                    </Button>
                </AppTooltip>
            </template>
        </ResourceIndex>

        <Dialog v-if="canManage" v-model:open="transferOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <ArrowLeftRight class="size-4.5 text-primary" />
                        Pindahkan Magang Mahasiswa
                    </DialogTitle>
                    <DialogDescription v-if="targetRow">
                        {{ targetRow.student_name }} ({{
                            targetRow.student_nim
                        }}) &middot; Saat ini:
                        {{ targetRow.partner_name }}
                    </DialogDescription>
                </DialogHeader>

                <form
                    class="min-w-0 space-y-4"
                    @submit.prevent="submitQuickTransfer"
                >
                    <div>
                        <Label for="quick-date">Tanggal Efektif *</Label>
                        <Input
                            id="quick-date"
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
                        <Label for="quick-program">
                            Program &amp; Mitra Tujuan
                        </Label>
                        <Select v-model="transferForm.to_internship_program_id">
                            <SelectTrigger
                                id="quick-program"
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
                                transferForm.errors.to_internship_program_id
                            "
                            class="mt-1"
                        />
                    </div>

                    <div>
                        <Label for="quick-mentor">
                            Mentor Magang Tujuan (Opsional)
                        </Label>
                        <Select v-model="transferForm.to_mentor_user_id">
                            <SelectTrigger
                                id="quick-mentor"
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
                        <Label for="quick-reason">Alasan Pemindahan *</Label>
                        <textarea
                            id="quick-reason"
                            v-model="transferForm.reason"
                            class="mt-1 flex min-h-20 w-full rounded-lg border border-input bg-white px-4 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                            placeholder="Alasan pemindahan program/mitra/mentor..."
                            required
                            rows="3"
                        />
                        <InputError
                            :message="transferForm.errors.reason"
                            class="mt-1"
                        />
                    </div>

                    <DialogFooter class="border-t border-border pt-4">
                        <Button
                            type="button"
                            variant="outline"
                            @click="transferOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            :disabled="transferForm.processing"
                            type="submit"
                        >
                            Pindahkan Sekarang
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
