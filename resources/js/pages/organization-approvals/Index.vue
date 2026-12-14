<script lang="ts" setup>
import { router, useForm } from '@inertiajs/vue3';
import {
    Calendar,
    CheckCircle2,
    ExternalLink,
    Inbox,
    MapPin,
    UserCheck,
    XCircle,
} from '@lucide/vue';
import { ref, watch } from 'vue';
import OrganizationApprovalController from '@/actions/App/Http/Controllers/OrganizationApprovalController';
import EvidenceAttachmentGallery from '@/components/monev/EvidenceAttachmentGallery.vue';
import SearchInput from '@/components/SearchInput.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { useServerSearch } from '@/composables/useSearchHandler';
import { badgeClasses } from '@/lib/badgeColors';
import type { OrganizationApprovalRow } from '@/types/monev';
import type { FieldOption } from '@/types/resource';

const props = defineProps<{
    events: OrganizationApprovalRow[];
    statusFilter: string;
    search: string;
    statusOptions: FieldOption[];
    counts: {
        all: number;
        pending: number;
        approved: number;
        rejected: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Approval Ketua Organisasi',
                href: OrganizationApprovalController.index().url,
            },
        ],
    },
});

const {
    query: searchQuery,
    isSearching,
    flush: flushSearch,
    clear: clearSearch,
    syncFromServer: syncSearchFromServer,
} = useServerSearch({
    initialValue: props.search ?? '',
    onSearch: (normalizedQuery, hooks) => {
        router.get(
            OrganizationApprovalController.index().url,
            {
                ...(props.statusFilter ? { status: props.statusFilter } : {}),
                ...(normalizedQuery ? { search: normalizedQuery } : {}),
            },
            {
                only: ['events', 'search', 'statusFilter'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
                ...hooks,
            },
        );
    },
});

watch(
    () => props.search,
    (val) => {
        syncSearchFromServer(val ?? '');
    },
);

const decideDialogOpen = ref(false);
const activeEvent = ref<OrganizationApprovalRow | null>(null);

const decideForm = useForm({
    decision: 'approved' as 'approved' | 'rejected',
    notes: '',
});

function applyStatusFilter(status: string): void {
    router.get(
        OrganizationApprovalController.index().url,
        {
            ...(status ? { status } : {}),
            ...(searchQuery.value.trim()
                ? { search: searchQuery.value.trim() }
                : {}),
        },
        { preserveState: true, preserveScroll: true },
    );
}

function openDecisionModal(
    ev: OrganizationApprovalRow,
    decision: 'approved' | 'rejected',
): void {
    activeEvent.value = ev;
    decideForm.clearErrors();
    decideForm.decision = decision;
    decideForm.notes = '';
    decideDialogOpen.value = true;
}

function submitDecision(): void {
    if (!activeEvent.value) {
        return;
    }

    decideForm.post(
        OrganizationApprovalController.decide(activeEvent.value.id).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                decideDialogOpen.value = false;
                activeEvent.value = null;
            },
        },
    );
}
</script>

<template>
    <div class="flex flex-col gap-6 px-4 pb-6 md:px-6">
        <div
            class="flex flex-col justify-between gap-4 rounded-2xl border border-border bg-card p-5 shadow-card lg:flex-row lg:items-center"
        >
            <div>
                <h1
                    class="flex items-center gap-2 text-xl font-bold tracking-tight"
                >
                    <UserCheck class="size-5.5 text-primary" />
                    Approval Portofolio Acara Organisasi / HIMA
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Verifikasi acara keanggotaan organisasi / HIMA oleh akun
                    Ketua Organisasi sebelum divalidasi oleh Kepala Kampus.
                </p>
            </div>

            <div class="w-full lg:w-72">
                <SearchInput
                    v-model="searchQuery"
                    :loading="isSearching"
                    clear-label="Hapus pencarian"
                    placeholder="Cari acara, mahasiswa, NIM..."
                    @clear="clearSearch"
                    @submit="flushSearch"
                />
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <button
                :class="
                    statusFilter === ''
                        ? 'border-primary bg-primary/5 ring-1 ring-primary/30'
                        : 'border-border bg-card hover:border-primary/40'
                "
                class="rounded-xl border p-4 text-left shadow-card transition-all"
                type="button"
                @click="applyStatusFilter('')"
            >
                <p class="text-xs font-medium text-muted-foreground">
                    Semua Portofolio
                </p>
                <p class="mt-1 text-2xl font-bold tabular-nums">
                    {{ counts.all }}
                </p>
            </button>

            <button
                :class="
                    statusFilter === 'pending'
                        ? 'border-amber-500 bg-amber-500/5 ring-1 ring-amber-500/30'
                        : 'border-border bg-card hover:border-amber-500/40'
                "
                class="rounded-xl border p-4 text-left shadow-card transition-all"
                type="button"
                @click="applyStatusFilter('pending')"
            >
                <p class="text-xs font-medium text-muted-foreground">
                    Menunggu Persetujuan
                </p>
                <p
                    class="mt-1 text-2xl font-bold text-amber-600 tabular-nums dark:text-amber-400"
                >
                    {{ counts.pending }}
                </p>
            </button>

            <button
                :class="
                    statusFilter === 'approved'
                        ? 'border-emerald-500 bg-emerald-500/5 ring-1 ring-emerald-500/30'
                        : 'border-border bg-card hover:border-emerald-500/40'
                "
                class="rounded-xl border p-4 text-left shadow-card transition-all"
                type="button"
                @click="applyStatusFilter('approved')"
            >
                <p class="text-xs font-medium text-muted-foreground">
                    Disetujui Ketua
                </p>
                <p
                    class="mt-1 text-2xl font-bold text-emerald-600 tabular-nums dark:text-emerald-400"
                >
                    {{ counts.approved }}
                </p>
            </button>

            <button
                :class="
                    statusFilter === 'rejected'
                        ? 'border-rose-500 bg-rose-500/5 ring-1 ring-rose-500/30'
                        : 'border-border bg-card hover:border-rose-500/40'
                "
                class="rounded-xl border p-4 text-left shadow-card transition-all"
                type="button"
                @click="applyStatusFilter('rejected')"
            >
                <p class="text-xs font-medium text-muted-foreground">
                    Ditolak Ketua
                </p>
                <p
                    class="mt-1 text-2xl font-bold text-rose-600 tabular-nums dark:text-rose-400"
                >
                    {{ counts.rejected }}
                </p>
            </button>
        </div>

        <Card v-if="events.length === 0">
            <CardContent
                class="flex flex-col items-center justify-center gap-2 py-14 text-center text-sm text-muted-foreground"
            >
                <Inbox class="size-10 text-muted-foreground/50" />
                <p class="font-medium text-foreground">
                    Tidak ada portofolio acara ditemukan
                </p>
                <p class="max-w-md text-xs text-muted-foreground">
                    Belum ada pengajuan portofolio acara yang sesuai dengan
                    filter atau kata kunci pencarian Anda.
                </p>
            </CardContent>
        </Card>

        <div v-else class="grid gap-4">
            <Card v-for="ev in events" :key="ev.id">
                <CardHeader>
                    <div
                        class="flex flex-wrap items-start justify-between gap-3"
                    >
                        <div>
                            <CardTitle class="text-lg">
                                {{ ev.event_name }}
                            </CardTitle>
                            <CardDescription class="mt-1">
                                {{ ev.student_name }} ({{ ev.student_nim }})
                                &middot; {{ ev.organization_name }} ({{
                                    ev.membership_role
                                }}, {{ ev.membership_period }})
                            </CardDescription>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <Badge variant="outline">
                                Status Kontribusi: {{ ev.parent_status_label }}
                            </Badge>
                            <span
                                :class="badgeClasses(ev.chair_approval_color)"
                                class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset"
                            >
                                {{ ev.chair_approval_label }}
                            </span>
                        </div>
                    </div>
                </CardHeader>

                <CardContent class="space-y-4 text-sm">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="flex items-start gap-2">
                            <Calendar
                                class="mt-0.5 size-4 text-muted-foreground"
                            />
                            <div>
                                <p class="text-xs text-muted-foreground">
                                    Waktu Pelaksanaan
                                </p>
                                <p class="font-medium">
                                    {{ ev.event_at_display }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-start gap-2">
                            <MapPin
                                class="mt-0.5 size-4 text-muted-foreground"
                            />
                            <div>
                                <p class="text-xs text-muted-foreground">
                                    Lokasi
                                </p>
                                <p class="font-medium">{{ ev.location }}</p>
                            </div>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">
                                Jabatan Kegiatan Acara
                            </p>
                            <p class="font-medium">{{ ev.event_role }}</p>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs text-muted-foreground">
                                Jobdesk Acara
                            </p>
                            <p class="mt-1 whitespace-pre-line">
                                {{ ev.event_jobdesk }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">
                                Deskripsi Acara
                            </p>
                            <p class="mt-1 whitespace-pre-line">
                                {{ ev.event_description }}
                            </p>
                        </div>
                    </div>

                    <EvidenceAttachmentGallery
                        :attachments="ev.attachments"
                        label="Dokumentasi Acara"
                    />

                    <div
                        class="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-3"
                    >
                        <div class="space-y-1">
                            <a
                                v-if="ev.evidence_url"
                                :href="ev.evidence_url"
                                class="inline-flex items-center gap-1.5 font-medium text-primary hover:underline"
                                rel="noopener noreferrer"
                                target="_blank"
                            >
                                <ExternalLink class="size-4" /> Buka Link
                                Pendukung
                            </a>
                            <p
                                v-if="ev.chair_notes"
                                class="text-xs text-muted-foreground"
                            >
                                Catatan Ketua ({{
                                    ev.chair_decided_by_name ?? ev.chair_name
                                }}):
                                <span class="text-foreground">{{
                                    ev.chair_notes
                                }}</span>
                            </p>
                        </div>

                        <div v-if="ev.can_decide" class="flex flex-wrap gap-2">
                            <Button
                                size="sm"
                                type="button"
                                @click="openDecisionModal(ev, 'approved')"
                            >
                                <CheckCircle2 class="size-4" /> Setujui Acara
                            </Button>
                            <Button
                                size="sm"
                                type="button"
                                variant="destructive"
                                @click="openDecisionModal(ev, 'rejected')"
                            >
                                <XCircle class="size-4" /> Tolak Acara
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Dialog
            :open="decideDialogOpen"
            @update:open="decideDialogOpen = $event"
        >
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {{
                            decideForm.decision === 'approved'
                                ? 'Setujui Portofolio Acara'
                                : 'Tolak Portofolio Acara'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        {{ activeEvent?.event_name }} —
                        {{ activeEvent?.student_name }}
                    </DialogDescription>
                </DialogHeader>

                <form
                    class="min-w-0 space-y-4 py-2"
                    @submit.prevent="submitDecision"
                >
                    <div>
                        <Label for="chair-decision-notes">
                            {{
                                decideForm.decision === 'rejected'
                                    ? 'Alasan Penolakan *'
                                    : 'Catatan Ketua Organisasi (Opsional)'
                            }}
                        </Label>
                        <textarea
                            id="chair-decision-notes"
                            v-model="decideForm.notes"
                            :required="decideForm.decision === 'rejected'"
                            class="mt-1 flex min-h-24 w-full rounded-lg border border-input bg-white px-4 py-2.5 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                            placeholder="Tuliskan catatan verifikasi Ketua Organisasi..."
                            rows="3"
                        />
                        <p
                            v-if="decideForm.errors.notes"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ decideForm.errors.notes }}
                        </p>
                    </div>

                    <DialogFooter class="gap-2 border-t border-border pt-4">
                        <Button
                            :disabled="decideForm.processing"
                            type="button"
                            variant="outline"
                            @click="decideDialogOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            :disabled="decideForm.processing"
                            :variant="
                                decideForm.decision === 'rejected'
                                    ? 'destructive'
                                    : 'default'
                            "
                            type="submit"
                        >
                            {{
                                decideForm.decision === 'approved'
                                    ? 'Konfirmasi Setujui'
                                    : 'Konfirmasi Tolak'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
