<script lang="ts" setup>
import { computed } from 'vue';
import AcademicPeriodController from '@/actions/App/Http/Controllers/AcademicPeriodController';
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
    semesterOptions: FieldOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Periode Semester & Jadwal Pengisian',
                href: AcademicPeriodController.index().url,
            },
        ],
    },
});

const columns: ColumnConfig[] = [
    { key: 'code', label: 'Kode', sortable: true },
    { key: 'name', label: 'Nama Periode', sortable: true, width: 'grow' },
    { key: 'semester_label', label: 'Semester' },
    {
        key: 'starts_at',
        label: 'Mulai Pengisian',
        type: 'date',
        showFrom: 'lg',
    },
    {
        key: 'ends_at',
        label: 'Batas Pengisian (DL)',
        type: 'date',
        showFrom: 'md',
    },
    {
        key: 'evaluation_periods_count',
        label: 'Skema Beasiswa',
        align: 'right',
        showFrom: 'lg',
    },
    {
        key: 'status_label',
        label: 'Status',
        type: 'badge',
        colorKey: 'status_color',
    },
];

const fields = computed<FieldConfig[]>(() => [
    {
        name: 'code',
        label: 'Kode Periode',
        required: true,
        placeholder: '2026-1',
    },
    { name: 'name', label: 'Nama Periode Semester', required: true },
    { name: 'year', label: 'Tahun Akademik', type: 'number', required: true },
    {
        name: 'semester',
        label: 'Semester',
        type: 'select',
        required: true,
        options: props.semesterOptions,
    },
    {
        name: 'starts_at',
        label: 'Tanggal Mulai Pengisian',
        type: 'date',
        required: true,
    },
    {
        name: 'ends_at',
        label: 'Batas Akhir Pengisian (DL)',
        type: 'date',
        required: true,
    },
    {
        name: 'is_active',
        label: 'Buka Periode Pengisian (Aktif)',
        type: 'checkbox',
        colSpan: 2,
    },
]);
</script>

<template>
    <ResourceIndex
        :columns="columns"
        :endpoint="AcademicPeriodController.index().url"
        :fields="fields"
        :filters="filters"
        :rows="items"
        singular="Periode Semester"
        title="Periode Semester & Jadwal Pengisian"
    />
</template>
