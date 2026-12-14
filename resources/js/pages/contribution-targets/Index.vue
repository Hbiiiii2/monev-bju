<script lang="ts" setup>
import { Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import ContributionTargetController from '@/actions/App/Http/Controllers/ContributionTargetController';
import ContributionTargetBatchDialog from '@/components/monev/ContributionTargetBatchDialog.vue';
import ResourceIndex from '@/components/resource/ResourceIndex.vue';
import { Button } from '@/components/ui/button';
import type { ContributionTargetCategoryOption } from '@/types/monev';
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
    periodOptions: FieldOption[];
    categoryOptions: ContributionTargetCategoryOption[];
    existingTargetsByPeriod: Record<string, number[]>;
}>();

const batchDialogOpen = ref(false);

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Target Kontribusi',
                href: ContributionTargetController.index().url,
            },
        ],
    },
});

const columns: ColumnConfig[] = [
    { key: 'period_name', label: 'Periode Evaluasi', width: 'grow' },
    { key: 'category_name', label: 'Kategori' },
    { key: 'target_value', label: 'Target', align: 'right', sortable: true },
    { key: 'unit', label: 'Satuan' },
    {
        key: 'mandatory_label',
        label: 'Sifat',
        type: 'badge',
        colorKey: 'mandatory_color',
    },
];

const fields = computed<FieldConfig[]>(() => [
    {
        name: 'evaluation_period_id',
        label: 'Periode Evaluasi',
        type: 'select',
        required: true,
        options: props.periodOptions,
        colSpan: 2,
    },
    {
        name: 'contribution_category_id',
        label: 'Kategori Kontribusi',
        type: 'select',
        required: true,
        options: props.categoryOptions,
        colSpan: 2,
    },
    {
        name: 'target_value',
        label: 'Nilai Target Minimum',
        type: 'number',
        required: true,
    },
    {
        name: 'unit',
        label: 'Satuan',
        required: true,
        placeholder: 'kegiatan / konten',
    },
    {
        name: 'is_mandatory',
        label: 'Wajib Dipenuhi untuk Status Patuh',
        type: 'checkbox',
        colSpan: 2,
    },
    { name: 'notes', label: 'Catatan', type: 'textarea', colSpan: 2 },
]);
</script>

<template>
    <div>
        <ResourceIndex
            :columns="columns"
            :endpoint="ContributionTargetController.index().url"
            :fields="fields"
            :filters="filters"
            :rows="items"
            :show-create="false"
            singular="Target Kontribusi"
            title=""
        >
            <template #toolbarActions>
                <Button
                    class="h-10"
                    type="button"
                    @click="batchDialogOpen = true"
                >
                    <Plus class="size-4" />
                    Tambah Target
                </Button>
            </template>
        </ResourceIndex>

        <ContributionTargetBatchDialog
            v-model:open="batchDialogOpen"
            :category-options="categoryOptions"
            :existing-targets-by-period="existingTargetsByPeriod"
            :period-options="periodOptions"
        />
    </div>
</template>
