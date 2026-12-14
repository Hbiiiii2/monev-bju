<script lang="ts" setup>
import InternshipPartnerController from '@/actions/App/Http/Controllers/InternshipPartnerController';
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
    canManage: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Mitra Magang',
                href: InternshipPartnerController.index().url,
            },
        ],
    },
});

const columns: ColumnConfig[] = [
    { key: 'name', label: 'Nama Mitra', sortable: true, width: 'grow' },
    { key: 'partner_pic_name', label: 'PIC Mitra' },
    { key: 'contact_email', label: 'Email', showFrom: 'lg' },
    { key: 'contact_phone', label: 'Telepon', showFrom: 'xl' },
    {
        key: 'status_label',
        label: 'Status',
        type: 'badge',
        colorKey: 'status_color',
    },
];

const fields: FieldConfig[] = [
    { name: 'name', label: 'Nama Mitra', required: true, colSpan: 2 },
    { name: 'partner_pic_name', label: 'Nama PIC Mitra' },
    { name: 'contact_phone', label: 'Telepon Kontak' },
    { name: 'contact_email', label: 'Email Kontak', colSpan: 2 },
    { name: 'address', label: 'Alamat', type: 'textarea', colSpan: 2 },
    { name: 'is_active', label: 'Mitra Aktif', type: 'checkbox', colSpan: 2 },
];
</script>

<template>
    <ResourceIndex
        :columns="columns"
        :endpoint="InternshipPartnerController.index().url"
        :fields="fields"
        :filters="filters"
        :readonly="!canManage"
        :rows="items"
        singular="Mitra Magang"
        title=""
    />
</template>
