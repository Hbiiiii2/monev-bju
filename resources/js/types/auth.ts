export type UserRole =
    | 'super_admin'
    | 'campus_head'
    | 'scholarship_staff'
    | 'academic_staff'
    | 'internship_pic'
    | 'organization_chair'
    | 'student';

export type User = {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    role_label?: string;
    campus_id: number | null;
    campus_name?: string | null;
    internship_partner_id?: number | null;
    internship_partner_name?: string | null;
    organization_names?: string[];
    organization_term?: string | null;
    is_active: boolean;
    /** Stored appearance preference: 'light', 'dark' or 'auto'. */
    dark_mode: string;
    avatar: string | null;
};

export type Auth = {
    user: User;
};

/* @chisel-passkeys */
export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};
/* @end-chisel-passkeys */

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};

export interface PasskeySummary {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string | null;
    last_used_at_diff: string | null;
}
