import type { UserRole } from './auth';

export interface DashboardKpiCard {
    label: string;
    value: number | string;
    href?: string;
    tint: string;
    icon: string;
}

export interface ChartDatum {
    label: string;
    value: number;
}

export interface StatusDatum {
    title: string;
    color: string;
    count: number;
}

export interface HighlightItem {
    title: string;
    subtitle: string;
    badge: string;
    color: string;
    actual?: number;
    target?: number;
    percent?: number;
}

export interface StudentSummaryStatus {
    period: string;
    total_score: string;
    compliance: string;
    compliance_color: string;
    is_finalized: boolean;
}

export interface ActivityItem {
    label: string;
    icon: string;
    color: string;
    subject: string;
    note: string | null;
    occurredAt: string;
    occurredAtHuman: string;
}

export interface DashboardPayload {
    role: UserRole;
    contextLabel?: string | null;
    kpis: DashboardKpiCard[];
    barChart: {
        title: string;
        seriesName: string;
        data: ChartDatum[];
    };
    donutChart: {
        title: string;
        items: StatusDatum[];
    };
    highlights: HighlightItem[];
    summaryStatus?: StudentSummaryStatus | null;
    activity: ActivityItem[];
}
