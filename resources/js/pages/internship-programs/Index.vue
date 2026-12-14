<script lang="ts" setup>
import { computed } from 'vue';
import InternshipProgramController from '@/actions/App/Http/Controllers/InternshipProgramController';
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
    canManage: boolean;
    partnerOptions: FieldOption[];
    periodOptions: FieldOption[];
    statusOptions: FieldOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Program Magang',
                href: InternshipProgramController.index().url,
            },
        ],
    },
});

const columns: ColumnConfig[] = [
    { key: 'name', label: 'Nama Program', sortable: true, width: 'grow' },
    { key: 'partner_name', label: 'Mitra' },
    { key: 'starts_at', label: 'Mulai', type: 'date', sortable: true },
    { key: 'ends_at', label: 'Selesai', type: 'date', showFrom: 'lg' },
    {
        key: 'status_label',
        label: 'Status',
        type: 'badge',
        colorKey: 'status_color',
    },
];

const fields = computed<FieldConfig[]>(() => [
    { name: 'name', label: 'Nama Program Magang', required: true, colSpan: 2 },
    {
        name: 'internship_partner_id',
        label: 'Mitra Magang',
        type: 'select',
        required: true,
        options: props.partnerOptions,
    },
    {
        name: 'evaluation_period_id',
        label: 'Periode Evaluasi',
        type: 'select',
        options: props.periodOptions,
    },
    { name: 'starts_at', label: 'Tanggal Mulai', type: 'date', required: true },
    { name: 'ends_at', label: 'Tanggal Selesai', type: 'date', required: true },
    {
        name: 'status',
        label: 'Status',
        type: 'select',
        required: true,
        options: props.statusOptions,
        colSpan: 2,
    },
    { name: 'description', label: 'Deskripsi', type: 'textarea', colSpan: 2 },
]);
</script>

<template>
    <ResourceIndex
        :columns="columns"
        :endpoint="InternshipProgramController.index().url"
        :fields="fields"
        :filters="filters"
        :readonly="!canManage"
        :rows="items"
        singular="Program Magang"
        title=""
    />
</template>
