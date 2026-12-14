<script lang="ts" setup>
import ScholarshipController from '@/actions/App/Http/Controllers/ScholarshipController';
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
        breadcrumbs: [
            {
                title: 'Program Beasiswa',
                href: ScholarshipController.index().url,
            },
        ],
    },
});

const columns: ColumnConfig[] = [
    { key: 'code', label: 'Kode', sortable: true },
    { key: 'name', label: 'Nama Program', sortable: true, width: 'grow' },
    {
        key: 'coverage_label',
        label: 'Beasiswa',
        type: 'badge',
        colorKey: 'coverage_color',
    },
    { key: 'requirements_summary', label: 'Syarat Minimum', showFrom: 'md' },
    { key: 'weights_summary', label: 'Persentase Bobot', showFrom: 'lg' },
    { key: 'optionality_summary', label: 'Sifat Domain', showFrom: 'xl' },
    {
        key: 'status_label',
        label: 'Status',
        type: 'badge',
        colorKey: 'status_color',
    },
];

const fields: FieldConfig[] = [
    {
        name: 'sec_info',
        label: 'Informasi Program Beasiswa',
        type: 'section',
        colSpan: 2,
    },
    { name: 'code', label: 'Kode Program', required: true },
    { name: 'name', label: 'Nama Program Beasiswa', required: true },
    {
        name: 'coverage_percentage',
        label: 'Persentase Beasiswa (%)',
        type: 'number',
        step: 1,
        required: true,
    },
    { name: 'is_active', label: 'Program Aktif', type: 'checkbox' },
    { name: 'description', label: 'Deskripsi', type: 'textarea', colSpan: 2 },
    {
        name: 'sec_criteria',
        label: 'Syarat Kelulusan & Kewajiban Domain',
        type: 'section',
        colSpan: 2,
    },
    {
        name: 'min_gpa',
        label: 'Minimal IPK',
        type: 'number',
        step: 0.01,
        required: true,
    },
    {
        name: 'min_ips',
        label: 'Minimal IPS (Opsional)',
        type: 'number',
        step: 0.01,
    },
    {
        name: 'min_contributions',
        label: 'Minimal Kontribusi Kampus',
        type: 'number',
        step: 1,
        required: true,
    },
    {
        name: 'min_digital_contents',
        label: 'Minimal Konten Digital',
        type: 'number',
        step: 1,
        required: true,
    },
    {
        name: 'min_achievements',
        label: 'Minimal Prestasi (bila wajib)',
        type: 'number',
        step: 1,
        required: true,
        colSpan: 2,
    },
    {
        name: 'require_internship',
        label: 'Wajibkan Magang (jika tidak dicentang, Magang bersifat opsional)',
        type: 'checkbox',
        colSpan: 2,
    },
    {
        name: 'require_achievement',
        label: 'Wajibkan Prestasi (jika tidak dicentang, Prestasi bersifat opsional & bernilai bonus)',
        type: 'checkbox',
        colSpan: 2,
    },
    {
        name: 'sec_weights',
        label: 'Persentase Bobot Penilaian (Total harus 100%)',
        type: 'section',
        colSpan: 2,
    },
    {
        name: 'academic_weight',
        label: 'Bobot Akademik (%)',
        type: 'number',
        step: 0.5,
        required: true,
    },
    {
        name: 'contribution_weight',
        label: 'Bobot Kontribusi Kampus (%)',
        type: 'number',
        step: 0.5,
        required: true,
    },
    {
        name: 'internship_weight',
        label: 'Bobot Magang (%)',
        type: 'number',
        step: 0.5,
        required: true,
    },
    {
        name: 'achievement_bonus_points',
        label: 'Bonus Poin per Prestasi',
        type: 'number',
        step: 0.5,
    },
    {
        name: 'achievement_bonus_cap',
        label: 'Batas Maksimal Bonus Prestasi',
        type: 'number',
        step: 0.5,
        colSpan: 2,
    },
];
</script>

<template>
    <ResourceIndex
        :columns="columns"
        :endpoint="ScholarshipController.index().url"
        :fields="fields"
        :filters="filters"
        :rows="items"
        singular="Program Beasiswa"
        title="Pengaturan Program Beasiswa, Syarat & Persentase Bobot"
    />
</template>
