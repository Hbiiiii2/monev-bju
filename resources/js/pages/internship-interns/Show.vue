<script lang="ts" setup>
import { Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BookOpenCheck,
    Building2,
    Calendar,
    ExternalLink,
    Eye,
    History,
    Mail,
    Paperclip,
    Search,
    X,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import InternshipInternController from '@/actions/App/Http/Controllers/InternshipInternController';
import InternshipLogController from '@/actions/App/Http/Controllers/InternshipLogController';
import AppTooltip from '@/components/AppTooltip.vue';
import InternshipLogPreviewSheet from '@/components/monev/InternshipLogPreviewSheet.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { badgeClasses } from '@/lib/badgeColors';
import type { DivisionInternDetail, InternLogCounts } from '@/types/monev';
import type { FieldOption, Paginator, ResourceRow } from '@/types/resource';

const props = defineProps<{
    intern: DivisionInternDetail;
    logCounts: InternLogCounts;
    logs: Paginator<ResourceRow>;
    filters: {
        search: string;
        status: string;
    };
    statusOptions: FieldOption[];
    canReview: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Mahasiswa Magang',
                href: InternshipInternController.index().url,
            },
            { title: 'Riwayat Logbook' },
        ],
    },
});

const searchTerm = ref(props.filters.search);
const previewOpen = ref(false);
const previewRowId = ref<number | null>(null);
let debounceTimer: ReturnType<typeof setTimeout> | null = null;

const previewRow = computed<ResourceRow | null>(() => {
    if (previewRowId.value === null) {
        return null;
    }

    return props.logs.data.find((row) => row.id === previewRowId.value) ?? null;
});

function applyFilters(nextSearch: string, nextStatus: string): void {
    const params: Record<string, string> = {};

    if (nextSearch.trim() !== '') {
        params.search = nextSearch.trim();
    }

    if (nextStatus !== '') {
        params.status = nextStatus;
    }

    router.get(InternshipInternController.show(props.intern.id).url, params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

watch(searchTerm, (val) => {
    if (debounceTimer !== null) {
        clearTimeout(debounceTimer);
    }

    debounceTimer = setTimeout(() => {
        if (val.trim() !== props.filters.search) {
            applyFilters(val, props.filters.status);
        }
    }, 300);
});

function selectStatus(status: string): void {
    applyFilters(searchTerm.value, status);
}

function clearSearch(): void {
    searchTerm.value = '';
    applyFilters('', props.filters.status);
}

function openPreview(row: ResourceRow): void {
    previewRowId.value = row.id;
    previewOpen.value = true;
}

function paginationLabel(label: string): string {
    return label.replaceAll('&laquo;', '«').replaceAll('&raquo;', '»');
}
</script>

<template>
    <div class="flex flex-col gap-6 px-4 pb-6 md:px-6">
        <div class="flex items-center justify-between gap-3">
            <Button as-child size="sm" variant="ghost">
                <Link :href="InternshipInternController.index().url">
                    <ArrowLeft class="size-4" /> Kembali ke Mahasiswa Magang
                </Link>
            </Button>
        </div>

        <Card>
            <CardHeader>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <CardTitle class="text-xl">
                            {{ intern.student_name }}
                        </CardTitle>
                        <CardDescription class="mt-1">
                            NIM {{ intern.student_nim }} &middot;
                            {{ intern.study_program }} &middot;
                            {{ intern.campus_name }}
                            <template v-if="intern.entry_year">
                                &middot; Angkatan {{ intern.entry_year }}
                            </template>
                        </CardDescription>
                    </div>
                    <span
                        :class="badgeClasses(intern.status_color)"
                        class="inline-flex items-center rounded-md px-2.5 py-1 text-xs font-medium ring-1 ring-inset"
                    >
                        {{ intern.status_label }}
                    </span>
                </div>
            </CardHeader>

            <CardContent class="space-y-4 text-sm">
                <div
                    class="grid gap-4 rounded-xl border border-border bg-muted/20 p-4 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div>
                        <p class="text-xs text-muted-foreground">
                            Divisi / Mitra
                        </p>
                        <p class="mt-0.5 flex items-center gap-1.5 font-medium">
                            <Building2 class="size-3.5 text-primary" />
                            {{ intern.partner_name }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">
                            Program Magang
                        </p>
                        <p class="mt-0.5 font-medium">
                            {{ intern.program_name }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">
                            Periode Penempatan
                        </p>
                        <p class="mt-0.5 flex items-center gap-1.5 font-medium">
                            <Calendar class="size-3.5 text-muted-foreground" />
                            {{ intern.starts_at_display }} &ndash;
                            {{ intern.ends_at_display }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Email</p>
                        <p class="mt-0.5 flex items-center gap-1.5 font-medium">
                            <Mail class="size-3.5 text-muted-foreground" />
                            <span class="truncate">{{
                                intern.student_email
                            }}</span>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <span
                        class="inline-flex items-center rounded-lg border border-border bg-card px-3 py-1.5 text-xs font-medium"
                    >
                        Total Logbook:
                        <strong class="ml-1">{{ logCounts.total }}</strong>
                    </span>
                    <span
                        :class="badgeClasses('blue')"
                        class="inline-flex items-center rounded-lg px-3 py-1.5 text-xs font-medium ring-1 ring-inset"
                    >
                        Menunggu Review: {{ logCounts.submitted }}
                    </span>
                    <span
                        :class="badgeClasses('green')"
                        class="inline-flex items-center rounded-lg px-3 py-1.5 text-xs font-medium ring-1 ring-inset"
                    >
                        Disetujui: {{ logCounts.approved }}
                    </span>
                    <span
                        :class="badgeClasses('amber')"
                        class="inline-flex items-center rounded-lg px-3 py-1.5 text-xs font-medium ring-1 ring-inset"
                    >
                        Perlu Revisi: {{ logCounts.revision_required }}
                    </span>
                    <span
                        :class="badgeClasses('red')"
                        class="inline-flex items-center rounded-lg px-3 py-1.5 text-xs font-medium ring-1 ring-inset"
                    >
                        Ditolak: {{ logCounts.rejected }}
                    </span>
                </div>
            </CardContent>
        </Card>

        <Card>
            <CardHeader class="gap-4">
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <BookOpenCheck class="size-4.5 text-primary" />
                            Riwayat Logbook Magang
                        </CardTitle>
                        <CardDescription>
                            Seluruh catatan aktivitas magang yang dibuat oleh
                            {{ intern.student_name }}.
                        </CardDescription>
                    </div>

                    <div class="relative w-full sm:max-w-xs">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="searchTerm"
                            class="bg-white pr-8 pl-9 dark:bg-input/30"
                            placeholder="Cari judul atau deskripsi logbook..."
                            type="search"
                        />
                        <button
                            v-if="searchTerm"
                            aria-label="Hapus pencarian"
                            class="absolute top-1/2 right-2.5 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                            type="button"
                            @click="clearSearch"
                        >
                            <X class="size-4" />
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Button
                        :variant="filters.status === '' ? 'default' : 'outline'"
                        size="sm"
                        type="button"
                        @click="selectStatus('')"
                    >
                        Semua
                    </Button>
                    <Button
                        v-for="opt in statusOptions"
                        :key="String(opt.value)"
                        :variant="
                            filters.status === String(opt.value)
                                ? 'default'
                                : 'outline'
                        "
                        size="sm"
                        type="button"
                        @click="selectStatus(String(opt.value))"
                    >
                        {{ opt.label }}
                    </Button>
                </div>
            </CardHeader>

            <CardContent class="space-y-4">
                <div
                    v-if="logs.data.length === 0"
                    class="flex flex-col items-center justify-center rounded-xl border border-dashed border-border py-12 text-center"
                >
                    <BookOpenCheck
                        class="mb-2 size-8 text-muted-foreground/60"
                    />
                    <p class="text-sm font-medium text-foreground">
                        Belum ada riwayat logbook
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Mahasiswa ini belum memiliki logbook atau tidak ada yang
                        sesuai filter.
                    </p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr
                                class="border-b border-border text-left text-xs font-medium text-muted-foreground"
                            >
                                <th class="py-3 pr-4">Waktu Pelaksanaan</th>
                                <th class="py-3 pr-4">Kegiatan &amp; Uraian</th>
                                <th class="py-3 pr-4">Status</th>
                                <th class="py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="log in logs.data"
                                :key="log.id"
                                class="transition-colors hover:bg-muted/30"
                            >
                                <td
                                    class="py-3.5 pr-4 align-top whitespace-nowrap"
                                >
                                    <p class="font-medium text-foreground">
                                        {{ log.started_at_display }}
                                    </p>
                                    <p
                                        v-if="log.ended_at_display"
                                        class="mt-0.5 text-xs text-muted-foreground"
                                    >
                                        s.d. {{ log.ended_at_display }}
                                    </p>
                                </td>

                                <td class="py-3.5 pr-4 align-top">
                                    <button
                                        class="text-left font-semibold text-foreground hover:text-primary hover:underline"
                                        type="button"
                                        @click="openPreview(log)"
                                    >
                                        {{ log.title }}
                                    </button>
                                    <p
                                        v-if="log.work_description"
                                        class="mt-1 line-clamp-2 text-xs text-muted-foreground"
                                    >
                                        {{ log.work_description }}
                                    </p>
                                    <div
                                        v-if="
                                            Boolean(log.has_evidence_file) ||
                                            log.evidence_url
                                        "
                                        class="mt-1.5 flex flex-wrap items-center gap-3 text-xs text-muted-foreground"
                                    >
                                        <span
                                            v-if="
                                                Boolean(log.has_evidence_file)
                                            "
                                            class="inline-flex items-center gap-1"
                                        >
                                            <Paperclip class="size-3" />
                                            Lampiran tersedia
                                        </span>
                                        <span
                                            v-if="log.evidence_url"
                                            class="inline-flex items-center gap-1"
                                        >
                                            <ExternalLink class="size-3" />
                                            Link pendukung
                                        </span>
                                    </div>
                                </td>

                                <td
                                    class="py-3.5 pr-4 align-top whitespace-nowrap"
                                >
                                    <span
                                        :class="
                                            badgeClasses(
                                                String(
                                                    log.status_color ?? 'slate',
                                                ),
                                            )
                                        "
                                        class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                                    >
                                        {{ log.status_label }}
                                    </span>
                                </td>

                                <td
                                    class="py-3.5 text-right align-top whitespace-nowrap"
                                >
                                    <div
                                        class="inline-flex items-center justify-end gap-1"
                                    >
                                        <AppTooltip
                                            text="Pratinjau &amp; Review"
                                        >
                                            <Button
                                                aria-label="Pratinjau & Review"
                                                size="icon-sm"
                                                type="button"
                                                variant="ghost"
                                                @click="openPreview(log)"
                                            >
                                                <Eye class="size-4" />
                                            </Button>
                                        </AppTooltip>

                                        <AppTooltip
                                            text="Lihat Detail &amp; Histori Review"
                                        >
                                            <Button
                                                as-child
                                                size="icon-sm"
                                                variant="ghost"
                                            >
                                                <Link
                                                    :href="
                                                        InternshipLogController.show(
                                                            log.id,
                                                        ).url
                                                    "
                                                    aria-label="Lihat Detail & Histori Review"
                                                >
                                                    <History class="size-4" />
                                                </Link>
                                            </Button>
                                        </AppTooltip>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="logs.links.length > 3"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-4 text-xs text-muted-foreground"
                >
                    <span>
                        Menampilkan {{ logs.from ?? 0 }}&ndash;{{
                            logs.to ?? 0
                        }}
                        dari {{ logs.total }} logbook
                    </span>

                    <div class="flex flex-wrap gap-1">
                        <template v-for="(link, idx) in logs.links" :key="idx">
                            <Button
                                v-if="link.url"
                                :variant="link.active ? 'default' : 'outline'"
                                as-child
                                size="sm"
                            >
                                <Link :href="link.url" preserve-scroll>
                                    {{ paginationLabel(link.label) }}
                                </Link>
                            </Button>
                            <Button
                                v-else
                                disabled
                                size="sm"
                                type="button"
                                variant="outline"
                            >
                                {{ paginationLabel(link.label) }}
                            </Button>
                        </template>
                    </div>
                </div>
            </CardContent>
        </Card>

        <InternshipLogPreviewSheet
            v-model:open="previewOpen"
            :can-review="canReview"
            :is-student="false"
            :row="previewRow"
        />
    </div>
</template>
