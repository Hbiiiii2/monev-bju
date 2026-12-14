<script lang="ts" setup>
import CampusController from '@/actions/App/Http/Controllers/CampusController';
import ResourceIndex from '@/components/resource/ResourceIndex.vue';
import type {
    ColumnConfig,
    FieldConfig,
    Paginator,
    ResourceRow,
} from '@/types/resource';

defineProps<{
    items: Paginator<ResourceRow>;
    filters: { search: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Kampus', href: CampusController.index().url }],
    },
});

const columns: ColumnConfig[] = [
    { key: 'code', label: 'Kode', sortable: true },
    { key: 'name', label: 'Nama Kampus', sortable: true, width: 'grow' },
    { key: 'address', label: 'Alamat', showFrom: 'lg' },
    {
        key: 'status_label',
        label: 'Status',
        type: 'badge',
        colorKey: 'status_color',
    },
];

const fields: FieldConfig[] = [
    {
        name: 'code',
        label: 'Kode Kampus',
        required: true,
        placeholder: 'KMP-JKT',
    },
    { name: 'name', label: 'Nama Kampus', required: true },
    { name: 'address', label: 'Alamat', type: 'textarea', colSpan: 2 },
    { name: 'is_active', label: 'Kampus Aktif', type: 'checkbox', colSpan: 2 },
];
</script>

<template>
    <ResourceIndex
        :columns="columns"
        :endpoint="CampusController.index().url"
        :fields="fields"
        :filters="filters"
        :rows="items"
        singular="Kampus"
        title=""
    />
</template>
