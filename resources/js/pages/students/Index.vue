<script lang="ts" setup>
import { computed } from 'vue';
import StudentController from '@/actions/App/Http/Controllers/StudentController';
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
    statusOptions: FieldOption[];
    campusOptions: FieldOption[];
    userOptions: FieldOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Daftar Awardee', href: StudentController.index().url },
        ],
    },
});

const columns: ColumnConfig[] = [
    { key: 'nim', label: 'NIM', sortable: true },
    { key: 'name', label: 'Nama', width: 'grow' },
    { key: 'study_program', label: 'Program Studi', sortable: true },
    { key: 'campus_name', label: 'Kampus', showFrom: 'lg' },
    { key: 'entry_year', label: 'Angkatan', align: 'right', sortable: true },
    {
        key: 'status_label',
        label: 'Status',
        type: 'badge',
        colorKey: 'status_color',
    },
];

const fields = computed<FieldConfig[]>(() => [
    {
        name: 'user_id',
        label: 'Akun Mahasiswa',
        type: 'select',
        required: true,
        options: props.userOptions,
        colSpan: 2,
    },
    {
        name: 'campus_id',
        label: 'Kampus',
        type: 'select',
        required: true,
        options: props.campusOptions,
    },
    { name: 'nim', label: 'NIM', required: true },
    { name: 'study_program', label: 'Program Studi', required: true },
    {
        name: 'entry_year',
        label: 'Tahun Masuk',
        type: 'number',
        required: true,
    },
    {
        name: 'status',
        label: 'Status',
        type: 'select',
        required: true,
        options: props.statusOptions,
        colSpan: 2,
    },
]);
</script>

<template>
    <ResourceIndex
        :columns="columns"
        :detail-route="(row) => StudentController.show(row.id).url"
        :endpoint="StudentController.index().url"
        :fields="fields"
        :filters="filters"
        :readonly="!canManage"
        :rows="items"
        singular="Awardee"
        title=""
    />
</template>
