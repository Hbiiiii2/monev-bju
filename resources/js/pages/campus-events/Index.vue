<script lang="ts" setup>
import { computed } from 'vue';
import CampusEventController from '@/actions/App/Http/Controllers/CampusEventController';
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
    isGlobalHead: boolean;
    campusOptions: FieldOption[];
    eventTypeOptions: FieldOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Kegiatan Kampus',
                href: CampusEventController.index().url,
            },
        ],
    },
});

const columns: ColumnConfig[] = [
    { key: 'name', label: 'Nama Kegiatan', sortable: true, width: 'grow' },
    {
        key: 'event_type_label',
        label: 'Jenis',
        type: 'badge',
        colorKey: 'event_type_color',
    },
    { key: 'campus_name', label: 'Cakupan Kampus', showFrom: 'md' },
    { key: 'started_at_display', label: 'Waktu Mulai', sortable: true },
    { key: 'location', label: 'Lokasi', showFrom: 'lg' },
    { key: 'organizer', label: 'Penyelenggara', showFrom: 'xl' },
    {
        key: 'status_label',
        label: 'Status',
        type: 'badge',
        colorKey: 'status_color',
    },
];

const fields = computed<FieldConfig[]>(() => {
    const baseFields: FieldConfig[] = [
        {
            name: 'event_type',
            label: 'Jenis Kegiatan',
            type: 'select',
            required: true,
            options: props.eventTypeOptions,
        },
        {
            name: 'name',
            label: 'Nama Kegiatan',
            required: true,
            placeholder: 'Seminar AI & Masa Depan Industri Digital 2026',
            colSpan: 2,
        },
    ];

    if (props.isGlobalHead) {
        baseFields.push({
            name: 'campus_id',
            label: 'Cakupan Kampus',
            type: 'select',
            options: props.campusOptions,
            placeholder: 'Semua Kampus (kosongkan jika lintas kampus)',
            colSpan: 2,
        });
    }

    baseFields.push(
        {
            name: 'started_at',
            label: 'Waktu Mulai',
            type: 'datetime',
            required: true,
        },
        {
            name: 'ended_at',
            label: 'Waktu Selesai',
            type: 'datetime',
        },
        {
            name: 'location',
            label: 'Lokasi',
            required: true,
            placeholder: 'Auditorium Utama Kampus',
        },
        {
            name: 'organizer',
            label: 'Penyelenggara',
            placeholder: 'Bagian Kemahasiswaan / HIMA / Unit Terkait',
        },
        {
            name: 'description',
            label: 'Deskripsi Singkat',
            type: 'textarea',
            colSpan: 2,
        },
        {
            name: 'is_active',
            label: 'Kegiatan Aktif (Dapat Dipilih Mahasiswa)',
            type: 'checkbox',
            colSpan: 2,
        },
    );

    return baseFields;
});
</script>

<template>
    <ResourceIndex
        :columns="columns"
        :endpoint="CampusEventController.index().url"
        :fields="fields"
        :filters="filters"
        :readonly="!canManage"
        :rows="items"
        singular="Kegiatan Kampus"
        title=""
    />
</template>
