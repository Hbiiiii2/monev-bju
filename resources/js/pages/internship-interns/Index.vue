<script lang="ts" setup>
import { Link, router } from '@inertiajs/vue3';
import {
    BookOpenCheck,
    Building2,
    Calendar,
    CheckCircle2,
    Clock,
    Search,
    UsersRound,
    X,
} from '@lucide/vue';
import { ref, watch } from 'vue';
import InternshipInternController from '@/actions/App/Http/Controllers/InternshipInternController';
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
import type { DivisionInternRow, DivisionInternSummary } from '@/types/monev';
import type { FieldOption } from '@/types/resource';

const props = defineProps<{
    interns: DivisionInternRow[];
    divisionName: string;
    summary: DivisionInternSummary;
    filters: {
        search: string;
        status: string;
    };
    statusOptions: FieldOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Mahasiswa Magang',
                href: InternshipInternController.index().url,
            },
        ],
    },
});

const searchTerm = ref(props.filters.search);
let debounceTimer: ReturnType<typeof setTimeout> | null = null;

function applyFilters(nextSearch: string, nextStatus: string): void {
    const params: Record<string, string> = {};

    if (nextSearch.trim() !== '') {
        params.search = nextSearch.trim();
    }

    if (nextStatus !== '') {
        params.status = nextStatus;
    }

    router.get(InternshipInternController.index().url, params, {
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
</script>

<template>
    <div class="flex flex-col gap-6 px-4 pb-6 md:px-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1
                    class="flex items-center gap-2 text-2xl font-bold tracking-tight"
                >
                    <UsersRound class="size-6 text-primary" />
                    Mahasiswa Magang
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Daftar mahasiswa yang sedang dan pernah magang di divisi
                    <strong>{{ divisionName }}</strong
                    >. Klik nama mahasiswa untuk melihat riwayat logbook.
                </p>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card>
                <CardContent class="flex items-center gap-3 pt-6">
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
                    >
                        <UsersRound class="size-5" />
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">
                            Total Mahasiswa
                        </p>
                        <p class="text-xl font-bold">
                            {{ summary.total_interns }}
                        </p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="flex items-center gap-3 pt-6">
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"
                    >
                        <Building2 class="size-5" />
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">
                            Magang Aktif
                        </p>
                        <p class="text-xl font-bold">
                            {{ summary.active_interns }}
                        </p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="flex items-center gap-3 pt-6">
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400"
                    >
                        <Clock class="size-5" />
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">
                            Logbook Menunggu Review
                        </p>
                        <p class="text-xl font-bold">
                            {{ summary.pending_logs }}
                        </p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="flex items-center gap-3 pt-6">
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-sky-500/10 text-sky-600 dark:text-sky-400"
                    >
                        <CheckCircle2 class="size-5" />
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">
                            Logbook Disetujui
                        </p>
                        <p class="text-xl font-bold">
                            {{ summary.approved_logs }}
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader class="gap-4">
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <CardTitle class="text-base">
                            Daftar Mahasiswa Divisi
                        </CardTitle>
                        <CardDescription>
                            Menampilkan {{ interns.length }} mahasiswa magang
                            sesuai filter.
                        </CardDescription>
                    </div>

                    <div class="relative w-full sm:max-w-xs">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="searchTerm"
                            class="bg-white pr-8 pl-9 dark:bg-input/30"
                            placeholder="Cari nama, NIM, atau program..."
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

            <CardContent>
                <div
                    v-if="interns.length === 0"
                    class="flex flex-col items-center justify-center rounded-xl border border-dashed border-border py-12 text-center"
                >
                    <UsersRound class="mb-2 size-8 text-muted-foreground/60" />
                    <p class="text-sm font-medium text-foreground">
                        Tidak ada mahasiswa magang ditemukan
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Belum ada mahasiswa yang ditempatkan di divisi Anda atau
                        filter tidak cocok.
                    </p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr
                                class="border-b border-border text-left text-xs font-medium text-muted-foreground"
                            >
                                <th class="py-3 pr-4">Mahasiswa</th>
                                <th class="hidden py-3 pr-4 md:table-cell">
                                    Program &amp; Periode
                                </th>
                                <th class="py-3 pr-4">Status</th>
                                <th class="py-3 pr-4">Ringkasan Logbook</th>
                                <th class="hidden py-3 pr-4 lg:table-cell">
                                    Logbook Terakhir
                                </th>
                                <th class="py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="intern in interns"
                                :key="intern.id"
                                class="transition-colors hover:bg-muted/30"
                            >
                                <td class="py-3.5 pr-4 align-top">
                                    <Link
                                        :href="
                                            InternshipInternController.show(
                                                intern.id,
                                            ).url
                                        "
                                        class="font-semibold text-primary hover:underline"
                                    >
                                        {{ intern.student_name }}
                                    </Link>
                                    <p
                                        class="mt-0.5 text-xs text-muted-foreground"
                                    >
                                        NIM {{ intern.student_nim }} &middot;
                                        {{ intern.study_program }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ intern.campus_name }}
                                    </p>
                                </td>

                                <td
                                    class="hidden py-3.5 pr-4 align-top md:table-cell"
                                >
                                    <p class="font-medium text-foreground">
                                        {{ intern.program_name }}
                                    </p>
                                    <p
                                        class="mt-0.5 flex items-center gap-1 text-xs text-muted-foreground"
                                    >
                                        <Calendar class="size-3.5 shrink-0" />
                                        {{ intern.starts_at_display }} &ndash;
                                        {{ intern.ends_at_display }}
                                    </p>
                                </td>

                                <td class="py-3.5 pr-4 align-top">
                                    <span
                                        :class="
                                            badgeClasses(intern.status_color)
                                        "
                                        class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                                    >
                                        {{ intern.status_label }}
                                    </span>
                                </td>

                                <td class="py-3.5 pr-4 align-top">
                                    <div
                                        class="flex flex-wrap items-center gap-1.5"
                                    >
                                        <span class="font-medium">
                                            {{
                                                intern.total_logs_count
                                            }}
                                            logbook
                                        </span>
                                        <span
                                            v-if="intern.pending_logs_count > 0"
                                            :class="badgeClasses('amber')"
                                            class="inline-flex items-center rounded px-1.5 py-0.5 text-[11px] font-medium ring-1 ring-inset"
                                        >
                                            {{ intern.pending_logs_count }}
                                            menunggu
                                        </span>
                                    </div>
                                    <p
                                        class="mt-0.5 text-xs text-muted-foreground"
                                    >
                                        {{ intern.approved_logs_count }}
                                        disetujui
                                        <template
                                            v-if="
                                                intern.revision_logs_count > 0
                                            "
                                        >
                                            &middot;
                                            {{ intern.revision_logs_count }}
                                            revisi
                                        </template>
                                    </p>
                                </td>

                                <td
                                    class="hidden py-3.5 pr-4 align-top text-xs text-muted-foreground lg:table-cell"
                                >
                                    {{
                                        intern.latest_log_date_display ??
                                        'Belum ada'
                                    }}
                                </td>

                                <td class="py-3.5 text-right align-top">
                                    <Button
                                        as-child
                                        size="sm"
                                        variant="outline"
                                    >
                                        <Link
                                            :href="
                                                InternshipInternController.show(
                                                    intern.id,
                                                ).url
                                            "
                                        >
                                            <BookOpenCheck class="size-3.5" />
                                            Lihat Logbook
                                        </Link>
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
