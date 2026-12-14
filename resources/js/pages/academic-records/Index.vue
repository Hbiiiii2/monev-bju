<script lang="ts" setup>
import { useForm } from '@inertiajs/vue3';
import { Upload } from '@lucide/vue';
import { ref } from 'vue';
import AcademicRecordController from '@/actions/App/Http/Controllers/AcademicRecordController';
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
    FieldOption,
    Paginator,
    ResourceRow,
} from '@/types/resource';

const props = defineProps<{
    items: Paginator<ResourceRow>;
    filters: { search: string };
    canImport: boolean;
    periodOptions: FieldOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Data Akademik (SIAKAD)',
                href: AcademicRecordController.index().url,
            },
        ],
    },
});

const columns: ColumnConfig[] = [
    { key: 'student_nim', label: 'NIM', sortable: true },
    { key: 'student_name', label: 'Mahasiswa', width: 'grow' },
    { key: 'period_name', label: 'Periode' },
    { key: 'ips', label: 'IPS', align: 'right', sortable: true },
    { key: 'ipk', label: 'IPK', align: 'right', sortable: true },
    { key: 'semester_credits', label: 'SKS', align: 'right', showFrom: 'lg' },
    {
        key: 'status_label',
        label: 'Status',
        type: 'badge',
        colorKey: 'status_color',
    },
    { key: 'source_name', label: 'Sumber', showFrom: 'lg' },
    {
        key: 'synced_at_display',
        label: 'Waktu Sinkron',
        showFrom: 'md',
    },
];

const importOpen = ref(false);
const importForm = useForm<{
    academic_period_id: string;
    csv_file: File | null;
}>({
    academic_period_id: props.periodOptions[0]
        ? String(props.periodOptions[0].value)
        : '',
    csv_file: null,
});

function handleFileChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    importForm.csv_file = target.files?.[0] ?? null;
}

function submitImport(): void {
    importForm.post(AcademicRecordController.import().url, {
        forceFormData: true,
        onSuccess: () => {
            importOpen.value = false;
            importForm.reset('csv_file');
        },
    });
}
</script>

<template>
    <div>
        <ResourceIndex
            :columns="columns"
            :endpoint="AcademicRecordController.index().url"
            :fields="[]"
            :filters="filters"
            :rows="items"
            readonly
            singular="Data Akademik"
            title=""
        >
            <template v-if="canImport" #toolbarActions>
                <Button size="sm" @click="importOpen = true">
                    <Upload class="size-4" /> Import CSV SIAKAD
                </Button>
            </template>
        </ResourceIndex>

        <Dialog v-model:open="importOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Import Data Akademik Resmi (CSV)</DialogTitle>
                    <DialogDescription>
                        Format header wajib:
                        <code class="break-all"
                            >nim,ips,ipk,semester_credits,total_credits,academic_status,source_reference</code
                        >. Data yang gagal tidak akan menghapus data valid
                        sebelumnya.
                    </DialogDescription>
                </DialogHeader>
                <form class="min-w-0 space-y-4" @submit.prevent="submitImport">
                    <div>
                        <Label for="import-period">Periode Akademik</Label>
                        <Select v-model="importForm.academic_period_id">
                            <SelectTrigger
                                id="import-period"
                                class="mt-1 bg-white dark:bg-input/30"
                            >
                                <SelectValue placeholder="Pilih periode" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="opt in periodOptions"
                                    :key="opt.value"
                                    :value="String(opt.value)"
                                >
                                    {{ opt.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div>
                        <Label for="import-file">File CSV</Label>
                        <Input
                            id="import-file"
                            accept=".csv,.txt"
                            class="mt-1 bg-white dark:bg-input/30"
                            required
                            type="file"
                            @change="handleFileChange"
                        />
                        <p
                            v-if="importForm.errors.csv_file"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ importForm.errors.csv_file }}
                        </p>
                    </div>
                    <DialogFooter class="border-t border-border pt-4">
                        <Button
                            type="button"
                            variant="outline"
                            @click="importOpen = false"
                        >
                            Batal
                        </Button>
                        <Button :disabled="importForm.processing" type="submit">
                            Proses Import
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
