import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';
import type { SimpleIcon } from 'simple-icons';
import type { UserRole } from './auth';

export type BreadcrumbItem = {
    icon?: string;
    title: string;
    href?: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | SimpleIcon;
    count?: number;
    isActive?: boolean;
    isExpended?: boolean;
    roles?: UserRole[];
};

export type NavTreeItem = {
    title: string;
    href?: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | SimpleIcon;
    items?: NavTreeItem[];
    defaultOpen?: boolean;
    count?: number;
    external?: boolean;
    roles?: UserRole[];
};
