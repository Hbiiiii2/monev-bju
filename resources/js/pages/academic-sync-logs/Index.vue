<script lang="ts" setup>
import AcademicSyncLogController from '@/actions/App/Http/Controllers/AcademicSyncLogController';
import ResourceIndex from '@/components/resource/ResourceIndex.vue';
import type { ColumnConfig, Paginator, ResourceRow } from '@/types/resource';

defineProps<{
    items: Paginator<ResourceRow>;
    filters: { search: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Log Sinkronisasi Akademik',
                href: AcademicSyncLogController.index().url,
            },
        ],
    },
});

const columns: ColumnConfig[] = [
    { key: 'started_at_display', label: 'Waktu', sortable: true },
    { key: 'source_name', label: 'Sumber Integrasi', width: 'grow' },
    { key: 'period_name', label: 'Periode' },
    {
        key: 'status_label',
        label: 'Status',
        type: 'badge',
        colorKey: 'status_color',
    },
    { key: 'records_succeeded', label: 'Berhasil', align: 'right' },
    { key: 'records_failed', label: 'Gagal', align: 'right' },
    { key: 'triggered_by_name', label: 'Eksekutor', showFrom: 'lg' },
    { key: 'error_summary', label: 'Ringkasan Error', showFrom: 'xl' },
];
</script>

<template>
    <ResourceIndex
        :columns="columns"
        :endpoint="AcademicSyncLogController.index().url"
        :fields="[]"
        :filters="filters"
        :rows="items"
        readonly
        singular="Log Sinkronisasi"
        title=""
    />
</template>
