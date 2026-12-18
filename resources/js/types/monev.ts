export type ContributionFormType =
    | 'participant_delegate'
    | 'committee'
    | 'achievement'
    | 'digital_content'
    | 'organization';

export type ChairApprovalStatusValue = 'pending' | 'approved' | 'rejected';

export type ScholarshipDecisionValue = 'pending' | 'continue' | 'cut';

export type AcademicReviewStatusValue =
    'not_submitted' | 'pending_review' | 'approved' | 'returned';

export type EvaluationReadinessValue =
    | 'not_started'
    | 'collecting'
    | 'awaiting_review'
    | 'ready'
    | 'blocked'
    | 'finalized';

export type EvaluationRecommendationValue =
    | 'recommend_continue'
    | 'recommend_monitoring'
    | 'recommend_review'
    | 'recommend_cut_review';

export type AppealStatusValue =
    'submitted' | 'under_review' | 'upheld' | 'overturned' | 'withdrawn';

export type InternshipTransferStatusValue = 'pending' | 'approved' | 'rejected';

export type CampusEventTypeValue =
    'seminar' | 'workshop' | 'delegation' | 'other';

export interface CampusEventOption {
    value: number;
    label: string;
    event_type: CampusEventTypeValue;
    event_type_label: string;
    started_at_input: string | null;
    ended_at_input: string | null;
    location: string;
    organizer: string | null;
    description: string | null;
}

export interface StudentRecentTransferItem {
    id: number;
    from_program_name: string;
    to_program_name: string;
    effective_date_display: string;
    status: InternshipTransferStatusValue;
    status_label: string;
    status_color: string;
    decision_notes: string | null;
}

export interface StudentActivePlacementCard {
    id: number;
    program_id: number;
    program_name: string;
    partner_name: string;
    pic_name: string;
    mentor_name: string;
    starts_at_display: string;
    ends_at_display: string;
    status_label: string;
    status_color: string;
    pending_transfer: {
        id: number;
        to_program_name: string | null;
        effective_date_display: string;
        reason: string;
    } | null;
    recent_transfers: StudentRecentTransferItem[];
}

export interface InternshipTransferRow {
    id: number;
    internship_assignment_id: number;
    student_name: string;
    student_nim: string;
    campus_name: string;
    from_program_name: string;
    from_partner_name: string;
    to_program_name: string;
    to_partner_name: string;
    from_mentor_id: number | null;
    from_mentor_name: string;
    to_mentor_id: number | null;
    to_mentor_name: string;
    effective_date: string;
    effective_date_display: string;
    reason: string;
    status: InternshipTransferStatusValue;
    status_label: string;
    status_color: string;
    requested_by_name: string;
    created_at_display: string;
    decided_by_name: string | null;
    decided_at_display: string | null;
    decision_notes: string | null;
    can_decide: boolean;
}

export interface InternshipEvaluationAmendmentRow {
    id: number;
    amended_by_name: string;
    previous_total_score: number;
    new_total_score: number;
    reason: string;
    created_at_display: string;
}

export interface ScholarshipAppealRow {
    id: number;
    performance_summary_id: number;
    student_name?: string;
    student_nim?: string;
    campus_name?: string;
    period_name?: string;
    scholarship_name?: string;
    decision_effective_date?: string;
    reason: string;
    status: AppealStatusValue;
    status_label: string;
    status_color: string;
    submitted_by_name: string;
    created_at_display: string;
    reviewed_by_name: string | null;
    reviewed_at_display: string | null;
    resolution_notes: string | null;
    attachments: EvidenceAttachmentItem[];
    can_decide?: boolean;
}

export interface AcademicDecisionReviewRow {
    id: number;
    student_name: string;
    student_nim: string;
    campus_name: string;
    period_name: string;
    scholarship_name: string;
    total_score: string;
    compliance_label: string;
    compliance_color: string;
    scholarship_decision: ScholarshipDecisionValue;
    scholarship_decision_label: string;
    scholarship_decision_color: string;
    scholarship_decision_note: string | null;
    decision_by_name: string;
    decision_at_display: string;
    academic_review_status: AcademicReviewStatusValue;
    academic_review_label: string;
    academic_review_color: string;
    academic_reviewed_by_name: string | null;
    academic_reviewed_at_display: string | null;
    academic_review_notes: string | null;
    can_decide: boolean;
}

export interface ReviewHistoryEntry {
    id: number;
    reviewer: string;
    from_status: string;
    to_status: string;
    to_color: string;
    notes: string | null;
    created_at: string;
}

export interface EvidenceAttachmentItem {
    id: number;
    file_name: string;
    mime_type: string | null;
    file_size: number;
    is_image: boolean;
    url: string;
}

export interface PreviewMediaItem {
    key: string;
    file_name: string;
    mime_type: string | null;
    file_size?: number;
    is_image: boolean;
    is_pdf: boolean;
    preview_url: string;
    download_url?: string;
}

export interface OrganizationOption {
    value: number;
    label: string;
    type_label: string;
    chair_user_id: number | null;
    chair_name: string | null;
}

export interface RoleOption {
    value: string;
    label: string;
    color: string;
    description?: string;
}

export interface ContributionCategoryOption {
    value: number;
    label: string;
    code: string;
    form_type: ContributionFormType;
    is_achievement: boolean;
}

export interface ContributionTargetCategoryOption {
    value: number;
    label: string;
    code: string;
}

export interface InternshipAssignmentOption {
    value: number;
    label: string;
}

export interface OrganizationPortfolioEventItem {
    id?: number;
    event_name: string;
    event_at: string;
    event_at_display?: string;
    location: string;
    event_role: string;
    event_jobdesk: string;
    event_description: string;
    evidence_url: string | null;
    chair_approval_status?: ChairApprovalStatusValue;
    chair_approval_label?: string;
    chair_approval_color?: string;
    chair_decided_by_name?: string | null;
    chair_decided_at_display?: string | null;
    chair_notes?: string | null;
    attachments: EvidenceAttachmentItem[];
}

export interface OrganizationApprovalRow {
    id: number;
    contribution_activity_id: number;
    organization_name: string;
    membership_role: string;
    membership_period: string;
    parent_status: string;
    parent_status_label: string;
    student_name: string;
    student_nim: string;
    chair_name: string;
    event_name: string;
    event_at_display: string;
    location: string;
    event_role: string;
    event_jobdesk: string;
    event_description: string;
    evidence_url: string | null;
    attachments: EvidenceAttachmentItem[];
    chair_approval_status: ChairApprovalStatusValue;
    chair_approval_label: string;
    chair_approval_color: string;
    chair_decided_by_name: string | null;
    chair_decided_at_display: string | null;
    chair_notes: string | null;
    can_decide: boolean;
}

export interface InternshipCriterionItem {
    id: number;
    code: string;
    name: string;
    weight: number;
}

export interface InternshipEvaluationDetailRow {
    id: number;
    criterion_id: number;
    criterion_name: string;
    score: number;
    weight_snapshot: number;
    weighted_score: number;
    notes: string | null;
}

export interface ComplianceCheckItem {
    key: string;
    label: string;
    passed: boolean;
    status?: 'passed' | 'in_progress' | 'failed';
    actual: number | string;
    required: number | string;
}

export interface ContributionProgressSummaryItem {
    key: 'regular' | 'digital_content' | 'achievement';
    label: string;
    unit: string;
    target_per_student: number;
    expected_total: number;
    approved_count: number;
    pending_count: number;
    progress_percent: number;
}

export interface ContributionScholarshipSummary {
    scholarship_name: string;
    min_contributions: number;
    min_digital_contents: number;
    require_achievement: boolean;
    min_achievements: number;
    items: ContributionProgressSummaryItem[];
}

export interface AchievementConfigRow {
    id: number;
    code: string;
    name: string;
    position: number;
    is_active: boolean;
}

export interface NotificationRow {
    id: string;
    title: string;
    message: string;
    category: string;
    action_url: string | null;
    read_at: string | null;
    created_at: string;
    created_at_human: string;
}

export interface StudentDetailPayload {
    scholarships: Array<{
        id: number;
        scholarship: string;
        started_at: string | null;
        ended_at: string | null;
        status: string;
        color: string;
    }>;
    academicRecords: Array<{
        id: number;
        period: string;
        ips: string;
        ipk: string;
        semester_credits: number | null;
        total_credits: number | null;
        status: string;
        source: string;
        synced_at: string;
    }>;
    contributions: Array<{
        id: number;
        title: string;
        category: string;
        activity_date: string | null;
        status: string;
        color: string;
    }>;
    internships: Array<{
        id: number;
        partner: string;
        program: string;
        pic: string;
        status: string;
        color: string;
    }>;
    summaries: Array<{
        id: number;
        period: string;
        total_score: string;
        compliance: string;
        color: string;
        is_finalized: boolean;
    }>;
}

export interface EvaluationHistoryContributionItem {
    id: number;
    title: string;
    category_name: string;
    form_type: ContributionFormType;
    form_type_label: string;
    activity_date_display: string;
    location: string | null;
    platform: string | null;
    output_result: string | null;
    status: string;
    status_label: string;
    status_color: string;
}

export interface EvaluationHistoryAchievementItem {
    id: number;
    title: string;
    level_name: string;
    rank: string;
    field_of_achievement: string | null;
    activity_date_display: string;
    status: string;
    status_label: string;
    status_color: string;
}

export interface EvaluationHistoryOrganizationEventItem {
    id: number;
    event_name: string;
    event_at_display: string;
    location: string;
    event_role: string;
    chair_approval_label: string;
    chair_approval_color: string;
}

export interface EvaluationHistoryOrganizationItem {
    id: number;
    organizer: string;
    decree_number?: string | null;
    role_in_activity: string;
    membership_period: string;
    status: string;
    status_label: string;
    status_color: string;
    events: EvaluationHistoryOrganizationEventItem[];
}

export interface EvaluationHistoryInternshipLogItem {
    id: number;
    title: string;
    activity_date_display: string;
    status_label: string;
    status_color: string;
}

export interface EvaluationHistoryInternshipMonthlyEvalItem {
    id: number;
    evaluation_month: string;
    total_score: string;
    status_label: string;
    status_color: string;
}

export interface EvaluationHistoryInternshipItem {
    id: number;
    partner_name: string;
    program_name: string;
    pic_name: string;
    period_display: string;
    status_label: string;
    status_color: string;
    logs: EvaluationHistoryInternshipLogItem[];
    monthly_evaluations: EvaluationHistoryInternshipMonthlyEvalItem[];
}

export interface EvaluationActivityHistory {
    contributions: EvaluationHistoryContributionItem[];
    achievements: EvaluationHistoryAchievementItem[];
    organizations: EvaluationHistoryOrganizationItem[];
    internships: EvaluationHistoryInternshipItem[];
    counts: {
        contributions: number;
        achievements: number;
        organizations: number;
        internships: number;
        internship_logs: number;
    };
}

export interface DivisionInternRow {
    id: number;
    student_id: number;
    student_name: string;
    student_nim: string;
    student_email: string;
    study_program: string;
    entry_year: number | null;
    campus_name: string;
    partner_name: string;
    program_name: string;
    period_name: string;
    starts_at_display: string;
    ends_at_display: string;
    status: string;
    status_label: string;
    status_color: string;
    total_logs_count: number;
    pending_logs_count: number;
    approved_logs_count: number;
    revision_logs_count: number;
    latest_log_date_display: string | null;
}

export interface DivisionInternSummary {
    total_interns: number;
    active_interns: number;
    pending_logs: number;
    approved_logs: number;
}

export interface DivisionInternDetail {
    id: number;
    student_id: number;
    student_name: string;
    student_nim: string;
    student_email: string;
    study_program: string;
    entry_year: number | null;
    campus_name: string;
    partner_name: string;
    program_name: string;
    period_name: string;
    starts_at_display: string;
    ends_at_display: string;
    status: string;
    status_label: string;
    status_color: string;
    notes: string | null;
}

export interface InternLogCounts {
    total: number;
    submitted: number;
    approved: number;
    revision_required: number;
    rejected: number;
    draft: number;
}
