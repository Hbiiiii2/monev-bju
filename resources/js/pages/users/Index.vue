<script lang="ts" setup>
import { router, usePage } from '@inertiajs/vue3';
import { Pencil, UserPlus } from '@lucide/vue';
import { computed, ref } from 'vue';
import UserController from '@/actions/App/Http/Controllers/UserController';
import AppTooltip from '@/components/AppTooltip.vue';
import UserFormDialog from '@/components/monev/UserFormDialog.vue';
import ResourceIndex from '@/components/resource/ResourceIndex.vue';
import { Button } from '@/components/ui/button';
import { badgeClasses } from '@/lib/badgeColors';
import type { RoleOption } from '@/types/monev';
import type {
    ColumnConfig,
    FacetConfig,
    FieldOption,
    Paginator,
    ResourceRow,
} from '@/types/resource';

const props = defineProps<{
    items: Paginator<ResourceRow>;
    filters: { search: string };
    roleOptions: RoleOption[];
    organizationTypeOptions: FieldOption[];
    roleCounts: Record<string, number>;
    campusOptions: FieldOption[];
    internshipPartnerOptions: FieldOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Pengguna & Peran', href: UserController.index().url },
        ],
    },
});

const page = usePage();

const activeRoleFilter = computed<string>(() => {
    const facets = (page.props.facets as FacetConfig[] | undefined) ?? [];
    const roleFacet = facets.find((f) => f.key === 'role');

    if (!roleFacet || roleFacet.selected.length !== 1) {
        return '';
    }

    return String(roleFacet.selected[0]);
});

const totalUsersCount = computed(() =>
    Object.values(props.roleCounts).reduce((sum, n) => sum + n, 0),
);

const columns: ColumnConfig[] = [
    { key: 'name', label: 'Nama', sortable: true, width: 'grow' },
    { key: 'email', label: 'Email', sortable: true },
    {
        key: 'role_label',
        label: 'Peran',
        type: 'badge',
        colorKey: 'role_color',
        sortable: true,
    },
    {
        key: 'organization_summary',
        label: 'Unit / Organisasi / NIM',
        showFrom: 'md',
    },
    { key: 'campus_name', label: 'Kampus', showFrom: 'lg' },
    {
        key: 'status_label',
        label: 'Status',
        type: 'badge',
        colorKey: 'status_color',
    },
];

const formDialogOpen = ref(false);
const editingRow = ref<ResourceRow | null>(null);

function openCreateDialog(): void {
    editingRow.value = null;
    formDialogOpen.value = true;
}

function openEditDialog(row: ResourceRow): void {
    editingRow.value = row;
    formDialogOpen.value = true;
}

function filterByRole(role: string): void {
    router.get(
        UserController.index().url,
        role ? { filter: { role: [role] } } : {},
        { preserveState: true, preserveScroll: true },
    );
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="grid gap-3 px-4 sm:grid-cols-2 md:px-6 lg:grid-cols-4">
            <button
                :class="
                    activeRoleFilter === ''
                        ? 'border-primary bg-primary/5 ring-1 ring-primary/30'
                        : 'border-border bg-card hover:border-primary/40'
                "
                class="flex flex-col justify-between rounded-xl border p-3.5 text-left shadow-card transition-all"
                type="button"
                @click="filterByRole('')"
            >
                <span class="text-xs font-medium text-muted-foreground">
                    Semua Pengguna
                </span>
                <span class="mt-1.5 text-2xl font-bold tabular-nums">
                    {{ totalUsersCount }}
                </span>
            </button>

            <button
                v-for="opt in roleOptions"
                :key="opt.value"
                :class="
                    activeRoleFilter === opt.value
                        ? 'border-primary bg-primary/5 ring-1 ring-primary/30'
                        : 'border-border bg-card hover:border-primary/40'
                "
                class="flex flex-col justify-between rounded-xl border p-3.5 text-left shadow-card transition-all"
                type="button"
                @click="filterByRole(opt.value)"
            >
                <div class="flex items-center justify-between gap-1.5">
                    <span
                        :class="badgeClasses(opt.color)"
                        class="inline-flex rounded px-1.5 py-0.5 text-[10px] font-semibold ring-1 ring-inset"
                    >
                        {{ opt.label }}
                    </span>
                </div>
                <span class="mt-1.5 text-2xl font-bold tabular-nums">
                    {{ roleCounts[opt.value] ?? 0 }}
                </span>
            </button>
        </div>

        <ResourceIndex
            :columns="columns"
            :endpoint="UserController.index().url"
            :fields="[]"
            :filters="filters"
            :rows="items"
            :show-copy="false"
            :show-create="false"
            :show-edit="false"
            singular="Pengguna"
            title="Manajemen Pengguna &amp; Peran"
        >
            <template #toolbarActions>
                <Button class="h-10" type="button" @click="openCreateDialog">
                    <UserPlus class="size-4" />
                    Tambah Pengguna
                </Button>
            </template>

            <template #rowActions="{ row }">
                <AppTooltip text="Ubah Pengguna">
                    <Button
                        aria-label="Ubah Pengguna"
                        size="icon-sm"
                        type="button"
                        variant="ghost"
                        @click="openEditDialog(row)"
                    >
                        <Pencil class="size-4" />
                    </Button>
                </AppTooltip>
            </template>
        </ResourceIndex>

        <UserFormDialog
            v-model:open="formDialogOpen"
            :campus-options="campusOptions"
            :editing-row="editingRow"
            :internship-partner-options="internshipPartnerOptions"
            :organization-type-options="organizationTypeOptions"
            :role-options="roleOptions"
        />
    </div>
</template>
