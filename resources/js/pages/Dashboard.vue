<script lang="ts" setup>
import { Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    Award,
    BookOpenCheck,
    Briefcase,
    CalendarRange,
    ClipboardCheck,
    ClipboardList,
    Clock,
    GraduationCap,
    History,
    PieChart,
    Plus,
    RefreshCw,
    Scale,
    Sparkles,
    Target,
    TrendingUp,
    UserCheck,
    UserPlus,
    Users,
    UsersRound,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';
import AcademicDecisionReviewController from '@/actions/App/Http/Controllers/AcademicDecisionReviewController';
import AcademicRecordController from '@/actions/App/Http/Controllers/AcademicRecordController';
import ContributionActivityController from '@/actions/App/Http/Controllers/ContributionActivityController';
import ContributionProgressController from '@/actions/App/Http/Controllers/ContributionProgressController';
import InternshipAssignmentController from '@/actions/App/Http/Controllers/InternshipAssignmentController';
import InternshipInternController from '@/actions/App/Http/Controllers/InternshipInternController';
import InternshipLogController from '@/actions/App/Http/Controllers/InternshipLogController';
import InternshipMonthlyEvaluationController from '@/actions/App/Http/Controllers/InternshipMonthlyEvaluationController';
import OrganizationApprovalController from '@/actions/App/Http/Controllers/OrganizationApprovalController';
import OrganizationMembershipController from '@/actions/App/Http/Controllers/OrganizationMembershipController';
import PerformanceSummaryController from '@/actions/App/Http/Controllers/PerformanceSummaryController';
import ScholarshipAppealController from '@/actions/App/Http/Controllers/ScholarshipAppealController';
import ScholarshipRecipientController from '@/actions/App/Http/Controllers/ScholarshipRecipientController';
import UserController from '@/actions/App/Http/Controllers/UserController';
import DashboardSection from '@/components/dashboard/DashboardSection.vue';
import StatCard from '@/components/dashboard/StatCard.vue';
import StatChart from '@/components/dashboard/StatChart.vue';
import TimelineCard from '@/components/dashboard/TimelineCard.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { badgeClasses, colorHex } from '@/lib/badgeColors';
import { dashboard as dashboardRoute } from '@/routes';
import type { DashboardPayload } from '@/types/dashboard';

interface QuickActionItem {
    label: string;
    href: string;
    icon: Component;
    variant?: 'default' | 'outline';
}

const props = defineProps<{
    dashboard: DashboardPayload;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboardRoute() }],
    },
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user);

const iconMap: Record<string, Component> = {
    UsersRound,
    ClipboardCheck,
    Award,
    RefreshCw,
    BookOpenCheck,
    ClipboardList,
    TrendingUp,
    GraduationCap,
    Sparkles,
    Clock,
    Briefcase,
    Activity,
};

const roleTitle = computed(() => {
    switch (props.dashboard.role) {
        case 'super_admin':
            return 'Ringkasan Super Admin';
        case 'campus_head':
            return 'Ringkasan Kepala Kampus';
        case 'scholarship_staff':
            return 'Ringkasan Tim Beasiswa';
        case 'academic_staff':
            return 'Ringkasan Tim Akademik';
        case 'internship_pic':
            return 'Ringkasan Mentor Magang';
        case 'organization_chair':
            return 'Ringkasan Ketua Organisasi / HIMA';
        default:
            return 'Ringkasan Mahasiswa / Awardee';
    }
});

const roleBadgeColor = computed(() => {
    switch (props.dashboard.role) {
        case 'super_admin':
            return 'rose';
        case 'campus_head':
            return 'indigo';
        case 'scholarship_staff':
            return 'teal';
        case 'academic_staff':
            return 'sky';
        case 'internship_pic':
            return 'amber';
        case 'organization_chair':
            return 'violet';
        default:
            return 'emerald';
    }
});

const quickActions = computed<QuickActionItem[]>(() => {
    switch (props.dashboard.role) {
        case 'super_admin':
            return [
                {
                    label: 'Kelola Pengguna & Peran',
                    href: UserController.index().url,
                    icon: UserPlus,
                    variant: 'default',
                },
                {
                    label: 'Penempatan Magang',
                    href: InternshipAssignmentController.index().url,
                    icon: Briefcase,
                    variant: 'outline',
                },
                {
                    label: 'Evaluasi Semester',
                    href: PerformanceSummaryController.index().url,
                    icon: Award,
                    variant: 'outline',
                },
            ];
        case 'campus_head':
            return [
                {
                    label: 'Review Kontribusi',
                    href: ContributionActivityController.index().url,
                    icon: ClipboardCheck,
                    variant: 'default',
                },
                {
                    label: 'Evaluasi Semester',
                    href: PerformanceSummaryController.index().url,
                    icon: Award,
                    variant: 'outline',
                },
                {
                    label: 'Penerima Beasiswa',
                    href: ScholarshipRecipientController.index().url,
                    icon: UserCheck,
                    variant: 'outline',
                },
            ];
        case 'scholarship_staff':
            return [
                {
                    label: 'Antrean Kontribusi',
                    href: ContributionActivityController.index().url,
                    icon: ClipboardCheck,
                    variant: 'default',
                },
                {
                    label: 'Evaluasi Semester',
                    href: PerformanceSummaryController.index().url,
                    icon: Award,
                    variant: 'outline',
                },
                {
                    label: 'Antrean Keberatan',
                    href: ScholarshipAppealController.index().url,
                    icon: Scale,
                    variant: 'outline',
                },
            ];
        case 'organization_chair':
            return [
                {
                    label: 'Antrean Approval Portofolio',
                    href: OrganizationApprovalController.index().url,
                    icon: UserCheck,
                    variant: 'default',
                },
                {
                    label: 'Keanggotaan Organisasi',
                    href: OrganizationMembershipController.index().url,
                    icon: Users,
                    variant: 'outline',
                },
            ];
        case 'internship_pic':
            return [
                {
                    label: 'Review Logbook Magang',
                    href: InternshipLogController.index().url,
                    icon: BookOpenCheck,
                    variant: 'default',
                },
                {
                    label: 'Mahasiswa Magang',
                    href: InternshipInternController.index().url,
                    icon: UsersRound,
                    variant: 'outline',
                },
                {
                    label: 'Evaluasi Bulanan',
                    href: InternshipMonthlyEvaluationController.index().url,
                    icon: ClipboardList,
                    variant: 'outline',
                },
            ];
        case 'academic_staff':
            return [
                {
                    label: 'Review Keputusan Akademik',
                    href: AcademicDecisionReviewController.index().url,
                    icon: Scale,
                    variant: 'default',
                },
                {
                    label: 'Data Akademik SIAKAD',
                    href: AcademicRecordController.index().url,
                    icon: GraduationCap,
                    variant: 'outline',
                },
            ];
        default:
            return [
                {
                    label: 'Lapor Kontribusi',
                    href: ContributionActivityController.index().url,
                    icon: Plus,
                    variant: 'default',
                },
                {
                    label: 'Organisasi / HIMA',
                    href: OrganizationMembershipController.index().url,
                    icon: Users,
                    variant: 'outline',
                },
                {
                    label: 'Logbook Magang',
                    href: InternshipLogController.index().url,
                    icon: BookOpenCheck,
                    variant: 'outline',
                },
            ];
    }
});

const barSeries = computed(() => [
    {
        name: props.dashboard.barChart.seriesName,
        data: props.dashboard.barChart.data.map((d) => d.value),
    },
]);

const barCategories = computed(() =>
    props.dashboard.barChart.data.map((d) => d.label),
);

const donutSeries = computed(() =>
    props.dashboard.donutChart.items.map((item) => item.count),
);

const donutLabels = computed(() =>
    props.dashboard.donutChart.items.map((item) => item.title),
);

const donutColors = computed(() =>
    props.dashboard.donutChart.items.map((item) => colorHex(item.color)),
);
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 px-4 pb-6 md:px-6">
        <div
            class="flex flex-col justify-between gap-4 rounded-2xl border border-border bg-card p-5 shadow-card lg:flex-row lg:items-center lg:p-6"
        >
            <div class="min-w-0 space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        :class="badgeClasses(roleBadgeColor)"
                        class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset"
                    >
                        {{ currentUser?.role_label ?? roleTitle }}
                    </span>
                    <span
                        v-if="dashboard.contextLabel"
                        class="truncate text-xs font-medium text-muted-foreground"
                    >
                        {{ dashboard.contextLabel }}
                    </span>
                </div>
                <h2
                    class="text-xl font-semibold tracking-tight text-foreground"
                >
                    Selamat datang, {{ currentUser?.name ?? 'Pengguna' }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    Pantau progres, verifikasi, dan metrik utama MONEV
                    Scholarship sesuai kewenangan akun Anda.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <Button
                    v-for="action in quickActions"
                    :key="action.href"
                    :variant="action.variant ?? 'outline'"
                    as-child
                    class="h-10"
                >
                    <Link :href="action.href">
                        <component :is="action.icon" class="size-4" />
                        {{ action.label }}
                    </Link>
                </Button>
            </div>
        </div>

        <DashboardSection :icon="Award" :title="roleTitle">
            <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    v-for="card in dashboard.kpis"
                    :key="card.label"
                    :href="card.href"
                    :icon="iconMap[card.icon] ?? Activity"
                    :label="card.label"
                    :tint="card.tint"
                    :value="card.value"
                />
            </div>

            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                <StatChart
                    :categories="barCategories"
                    :icon="CalendarRange"
                    :series="barSeries"
                    :title="dashboard.barChart.title"
                    type="bar"
                />

                <StatChart
                    :colors="donutColors"
                    :icon="PieChart"
                    :labels="donutLabels"
                    :series="donutSeries"
                    :title="dashboard.donutChart.title"
                    type="donut"
                />

                <Card v-if="dashboard.role === 'student'">
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2">
                            <Target class="size-4.5 text-muted-foreground" />
                            Target Kontribusi &amp; Evaluasi
                        </CardTitle>
                        <CardDescription>
                            Progress dihitung hanya dari laporan yang telah
                            disetujui.
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div
                            v-if="dashboard.summaryStatus"
                            class="rounded-xl border border-border bg-muted/30 p-3.5"
                        >
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <span
                                    class="text-xs font-medium text-muted-foreground"
                                >
                                    {{ dashboard.summaryStatus.period }}
                                </span>
                                <span
                                    :class="
                                        badgeClasses(
                                            dashboard.summaryStatus
                                                .compliance_color,
                                        )
                                    "
                                    class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                                >
                                    {{ dashboard.summaryStatus.compliance }}
                                </span>
                            </div>
                            <p class="mt-1.5 text-lg font-bold tabular-nums">
                                Skor Total:
                                {{ dashboard.summaryStatus.total_score }}
                            </p>
                            <Link
                                :href="PerformanceSummaryController.index().url"
                                class="mt-1 inline-block text-xs font-medium text-primary hover:underline"
                            >
                                Lihat Rincian Evaluasi Semester
                            </Link>
                        </div>

                        <div
                            v-if="dashboard.highlights.length === 0"
                            class="py-4 text-center text-sm text-muted-foreground"
                        >
                            Belum ada target kontribusi untuk periode aktif.
                        </div>
                        <div v-else class="space-y-3">
                            <div
                                v-for="item in dashboard.highlights"
                                :key="item.title"
                                class="space-y-2 rounded-xl border border-border p-3"
                            >
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium">
                                            {{ item.title }}
                                        </p>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ item.subtitle }}
                                        </p>
                                    </div>
                                    <Badge variant="outline">{{
                                        item.badge
                                    }}</Badge>
                                </div>
                                <div
                                    class="h-2 w-full overflow-hidden rounded-full bg-muted"
                                >
                                    <div
                                        :class="
                                            (item.percent ?? 0) >= 100
                                                ? 'bg-emerald-500'
                                                : 'bg-primary'
                                        "
                                        :style="{
                                            width: `${item.percent ?? 0}%`,
                                        }"
                                        class="h-full rounded-full transition-all"
                                    />
                                </div>
                            </div>
                            <Link
                                :href="ContributionProgressController().url"
                                class="inline-block text-xs font-medium text-primary hover:underline"
                            >
                                Lihat Semua Progress Target
                            </Link>
                        </div>
                    </CardContent>
                </Card>

                <TimelineCard
                    :activity="dashboard.activity"
                    :icon="History"
                    description="Riwayat aktivitas terbaru sesuai kewenangan Anda."
                    empty-text="Belum ada aktivitas tercatat."
                    title="Aktivitas Terbaru"
                />
            </div>
        </DashboardSection>
    </div>
</template>
