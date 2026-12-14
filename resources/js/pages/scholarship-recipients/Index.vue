<script lang="ts" setup>
import { computed } from 'vue';
import ScholarshipRecipientController from '@/actions/App/Http/Controllers/ScholarshipRecipientController';
import ResourceIndex from '@/components/resource/ResourceIndex.vue';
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
    studentOptions: FieldOption[];
    scholarshipOptions: FieldOption[];
    statusOptions: FieldOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Penerima Beasiswa',
                href: ScholarshipRecipientController.index().url,
            },
        ],
    },
});

const columns: ColumnConfig[] = [
    { key: 'student_nim', label: 'NIM', sortable: true },
    { key: 'student_name', label: 'Mahasiswa', width: 'grow' },
    { key: 'scholarship_name', label: 'Program Beasiswa' },
    { key: 'started_at', label: 'Mulai', type: 'date', sortable: true },
    { key: 'ended_at', label: 'Selesai', type: 'date', showFrom: 'lg' },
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
        name: 'scholarship_id',
        label: 'Program Beasiswa',
        type: 'select',
        required: true,
        options: props.scholarshipOptions,
    },
    {
        name: 'status',
        label: 'Status Penerima',
        type: 'select',
        required: true,
        options: props.statusOptions,
    },
    {
        name: 'started_at',
        label: 'Tanggal Mulai',
        type: 'date',
        required: true,
    },
    { name: 'ended_at', label: 'Tanggal Selesai', type: 'date' },
    { name: 'notes', label: 'Catatan', type: 'textarea', colSpan: 2 },
]);
</script>

<template>
    <ResourceIndex
        :columns="columns"
        :endpoint="ScholarshipRecipientController.index().url"
        :fields="fields"
        :filters="filters"
        :rows="items"
        singular="Penerima Beasiswa"
        title=""
    />
</template>
