<script lang="ts" setup>
import { router } from '@inertiajs/vue3';
import { Pencil, Plus, Send } from '@lucide/vue';
import { computed, ref } from 'vue';
import ContributionActivityController from '@/actions/App/Http/Controllers/ContributionActivityController';
import AppTooltip from '@/components/AppTooltip.vue';
import ContributionFormDialog from '@/components/monev/ContributionFormDialog.vue';
import ContributionPreviewSheet from '@/components/monev/ContributionPreviewSheet.vue';
import SubmissionWindowBanner from '@/components/monev/SubmissionWindowBanner.vue';
import ResourceIndex from '@/components/resource/ResourceIndex.vue';
import { Button } from '@/components/ui/button';
import type {
    CampusEventOption,
    ContributionCategoryOption,
    OrganizationOption,
} from '@/types/monev';
import type {
    ColumnConfig,
    FieldOption,
    Paginator,
    ResourceRow,
} from '@/types/resource';

const props = defineProps<{
    items: Paginator<ResourceRow>;
    filters: { search: string };
    isStudent: boolean;
    canCreate?: boolean;
    submissionWindowNotice?: string | null;
    canReview: boolean;
    periodOptions: FieldOption[];
    categoryOptions: ContributionCategoryOption[];
    achievementCategoryIds: number[];
    achievementLevelOptions: FieldOption[];
    achievementTypeOptions: FieldOption[];
    organizationOptions?: OrganizationOption[];
    organizationChairOptions: FieldOption[];
    campusEventOptions?: CampusEventOption[];
    socialPlatformOptions?: FieldOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Kontribusi Kampus',
                href: ContributionActivityController.index().url,
            },
        ],
    },
});

const columns: ColumnConfig[] = [
    {
        key: 'title',
        label: 'Judul / Nama Kegiatan',
        sortable: true,
        width: 'grow',
    },
    { key: 'category_name', label: 'Kategori' },
    { key: 'student_name', label: 'Mahasiswa', showFrom: 'lg' },
    { key: 'started_at_display', label: 'Waktu / Tanggal', sortable: true },
    {
        key: 'status_label',
        label: 'Status',
        type: 'badge',
        colorKey: 'status_color',
    },
];

const formDialogOpen = ref(false);
const editingRow = ref<ResourceRow | null>(null);
const previewOpen = ref(false);
const previewRowId = ref<number | null>(null);

const previewRow = computed<ResourceRow | null>(() => {
    if (previewRowId.value === null) {
        return null;
    }

    return (
        props.items.data.find((row) => row.id === previewRowId.value) ?? null
    );
});

function openCreateDialog(): void {
    editingRow.value = null;
    formDialogOpen.value = true;
}

function openEditDialog(row: ResourceRow): void {
    previewOpen.value = false;
    editingRow.value = row;
    formDialogOpen.value = true;
}

function openPreviewSheet(row: ResourceRow): void {
    previewRowId.value = row.id;
    previewOpen.value = true;
}

function submitActivity(id: number): void {
    router.post(ContributionActivityController.submit(id).url);
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <SubmissionWindowBanner
            v-if="isStudent && !canCreate && submissionWindowNotice"
            :message="submissionWindowNotice"
        />

        <ResourceIndex
            :columns="columns"
            :detail-route="
                (row) => ContributionActivityController.show(row.id).url
            "
            :endpoint="ContributionActivityController.index().url"
            :fields="[]"
            :filters="filters"
            :on-preview="openPreviewSheet"
            :readonly="!isStudent || !canCreate"
            :rows="items"
            :show-copy="false"
            :show-create="false"
            :show-edit="false"
            singular="Kontribusi"
            title="Daftar Laporan Kontribusi Kampus"
        >
            <template #toolbarActions>
                <Button
                    v-if="isStudent && canCreate"
                    class="h-10"
                    type="button"
                    @click="openCreateDialog"
                >
                    <Plus class="size-4" />
                    Tambah Kontribusi
                </Button>
            </template>

            <template #rowActions="{ row }">
                <template
                    v-if="
                        isStudent &&
                        Boolean(row.can_edit_row) &&
                        (row.status === 'draft' ||
                            row.status === 'revision_required' ||
                            row.status === 'submitted')
                    "
                >
                    <AppTooltip text="Ubah Kontribusi">
                        <Button
                            aria-label="Ubah Kontribusi"
                            size="icon-sm"
                            type="button"
                            variant="ghost"
                            @click="openEditDialog(row)"
                        >
                            <Pencil class="size-4" />
                        </Button>
                    </AppTooltip>
                    <AppTooltip
                        v-if="
                            row.status === 'draft' ||
                            row.status === 'revision_required'
                        "
                        text="Kirim untuk Review"
                    >
                        <Button
                            aria-label="Kirim untuk Review"
                            size="icon-sm"
                            type="button"
                            variant="ghost"
                            @click="submitActivity(row.id)"
                        >
                            <Send class="size-4 text-primary" />
                        </Button>
                    </AppTooltip>
                </template>
            </template>
        </ResourceIndex>

        <ContributionFormDialog
            v-if="isStudent"
            v-model:open="formDialogOpen"
            :achievement-level-options="achievementLevelOptions"
            :achievement-type-options="achievementTypeOptions"
            :campus-event-options="campusEventOptions"
            :category-options="categoryOptions"
            :editing-row="editingRow"
            :organization-chair-options="organizationChairOptions"
            :organization-options="organizationOptions"
            :period-options="periodOptions"
            :social-platform-options="socialPlatformOptions"
        />

        <ContributionPreviewSheet
            v-model:open="previewOpen"
            :can-review="canReview"
            :is-student="isStudent"
            :row="previewRow"
            @edit="openEditDialog"
        />
    </div>
</template>
