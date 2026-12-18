import {
    Activity,
    ArrowLeftRight,
    Award,
    Bell,
    BookOpenCheck,
    Briefcase,
    Building2,
    Calendar,
    CalendarDays,
    ClipboardCheck,
    ClipboardList,
    FileBarChart2,
    FolderKanban,
    GraduationCap,
    LayoutGrid,
    RefreshCw,
    Scale,
    Sparkles,
    Target,
    Trophy,
    UserCheck,
    UserCog,
    Users,
    UsersRound,
} from '@lucide/vue';
import { dashboard } from '@/routes';
import type { NavItem, NavTreeItem, UserRole } from '@/types';

interface NavLeafDef {
    title: string;
    href: NonNullable<NavItem['href']>;
    icon: NavItem['icon'];
}

export const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Notifikasi',
        href: '/notifications',
        icon: Bell,
    },
];

const NAV_ITEMS = {
    academicRecords: {
        title: 'Data Akademik (SIAKAD)',
        href: '/academic-records',
        icon: GraduationCap,
    },
    academicSyncLogs: {
        title: 'Log Sinkronisasi',
        href: '/academic-sync-logs',
        icon: RefreshCw,
    },
    contributions: {
        title: 'Laporan Kontribusi',
        href: '/contributions',
        icon: Sparkles,
    },
    contributionProgress: {
        title: 'Target & Progress',
        href: '/contribution-progress',
        icon: Target,
    },
    campusEvents: {
        title: 'Kegiatan Kampus',
        href: '/campus-events',
        icon: CalendarDays,
    },
    contributionTargets: {
        title: 'Target per Periode',
        href: '/contribution-targets',
        icon: Target,
    },
    organizations: {
        title: 'Organisasi',
        href: '/organizations',
        icon: Users,
    },
    organizationApprovals: {
        title: 'Approval Ketua Organisasi',
        href: '/organization-approvals',
        icon: UserCheck,
    },
    achievements: {
        title: 'Prestasi',
        href: '/achievements',
        icon: Trophy,
    },
    internshipAssignments: {
        title: 'Penempatan Magang',
        href: '/internship-assignments',
        icon: Briefcase,
    },
    internshipInterns: {
        title: 'Mahasiswa Magang',
        href: '/internship-interns',
        icon: UsersRound,
    },
    internshipLogs: {
        title: 'Logbook Magang',
        href: '/internship-logs',
        icon: BookOpenCheck,
    },
    internshipEvaluations: {
        title: 'Evaluasi Bulanan',
        href: '/internship-evaluations',
        icon: ClipboardList,
    },
    internshipTransfers: {
        title: 'Pemindahan Magang',
        href: '/internship-transfers',
        icon: ArrowLeftRight,
    },
    internshipPartners: {
        title: 'Mitra Magang',
        href: '/internship-partners',
        icon: Building2,
    },
    internshipPrograms: {
        title: 'Program Magang',
        href: '/internship-programs',
        icon: FolderKanban,
    },
    evaluations: {
        title: 'Evaluasi Semester',
        href: '/evaluations',
        icon: ClipboardCheck,
    },
    academicReviews: {
        title: 'Review Keputusan Akademik',
        href: '/academic-reviews',
        icon: Scale,
    },
    appeals: {
        title: 'Keberatan (Appeal)',
        href: '/appeals',
        icon: Scale,
    },
    reports: {
        title: 'Laporan & Ekspor',
        href: '/reports',
        icon: FileBarChart2,
    },
    students: {
        title: 'Daftar Awardee',
        href: '/students',
        icon: UsersRound,
    },
    scholarshipRecipients: {
        title: 'Penerima Beasiswa',
        href: '/scholarship-recipients',
        icon: UserCheck,
    },
    scholarships: {
        title: 'Program Beasiswa',
        href: '/scholarships',
        icon: Award,
    },
    academicPeriods: {
        title: 'Periode Semester',
        href: '/academic-periods',
        icon: Calendar,
    },
    campuses: {
        title: 'Kampus',
        href: '/campuses',
        icon: Building2,
    },
    users: {
        title: 'Pengguna & Peran',
        href: '/users',
        icon: Users,
    },
    activityLog: {
        title: 'Audit Log',
        href: '/logs/activity',
        icon: Activity,
    },
} satisfies Record<string, NavLeafDef>;

function leaf(item: NavLeafDef, title?: string): NavTreeItem {
    return {
        title: title ?? item.title,
        href: item.href,
        icon: item.icon,
    };
}

export function getManagementNavItems(role?: UserRole): NavTreeItem[] {
    switch (role) {
        case 'internship_pic':
            return [
                {
                    title: 'Bimbingan Magang',
                    icon: Briefcase,
                    defaultOpen: true,
                    items: [
                        leaf(NAV_ITEMS.internshipInterns),
                        leaf(NAV_ITEMS.internshipLogs, 'Approval Logbook'),
                        leaf(
                            NAV_ITEMS.internshipEvaluations,
                            'Penilaian Bulanan',
                        ),
                    ],
                },
            ];

        case 'organization_chair':
            return [
                {
                    title: 'Organisasi / HIMA',
                    icon: Users,
                    defaultOpen: true,
                    items: [
                        leaf(
                            NAV_ITEMS.organizationApprovals,
                            'Approval Portofolio',
                        ),
                        leaf(NAV_ITEMS.organizations, 'Keanggotaan Organisasi'),
                    ],
                },
            ];

        case 'student':
            return [
                leaf(NAV_ITEMS.academicRecords),
                {
                    title: 'Kontribusi Kampus',
                    icon: Sparkles,
                    defaultOpen: true,
                    items: [
                        leaf(NAV_ITEMS.contributions),
                        leaf(NAV_ITEMS.contributionProgress),
                    ],
                },
                {
                    title: 'Prestasi & Organisasi',
                    icon: Trophy,
                    defaultOpen: true,
                    items: [
                        leaf(NAV_ITEMS.organizations),
                        leaf(NAV_ITEMS.achievements),
                    ],
                },
                leaf(NAV_ITEMS.internshipLogs),
                {
                    title: 'Evaluasi Beasiswa',
                    icon: Award,
                    defaultOpen: true,
                    items: [
                        leaf(NAV_ITEMS.evaluations),
                        leaf(NAV_ITEMS.appeals),
                    ],
                },
            ];

        case 'academic_staff':
            return [
                {
                    title: 'Akademik',
                    icon: GraduationCap,
                    defaultOpen: true,
                    items: [
                        leaf(NAV_ITEMS.academicRecords),
                        leaf(NAV_ITEMS.academicSyncLogs),
                    ],
                },
                {
                    title: 'Evaluasi & Review',
                    icon: Award,
                    defaultOpen: true,
                    items: [
                        leaf(NAV_ITEMS.academicReviews),
                        leaf(NAV_ITEMS.evaluations),
                        leaf(NAV_ITEMS.appeals),
                        leaf(NAV_ITEMS.reports),
                    ],
                },
                {
                    title: 'Monitoring Awardee',
                    icon: UsersRound,
                    defaultOpen: false,
                    items: [
                        leaf(NAV_ITEMS.students),
                        leaf(NAV_ITEMS.organizations),
                        leaf(NAV_ITEMS.internshipAssignments),
                        leaf(NAV_ITEMS.internshipEvaluations),
                    ],
                },
            ];

        case 'scholarship_staff':
            return [
                {
                    title: 'Akademik',
                    icon: GraduationCap,
                    defaultOpen: false,
                    items: [
                        leaf(NAV_ITEMS.academicRecords),
                        leaf(NAV_ITEMS.academicSyncLogs),
                    ],
                },
                {
                    title: 'Kontribusi & Kegiatan',
                    icon: Sparkles,
                    defaultOpen: true,
                    items: [
                        leaf(NAV_ITEMS.contributions),
                        leaf(NAV_ITEMS.contributionProgress),
                        leaf(NAV_ITEMS.campusEvents),
                    ],
                },
                {
                    title: 'Prestasi & Organisasi',
                    icon: Trophy,
                    defaultOpen: true,
                    items: [
                        leaf(NAV_ITEMS.organizations),
                        leaf(NAV_ITEMS.achievements),
                    ],
                },
                {
                    title: 'Monitoring Magang',
                    icon: Briefcase,
                    defaultOpen: false,
                    items: [
                        leaf(NAV_ITEMS.internshipAssignments),
                        leaf(NAV_ITEMS.internshipLogs),
                        leaf(NAV_ITEMS.internshipEvaluations),
                        leaf(NAV_ITEMS.internshipTransfers),
                        leaf(NAV_ITEMS.internshipPartners),
                        leaf(NAV_ITEMS.internshipPrograms),
                    ],
                },
                {
                    title: 'Evaluasi & Laporan',
                    icon: Award,
                    defaultOpen: true,
                    items: [
                        leaf(NAV_ITEMS.evaluations),
                        leaf(NAV_ITEMS.academicReviews),
                        leaf(NAV_ITEMS.appeals),
                        leaf(NAV_ITEMS.reports),
                    ],
                },
                {
                    title: 'Awardee & Beasiswa',
                    icon: UsersRound,
                    defaultOpen: false,
                    items: [
                        leaf(NAV_ITEMS.students),
                        leaf(NAV_ITEMS.scholarshipRecipients),
                    ],
                },
                leaf(NAV_ITEMS.activityLog),
            ];

        case 'super_admin':
            return [
                {
                    title: 'Akademik',
                    icon: GraduationCap,
                    defaultOpen: false,
                    items: [
                        leaf(NAV_ITEMS.academicRecords),
                        leaf(NAV_ITEMS.academicSyncLogs),
                    ],
                },
                {
                    title: 'Kontribusi Kampus',
                    icon: Sparkles,
                    defaultOpen: true,
                    items: [
                        leaf(NAV_ITEMS.contributions),
                        leaf(NAV_ITEMS.contributionProgress),
                        leaf(NAV_ITEMS.campusEvents),
                        leaf(NAV_ITEMS.contributionTargets),
                    ],
                },
                {
                    title: 'Prestasi & Organisasi',
                    icon: Trophy,
                    defaultOpen: false,
                    items: [
                        leaf(NAV_ITEMS.organizations),
                        leaf(NAV_ITEMS.achievements),
                    ],
                },
                {
                    title: 'Kelola Magang',
                    icon: Briefcase,
                    defaultOpen: false,
                    items: [
                        leaf(NAV_ITEMS.internshipAssignments),
                        leaf(NAV_ITEMS.internshipTransfers),
                        leaf(NAV_ITEMS.internshipPartners),
                        leaf(NAV_ITEMS.internshipPrograms),
                        leaf(NAV_ITEMS.internshipLogs),
                        leaf(NAV_ITEMS.internshipEvaluations),
                    ],
                },
                {
                    title: 'Evaluasi & Laporan',
                    icon: Award,
                    defaultOpen: true,
                    items: [
                        leaf(NAV_ITEMS.evaluations),
                        leaf(NAV_ITEMS.academicReviews),
                        leaf(NAV_ITEMS.appeals),
                        leaf(NAV_ITEMS.reports),
                    ],
                },
                {
                    title: 'Master Data & Kebijakan',
                    icon: UsersRound,
                    defaultOpen: false,
                    items: [
                        leaf(NAV_ITEMS.students),
                        leaf(NAV_ITEMS.scholarshipRecipients),
                        leaf(NAV_ITEMS.scholarships),
                        leaf(NAV_ITEMS.academicPeriods),
                        leaf(NAV_ITEMS.campuses),
                    ],
                },
                {
                    title: 'Administrasi',
                    icon: UserCog,
                    defaultOpen: true,
                    items: [leaf(NAV_ITEMS.users), leaf(NAV_ITEMS.activityLog)],
                },
            ];

        case 'campus_head':
            return [
                {
                    title: 'Kontribusi Kampus',
                    icon: Sparkles,
                    defaultOpen: true,
                    items: [
                        leaf(NAV_ITEMS.contributions),
                        leaf(NAV_ITEMS.contributionProgress),
                        leaf(NAV_ITEMS.campusEvents),
                        leaf(NAV_ITEMS.contributionTargets),
                    ],
                },
                {
                    title: 'Prestasi & Organisasi',
                    icon: Trophy,
                    defaultOpen: true,
                    items: [
                        leaf(NAV_ITEMS.organizations),
                        leaf(NAV_ITEMS.achievements),
                    ],
                },
                {
                    title: 'Beasiswa & Evaluasi',
                    icon: Award,
                    defaultOpen: true,
                    items: [
                        leaf(NAV_ITEMS.evaluations),
                        leaf(NAV_ITEMS.academicReviews),
                        leaf(NAV_ITEMS.appeals),
                        leaf(NAV_ITEMS.reports),
                    ],
                },
                {
                    title: 'Awardee & Kebijakan',
                    icon: UsersRound,
                    defaultOpen: false,
                    items: [
                        leaf(NAV_ITEMS.students),
                        leaf(NAV_ITEMS.scholarshipRecipients),
                        leaf(NAV_ITEMS.scholarships),
                        leaf(NAV_ITEMS.academicPeriods),
                    ],
                },
                leaf(NAV_ITEMS.academicRecords),
            ];

        default:
            return [];
    }
}

export function enrichWithCounts(
    items: NavTreeItem[],
    counts: Record<string, number>,
): NavTreeItem[] {
    return items.map((item) => ({
        ...item,
        count:
            item.href && typeof item.href === 'string'
                ? (counts[item.href] ?? item.count)
                : item.count,
        items: item.items ? enrichWithCounts(item.items, counts) : undefined,
    }));
}

export function flattenNavItems(items: NavTreeItem[]): NavItem[] {
    return items.flatMap((item) => {
        const self: NavItem[] = item.href
            ? [{ title: item.title, href: item.href, icon: item.icon }]
            : [];
        const children = item.items ? flattenNavItems(item.items) : [];

        return [...self, ...children];
    });
}

function hrefToUrl(href: NavItem['href'] | undefined): string | undefined {
    if (!href) {
        return undefined;
    }

    return typeof href === 'string' ? href : (href as { url?: string }).url;
}

export function iconForHref(
    href: NavItem['href'] | undefined,
): NavItem['icon'] {
    const url = hrefToUrl(href);

    if (!url) {
        return undefined;
    }

    return [...mainNavItems, ...Object.values(NAV_ITEMS)].find(
        (item) => hrefToUrl(item.href) === url,
    )?.icon;
}
