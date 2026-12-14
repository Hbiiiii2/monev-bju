<script lang="ts" setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    Award,
    Briefcase,
    CheckCircle2,
    ExternalLink,
    History,
    Info,
    Lock,
    RotateCcw,
    Scale,
    Send,
    ShieldAlert,
    ShieldCheck,
    Sparkles,
    Trophy,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import ContributionActivityController from '@/actions/App/Http/Controllers/ContributionActivityController';
import InternshipLogController from '@/actions/App/Http/Controllers/InternshipLogController';
import PerformanceSummaryController from '@/actions/App/Http/Controllers/PerformanceSummaryController';
import ScholarshipAppealController from '@/actions/App/Http/Controllers/ScholarshipAppealController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { badgeClasses } from '@/lib/badgeColors';
import type {
    ComplianceCheckItem,
    EvaluationActivityHistory,
    ScholarshipAppealRow,
} from '@/types/monev';
import type { FieldOption, ResourceRow } from '@/types/resource';

const props = defineProps<{
    item: ResourceRow & {
        compliance_details?: ComplianceCheckItem[];
        missing_data?: string[];
        domain_scores?: Record<string, number | null>;
        recommendation_reasons?: string[];
        appeals_list?: ScholarshipAppealRow[];
    };
    isStudent?: boolean;
    canManageEvaluations: boolean;
    canExecuteRevocation?: boolean;
    canReviewAcademic: boolean;
    canViewContributionDetail?: boolean;
    decisionOptions: FieldOption[];
    activityHistory?: EvaluationActivityHistory;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Evaluasi Semester',
                href: PerformanceSummaryController.index().url,
            },
            { title: 'Rincian Evaluasi Semester' },
        ],
    },
});

const page = usePage();
const evaluationError = computed(
    () => (page.props.errors as Record<string, string | undefined>)?.evaluation,
);
const revocationError = computed(
    () => (page.props.errors as Record<string, string | undefined>)?.revocation,
);

const finalizeForm = useForm({
    evaluator_notes: (props.item.evaluator_notes as string | null) ?? '',
});

const decisionForm = useForm({
    scholarship_decision:
        props.item.scholarship_decision === 'continue' ||
        props.item.scholarship_decision === 'cut'
            ? String(props.item.scholarship_decision)
            : 'continue',
    scholarship_decision_note:
        (props.item.scholarship_decision_note as string | null) ?? '',
    decision_effective_date:
        (props.item.decision_effective_date as string | null) ?? '',
    forward_to_academic: true,
});

const academicReviewForm = useForm({
    decision: 'approved' as 'approved' | 'returned',
    academic_review_notes: '',
});

const revokeForm = useForm({
    notes: '',
});

const appealForm = useForm({
    reason: '',
});

function finalize(): void {
    finalizeForm.post(
        PerformanceSummaryController.finalize(props.item.id).url,
        {
            preserveScroll: true,
        },
    );
}

function submitDecision(forwardToAcademic: boolean): void {
    decisionForm.forward_to_academic = forwardToAcademic;
    decisionForm.post(
        PerformanceSummaryController.submitDecision(props.item.id).url,
        { preserveScroll: true },
    );
}

function submitAcademicReview(decision: 'approved' | 'returned'): void {
    academicReviewForm.decision = decision;
    academicReviewForm.post(
        PerformanceSummaryController.reviewAcademic(props.item.id).url,
        {
            preserveScroll: true,
            onSuccess: () => academicReviewForm.reset('academic_review_notes'),
        },
    );
}

function executeRevocation(): void {
    revokeForm.post(
        PerformanceSummaryController.executeRevocation(props.item.id).url,
        {
            preserveScroll: true,
            onSuccess: () => revokeForm.reset('notes'),
        },
    );
}

function submitAppeal(): void {
    appealForm.post(ScholarshipAppealController.store(props.item.id).url, {
        preserveScroll: true,
        onSuccess: () => appealForm.reset('reason'),
    });
}

function setDecision(value: unknown): void {
    decisionForm.scholarship_decision = String(value ?? 'continue');
}
</script>

<template>
    <div class="flex flex-col gap-6 px-4 pb-6 md:px-6">
        <div class="flex items-center justify-between gap-3">
            <Button as-child size="sm" variant="ghost">
                <Link :href="PerformanceSummaryController.index().url">
                    <ArrowLeft class="size-4" /> Kembali ke Evaluasi Semester
                </Link>
            </Button>

            <Badge v-if="item.is_finalized" variant="secondary" class="gap-1">
                <Lock class="size-3.5" /> Difinalisasi ({{
                    item.finalized_at_display
                }})
            </Badge>
        </div>

        <Card>
            <CardHeader>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <CardTitle class="text-xl">
                            {{ item.student_name }} ({{ item.student_nim }})
                        </CardTitle>
                        <CardDescription class="mt-1">
                            {{ item.scholarship_name }} &middot;
                            {{ item.period_name }} &middot;
                            {{ item.campus_name }}
                        </CardDescription>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            v-if="item.readiness_label"
                            :class="
                                badgeClasses(
                                    String(item.readiness_color ?? 'slate'),
                                )
                            "
                            class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
                        >
                            Kesiapan: {{ item.readiness_label }}
                        </span>
                        <Badge variant="outline">
                            {{ item.finalized_label }}
                        </Badge>
                        <Badge variant="secondary">
                            {{ item.scholarship_decision_label }}
                        </Badge>
                        <Badge variant="outline">
                            {{ item.academic_review_label }}
                        </Badge>
                    </div>
                </div>
            </CardHeader>
        </Card>

        <div
            v-if="item.recommendation_label"
            class="flex items-start gap-3 rounded-xl border border-border bg-card p-4 text-sm"
        >
            <Info class="mt-0.5 size-5 shrink-0 text-primary" />
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold">
                        Rekomendasi Sistem (Advisory):
                    </span>
                    <span
                        :class="
                            badgeClasses(
                                String(item.recommendation_color ?? 'slate'),
                            )
                        "
                        class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                    >
                        {{ item.recommendation_label }}
                    </span>
                </div>
                <ul
                    v-if="(item.recommendation_reasons ?? []).length > 0"
                    class="list-disc space-y-0.5 pl-4 text-xs text-muted-foreground"
                >
                    <li
                        v-for="reason in item.recommendation_reasons ?? []"
                        :key="reason"
                    >
                        {{ reason }}
                    </li>
                </ul>
            </div>
        </div>

        <div
            v-if="(item.missing_data ?? []).length > 0"
            class="flex items-start gap-3 rounded-xl border border-amber-500/40 bg-amber-500/10 p-4 text-sm"
        >
            <AlertTriangle class="mt-0.5 size-5 shrink-0 text-amber-600" />
            <div>
                <p class="font-semibold">
                    Data Wajib Belum Lengkap (PENDING_EVALUATION)
                </p>
                <p class="mt-1 text-muted-foreground">
                    Skor akhir belum dapat dihasilkan dan evaluasi tidak dapat
                    difinalisasi. Komponen yang belum tersedia:
                    <strong>{{ (item.missing_data ?? []).join(', ') }}</strong
                    >.
                </p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <!-- 1. Performance Score -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Award class="size-4.5 text-primary" />
                        1. Skor Performa (Numerik)
                    </CardTitle>
                    <CardDescription>
                        Rincian skor per domain penilaian dan skor gabungan
                        (Magang &amp; Prestasi bersifat opsional sesuai
                        kebijakan program).
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-3 text-sm">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-lg border border-border p-3">
                            <p class="text-xs text-muted-foreground">
                                Domain Akademik (IPK)
                            </p>
                            <p class="mt-1 text-xl font-bold tabular-nums">
                                {{ item.academic_score ?? '—' }}
                            </p>
                        </div>
                        <div class="rounded-lg border border-border p-3">
                            <p class="text-xs text-muted-foreground">
                                Domain Kontribusi
                            </p>
                            <p class="mt-1 text-xl font-bold tabular-nums">
                                {{ item.contribution_score ?? '—' }}
                            </p>
                        </div>
                        <div class="rounded-lg border border-border p-3">
                            <p class="text-xs text-muted-foreground">
                                Domain Magang (Opsional)
                            </p>
                            <p class="mt-1 text-xl font-bold tabular-nums">
                                {{
                                    item.internship_score ??
                                    ((activityHistory?.counts.internships ??
                                        0) > 0
                                        ? 'Belum Dinilai'
                                        : 'Tidak Ikut / Opsional')
                                }}
                            </p>
                        </div>
                        <div class="rounded-lg border border-border p-3">
                            <p class="text-xs text-muted-foreground">
                                Bonus Prestasi (Opsional)
                            </p>
                            <p class="mt-1 text-xl font-bold tabular-nums">
                                +{{ item.achievement_bonus ?? 0 }}
                            </p>
                        </div>
                        <div
                            v-if="item.domain_scores?.semester_ips != null"
                            class="rounded-lg border border-border p-3"
                        >
                            <p class="text-xs text-muted-foreground">
                                Skor IPS Semester Berjalan
                            </p>
                            <p class="mt-1 text-xl font-bold tabular-nums">
                                {{ item.domain_scores.semester_ips }}
                            </p>
                        </div>
                        <div
                            v-if="item.domain_scores?.digital_content != null"
                            class="rounded-lg border border-border p-3"
                        >
                            <p class="text-xs text-muted-foreground">
                                Capaian Konten Digital
                            </p>
                            <p class="mt-1 text-xl font-bold tabular-nums">
                                {{ item.domain_scores.digital_content }}
                            </p>
                        </div>
                    </div>

                    <div class="rounded-lg bg-primary/10 p-4 text-center">
                        <p class="text-xs font-medium text-primary uppercase">
                            Skor Performa Gabungan
                        </p>
                        <p class="mt-1 text-3xl font-bold tabular-nums">
                            {{ item.total_score_display }}
                        </p>
                    </div>
                </CardContent>
            </Card>

            <!-- 2. Compliance Status -->
            <Card>
                <CardHeader>
                    <div class="flex items-center justify-between gap-2">
                        <CardTitle class="flex items-center gap-2 text-base">
                            <ShieldCheck class="size-4.5 text-primary" />
                            2. Status Kepatuhan
                        </CardTitle>
                        <Badge variant="secondary">{{
                            item.compliance_label
                        }}</Badge>
                    </div>
                    <CardDescription>
                        Pemenuhan syarat minimum program beasiswa (IPK, minimal
                        kontribusi kampus, dan ketentuan opsional lainnya).
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-2.5 text-sm">
                    <p
                        v-if="(item.compliance_details ?? []).length === 0"
                        class="text-muted-foreground"
                    >
                        Belum ada rincian kepatuhan yang dapat dievaluasi.
                    </p>
                    <div
                        v-for="check in item.compliance_details ?? []"
                        :key="check.key"
                        class="flex items-center justify-between rounded-lg border border-border px-3 py-2"
                    >
                        <div>
                            <p class="font-medium">{{ check.label }}</p>
                            <p class="text-xs text-muted-foreground">
                                Aktual: {{ check.actual }} &middot; Syarat:
                                {{ check.required }}
                            </p>
                        </div>
                        <Badge
                            :variant="
                                check.passed
                                    ? 'outline'
                                    : check.status === 'in_progress'
                                      ? 'secondary'
                                      : 'destructive'
                            "
                        >
                            {{
                                check.passed
                                    ? 'Memenuhi'
                                    : check.status === 'in_progress'
                                      ? 'Berjalan (In Progress)'
                                      : 'Belum Memenuhi'
                            }}
                        </Badge>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Finalization -->
        <Card v-if="canManageEvaluations && !item.is_finalized">
            <CardHeader>
                <CardTitle class="text-base">
                    Finalisasi Evaluasi Semester
                </CardTitle>
                <CardDescription>
                    Finalisasi mengunci skor performa semester ini sebelum
                    menetapkan keputusan kelanjutan beasiswa.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div>
                    <Label for="eval-notes">Catatan Evaluator</Label>
                    <textarea
                        id="eval-notes"
                        v-model="finalizeForm.evaluator_notes"
                        class="mt-1 flex min-h-24 w-full rounded-lg border border-input bg-white px-4 py-2.5 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                        rows="3"
                    />
                    <p
                        v-if="evaluationError"
                        class="mt-1 text-xs text-destructive"
                    >
                        {{ evaluationError }}
                    </p>
                </div>
                <Button
                    :disabled="
                        finalizeForm.processing ||
                        (item.missing_data ?? []).length > 0
                    "
                    type="button"
                    @click="finalize"
                >
                    <CheckCircle2 class="size-4" /> Finalisasi Evaluasi
                </Button>
            </CardContent>
        </Card>

        <!-- Riwayat Kegiatan yang Diikuti -->
        <Card v-if="activityHistory">
            <CardHeader>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <History class="size-4.5 text-primary" />
                            Riwayat Kegiatan yang Diikuti
                        </CardTitle>
                        <CardDescription>
                            Rincian lengkap kontribusi kampus, konten digital,
                            prestasi, organisasi, dan magang pada periode
                            evaluasi ini.
                        </CardDescription>
                    </div>
                    <div class="flex flex-wrap gap-1.5 text-xs">
                        <Badge variant="outline">
                            Kontribusi:
                            {{ activityHistory.counts.contributions }}
                        </Badge>
                        <Badge variant="outline">
                            Prestasi: {{ activityHistory.counts.achievements }}
                        </Badge>
                        <Badge variant="outline">
                            Organisasi:
                            {{ activityHistory.counts.organizations }}
                        </Badge>
                        <Badge variant="outline">
                            Logbook Magang:
                            {{ activityHistory.counts.internship_logs }}
                        </Badge>
                    </div>
                </div>
            </CardHeader>

            <CardContent class="space-y-6 text-sm">
                <!-- 1. Kontribusi Kampus & Konten Digital -->
                <div class="space-y-2.5">
                    <h3
                        class="flex items-center gap-2 font-semibold text-foreground"
                    >
                        <Sparkles class="size-4 text-primary" />
                        Kontribusi Kampus &amp; Konten Digital ({{
                            activityHistory.contributions.length
                        }})
                    </h3>
                    <p
                        v-if="activityHistory.contributions.length === 0"
                        class="text-xs text-muted-foreground"
                    >
                        Belum ada laporan kontribusi kampus atau konten digital
                        pada periode ini.
                    </p>
                    <div v-else class="space-y-2">
                        <div
                            v-for="c in activityHistory.contributions"
                            :key="c.id"
                            class="flex flex-wrap items-start justify-between gap-3 rounded-lg border border-border p-3"
                        >
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <Link
                                        v-if="canViewContributionDetail"
                                        :href="
                                            ContributionActivityController.show(
                                                c.id,
                                            ).url
                                        "
                                        class="inline-flex items-center gap-1 font-medium text-primary hover:underline"
                                    >
                                        {{ c.title }}
                                        <ExternalLink class="size-3.5" />
                                    </Link>
                                    <span v-else class="font-medium">{{
                                        c.title
                                    }}</span>
                                    <Badge variant="outline">{{
                                        c.category_name
                                    }}</Badge>
                                </div>
                                <p class="text-xs text-muted-foreground">
                                    {{ c.activity_date_display }}
                                    <span v-if="c.platform">
                                        &middot; Platform: {{ c.platform }}
                                    </span>
                                    <span v-if="c.location">
                                        &middot; {{ c.location }}
                                    </span>
                                </p>
                                <p
                                    v-if="c.output_result"
                                    class="text-xs text-muted-foreground"
                                >
                                    Output: {{ c.output_result }}
                                </p>
                            </div>
                            <span
                                :class="badgeClasses(c.status_color)"
                                class="inline-flex shrink-0 items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                            >
                                {{ c.status_label }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 2. Prestasi -->
                <div class="space-y-2.5 border-t border-border pt-4">
                    <h3
                        class="flex items-center gap-2 font-semibold text-foreground"
                    >
                        <Trophy class="size-4 text-primary" />
                        Prestasi ({{ activityHistory.achievements.length }})
                    </h3>
                    <p
                        v-if="activityHistory.achievements.length === 0"
                        class="text-xs text-muted-foreground"
                    >
                        Belum ada catatan prestasi pada periode ini.
                    </p>
                    <div v-else class="space-y-2">
                        <div
                            v-for="a in activityHistory.achievements"
                            :key="a.id"
                            class="flex flex-wrap items-start justify-between gap-3 rounded-lg border border-border p-3"
                        >
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <Link
                                        v-if="canViewContributionDetail"
                                        :href="
                                            ContributionActivityController.show(
                                                a.id,
                                            ).url
                                        "
                                        class="inline-flex items-center gap-1 font-medium text-primary hover:underline"
                                    >
                                        {{ a.title }}
                                        <ExternalLink class="size-3.5" />
                                    </Link>
                                    <span v-else class="font-medium">{{
                                        a.title
                                    }}</span>
                                    <Badge variant="outline">{{
                                        a.level_name
                                    }}</Badge>
                                </div>
                                <p class="text-xs text-muted-foreground">
                                    {{ a.activity_date_display }} &middot;
                                    Capaian: {{ a.rank }}
                                    <span v-if="a.field_of_achievement">
                                        &middot; {{ a.field_of_achievement }}
                                    </span>
                                </p>
                            </div>
                            <span
                                :class="badgeClasses(a.status_color)"
                                class="inline-flex shrink-0 items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                            >
                                {{ a.status_label }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 3. Organisasi / Komunitas -->
                <div class="space-y-2.5 border-t border-border pt-4">
                    <h3
                        class="flex items-center gap-2 font-semibold text-foreground"
                    >
                        <Users class="size-4 text-primary" />
                        Organisasi / Komunitas ({{
                            activityHistory.organizations.length
                        }})
                    </h3>
                    <p
                        v-if="activityHistory.organizations.length === 0"
                        class="text-xs text-muted-foreground"
                    >
                        Belum ada keanggotaan organisasi / komunitas pada
                        periode ini.
                    </p>
                    <div v-else class="space-y-3">
                        <div
                            v-for="org in activityHistory.organizations"
                            :key="org.id"
                            class="space-y-2.5 rounded-lg border border-border p-3"
                        >
                            <div
                                class="flex flex-wrap items-start justify-between gap-2"
                            >
                                <div>
                                    <Link
                                        v-if="canViewContributionDetail"
                                        :href="
                                            ContributionActivityController.show(
                                                org.id,
                                            ).url
                                        "
                                        class="inline-flex items-center gap-1 font-medium text-primary hover:underline"
                                    >
                                        {{ org.organizer }}
                                        <ExternalLink class="size-3.5" />
                                    </Link>
                                    <span v-else class="font-medium">{{
                                        org.organizer
                                    }}</span>
                                    <p class="text-xs text-muted-foreground">
                                        Jabatan:
                                        {{ org.role_in_activity }} &middot;
                                        {{ org.membership_period }}
                                        <template v-if="org.decree_number">
                                            &middot; No. SK:
                                            {{ org.decree_number }}
                                        </template>
                                    </p>
                                </div>
                                <span
                                    :class="badgeClasses(org.status_color)"
                                    class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                                >
                                    {{ org.status_label }}
                                </span>
                            </div>

                            <div
                                v-if="org.events.length > 0"
                                class="space-y-1.5 border-t border-border/60 pt-2"
                            >
                                <p
                                    class="text-[11px] font-medium text-muted-foreground uppercase"
                                >
                                    Portofolio Acara ({{ org.events.length }})
                                </p>
                                <div
                                    v-for="ev in org.events"
                                    :key="ev.id"
                                    class="flex flex-wrap items-center justify-between gap-2 rounded-md bg-muted/30 px-2.5 py-1.5 text-xs"
                                >
                                    <div>
                                        <span class="font-medium">{{
                                            ev.event_name
                                        }}</span>
                                        <span class="text-muted-foreground">
                                            &middot;
                                            {{ ev.event_at_display }} &middot;
                                            {{ ev.event_role }}
                                        </span>
                                    </div>
                                    <span
                                        :class="
                                            badgeClasses(
                                                ev.chair_approval_color,
                                            )
                                        "
                                        class="rounded px-1.5 py-0.5 text-[11px] font-medium ring-1 ring-inset"
                                    >
                                        Ketua: {{ ev.chair_approval_label }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. Magang / Empowering -->
                <div class="space-y-2.5 border-t border-border pt-4">
                    <h3
                        class="flex items-center gap-2 font-semibold text-foreground"
                    >
                        <Briefcase class="size-4 text-primary" />
                        Magang / Empowering ({{
                            activityHistory.internships.length
                        }})
                    </h3>
                    <p
                        v-if="activityHistory.internships.length === 0"
                        class="text-xs text-muted-foreground"
                    >
                        Tidak mengikuti penempatan magang pada periode ini.
                    </p>
                    <div v-else class="space-y-3">
                        <div
                            v-for="intern in activityHistory.internships"
                            :key="intern.id"
                            class="space-y-3 rounded-lg border border-border p-3.5"
                        >
                            <div
                                class="flex flex-wrap items-start justify-between gap-2"
                            >
                                <div>
                                    <p class="font-semibold">
                                        {{ intern.partner_name }} &mdash;
                                        {{ intern.program_name }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        PIC: {{ intern.pic_name }} &middot;
                                        {{ intern.period_display }}
                                    </p>
                                </div>
                                <span
                                    :class="badgeClasses(intern.status_color)"
                                    class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                                >
                                    {{ intern.status_label }}
                                </span>
                            </div>

                            <div
                                v-if="intern.monthly_evaluations.length > 0"
                                class="flex flex-wrap gap-2"
                            >
                                <Badge
                                    v-for="me in intern.monthly_evaluations"
                                    :key="me.id"
                                    variant="secondary"
                                >
                                    {{ me.evaluation_month }}:
                                    {{ me.total_score }} ({{ me.status_label }})
                                </Badge>
                            </div>

                            <div
                                v-if="intern.logs.length > 0"
                                class="space-y-1.5 border-t border-border/60 pt-2"
                            >
                                <p
                                    class="text-[11px] font-medium text-muted-foreground uppercase"
                                >
                                    Riwayat Logbook ({{ intern.logs.length }})
                                </p>
                                <div
                                    v-for="log in intern.logs"
                                    :key="log.id"
                                    class="flex flex-wrap items-center justify-between gap-2 rounded-md bg-muted/30 px-2.5 py-1.5 text-xs"
                                >
                                    <div class="min-w-0">
                                        <Link
                                            :href="
                                                InternshipLogController.show(
                                                    log.id,
                                                ).url
                                            "
                                            class="inline-flex items-center gap-1 font-medium text-primary hover:underline"
                                        >
                                            {{ log.title }}
                                            <ExternalLink class="size-3" />
                                        </Link>
                                        <span class="text-muted-foreground">
                                            &middot;
                                            {{ log.activity_date_display }}
                                        </span>
                                    </div>
                                    <span
                                        :class="badgeClasses(log.status_color)"
                                        class="rounded px-1.5 py-0.5 text-[11px] font-medium ring-1 ring-inset"
                                    >
                                        {{ log.status_label }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- 3. Kepala Kampus Decision -> Tim Akademik -->
        <Card>
            <CardHeader>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Scale class="size-4.5 text-primary" />
                        3. Keputusan Kelanjutan Beasiswa (Kepala Kampus)
                    </CardTitle>
                    <Badge
                        :variant="
                            item.scholarship_decision === 'cut'
                                ? 'destructive'
                                : item.scholarship_decision === 'continue'
                                  ? 'default'
                                  : 'secondary'
                        "
                    >
                        {{ item.scholarship_decision_label }}
                    </Badge>
                </div>
                <CardDescription>
                    Kepala Kampus menetapkan apakah mahasiswa dilanjutkan atau
                    dihentikan (cut) beasiswanya beserta tanggal efektif, lalu
                    meneruskan hasil ke Tim Akademik untuk direview.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-4 text-sm">
                <form
                    v-if="
                        canManageEvaluations &&
                        item.is_finalized &&
                        item.academic_review_status !== 'approved'
                    "
                    class="space-y-4"
                    @submit.prevent="submitDecision(true)"
                >
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <Label for="decision-select">
                                Keputusan Kelanjutan Beasiswa *
                            </Label>
                            <Select
                                :model-value="decisionForm.scholarship_decision"
                                @update:model-value="setDecision"
                            >
                                <SelectTrigger
                                    id="decision-select"
                                    class="mt-1 bg-white dark:bg-input/30"
                                >
                                    <SelectValue
                                        placeholder="Pilih keputusan"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="opt in decisionOptions"
                                        :key="opt.value"
                                        :value="String(opt.value)"
                                    >
                                        {{ opt.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <p
                                v-if="decisionForm.errors.scholarship_decision"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ decisionForm.errors.scholarship_decision }}
                            </p>
                        </div>

                        <div>
                            <Label for="decision-effective-date">
                                Tanggal Berlaku Efektif
                            </Label>
                            <Input
                                id="decision-effective-date"
                                v-model="decisionForm.decision_effective_date"
                                class="mt-1 bg-white dark:bg-input/30"
                                type="date"
                            />
                            <p
                                v-if="
                                    decisionForm.errors.decision_effective_date
                                "
                                class="mt-1 text-xs text-destructive"
                            >
                                {{
                                    decisionForm.errors.decision_effective_date
                                }}
                            </p>
                        </div>
                    </div>

                    <div>
                        <Label for="decision-note">
                            Alasan / Catatan Keputusan
                            {{
                                decisionForm.scholarship_decision === 'cut'
                                    ? '*'
                                    : '(Opsional)'
                            }}
                        </Label>
                        <textarea
                            id="decision-note"
                            v-model="decisionForm.scholarship_decision_note"
                            :required="
                                decisionForm.scholarship_decision === 'cut'
                            "
                            class="mt-1 flex min-h-24 w-full rounded-lg border border-input bg-white px-4 py-2.5 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                            placeholder="Jelaskan dasar keputusan Kepala Kampus..."
                            rows="3"
                        />
                        <p
                            v-if="decisionForm.errors.scholarship_decision_note"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ decisionForm.errors.scholarship_decision_note }}
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <Button
                            :disabled="decisionForm.processing"
                            type="submit"
                        >
                            <Send class="size-4" />
                            Simpan &amp; Teruskan ke Tim Akademik
                        </Button>
                        <Button
                            :disabled="decisionForm.processing"
                            type="button"
                            variant="outline"
                            @click="submitDecision(false)"
                        >
                            Simpan Draf
                        </Button>
                    </div>
                </form>

                <div v-else class="space-y-2">
                    <p v-if="!item.is_finalized" class="text-muted-foreground">
                        Finalisasi evaluasi semester terlebih dahulu sebelum
                        menetapkan keputusan beasiswa.
                    </p>
                    <p v-else>
                        Keputusan:
                        <strong>{{ item.scholarship_decision_label }}</strong>
                        <span
                            v-if="item.decision_by_name"
                            class="text-muted-foreground"
                        >
                            (oleh {{ item.decision_by_name }},
                            {{ item.decision_at_display }})
                        </span>
                        <span
                            v-if="item.decision_effective_date_display"
                            class="ml-1 text-muted-foreground"
                        >
                            &middot; Efektif:
                            {{ item.decision_effective_date_display }}
                        </span>
                    </p>
                    <p
                        v-if="item.scholarship_decision_note"
                        class="whitespace-pre-line text-muted-foreground"
                    >
                        {{ item.scholarship_decision_note }}
                    </p>
                </div>
            </CardContent>
        </Card>

        <!-- 4. Academic Team Review -->
        <Card>
            <CardHeader>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <CardTitle class="flex items-center gap-2 text-base">
                        <CheckCircle2 class="size-4.5 text-primary" />
                        4. Review Tim Akademik
                    </CardTitle>
                    <Badge
                        :variant="
                            item.academic_review_status === 'approved'
                                ? 'default'
                                : item.academic_review_status === 'returned'
                                  ? 'destructive'
                                  : 'secondary'
                        "
                    >
                        {{ item.academic_review_label }}
                    </Badge>
                </div>
                <CardDescription>
                    Tim Akademik memverifikasi dan menyetujui keputusan Kepala
                    Kampus atau mengembalikannya untuk ditinjau ulang.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-4 text-sm">
                <div
                    v-if="
                        canReviewAcademic &&
                        item.academic_review_status === 'pending_review'
                    "
                    class="space-y-4"
                >
                    <div>
                        <Label for="acad-review-notes">
                            Catatan Review Tim Akademik
                        </Label>
                        <textarea
                            id="acad-review-notes"
                            v-model="academicReviewForm.academic_review_notes"
                            class="mt-1 flex min-h-24 w-full rounded-lg border border-input bg-white px-4 py-2.5 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                            placeholder="Wajib diisi bila mengembalikan hasil ke Kepala Kampus..."
                            rows="3"
                        />
                        <p
                            v-if="
                                academicReviewForm.errors.academic_review_notes
                            "
                            class="mt-1 text-xs text-destructive"
                        >
                            {{
                                academicReviewForm.errors.academic_review_notes
                            }}
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <Button
                            :disabled="academicReviewForm.processing"
                            type="button"
                            @click="submitAcademicReview('approved')"
                        >
                            <CheckCircle2 class="size-4" />
                            Setujui Keputusan
                        </Button>
                        <Button
                            :disabled="academicReviewForm.processing"
                            type="button"
                            variant="destructive"
                            @click="submitAcademicReview('returned')"
                        >
                            <RotateCcw class="size-4" />
                            Kembalikan ke Kepala Kampus
                        </Button>
                    </div>
                </div>

                <div v-else class="space-y-1.5">
                    <p class="text-muted-foreground">
                        Status:
                        <strong>{{ item.academic_review_label }}</strong>
                        <span v-if="item.academic_reviewed_by_name">
                            &middot; oleh
                            {{ item.academic_reviewed_by_name }} ({{
                                item.academic_reviewed_at_display
                            }})
                        </span>
                    </p>
                    <p
                        v-if="item.academic_review_notes"
                        class="rounded-md border border-border bg-muted/20 p-3 whitespace-pre-line"
                    >
                        {{ item.academic_review_notes }}
                    </p>
                </div>
            </CardContent>
        </Card>

        <!-- 5. Keberatan (Appeal) & Pencabutan Administratif -->
        <Card
            v-if="
                item.is_finalized &&
                item.scholarship_decision === 'cut' &&
                item.academic_review_status === 'approved'
            "
        >
            <CardHeader>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <CardTitle class="flex items-center gap-2 text-base">
                        <ShieldAlert class="size-4.5 text-amber-600" />
                        5. Keberatan (Appeal) &amp; Pencabutan Administratif
                    </CardTitle>
                    <Badge
                        v-if="item.administrative_executed_at_display"
                        variant="destructive"
                    >
                        Dicabut ({{ item.administrative_executed_at_display }})
                    </Badge>
                    <Badge v-else variant="secondary">
                        Menunggu Masa Keberatan / Eksekusi
                    </Badge>
                </div>
                <CardDescription>
                    Keputusan Penghentian (Cut) memasuki masa pengawasan sebelum
                    pencabutan administratif dieksekusi agar mahasiswa memiliki
                    hak mengajukan keberatan (appeal).
                </CardDescription>
            </CardHeader>

            <CardContent class="space-y-4 text-sm">
                <div
                    v-if="
                        isStudent &&
                        !item.administrative_executed_at_display &&
                        !item.has_open_appeal
                    "
                    class="space-y-3 rounded-lg border border-border bg-muted/20 p-4"
                >
                    <p class="font-medium">Ajukan Keberatan Resmi (Appeal)</p>
                    <form class="space-y-3" @submit.prevent="submitAppeal">
                        <div>
                            <Label for="appeal-reason">
                                Alasan &amp; Penjelasan Keberatan *
                            </Label>
                            <textarea
                                id="appeal-reason"
                                v-model="appealForm.reason"
                                class="mt-1 flex min-h-24 w-full rounded-lg border border-input bg-white px-4 py-2.5 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                                placeholder="Jelaskan alasan dan fakta pendukung keberatan Anda..."
                                required
                                rows="3"
                            />
                            <p
                                v-if="appealForm.errors.reason"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ appealForm.errors.reason }}
                            </p>
                        </div>
                        <Button :disabled="appealForm.processing" type="submit">
                            <Send class="size-4" /> Kirim Pengajuan Keberatan
                        </Button>
                    </form>
                </div>

                <div
                    v-if="
                        canExecuteRevocation &&
                        !item.administrative_executed_at_display
                    "
                    class="space-y-3 rounded-lg border border-destructive/30 bg-destructive/5 p-4"
                >
                    <p class="font-semibold text-destructive">
                        Eksekusi Pencabutan Administratif Beasiswa
                    </p>
                    <p
                        v-if="item.has_open_appeal"
                        class="text-xs text-amber-700 dark:text-amber-400"
                    >
                        Pencabutan ditangguhkan sementara karena masih ada
                        pengajuan keberatan yang belum diputuskan.
                    </p>
                    <div v-else class="space-y-3">
                        <div>
                            <Label for="revoke-notes">
                                Catatan Eksekusi (Opsional)
                            </Label>
                            <Input
                                id="revoke-notes"
                                v-model="revokeForm.notes"
                                class="mt-1 bg-white dark:bg-input/30"
                                placeholder="Nomor berita acara / catatan administratif..."
                            />
                            <p
                                v-if="revocationError"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ revocationError }}
                            </p>
                        </div>
                        <Button
                            :disabled="revokeForm.processing"
                            type="button"
                            variant="destructive"
                            @click="executeRevocation"
                        >
                            Eksekusi Pencabutan Beasiswa (Revoke)
                        </Button>
                    </div>
                </div>

                <div
                    v-if="(item.appeals_list ?? []).length > 0"
                    class="space-y-2"
                >
                    <p
                        class="text-xs font-medium text-muted-foreground uppercase"
                    >
                        Riwayat Pengajuan Keberatan
                    </p>
                    <div
                        v-for="appeal in item.appeals_list ?? []"
                        :key="appeal.id"
                        class="rounded-lg border border-border p-3"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <span
                                :class="badgeClasses(appeal.status_color)"
                                class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                            >
                                {{ appeal.status_label }}
                            </span>
                            <span class="text-xs text-muted-foreground">
                                {{ appeal.created_at_display }}
                            </span>
                        </div>
                        <p class="mt-1.5 whitespace-pre-line">
                            {{ appeal.reason }}
                        </p>
                        <p
                            v-if="appeal.resolution_notes"
                            class="mt-1 text-xs text-muted-foreground"
                        >
                            Resolusi ({{ appeal.reviewed_by_name }}):
                            {{ appeal.resolution_notes }}
                        </p>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
