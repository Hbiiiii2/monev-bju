<script lang="ts" setup>
import ActivityLogController from '@/actions/App/Http/Controllers/ActivityLogController';
import ResourceIndex from '@/components/resource/ResourceIndex.vue';
import type { ColumnConfig, Paginator, ResourceRow } from '@/types/resource';

defineProps<{
    items: Paginator<ResourceRow>;
    filters: { search: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Audit Log', href: ActivityLogController.index().url },
        ],
    },
});

const columns: ColumnConfig[] = [
    { key: 'created_at', label: 'Waktu', type: 'datetime', sortable: true },
    { key: 'event', label: 'Event', sortable: true },
    { key: 'user_name', label: 'Aktor' },
    { key: 'campus_name', label: 'Kampus', showFrom: 'lg' },
    { key: 'description', label: 'Deskripsi', width: 'grow' },
];
</script>

<template>
    <ResourceIndex
        :columns="columns"
        :endpoint="ActivityLogController.index().url"
        :fields="[]"
        :filters="filters"
        :rows="items"
        readonly
        singular="Audit Log"
        title=""
    />
</template>
